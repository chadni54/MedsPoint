<?php

namespace Tests\Feature\Reminders;

use App\Domains\GpRequests\Models\GpRequest;
use App\Domains\Patients\Models\GpSurgery;
use App\Domains\Reminders\Enums\CloseReason;
use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Models\Reminder;
use Tests\Support\Browser;

/** REM-27 to REM-46, GP-09, GP-20. */
class ListAndReplyTest extends RemindersTestCase
{
    public function test_tabs_and_counts(): void
    {
        $reminder = $this->reminder();
        $this->assertSame([$reminder->id], $this->inTab('upcoming'));
        $this->browser->post(self::REMINDERS.'/search', ['tab' => 'today'])->assertJsonPath('data.reminders', [])
            ->assertJsonPath('data.next_date', '2027-01-21')
            ->assertJsonPath('data.counts', ['today' => 0, 'upcoming' => 1, 'no_reply' => 0, 'confirmed' => 0]);

        $this->travelTo('2027-01-21 09:00:00');
        $this->assertSame([[], [$reminder->id]], [$this->inTab('upcoming'), $this->inTab('today')]);
        $this->runAndSend();

        // REM-29: also the next day.
        $this->travelTo('2027-01-22 09:00:00');
        $this->browser->post(self::REMINDERS.'/search', ['tab' => 'today'])
            ->assertJsonPath('data.reminders.0.status', 'sent')
            ->assertJsonPath('data.reminders.0.days_left', 8)
            ->assertJsonPath('data.reminders.0.medicine_start_date', '2027-01-01');

        $this->reply($reminder)->assertOk();
        $this->assertSame([[$reminder->id], []], [$this->inTab('confirmed'), $this->inTab('today')]);
        // Without a GP request it stays, however old it is.
        $this->travelTo('2027-05-01 09:00:00');
        $this->assertSame([$reminder->id], $this->inTab('confirmed'));
        $reminder->refresh()->forceFill(['ordered_order_id' => $reminder->order_id])->save();
        $this->assertSame([], $this->inTab('confirmed'));
        $this->assertSame([$reminder->id], $this->inTab(null, ['patient_id' => $this->patient->id]));
    }

    public function test_search_and_gp_filter(): void
    {
        $reminder = $this->reminder();

        foreach (['ann ex', 'AMLODIPINE 5', '999 000 0018', $this->patient->patient_code] as $text) {
            $this->assertSame([$reminder->id], $this->inTab('upcoming', ['search' => $text]), $text);
        }

        foreach (['%', 'ramipril', "' or 1=1 --"] as $text) {
            $this->assertSame([], $this->inTab('upcoming', ['search' => $text]), $text);
        }

        $this->assertSame([$reminder->id], $this->inTab('upcoming', ['gp_surgery_id' => $this->surgery->id]));
        $this->assertSame([], $this->inTab('upcoming', ['gp_surgery_id' => GpSurgery::factory()->create()->id]));
        $this->browser->post(self::REMINDERS.'/search', ['tab' => 'x', 'search' => ['x'], 'page' => 0])->assertUnprocessable();
    }

    public function test_details(): void
    {
        $reminder = $this->sentReminder();
        $this->browser->get(self::REMINDERS."/{$reminder->id}")->assertOk()
            ->assertJsonPath('data.reminder.medicines.0.quantity_label', '30 tablets')
            ->assertJsonPath('data.reminder.messages.0.sent_to', 'ann@example.com')
            ->assertJsonPath('data.reminder.times.0', ['days_before' => 10, 'send_date' => '2027-01-21', 'send_time' => '09:00', 'status' => 'sent'])
            ->assertDontSee('9990000018');
        $this->browser->get(self::REMINDERS.'/019b7400-0000-7000-8000-000000000020')->assertNotFound();
    }

    public function test_needs_the_medicine_leads_to_one_gp_request(): void
    {
        $reminder = $this->sentReminder();
        $form = [
            'patient_id' => $this->patient->id, 'gp_surgery_id' => $this->surgery->id, 'reminder_id' => $reminder->id,
            'items' => [['medicine_id' => $this->amlodipine->id, 'quantity' => 30]],
        ];
        $this->browser->post('/api/v1/gp-requests', $form)->assertConflict()->assertJsonPath('code', 'REMINDER_NOT_CONFIRMED');

        $this->reply($reminder)->assertOk()->assertJsonPath('message', 'Reply saved for Ann Example')->assertJsonPath('data.reminder.status', 'confirmed');
        $this->assertContains('2027-01-26 09:00 stopped', $this->plan($reminder));

        $other = $this->newPatient();
        $this->browser->post('/api/v1/gp-requests', [...$form, 'patient_id' => $other->id])->assertConflict()->assertJsonPath('code', 'REMINDER_NOT_CONFIRMED');
        $this->browser->post('/api/v1/gp-requests', $form)->assertCreated();
        $request = GpRequest::query()->sole();
        $this->assertSame([$reminder->id, 'reminder', '2027-01-30', '2027-01-21'], [$request->reminder_id, $request->source->value, $request->due_date, $request->send_from]);
        $this->browser->post('/api/v1/gp-requests', [...$form, 'allow_repeats' => true])->assertConflict()->assertJsonPath('code', 'REMINDER_HAS_GP_REQUEST');
        $this->browser->post(self::REMINDERS.'/search', ['tab' => 'confirmed'])->assertJsonPath('data.reminders.0.gp_request.request_code', $request->request_code);
    }

