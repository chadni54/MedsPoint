<?php

namespace Tests\Feature\Reminders;

use App\Domains\Orders\Models\Order;
use App\Domains\Reminders\Jobs\SendReminderEmail;
use App\Domains\Reminders\Mail\ReminderEmail;
use App\Domains\Reminders\Models\Reminder;
use App\Domains\Reminders\Services\ReminderSendService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Orders\OrdersTestCase;
use Tests\Support\Browser;

/** Emails are always faked, and a job runs only when a test calls it. Times here are in UTC. */
abstract class RemindersTestCase extends OrdersTestCase
{
    protected const REMINDERS = '/api/v1/reminders';

    protected const SETTINGS = '/api/v1/reminder-settings';

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Queue::fake();
        config(['reminders.limits.writes_per_minute' => 1000]);
        $this->travelTo('2027-01-01 07:00:00');
        $this->patient->forceFill(['email' => 'ann@example.com'])->save();
    }

    /** A session ends when nobody uses it, so the person signs in again on the new day. */
    public function travelTo($date, $callback = null)
    {
        $result = parent::travelTo($date, $callback);

        if (isset($this->user)) {
            $this->browser = new Browser($this);
            $this->browser->login($this->user->email)->assertOk();
        }

        return $result;
    }

    /** @param array<int, string> $times Days before => time. */
    protected function setUpReminders(array $times = [10 => '09:00', 5 => '09:00'], array $changes = []): TestResponse
    {
        return $this->browser->put(self::SETTINGS, $this->settingsForm($times, $changes));
    }

    /** @return array<string, mixed> */
    protected function settingsForm(array $times = [10 => '09:00', 5 => '09:00'], array $changes = []): array
    {
        return [
            'count_from' => 'medicine_start', 'staff_call_days' => 2, 'times' => $this->times($times),
            'show_website' => true, 'show_bewell' => true, 'show_gp' => true, 'show_staff' => true, ...$changes,
        ];
    }

    /** @return list<array{days_before: int, send_time: string}> */
    protected function times(array $times): array
    {
        return array_map(fn (int $days, ?string $time) => ['days_before' => $days, 'send_time' => $time], array_keys($times), $times);
    }

    /** A Repeat order with a supply from 1 January 2027. */
    protected function supply(int $days = 30, array $changes = [], string $start = '2027-01-01'): Order
    {
        $id = $this->browser->post(self::URL, $this->repeatForm([
            'items' => [$this->item($this->amlodipine, 30, ['days_of_supply' => $days, 'start_date' => $start])], ...$changes,
        ]))->assertCreated()->json('data.order.id');

        return Order::query()->findOrFail($id);
    }

    protected function reminder(int $days = 30): Reminder
    {
        $this->setUpReminders()->assertOk();

        return Reminder::query()->where('order_id', $this->supply($days)->id)->sole();
    }

    /** A reminder whose first message went on 21 January. */
    protected function sentReminder(): Reminder
    {
        $reminder = $this->reminder();
        $this->travelTo('2027-01-21 09:00:00');
        $this->runAndSend();

        return $reminder->refresh();
    }

    /** The scheduled command, and then the jobs that it queued. */
    protected function runAndSend(): void
    {
        $before = Queue::pushed(SendReminderEmail::class)->count();
        $this->artisan('medspoint:send-reminders')->assertSuccessful();

        foreach (Queue::pushed(SendReminderEmail::class)->slice($before) as $job) {
            $this->assertNull(app(ReminderSendService::class)->deliver($job->messageId, 1));
        }
    }

    /** @return list<string> "2027-01-21 09:00 planned" */
    protected function plan(Reminder $reminder): array
    {
        return $reminder->times()->get()->map(fn ($time) => "{$time->send_date} {$time->send_time} {$time->status->value}")->all();
    }

    /** @param array<string, mixed> $input */
    protected function actOn(Reminder $reminder, string $action, array $input = [], ?Browser $browser = null): TestResponse
    {
        return ($browser ?? $this->browser)->post(self::REMINDERS."/{$reminder->id}/{$action}", ['version' => $reminder->refresh()->version, ...$input]);
    }

    protected function reply(Reminder $reminder, string $answer = 'needs_medicine'): TestResponse
    {
        return $this->actOn($reminder, 'reply', ['answer' => $answer, 'reply_channel' => 'phone']);
    }

    /** @return list<string> Reminder IDs. */
    protected function inTab(?string $tab, array $filters = [], ?Browser $browser = null): array
    {
        return ($browser ?? $this->browser)->post(self::REMINDERS.'/search', ['tab' => $tab, ...$filters])->assertOk()->json('data.reminders.*.id');
    }

    protected function emailsSent(): int
    {
        return Mail::sent(ReminderEmail::class)->count();
    }
}
