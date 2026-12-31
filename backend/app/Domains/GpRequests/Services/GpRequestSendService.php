<?php

namespace App\Domains\GpRequests\Services;

use App\Domains\GpRequests\Enums\FailureReason;
use App\Domains\GpRequests\Enums\RequestEventType;
use App\Domains\GpRequests\Enums\RequestStatus;
use App\Domains\GpRequests\Enums\SendMethod;
use App\Domains\GpRequests\Enums\SendResult;
use App\Domains\GpRequests\Jobs\SendGpRequestEmail;
use App\Domains\GpRequests\Mail\GpRequestEmail;
use App\Domains\GpRequests\Models\GpRequest;
use App\Domains\GpRequests\Models\GpRequestSend;
use App\Domains\GpRequests\Repositories\GpRequestEventRepository;
use App\Domains\GpRequests\Repositories\GpRequestRepository;
use App\Domains\GpRequests\Repositories\GpRequestSendRepository;
use App\Domains\GpRequests\Support\NhsMailAddress;
use App\Domains\Patients\Models\Patient;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use App\Shared\Support\UkDate;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\UnexpectedResponseException;
use Throwable;

class GpRequestSendService
{
    public function __construct(
        private readonly GpRequestRepository $requests,
        private readonly GpRequestSendRepository $sends,
        private readonly GpRequestEventRepository $events,
        private readonly GpRequestAccess $access,
        private readonly GpMailer $mailer,
    ) {}

    /** @return Collection<int, GpRequestSend> */
    public function history(string $id): Collection
    {
        return $this->sends->of($this->requests->findOrFail($id));
    }

    /**
     * GP-22: queues one email. The status changes when the mail server accepts or refuses it.
     */
    public function send(string $id, int $version, User $user): GpRequest
    {
        return DB::transaction(function () use ($id, $version, $user): GpRequest {
            $request = $this->access->lockForChange($id, $version);
            $patient = $this->checkReady($request);

            if (! NhsMailAddress::isValid($request->gp_email)) {
                throw ValidationException::withMessages(['gp_email' => NhsMailAddress::MESSAGE]);
            }

            if (! $this->mailer->isSetUp()) {
                throw new ApiException(
                    'Email to GPs is not set up. Use the GP online portal, or ask an Administrator.',
                    409,
                    errorCode: 'GP_EMAIL_NOT_SET_UP',
                );
            }

            // The version goes up here too, so that an older page cannot send it once more.
            $request->forceFill(['send_method' => SendMethod::Nhsmail]);
            $this->access->save($request);

            $send = $this->sends->create($request, [
                'method' => SendMethod::Nhsmail,
                'to_email' => $request->gp_email,
                'message_text' => GpRequestEmail::textFor($request, $patient),
                'result' => SendResult::Queued,
                'sent_by' => $user->id,
            ]);

            SendGpRequestEmail::dispatch($send->id)->afterCommit();

            return $request;
        });
    }

    /**
     * GP-23: staff sent it on the GP's website. Medspoint only records that.
     *
     * @param  array{sent_on: string, portal_reference?: ?string, note?: ?string}  $input
     */
    public function markSent(string $id, int $version, array $input, User $user): GpRequest
    {
        return DB::transaction(function () use ($id, $version, $input, $user): GpRequest {
            $request = $this->access->lockForChange($id, $version);
            $this->checkReady($request);

            if ($input['sent_on'] > UkDate::today() || $input['sent_on'] < UkDate::of($request->requested_at)) {
                throw ValidationException::withMessages([
                    'sent_on' => 'The date cannot be in the future or before the date of the request.',
                ]);
            }

            $this->sends->create($request, [
                'method' => SendMethod::GpPortal,
                'result' => SendResult::Sent,
                'sent_on' => $input['sent_on'],
                'portal_reference' => $input['portal_reference'] ?? null,
                'note' => $input['note'] ?? null,
                'sent_by' => $user->id,
                'finished_at' => now(),
            ]);
            $this->saveSent($request, SendMethod::GpPortal, $input['sent_on'], $user);

            return $request;
        });
    }

