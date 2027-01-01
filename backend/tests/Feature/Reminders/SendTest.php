<?php

namespace Tests\Feature\Reminders;

use App\Domains\Patients\Models\Patient;
use App\Domains\Reminders\Enums\CloseReason;
use App\Domains\Reminders\Enums\FailureReason;
use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Jobs\SendReminderEmail;
use App\Domains\Reminders\Mail\ReminderEmail;
use App\Domains\Reminders\Models\Reminder;
use App\Domains\Reminders\Models\ReminderMessage;
use App\Domains\Reminders\Services\ReminderMailer;
use App\Domains\Reminders\Services\ReminderSendService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Mockery;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Exception\UnexpectedResponseException;
use Throwable;

/** REM-17 to REM-26, REM-44, REM-45, REM-50. */
class SendTest extends RemindersTestCase
{
    public function test_each_message_goes_once_at_its_time(): void
    {
        $reminder = $this->reminder();
        $this->travelTo('2027-01-21 08:59:00');
        $this->runAndSend();
        $this->assertSame(0, $this->emailsSent());

        $this->travelTo('2027-01-21 09:00:00');
        $this->artisan('medspoint:send-reminders');
        $this->artisan('medspoint:send-reminders');
        Queue::assertPushed(SendReminderEmail::class, 1);

        $message = ReminderMessage::query()->sole();
        $send = app(ReminderSendService::class);
        $this->assertNull($send->deliver($message->id, 1));
        $this->assertNull($send->deliver($message->id, 1));
        $this->assertSame(1, $this->emailsSent());

        $this->assertSame(ReminderStatus::Sent, $reminder->refresh()->status);
        $this->assertSame(['ann@example.com', 'sent'], [$message->refresh()->sent_to, $message->result->value]);
        $this->assertSame(<<<'TEXT'
            Hello Ann,

            Your medicine from Medspoint Pharmacy is due to run out on 30/01/2027. You can order your next prescription now:

            1. On our website, medspoint.co.uk
            2. In the BeWell app
            3. At your GP surgery or clinic
            4. By calling or visiting the pharmacy team

            Medspoint Pharmacy
            TEXT, $message->message_text);
        Mail::assertSent(ReminderEmail::class, fn (ReminderEmail $mail) => $mail->hasTo('ann@example.com')
            && $mail->envelope()->subject === 'Your medicine from Medspoint Pharmacy'
            && trim($mail->render()) === $message->message_text);

        $this->travelTo('2027-01-26 09:05:00');
        $this->runAndSend();
        $this->assertSame(2, $this->emailsSent());
        $this->assertStringContainsString('We wrote to you on 21/01/2027. Your medicine', ReminderMessage::query()->latest('id')->value('message_text'));
    }

    public function test_send_times_are_uk_time_in_summer(): void
    {
        $this->setUpReminders([10 => '09:00'])->assertOk();
        $this->supply(30, start: '2027-03-09');
        $this->assertSame(['2027-03-29 09:00 planned'], $this->plan(Reminder::query()->sole()));

        $this->travelTo('2027-03-29 07:59:00');
        $this->runAndSend();
        $this->assertSame(0, $this->emailsSent());
        $this->travelTo('2027-03-29 08:00:00');
        $this->runAndSend();
        $this->assertSame(1, $this->emailsSent());
    }

    public function test_a_late_message_waits_for_the_morning_and_only_one_goes(): void
    {
        $reminder = $this->reminder();
        $this->travelTo('2027-01-26 23:00:00');
        $this->runAndSend();
        $this->assertSame(0, $this->emailsSent());

        $this->travelTo('2027-01-27 08:00:00');
        $this->runAndSend();
        $this->assertSame(1, $this->emailsSent());
        $this->assertSame(['2027-01-21 09:00 stopped', '2027-01-26 09:00 sent'], $this->plan($reminder));
        $this->assertStringNotContainsString('We wrote', ReminderMessage::query()->sole()->message_text);
    }

