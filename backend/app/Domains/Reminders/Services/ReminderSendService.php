<?php

namespace App\Domains\Reminders\Services;

use App\Domains\ActivityLogs\Enums\ActivityAction;
use App\Domains\ActivityLogs\Services\ActivityRecorder;
use App\Domains\ActivityLogs\Support\ActivityRecord;
use App\Domains\Reminders\Enums\CloseReason;
use App\Domains\Reminders\Enums\FailureReason;
use App\Domains\Reminders\Enums\MessageResult;
use App\Domains\Reminders\Enums\ReminderEventType;
use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Enums\TimeStatus;
use App\Domains\Reminders\Jobs\SendReminderEmail;
use App\Domains\Reminders\Mail\ReminderEmail;
use App\Domains\Reminders\Models\Reminder;
use App\Domains\Reminders\Models\ReminderMedicine;
use App\Domains\Reminders\Models\ReminderMessage;
use App\Domains\Reminders\Models\ReminderTime;
use App\Domains\Reminders\Repositories\ReminderEventRepository;
use App\Domains\Reminders\Repositories\ReminderMessageRepository;
use App\Domains\Reminders\Repositories\ReminderRepository;
use App\Domains\Reminders\Repositories\ReminderSettingsRepository;
use App\Domains\Settings\Enums\PatientMessage;
use App\Domains\Settings\Services\PatientMessageService;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use App\Shared\Support\UkDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Exception\UnexpectedResponseException;
use Throwable;

/** Everywhere here the reminder is locked first, so a reply and an email wait for each other. */
class ReminderSendService
{
    /** Longer than one try can take: the mail server gets 20 seconds. */
    private const ATTEMPT_SECONDS = 120;

    /** The job runs every 5 minutes, so a message for 20:00 can be a little late. */
    private const ON_TIME_MINUTES = 15;

    public function __construct(
        private readonly ReminderRepository $reminders,
        private readonly ReminderMessageRepository $messages,
        private readonly ReminderEventRepository $events,
        private readonly ReminderSettingsRepository $settings,
        private readonly ReminderAccess $access,
        private readonly ReminderStops $stops,
        private readonly OrderedMedicines $ordered,
        private readonly ReminderMailer $mailer,
        private readonly PatientMessageService $patientMessages,
        private readonly ActivityRecorder $activity,
    ) {}

    /** REM-17, REM-44: runs every 5 minutes. */
    public function run(): void
    {
        $this->giveUpAbandoned();
        $this->each($this->reminders->waitingForReplyIds(), $this->markNoReply(...));

        // The messages stay planned, and go when the mail account is set up. Switched off, they go to staff now.
        if (! $this->mailer->isSetUp() && $this->patientMessages->isSentByEmail(PatientMessage::ReminderToOrder)) {
            if ($this->reminders->dueIds(UkDate::now()) !== []) {
                Log::warning('Reminders are due, but the mail account for reminders is not set up.');
            }

            return;
        }

        $this->each($this->reminders->dueIds(UkDate::now()), $this->queueDue(...));
    }

    /** Staff send the message once more (REM-23). */
    public function sendAgain(string $id, int $version, User $user): Reminder
    {
        return DB::transaction(function () use ($id, $version, $user): Reminder {
            $reminder = $this->access->lockForChange($id, $version, ReminderStatus::ANSWERABLE);

            if ($this->messages->isQueued($reminder)) {
                throw new ApiException('This message is being sent. Wait for the result.', 409, errorCode: 'EMAIL_BEING_SENT');
            }

            if (! $reminder->currentPatient()->isActive()) {
                throw new ApiException('This patient is inactive. Make the patient active first.', 409, errorCode: 'PATIENT_INACTIVE');
            }

            $left = $this->notOrdered($reminder);

            if ($left === []) {
                throw new ApiException('The patient has already ordered this medicine.', 409, errorCode: 'ALREADY_ORDERED');
            }

            $problem = $this->problem($reminder, $left);

            if ($problem !== null) {
                throw $this->refusal($problem);
            }

            if (! $this->mailer->isSetUp()) {
                throw new ApiException('Email to patients is not set up. Call the patient, or ask an Administrator.', 409, errorCode: 'REMINDER_EMAIL_NOT_SET_UP');
            }

            // The version goes up, so that an older page cannot send it once more.
            $this->access->save($reminder);
            $this->queue($reminder, $left, null, $user);

            return $reminder;
        });
    }