    /**
     * One try to send the email, called by the job.
     *
     * @return ?int Seconds to wait before the next try. Null when there is nothing left to do.
     */
    public function deliver(int $sendId, int $try): ?int
    {
        if (! $this->sends->startAttempt($sendId)) {
            return $this->otherAttempt($sendId);
        }

        $send = $this->sends->find($sendId);

        // Checked again, because the address and the settings can change while the email waits.
        if (! NhsMailAddress::isValid($send->to_email)) {
            return $this->fail($send, FailureReason::AddressRefused);
        }

        if (! $this->mailer->isSetUp()) {
            return $this->fail($send, FailureReason::NotSetUp);
        }

        try {
            $this->mailer->send($send, $this->requests->findOrFail($send->gp_request_id)->request_code);
        } catch (Throwable $e) {
            return $this->tryAgainOrFail($send, $e, $try);
        }

        $this->succeed($send);

        return null;
    }

    /** The worker stopped while sending. Staff decide, because the GP may have the email. */
    public function resultUnknown(int $sendId): void
    {
        $send = $this->sends->find($sendId);

        if ($send?->result === SendResult::Queued) {
            $this->fail($send, FailureReason::ResultUnknown);
        }
    }

    /** What an email and a portal request both need. Returns the patient to write about. */
    private function checkReady(GpRequest $request): Patient
    {
        if (! $request->status->canBeSent()) {
            throw $this->access->wrongStatus($request);
        }

        // Again, because the patient can become inactive or eRD while the request waits.
        $patient = $this->access->patientForRequest($request->patient_id);

        $errors = array_filter([
            'source' => $request->source === null ? 'Choose where the order came from.' : null,
            'gp_surgery_id' => $request->surgery->is_active ? null : 'This GP surgery is inactive. Select another one.',
        ]);

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $patient;
    }

    /** Another worker has this email, or it has a result already. */
    private function otherAttempt(int $sendId): ?int
    {
        $send = $this->sends->find($sendId);

        if ($send?->result !== SendResult::Queued) {
            return null;
        }

        if ($send->attempt_started_at?->gt(now()->subSeconds(GpRequestAccess::ATTEMPT_SECONDS))) {
            return GpRequestAccess::ATTEMPT_SECONDS;
        }

        // Sending it again could give the GP the same request twice.
        return $this->fail($send, FailureReason::ResultUnknown);
    }

    private function tryAgainOrFail(GpRequestSend $send, Throwable $e, int $try): ?int
    {
        // The message is left out: mail servers repeat the address, and sometimes the email.
        Log::warning('GP request email was not accepted', [
            'send_id' => $send->id,
            'try' => $try,
            'exception' => $e::class,
            'code' => $e->getCode(),
        ]);

        $waitSeconds = config('gp_requests.email.retry_after')[$try - 1] ?? null;

        if ($waitSeconds !== null) {
            $this->sends->endAttempt($send->id);

            return $waitSeconds;
        }

        // Other codes from 500, such as 535 for a wrong password, are not about the address.
        $isRefused = $e instanceof UnexpectedResponseException && in_array($e->getCode(), [550, 551, 553], true);

        return $this->fail($send, $isRefused ? FailureReason::AddressRefused : FailureReason::ServerUnavailable);
    }

    private function succeed(GpRequestSend $send): void
    {
        DB::transaction(function () use ($send): void {
            // The request first, as everywhere else, so that two people cannot block each other.
            $request = $this->requests->lockOrFail($send->gp_request_id);

            if ($this->sends->finish($send->id, SendResult::Sent)) {
                $this->saveSent($request, SendMethod::Nhsmail, UkDate::today(), $send->sentBy);
            }
        });
    }

    private function fail(GpRequestSend $send, FailureReason $reason): null
    {
        DB::transaction(function () use ($send, $reason): void {
            $request = $this->requests->lockOrFail($send->gp_request_id);

            if ($this->sends->finish($send->id, SendResult::Failed, $reason)) {
                $request->forceFill(['status' => RequestStatus::EmailFailed, 'sent_on' => null]);
                $this->access->save($request);
                $this->events->record($request, RequestEventType::EmailFailed, null, [
                    'to' => $send->to_email,
                    'reason' => $reason->value,
                ]);
            }
        });

        return null;
    }

    private function saveSent(GpRequest $request, SendMethod $method, string $sentOn, User $user): void
    {
        $request->forceFill(['status' => RequestStatus::Sent, 'send_method' => $method, 'sent_on' => $sentOn]);
        $this->access->save($request);
        $this->events->record($request, RequestEventType::Sent, $user, ['method' => $method->value, 'sent_on' => $sentOn]);
    }
}
