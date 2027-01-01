<?php

namespace App\Domains\Reminders\Controllers;

use App\Domains\GpRequests\Requests\VersionRequest;
use App\Domains\Reminders\Enums\PatientAnswer;
use App\Domains\Reminders\Models\Reminder;
use App\Domains\Reminders\Requests\PreviewReminderRequest;
use App\Domains\Reminders\Requests\RecordReplyRequest;
use App\Domains\Reminders\Requests\SaveReminderRequest;
use App\Domains\Reminders\Requests\SearchRemindersRequest;
use App\Domains\Reminders\Resources\ReminderListResource;
use App\Domains\Reminders\Resources\ReminderResource;
use App\Domains\Reminders\Services\ReminderMailer;
use App\Domains\Reminders\Services\ReminderSendService;
use App\Domains\Reminders\Services\ReminderService;
use App\Domains\Reminders\Services\ReminderSettingsService;
use App\Domains\Settings\Enums\PatientMessage;
use App\Domains\Settings\Services\PatientMessageService;
use App\Shared\Responses\ApiResponse;
use App\Shared\Support\PageMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;

class ReminderController
{
    public function __construct(
        private readonly ReminderService $reminders,
        private readonly ReminderSendService $sends,
        private readonly ReminderSettingsService $settings,
        private readonly ReminderMailer $mailer,
        private readonly PatientMessageService $patientMessages,
    ) {}

    public function search(SearchRemindersRequest $request): JsonResponse
    {
        $filters = $request->filters();
        $page = $this->reminders->search($filters, $request->page());

        return ApiResponse::success([
            'reminders' => ReminderListResource::collection($page->getCollection()),
            'counts' => $this->reminders->tabCounts($filters),
            'next_date' => $this->reminders->nextDate($filters),
            'is_setup_complete' => $this->settings->get()->isComplete(),
            'is_email_set_up' => $this->mailer->isSetUp(),
            'is_email_switched_on' => $this->patientMessages->isSentByEmail(PatientMessage::ReminderToOrder),
            'meta' => PageMeta::of($page),
        ]);
    }

    /** The starting values of Add reminder. */
    public function form(string $patient): JsonResponse
    {
        ['patient' => $record, 'settings' => $settings, 'rows' => $rows] = $this->reminders->formFor($patient);

        return ApiResponse::success([
            'is_setup_complete' => $settings->isComplete(),
            'patient' => $record->only(['id', 'patient_code', 'full_name', 'email', 'reminders_allowed']),
            ...Arr::only($settings->toArray(), ['count_from', 'times', 'staff_call_days']),
            'medicines' => array_map(fn (array $row) => [
                'medicine_id' => $row['medicine_id'],
                'label' => trim("{$row['medicine_name']} {$row['strength']}"),
                'start_date' => $row['start_date'],
                'days_of_supply' => $row['days_of_supply'],
                'end_date' => $row['due_date'],
            ], $rows),
        ]);
    }

    public function preview(PreviewReminderRequest $request): JsonResponse
    {
        return ApiResponse::success($this->reminders->preview($request->fields()));
    }

    public function store(SaveReminderRequest $request): JsonResponse
    {
        $saved = $this->reminders->add($request->fields(), $request->user());

        return ApiResponse::success(
            ['reminders' => array_map(fn (Reminder $reminder) => [
                ...$this->summary($reminder),
                'next_reminder' => $reminder->nextTime()?->only(['send_date', 'send_time']),
            ], $saved)],
            (count($saved) === 1 ? 'Reminder' : count($saved).' reminders')." added for {$saved[0]->currentPatient()->full_name}",
            201,
        );
    }

    public function show(string $reminder): JsonResponse
    {
        return ApiResponse::success(['reminder' => new ReminderResource($this->reminders->details($reminder))]);
    }

    public function update(SaveReminderRequest $request, string $reminder): JsonResponse
    {
        $saved = $this->reminders->change($reminder, $request->version(), $request->fields(), $request->user());

        return $this->saved($saved, 'Reminder saved for');
    }

    public function close(VersionRequest $request, string $reminder): JsonResponse
    {
        return $this->saved($this->reminders->close($reminder, $request->version(), $request->user()), 'Reminder removed for');
    }

    /** 202: the email is waiting, and the status changes when the mail server answers. */
    public function sendAgain(VersionRequest $request, string $reminder): JsonResponse
    {
        return $this->saved($this->sends->sendAgain($reminder, $request->version(), $request->user()), 'The message is being sent to', 202);
    }

    public function reply(RecordReplyRequest $request, string $reminder): JsonResponse
    {
        $saved = $this->reminders->reply(
            $reminder,
            $request->version(),
            $request->enum('answer', PatientAnswer::class),
            Arr::only($request->validated(), ['reply_channel', 'note']),
            $request->user(),
        );

        return $this->saved($saved, 'Reply saved for');
    }

    private function saved(Reminder $reminder, string $message, int $status = 200): JsonResponse
    {
        return ApiResponse::success(
            ['reminder' => $this->summary($reminder)],
            "{$message} {$reminder->currentPatient()->full_name}",
            $status,
        );
    }

    /** @return array{id: string, status: string, version: int} */
    private function summary(Reminder $reminder): array
    {
        return ['id' => $reminder->id, 'status' => $reminder->status->value, 'version' => $reminder->version];
    }
}