    /**
     * One try to send the email, called by the job.
     *
     * @return ?int Seconds to wait before the next try. Null when there is nothing left to do.
     */
    public function deliver(int $messageId, int $try): ?int
    {
        $message = $this->messages->find($messageId);

        if ($message === null || $message->result !== MessageResult::Queued) {
            return null;
        }

        if (! $this->claim($message)) {
            return $this->otherAttempt($messageId);
        }

        try {
            $this->mailer->send($message);
        } catch (Throwable $e) {
            return $this->tryAgainOrFail($message, $e, $try);
        }

        $this->succeed($message);

        return null;
    }

    /** The worker stopped while sending. Staff decide, because the patient may have the email. */
    public function resultUnknown(int $messageId): void
    {
        $message = $this->messages->find($messageId);

        if ($message?->result === MessageResult::Queued) {
            $this->fail($message, FailureReason::ResultUnknown);
        }
    }

    /**
     * Starts one message of this reminder, if it may still go (REM-18, 20, 24, 25, 26).
     */
    private function queueDue(string $id): void
    {
        $now = UkDate::now();
        $reminder = $this->reminders->lockOrFail($id);
        $due = $this->reminders->dueTimesOf($reminder, $now);
        $latest = $due->last();

        if (! $reminder->status->isOpen() || $latest === null || $this->messages->isQueued($reminder) || ! $this->mayGoNow($latest, $now)) {
            return;
        }

        if (! $reminder->currentPatient()->isActive()) {
            $this->stops->close($reminder, CloseReason::PatientInactive, null);

            return;
        }

        if ($this->stops->endIfOrdered($reminder, null)) {
            return;
        }

        // After a time without the system, one message goes, not all of them.
        foreach ($due->slice(0, -1) as $time) {
            $this->reminders->saveTime($reminder, $time, ['status' => TimeStatus::Stopped]);
        }

        $left = $this->notOrdered($reminder);
        $problem = $this->problem($reminder, $left);

        if ($problem === null) {
            $this->queue($reminder, $left, $latest, null);
        } elseif ($problem === FailureReason::MedicineEnded) {
            $this->reminders->stopPlanned($reminder);
            // With an earlier email, the patient may still answer. Otherwise staff call now.
            if ($reminder->lastAccepted() === null) {
                $this->stops->handToStaff($reminder, $problem, null);
                $this->log(ActivityAction::RemindersNotSent, $reminder, null);
            }
        } else {
            $this->reminders->saveTime($reminder, $latest, ['status' => TimeStatus::Failed]);
            $this->stops->handToStaff($reminder, $problem, null);
            $this->log(ActivityAction::RemindersNotSent, $reminder, null);
        }
    }

    /** REM-24: a late message goes only between 08:00 and 20:00. */
    private function mayGoNow(ReminderTime $time, CarbonImmutable $now): bool
    {
        $clock = $now->format('H:i');

        return ($clock >= config('reminders.times.earliest') && $clock <= config('reminders.times.latest'))
            || UkDate::at($time->send_date, $time->send_time)->diffInMinutes($now) < self::ON_TIME_MINUTES;
    }

    /** Why no email can go to this patient. */
    private function problem(Reminder $reminder, array $left): ?FailureReason
    {
        $patient = $reminder->currentPatient();

        return match (true) {
            ! $this->patientMessages->isSentByEmail(PatientMessage::ReminderToOrder) => FailureReason::SwitchedOff,
            ! $patient->reminders_allowed => FailureReason::NoReminders,
            blank($patient->email) => FailureReason::NoEmail,
            // "Is due to run out on" a day in the past would be wrong.
            $this->endDateOf($left) < UkDate::today() => FailureReason::MedicineEnded,
            default => null,
        };
    }

