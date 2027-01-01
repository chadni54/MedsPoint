<?php

namespace App\Domains\Reminders\Controllers;

use App\Domains\Reminders\Enums\CountFrom;
use App\Domains\Reminders\Mail\ReminderEmail;
use App\Domains\Reminders\Requests\SaveReminderSettingsRequest;
use App\Domains\Reminders\Services\ReminderSettingsService;
use App\Domains\Reminders\Support\GeneralSettings;
use App\Shared\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class ReminderSettingsController
{
    /** The preview has no patient, so it uses a made-up name and supply. */
    private const EXAMPLE = ['name' => 'Alex', 'end_date' => '2027-01-30', 'previous_date' => '2027-01-21'];

    public function __construct(private readonly ReminderSettingsService $settings) {}

    public function show(): JsonResponse
    {
        return ApiResponse::success(['settings' => $this->body($this->settings->get())]);
    }

    public function update(SaveReminderSettingsRequest $request): JsonResponse
    {
        $saved = $this->settings->save($request->fields(), $request->boolean('confirm_current_supplies'), $request->user());

        return ApiResponse::success(['settings' => $this->body($saved)], 'Reminder settings saved');
    }

    /** @return array<string, mixed> */
    private function body(GeneralSettings $settings): array
    {
        $text = fn (?string $previousDate) => ReminderEmail::textFor($settings, self::EXAMPLE['name'], self::EXAMPLE['end_date'], $previousDate);

        return [
            ...$settings->toArray(),
            'is_complete' => $settings->isComplete(),
            'can_count_from_delivery' => in_array(CountFrom::Delivery, CountFrom::available(), true),
            'earliest_time' => config('reminders.times.earliest'),
            'latest_time' => config('reminders.times.latest'),
            'updated_by' => $settings->row->updatedBy?->full_name,
            'updated_at' => $settings->row->updated_at?->toIso8601String(),
            'example_message' => [
                'subject' => ReminderEmail::subjectText(),
                'first' => $text(null),
                'later' => $text(self::EXAMPLE['previous_date']),
            ],
        ];
    }
}