    public function test_the_other_answers_close_it(): void
    {
        foreach (['not_needed', 'medicine_changed'] as $answer) {
            $reminder = $this->sentReminder();
            $this->reply($reminder, $answer)->assertOk();
            $this->assertSame([ReminderStatus::Closed, CloseReason::from($answer), $this->user->id], [$reminder->refresh()->status, $reminder->close_reason, $reminder->reply_recorded_by]);
            $this->assertSame(0, GpRequest::query()->count());
            $this->reply($reminder)->assertConflict()->assertJsonPath('code', 'WRONG_STATUS');
            $this->travelTo('2027-01-01 07:00:00');
            $this->patient = $this->newPatient(['email' => 'next@example.com']);
        }
    }

    public function test_a_reply_needs_a_message_and_the_newest_version(): void
    {
        $reminder = $this->reminder();
        $this->reply($reminder)->assertConflict()->assertJsonPath('code', 'WRONG_STATUS');
        $this->travelTo('2027-01-21 09:00:00');
        $this->runAndSend();

        foreach (['reply' => ['answer' => 'not_needed', 'reply_channel' => 'email'], 'close' => [], 'send-again' => []] as $action => $input) {
            $this->browser->post(self::REMINDERS."/{$reminder->id}/{$action}", ['version' => 1, ...$input])->assertConflict()->assertJsonPath('code', 'VERSION_CONFLICT');
            $this->browser->post(self::REMINDERS."/{$reminder->id}/{$action}", $input)->assertJsonValidationErrorFor('version');
        }

        $this->actOn($reminder, 'reply', ['answer' => 'yes', 'reply_channel' => 'sms', 'note' => 'NHS 999 000 0018'])
            ->assertJsonValidationErrors(['answer', 'reply_channel', 'note']);
        $this->assertSame(ReminderStatus::Sent, $reminder->refresh()->status);
    }

    /** GP-20: a 10-day supply can be ordered again on day 6, not on day 1. */
    public function test_the_gp_request_opens_with_the_first_reminder(): void
    {
        $this->supply(10, ['set_reminder' => false]);
        $this->browser->post('/api/v1/gp-requests', [
            'patient_id' => $this->patient->id, 'gp_surgery_id' => $this->surgery->id,
            'items' => [['medicine_id' => $this->amlodipine->id, 'quantity' => 30]],
        ])->assertCreated();
        $this->assertSame('2027-01-06', GpRequest::query()->sole()->send_from);
    }

    public function test_who_may_do_what(): void
    {
        $reminder = $this->sentReminder();
        $id = self::REMINDERS."/{$reminder->id}";
        $routes = [
            ['post', self::REMINDERS.'/search'], ['get', $id], ['get', self::REMINDERS."/form/{$this->patient->id}"], ['post', self::REMINDERS.'/preview'],
            ['post', self::REMINDERS], ['patch', $id], ['post', "{$id}/close"], ['post', "{$id}/send-again"], ['post', "{$id}/reply"],
            ['get', self::SETTINGS], ['put', self::SETTINGS],
        ];
        $guest = new Browser($this);
        $guest->get('/sanctum/csrf-cookie');

        foreach ($routes as [$method, $url]) {
            $guest->{$method}($url)->assertUnauthorized();
        }

        [$dispatcherUser, $dispatcher] = $this->signIn('dispatcher');
        $dispatcher->get(self::SETTINGS)->assertForbidden();
        $dispatcher->put(self::SETTINGS, $this->settingsForm())->assertForbidden();
        $this->assertSame([], $this->inTab('today', ['search' => '9990000018'], $dispatcher));
        $this->assertSame([$reminder->id], $this->inTab('today', ['search' => 'ann'], $dispatcher));

        // What a rider has: no permissions at all.
        \DB::table('user_type_permissions')->where('user_type', 'dispatcher')->delete();
        foreach ($routes as [$method, $url]) {
            $dispatcher->{$method}($url)->assertForbidden();
        }
        $this->assertSame(1, Reminder::query()->count());
    }

    public function test_writes_are_limited(): void
    {
        $reminder = $this->sentReminder();
        config(['reminders.limits.writes_per_minute' => 1]);
        [, $browser] = $this->signIn('pharmacy_staff');
        $this->actOn($reminder, 'reply', [], $browser)->assertUnprocessable();
        $this->actOn($reminder, 'reply', [], $browser)->assertTooManyRequests();
    }
}