    /** @return list<ReminderMedicine> */
    private function notOrdered(Reminder $reminder): array
    {
        $keys = $this->ordered->of($reminder)['keys'];

        return $reminder->medicines
            ->reject(fn (ReminderMedicine $medicine) => in_array($medicine->medicine_key, $keys, true))
            ->values()
            ->all();
    }

    /** @param non-empty-list<ReminderMedicine> $medicines */
    private function endDateOf(array $medicines): string
    {
        return min(array_map(fn (ReminderMedicine $medicine) => $medicine->end_date, $medicines));
    }

    /** @param list<ReminderMedicine> $left */
    private function queue(Reminder $reminder, array $left, ?ReminderTime $time, ?User $user): void
    {
        $message = $this->messages->create($reminder, [
            'reminder_time_id' => $time?->id,
            'sent_to' => $reminder->currentPatient()->email,
            'message_text' => $this->textFor($reminder, $left),
            'sent_by' => $user?->id,
        ]);

        SendReminderEmail::dispatch($message->id)->afterCommit();
    }

    /** @param list<ReminderMedicine> $left */
    private function textFor(Reminder $reminder, array $left): string
    {
        $previous = $reminder->lastAccepted()?->finished_at;

        return ReminderEmail::textFor(
            $this->settings->get(),
            $reminder->currentPatient()->full_name,
            $this->endDateOf($left),
            $previous === null ? null : UkDate::of($previous),
        );
    }

    /**
     * Takes the message for this worker, after checking again that it may go. Much can change
     * while it waits: a reply, an order, another address.
     */
    private function claim(ReminderMessage $message): bool
    {
        return DB::transaction(function () use ($message): bool {
            $reminder = $this->reminders->lockOrFail($message->reminder_id);

            if (! $this->messages->startAttempt($message->id)) {
                return false;
            }

            if (! $reminder->status->isOpen() || $this->stops->endIfOrdered($reminder, null)) {
                $this->messages->finish($message->id, MessageResult::Stopped);

                return false;
            }

            $left = $this->notOrdered($reminder);
            $problem = $this->problem($reminder, $left) ?? ($this->mailer->isSetUp() ? null : FailureReason::NotSetUp);

            if ($problem !== null) {
                $this->saveFailure($reminder, $message, $problem);

                return false;
            }

            $this->messages->saveContent($message, $reminder->currentPatient()->email, $this->textFor($reminder, $left));

            return true;
        });
    }

    /** Another worker has this message, or it has a result by now. */
    private function otherAttempt(int $messageId): ?int
    {
        $message = $this->messages->find($messageId);

        if ($message->result !== MessageResult::Queued) {
            return null;
        }

        if ($message->attempt_started_at?->gt(now()->subSeconds(self::ATTEMPT_SECONDS))) {
            return self::ATTEMPT_SECONDS;
        }

        // Sending it again could give the patient the same message twice.
        $this->fail($message, FailureReason::ResultUnknown);

        return null;
    }

    private function tryAgainOrFail(ReminderMessage $message, Throwable $e, int $try): ?int
    {
        // The message is left out: mail servers repeat the address, and sometimes the email.
        Log::warning('Reminder email was not accepted', [
            'message_id' => $message->id,
            'try' => $try,
            'exception' => $e::class,
            'code' => $e->getCode(),
        ]);

        $waitSeconds = config('reminders.email.retry_after')[$try - 1] ?? null;

        if ($waitSeconds !== null) {
            $this->messages->endAttempt($message->id);

            return $waitSeconds;
        }

        // Other codes from 500, such as 535 for a wrong password, are not about the address.
        $isRefused = $e instanceof UnexpectedResponseException && in_array($e->getCode(), [550, 551, 553], true);
        $this->fail($message, $isRefused ? FailureReason::AddressRefused : FailureReason::ServerUnavailable);

        return null;
    }

