<?php

namespace Tests\Feature\Settings;

use App\Domains\Reminders\Enums\FailureReason;
use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Jobs\SendReminderEmail;
use App\Domains\Reminders\Services\ReminderSendService;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Reminders\RemindersTestCase;
use Tests\Support\Browser;
use Tests\Support\ReadsActivityLog;

class PatientMessageTest extends RemindersTestCase
{
    use ReadsActivityLog;

    private const MESSAGES = '/api/v1/settings/patient-messages';

    private Browser $admin;

    protected function setUp(): void
    {
        parent::setUp();
        [, $this->admin] = $this->signIn('administrator');
    }

    private function switchEmail(bool $isOn, int $version = 1, array $more = []): TestResponse
    {
        return $this->admin->put(self::MESSAGES, ['version' => $version, 'messages' => ['reminder_to_order' => ['email' => $isOn]], ...$more]);
    }

    private function off(): void
    {
        DB::table('patient_message_settings')->update(['by_email' => false]);
    }

    public function test_the_page_shows_what_medspoint_sends_and_no_account(): void
    {
        config(['mail.mailers.smtp.password' => 'top-secret', 'mail.mailers.smtp.host' => 'mail.private.example']);

        $response = $this->admin->get(self::MESSAGES)->assertOk()
            ->assertJsonPath('data.version', 1)
            ->assertJsonPath('data.is_email_set_up', true)
            ->assertJsonPath('data.messages.0.code', 'reminder_to_order')
            ->assertJsonPath('data.messages.0.email', true)
            ->assertJsonPath('data.updated_by', null);

        $this->assertStringNotContainsString('top-secret', $response->getContent());
        $this->assertStringNotContainsString('mail.private', $response->getContent());
    }

    public function test_switching_off_needs_a_confirmation(): void
    {
        $this->switchEmail(false)->assertConflict()->assertJsonPath('code', 'CONFIRM_NOTHING_SENT');

        $entry = $this->assertLogs('settings.messages_changed', null, fn () => $this->switchEmail(false, more: ['confirm_nothing_sent' => true])
            ->assertOk()->assertJsonPath('data.version', 2)->assertJsonPath('data.messages.0.email', false));
        $this->assertSame(['Reminder to order by email' => 'Yes > No'], $this->changesOf($entry));

        $this->switchEmail(true, 1)->assertConflict()->assertJsonPath('code', 'VERSION_CONFLICT');
        $this->switchEmail(true, 2)->assertOk()->assertJsonPath('data.version', 3);
        $this->assertCount(0, $this->logOf(fn () => $this->switchEmail(true, 3)->assertOk()->assertJsonPath('data.version', 3)));
    }

    public function test_an_unknown_message_or_channel_is_refused(): void
    {
        foreach ([
            ['messages' => ['reminder_to_order' => ['email' => true, 'sms' => true]]],
            ['messages' => ['reminder_to_order' => ['email' => true], 'delivered' => ['email' => true]]],
            ['messages' => ['reminder_to_order' => ['email' => 'maybe']]],
            ['messages' => []],
            ['messages' => 'x'],
            ['version' => null],
        ] as $wrong) {
            $this->switchEmail(true, more: $wrong)->assertUnprocessable();
        }
    }

    public function test_switched_off_reminders_go_to_staff(): void
    {
        $reminder = $this->reminder();
        $this->browser->post(self::REMINDERS.'/search')->assertJsonPath('data.is_email_switched_on', true);
        $this->off();
        $this->travelTo('2027-01-21 09:00:00');

        $this->assertLogs('reminders.not_sent', $this->patient->patient_code, fn () => $this->runAndSend());

        $this->assertSame([ReminderStatus::Failed, FailureReason::SwitchedOff], [$reminder->refresh()->status, $reminder->failure_reason]);
        $this->assertSame(0, $this->emailsSent());
        $this->assertSame([$reminder->id], $this->inTab('no_reply'));
        $this->browser->post(self::REMINDERS.'/search')->assertJsonPath('data.is_email_switched_on', false);
        $this->actOn($reminder, 'send-again')->assertConflict()->assertJsonPath('code', 'REMINDER_EMAILS_OFF');
    }

    public function test_switched_off_reminders_do_not_wait_for_a_mail_account(): void
    {
        $reminder = $this->reminder();
        $this->off();
        config(['reminders.email.mailer' => 'log']);
        $this->travelTo('2027-01-21 09:00:00');
        $this->artisan('medspoint:send-reminders')->assertSuccessful();

        $this->assertSame(FailureReason::SwitchedOff, $reminder->refresh()->failure_reason);
    }

    /** SET-22: the setting counts when the message is sent, not when it is planned. */
    public function test_a_message_in_the_queue_is_stopped_too(): void
    {
        $this->reminder();
        $this->travelTo('2027-01-21 09:00:00');
        $this->artisan('medspoint:send-reminders');
        $this->off();

        $job = Queue::pushed(SendReminderEmail::class)->sole();
        $this->assertNull(app(ReminderSendService::class)->deliver($job->messageId, 1));
        $this->assertSame(0, $this->emailsSent());
    }

    public function test_only_people_with_the_permission(): void
    {
        $guest = new Browser($this);
        $guest->get('/sanctum/csrf-cookie');
        $token = User::factory()->rider()->create()->createToken('app')->plainTextToken;

        foreach (['get', 'put'] as $method) {
            $this->browser->{$method}(self::MESSAGES)->assertForbidden();
            $guest->{$method}(self::MESSAGES)->assertUnauthorized();
            app('auth')->forgetGuards();
            $this->assertContains($this->json($method, self::MESSAGES, [], ['Authorization' => "Bearer {$token}"])->status(), [401, 403]);
        }
    }
}