    public function test_nothing_is_sent_after_the_medicine_has_ended(): void
    {
        $reminder = $this->reminder();
        $this->travelTo('2027-02-02 09:00:00');
        $this->runAndSend();

        $this->assertSame(0, $this->emailsSent());
        $this->assertSame(FailureReason::MedicineEnded, $reminder->refresh()->failure_reason);
        $this->assertSame([$reminder->id], $this->inTab('no_reply'));
    }

    public function test_an_order_from_a_gp_request_does_not_stop_its_own_reminder(): void
    {
        $this->setUpReminders()->assertOk();
        $this->gpRequest([$this->amlodipine]);
        $request = $this->gpRequest([$this->amlodipine]);
        $this->travel(1)->minutes();
        $this->browser->post(self::URL, $this->medspointForm($request, [
            'items' => [$this->item($this->amlodipine, 30, ['start_date' => '2027-01-01'])],
        ]))->assertCreated();

        $this->travelTo('2027-01-21 09:00:00');
        $this->runAndSend();
        $this->assertSame(1, $this->emailsSent());
    }

    public function test_an_open_gp_request_before_the_first_message_closes_the_reminder(): void
    {
        $reminder = $this->reminder();
        $this->saveGpRequest()->assertCreated();

        $reminder->refresh();
        $this->assertSame(CloseReason::AlreadyOrdered, $reminder->close_reason);
        $this->assertNotNull($reminder->ordered_gp_request_id);
        $this->travelTo('2027-01-21 09:00:00');
        $this->runAndSend();
        $this->assertSame(0, $this->emailsSent());
    }

    public function test_an_order_after_the_first_message_confirms_and_stops_the_second(): void
    {
        $reminder = $this->sentReminder();
        $next = $this->supply(30, start: '2027-01-31');

        $reminder->refresh();
        $this->assertSame(ReminderStatus::Confirmed, $reminder->status);
        $this->assertSame($next->id, $reminder->ordered_order_id);
        $this->assertSame(['2027-01-21 09:00 sent', '2027-01-26 09:00 stopped'], $this->plan($reminder));
        $this->assertSame(1, $next->reminders()->count());
    }

    public function test_a_partly_ordered_supply_is_still_reminded(): void
    {
        $this->setUpReminders()->assertOk();
        $this->supply(30, ['items' => [
            $this->item($this->amlodipine, 30, ['start_date' => '2027-01-01']),
            $this->item($this->ramipril, 30, ['start_date' => '2027-01-03']),
        ]]);
        $this->saveGpRequest()->assertCreated();

        $this->travelTo('2027-01-21 09:00:00');
        $this->runAndSend();
        $this->assertStringContainsString('run out on 01/02/2027', ReminderMessage::query()->sole()->message_text);
    }

    public function test_without_an_address_staff_call(): void
    {
        $this->patient->forceFill(['email' => null])->save();
        $reminder = $this->sentReminder();

        $this->assertSame([ReminderStatus::Failed, FailureReason::NoEmail], [$reminder->status, $reminder->failure_reason]);
        $this->assertSame(0, ReminderMessage::query()->count());
        $this->assertSame([$reminder->id], $this->inTab('no_reply'));
        $this->actOn($reminder, 'send-again')->assertConflict()->assertJsonPath('code', 'PATIENT_NO_EMAIL');

        // The later message still goes on its date when staff add an address.
        $this->patient->forceFill(['email' => 'new@example.com'])->save();
        $this->travelTo('2027-01-26 09:00:00');
        $this->runAndSend();
        $this->assertSame([ReminderStatus::Sent, null], [$reminder->refresh()->status, $reminder->failure_reason]);
        $this->assertStringNotContainsString('We wrote', ReminderMessage::query()->sole()->message_text);
    }

