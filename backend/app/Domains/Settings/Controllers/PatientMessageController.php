<?php

namespace App\Domains\Settings\Controllers;

use App\Domains\Reminders\Services\ReminderMailer;
use App\Domains\Settings\Enums\PatientMessage;
use App\Domains\Settings\Models\PatientMessageSetting;
use App\Domains\Settings\Requests\SavePatientMessagesRequest;
use App\Domains\Settings\Services\PatientMessageService;
use App\Shared\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class PatientMessageController
{
    public function __construct(
        private readonly PatientMessageService $messages,
        private readonly ReminderMailer $mailer,
    ) {}

    public function show(): JsonResponse
    {
        return ApiResponse::success($this->answer($this->messages->get(PatientMessage::ReminderToOrder)));
    }

    public function update(SavePatientMessagesRequest $request): JsonResponse
    {
        $saved = $this->messages->save(
            PatientMessage::ReminderToOrder,
            (int) $request->validated('version'),
            $request->byEmail(),
            $request->boolean('confirm_nothing_sent'),
            $request->user(),
        );

        return ApiResponse::success($this->answer($saved), 'Settings saved');
    }

    /** @return array<string, mixed> Never the mail server or its account. */
    private function answer(PatientMessageSetting $setting): array
    {
        return [
            'version' => $setting->version,
            'is_email_set_up' => $this->mailer->isSetUp(),
            'messages' => [[
                'code' => $setting->message()->value,
                'name' => $setting->message()->label(),
                'sent_when' => $setting->message()->sentWhen(),
                'email' => $setting->by_email,
            ]],
            'updated_at' => $setting->updated_at?->toIso8601String(),
            'updated_by' => $setting->updatedBy?->full_name,
        ];
    }
}
