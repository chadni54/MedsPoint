<?php

namespace Tests\Feature\ActivityLogs;

use App\Domains\ActivityLogs\Models\ActivityLog;
use App\Domains\Reminders\Models\Reminder;
use Tests\Feature\Reminders\RemindersTestCase;
use Tests\Support\ReadsActivityLog;

class MessageActivityTest extends RemindersTestCase
{
    use ReadsActivityLog;

    public function test_reminders(): void
    {
        $code = $this->patient->patient_code;
        $entry = $this->assertLogs('reminders.settings_changed', null, fn () => $this->setUpReminders()->assertOk());
        $this->assertSame('10 days before at no time yet > 10 days before at 09:00, 5 days before at 09:00', $this->changesOf($entry)['Send times']);

        // Medspoint adds the reminder itself, so there is only the order.
        $this->assertSame(['orders.entered'], $this->logOf(fn () => $this->supply())->map(fn ($entry) => $entry->action->value)->all());

        $this->travelTo('2027-01-21 09:00:00');
        $entry = $this->assertLogs('reminders.sent', $code, fn () => $this->runAndSend());
        $this->assertSame([null, 'Medspoint'], [$entry->user_id, $entry->user_name]);
        $reminder = Reminder::query()->sole()->id;
        $this->assertSame(['reminder', $reminder], [$entry->record_type, $entry->record_id]);

        $model = Reminder::query()->findOrFail($reminder);
        $entry = $this->assertLogs('reminders.reply_recorded', $code, fn () => $this->reply($model)->assertOk());
        $this->assertSame([$this->user->id, null], [$entry->user_id, $entry->changes]);

        foreach (['ann@example.com', 'Ann Example', 'Amlodipine', '9990000018'] as $private) {
            $this->assertStringNotContainsString($private, ActivityLog::query()->get()->toJson());
        }
    }

    public function test_removing_a_reminder(): void
    {
        $reminder = $this->reminder();

        $this->assertLogs('reminders.closed', $this->patient->patient_code, fn () => $this->actOn($reminder, 'close')->assertOk());
    }
}