    public function test_a_patient_who_wants_no_reminders_gets_none(): void
    {
        $this->patient->forceFill(['reminders_allowed' => false])->save();
        $reminder = $this->sentReminder();

        $this->assertSame(FailureReason::NoReminders, $reminder->failure_reason);
        $this->assertSame(0, $this->emailsSent());
        $this->actOn($reminder, 'send-again')->assertConflict()->assertJsonPath('code', 'PATIENT_NO_REMINDERS');
    }

    public function test_three_tries_then_failed_and_send_again_after_a_correction(): void
    {
        $reminder = $this->reminder();
        $this->travelTo('2027-01-21 09:00:00');
        $this->artisan('medspoint:send-reminders');
        $this->mailFails(new UnexpectedResponseException('550 ann@example.com unknown', 550));
        $message = ReminderMessage::query()->sole();

        $send = app(ReminderSendService::class);
        $this->assertSame([300, 600, null], [$send->deliver($message->id, 1), $send->deliver($message->id, 2), $send->deliver($message->id, 3)]);
        $this->assertSame([ReminderStatus::Failed, FailureReason::AddressRefused], [$reminder->refresh()->status, $reminder->failure_reason]);
        $this->assertSame([$reminder->id], $this->inTab('today'));
        $this->assertSame([], $this->inTab('no_reply'));

        $this->forgetMailer();
        $this->patient->forceFill(['email' => 'right@example.com'])->save();
        $this->actOn($reminder, 'send-again')->assertStatus(202);
        $this->actOn($reminder, 'send-again')->assertConflict()->assertJsonPath('code', 'EMAIL_BEING_SENT');
        $again = ReminderMessage::query()->latest('id')->first();
        app(ReminderSendService::class)->deliver($again->id, 1);

        $this->assertSame(ReminderStatus::Sent, $reminder->refresh()->status);
        $this->assertSame(['right@example.com', $this->user->id], [$again->refresh()->sent_to, $again->sent_by]);
        $this->assertStringNotContainsString('We wrote', $again->message_text);
    }

    public function test_a_reply_while_the_message_waits_stops_it(): void
    {
        $reminder = $this->sentReminder();
        $this->travelTo('2027-01-26 09:00:00');
        $this->artisan('medspoint:send-reminders');
        $message = ReminderMessage::query()->latest('id')->first();
        $this->reply($reminder)->assertOk();

        $this->assertNull(app(ReminderSendService::class)->deliver($message->id, 1));
        $this->assertSame('stopped', $message->refresh()->result->value);
        $this->assertSame(ReminderStatus::Confirmed, $reminder->refresh()->status);
        $this->assertSame(1, $this->emailsSent());
    }

    public function test_an_address_removed_while_the_message_waits(): void
    {
        $reminder = $this->reminder();
        $this->travelTo('2027-01-21 09:00:00');
        $this->artisan('medspoint:send-reminders');
        $this->patient->forceFill(['email' => null])->save();
        app(ReminderSendService::class)->deliver(ReminderMessage::query()->sole()->id, 1);

        $this->assertSame(FailureReason::NoEmail, $reminder->refresh()->failure_reason);
        $this->assertSame(0, $this->emailsSent());
    }

    public function test_no_reply_after_the_last_message_and_the_staff_call_days(): void
    {
        $reminder = $this->sentReminder();
        $this->travelTo('2027-01-25 09:00:00');
        $this->runAndSend();
        $this->assertSame(ReminderStatus::Sent, $reminder->refresh()->status);

        foreach (['2027-01-26 09:00:00' => 'sent', '2027-01-27 23:00:00' => 'sent', '2027-01-28 00:05:00' => 'no_reply'] as $now => $status) {
            $this->travelTo($now);
            $this->runAndSend();
            $this->assertSame($status, $reminder->refresh()->status->value);
        }

        $this->assertSame([$reminder->id], $this->inTab('no_reply'));
    }

    public function test_a_message_that_no_worker_sends_is_given_up(): void
    {
        $reminder = $this->reminder();
        $this->travelTo('2027-01-21 09:00:00');
        $this->artisan('medspoint:send-reminders');
        $this->travel(31)->minutes();
        $this->artisan('medspoint:send-reminders');

        $this->assertSame(FailureReason::TimedOut, $reminder->refresh()->failure_reason);
        app(ReminderSendService::class)->deliver(ReminderMessage::query()->sole()->id, 1);
        $this->assertSame(0, $this->emailsSent());
    }