    private function succeed(ReminderMessage $message): void
    {
        DB::transaction(function () use ($message): void {
            $reminder = $this->reminders->lockOrFail($message->reminder_id);

            if (! $this->messages->finish($message->id, MessageResult::Sent)) {
                return;
            }

            $this->finishTime($reminder, $message, TimeStatus::Sent);

            // The patient can have answered during the seconds that sending took.
            if ($reminder->status->isOpen()) {
                $reminder->forceFill(['status' => ReminderStatus::Sent, 'failure_reason' => null]);
                $this->access->save($reminder);
            }

            $this->events->record($reminder, ReminderEventType::Sent, $message->sentBy, ['message_id' => $message->id]);
            $this->log(ActivityAction::RemindersSent, $reminder, $message->sentBy);
        });
    }

    private function fail(ReminderMessage $message, FailureReason $reason): void
    {
        DB::transaction(function () use ($message, $reason): void {
            $this->saveFailure($this->reminders->lockOrFail($message->reminder_id), $message, $reason);
        });
    }

    private function saveFailure(Reminder $reminder, ReminderMessage $message, FailureReason $reason): void
    {
        if (! $this->messages->finish($message->id, MessageResult::Failed, $reason)) {
            return;
        }

        $this->finishTime($reminder, $message, TimeStatus::Failed);

        if ($reminder->status->isOpen()) {
            $this->stops->handToStaff($reminder, $reason, $message->sentBy);
        }

        $this->log(ActivityAction::RemindersNotSent, $reminder, $message->sentBy);
    }

    /** @param ?User $user Null for a message that Medspoint sends at the planned time. */
    private function log(ActivityAction $action, Reminder $reminder, ?User $user): void
    {
        $this->activity->record($action, $user, new ActivityRecord($reminder->currentPatient()->patient_code, 'reminder', $reminder->id));
    }

    private function finishTime(Reminder $reminder, ReminderMessage $message, TimeStatus $status): void
    {
        $time = $reminder->times->firstWhere('id', $message->reminder_time_id);

        if ($time !== null) {
            $this->reminders->saveTime($reminder, $time, ['status' => $status]);
        }
    }

    private function giveUpAbandoned(): void
    {
        $ids = $this->messages->abandonedIds(
            now()->subMinutes(config('reminders.email.give_up_minutes')),
            now()->subSeconds(self::ATTEMPT_SECONDS),
        );

        foreach ($ids as $id) {
            $this->fail($this->messages->find($id), FailureReason::TimedOut);
        }
    }

    /** REM-44 */
    private function markNoReply(string $id): void
    {
        $reminder = $this->reminders->lockOrFail($id);
        $last = $reminder->lastAccepted();

        if ($reminder->status !== ReminderStatus::Sent || $reminder->nextTime() !== null || $reminder->isBeingSent() || $last === null) {
            return;
        }

        $callOn = CarbonImmutable::parse(UkDate::of($last->finished_at))->addDays($reminder->staff_call_days)->toDateString();

        if ($callOn <= UkDate::today()) {
            $reminder->forceFill(['status' => ReminderStatus::NoReply]);
            $this->access->save($reminder);
            $this->events->record($reminder, ReminderEventType::NoReply, null);
        }
    }

    /**
     * Each reminder in its own transaction. A problem with one must not stop the others.
     *
     * @param  list<string>  $ids
     * @param  callable(string): void  $change
     */
    private function each(array $ids, callable $change): void
    {
        foreach ($ids as $id) {
            try {
                DB::transaction(fn () => $change($id), 3);
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    private function refusal(FailureReason $problem): ApiException
    {
        return match ($problem) {
            FailureReason::SwitchedOff => new ApiException('Reminder emails are switched off in Settings. Call the patient.', 409, errorCode: 'REMINDER_EMAILS_OFF'),
            FailureReason::NoReminders => new ApiException('This patient asked for no reminders. Call the patient.', 409, errorCode: 'PATIENT_NO_REMINDERS'),
            FailureReason::NoEmail => new ApiException('This patient has no email address. Add one, or call the patient.', 409, errorCode: 'PATIENT_NO_EMAIL'),
            default => new ApiException('This medicine has already ended. Call the patient.', 409, errorCode: 'MEDICINE_ENDED'),
        };
    }
}