    public function test_without_a_safe_mail_account_messages_wait(): void
    {
        $reminder = $this->reminder();
        $this->travelTo('2027-01-21 09:00:00');

        foreach ([
            ['reminders.email.mailer' => 'log'],
            ['reminders.email.mailer' => 'reminders', 'mail.mailers.reminders.host' => null],
            ['reminders.email.mailer' => 'smtp', 'mail.mailers.smtp.host' => 'mail.example.com', 'reminders.email.from_address' => 'a@example.com'],
        ] as $settings) {
            config($settings);
            $this->assertFalse(app(ReminderMailer::class)->isSetUp());
        }

        $this->runAndSend();
        $this->assertSame(ReminderStatus::Scheduled, $reminder->refresh()->status);
        $this->browser->post(self::REMINDERS.'/search', ['tab' => 'today'])->assertJsonPath('data.is_email_set_up', false);

        config(['reminders.email.mailer' => 'reminders', 'mail.mailers.reminders.host' => 'mail.example.com', 'reminders.email.from_address' => 'a@example.com']);
        $this->assertTrue(app(ReminderMailer::class)->isSetUp());
    }

    public function test_no_personal_details_in_the_log_or_the_job(): void
    {
        $this->reminder();
        $this->travelTo('2027-01-21 09:00:00');
        $this->artisan('medspoint:send-reminders');
        $this->mailFails(new TransportException('ann@example.com Hello Ann Amlodipine'));
        $log = Log::spy();
        $job = Queue::pushed(SendReminderEmail::class)->sole();
        app(ReminderSendService::class)->deliver($job->messageId, 1);

        $log->shouldHaveReceived('warning')->once()->with(
            'Reminder email was not accepted',
            Mockery::on(fn (array $context) => array_keys($context) === ['message_id', 'try', 'exception', 'code']),
        );
        $this->assertDoesNotMatchRegularExpression('/ann|amlodipine/i', serialize($job));
        $details = json_encode(Reminder::query()->sole()->getConnection()->table('reminder_events')->pluck('details'));
        $this->assertStringNotContainsString('ann@', $details);
    }

    public function test_a_linked_record_is_written_to_as_the_main_one(): void
    {
        $reminder = $this->reminder();
        $main = $this->newPatient(['full_name' => 'Mrs Main Example', 'email' => 'main@example.com']);
        Patient::query()->whereKey($this->patient->id)->update(['linked_to_patient_id' => $main->id]);

        $this->travelTo('2027-01-21 09:00:00');
        $this->runAndSend();
        $this->assertSame('main@example.com', ReminderMessage::query()->sole()->sent_to);
        $this->assertStringStartsWith('Hello Main,', ReminderMessage::query()->sole()->message_text);
        $this->assertSame([$reminder->id], $this->inTab(null, ['patient_id' => $main->id]));
        $this->browser->post('/api/v1/patients/search')->assertJsonPath('data.patients.0.next_reminder_on', '2027-01-26');
    }

    private function mailFails(Throwable $error): void
    {
        $mailer = Mockery::mock(ReminderMailer::class);
        $mailer->shouldReceive('isSetUp')->andReturn(true);
        $mailer->shouldReceive('send')->andThrow($error);
        $this->app->instance(ReminderMailer::class, $mailer);
    }

    private function forgetMailer(): void
    {
        $this->app->forgetInstance(ReminderMailer::class);
    }

    private function saveGpRequest(): TestResponse
    {
        return $this->browser->post('/api/v1/gp-requests', [
            'patient_id' => $this->patient->id, 'gp_surgery_id' => $this->surgery->id,
            'items' => [['medicine_id' => $this->amlodipine->id, 'quantity' => 30]],
        ]);
    }
}
