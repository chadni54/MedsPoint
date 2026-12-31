<?php

namespace Tests\Feature\GpRequests;

use App\Domains\GpRequests\Jobs\SendGpRequestEmail;
use App\Domains\GpRequests\Mail\GpRequestEmail;
use App\Domains\GpRequests\Models\GpRequestSend;
use App\Domains\GpRequests\Services\GpMailer;
use App\Domains\GpRequests\Services\GpRequestSendService;
use App\Domains\Medicines\Models\Medicine;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Mailer\Exception\UnexpectedResponseException;
use Throwable;

class SendTest extends GpRequestsTestCase
{
    /** GP-22, GP-28, GP-32 */
    public function test_sends_the_email_and_keeps_its_exact_text(): void
    {
        config(['gp_requests.pharmacy' => ['name' => 'Medspoint & Co', 'phone' => '0161 496 0000']]);
        $folicAcid = Medicine::factory()->create(['name' => 'Folic acid', 'strength' => '5 mg']);
        $request = $this->newRequest(['items' => [$this->item($this->medicine), $this->item($folicAcid)], 'message_to_gp' => 'Runs out <soon>']);

        $this->act($request, 'send')->assertAccepted()->assertJsonPath('data.gp_request.status', 'pending');
        $this->browser->get(self::URL."/{$request->id}")->assertJsonPath('data.gp_request.is_being_sent', true);
        $this->assertNull($this->runJob());

        $expected = <<<'TEXT'
            Dear Dr. Test Example,

            Please review this repeat prescription request.

            Patient: Ann Example
            NHS number: 999 000 0018
            Medicines: Omeprazole 20 mg, 28 capsules. Folic acid 5 mg, 28 tablets
            Message: Runs out <soon>

            If you approve, please send the prescription to Medspoint & Co through EPS. If you reject a medicine, please reply with the reason.

            Medspoint & Co
            0161 496 0000
            TEXT;
        Mail::assertSentCount(1);
        Mail::assertSent(GpRequestEmail::class, fn (GpRequestEmail $email) => $email->hasTo('test.surgery@nhs.net')
            && $email->hasSubject('Repeat prescription request GPR-0001')
            && trim(view('emails.gp-request', ['text' => $email->text])->render()) === $expected);

        $this->browser->get(self::URL."/{$request->id}")
            ->assertJsonPath('data.gp_request.status', 'sent')
            ->assertJsonPath('data.gp_request.is_being_sent', false)
            ->assertJsonPath('data.gp_request.sent_on', '2026-12-22')
            ->assertJsonPath('data.gp_request.last_send.sent_by', $this->user->full_name)
            ->assertJsonMissingPath('data.gp_request.last_send.message_text');
        $this->patient->forceFill(['full_name' => 'Renamed'])->save();
        $this->browser->get(self::URL."/{$request->id}/sends")
            ->assertJsonPath('data.sends.0.message_text', $expected)
            ->assertJsonPath('data.sends.0.to_email', 'test.surgery@nhs.net')
            ->assertJsonPath('data.sends.0.result', 'sent');
    }

    /** GP-29 */
    public function test_pressing_send_twice_sends_one_email(): void
    {
        $request = $this->newRequest();
        $url = self::URL."/{$request->id}/send";

        $this->browser->post($url, ['version' => 1])->assertAccepted();
        $this->browser->post($url, ['version' => 1])->assertConflict()->assertJsonPath('code', 'VERSION_CONFLICT');
        $this->act($request, 'send')->assertConflict()->assertJsonPath('code', 'EMAIL_BEING_SENT');
        $this->act($request, 'mark-sent', ['sent_on' => '2026-12-22'])->assertConflict()->assertJsonPath('code', 'EMAIL_BEING_SENT');
        $this->browser->patch(self::URL."/{$request->id}", ['version' => 2, 'source' => 'reminder'])->assertConflict();
        Queue::assertPushed(SendGpRequestEmail::class, 1);

        // The queue may run a job twice.
        $this->runJob();
        $this->runJob();
        Mail::assertSentCount(1);
        $this->act($request, 'send')->assertConflict()->assertJsonPath('code', 'WRONG_STATUS');
    }

    public function test_the_job_holds_no_patient_details(): void
    {
        $this->act($this->newRequest(), 'send')->assertAccepted();
        $payload = serialize(Queue::pushed(SendGpRequestEmail::class)->sole());

        foreach (['Ann', '999000', '999 000', 'Omeprazole', 'nhs.net'] as $detail) {
            $this->assertStringNotContainsString($detail, $payload);
        }
    }

    /** GP-25 to GP-27 */
    public function test_a_refused_email_is_tried_three_times_and_can_be_corrected(): void
    {
        $lines = [];
        Event::listen(function (MessageLogged $event) use (&$lines): void {
            $lines[] = $event->message.json_encode($event->context);
        });
        $request = $this->newRequest();
        $this->act($request, 'send')->assertAccepted();
        $this->mailServerSays(new UnexpectedResponseException('550 <test.surgery@nhs.net> unknown, Ann Example 9990000018', 550));

        $this->assertSame(300, $this->runJob(1));
        $this->assertSame('pending', $request->refresh()->status->value);
        $this->assertSame(600, $this->runJob(2));
        $this->assertNull($this->runJob(3));

        $this->browser->get(self::URL."/{$request->id}")
            ->assertJsonPath('data.gp_request.status', 'email_failed')
            ->assertJsonPath('data.gp_request.last_send.failure_reason', 'address_refused');
        $this->assertCount(3, $lines);
        $this->assertDoesNotMatchRegularExpression('/nhs\.net|Ann|999/', implode($lines));

        // Only the address and the method can be changed now.
        $url = self::URL."/{$request->id}";
        $version = $request->refresh()->version;
        $this->browser->patch($url, ['version' => $version, 'items' => [$this->item($this->medicine, 1)]])
            ->assertConflict()->assertJsonPath('code', 'ALREADY_EMAILED');
        $this->browser->patch($url, ['version' => $version, 'gp_email' => 'New.Address@nhs.net'])->assertOk();
        $this->app->forgetInstance(GpMailer::class);
        $this->act($request, 'send')->assertAccepted();
        $this->runJob();

        Mail::assertSent(GpRequestEmail::class, fn (GpRequestEmail $email) => $email->hasTo('new.address@nhs.net'));
        $this->assertSame('sent', $request->refresh()->status->value);
        $this->assertSame('test.surgery@nhs.net', $this->surgery->refresh()->email);
        $this->assertSame(['failed', 'sent'], GpRequestSend::query()->orderBy('id')->get()->map(fn ($send) => $send->result->value)->all());
    }

    public function test_a_wrong_password_is_not_reported_as_a_wrong_address(): void
    {
        $request = $this->newRequest();
        $this->act($request, 'send');
        $this->mailServerSays(new UnexpectedResponseException('535 Authentication failed', 535));
        $this->runJob(3);

        $this->assertSame('server_unavailable', $request->refresh()->lastSend->failure_reason->value);
    }

    /** Sending again could give the GP the same request twice, so staff decide. */
    public function test_a_worker_that_stopped_while_sending_does_not_send_again(): void
    {
        $request = $this->newRequest();
        $this->act($request, 'send');
        GpRequestSend::query()->update(['attempt_started_at' => now()]);

        // Another worker may still be busy with it.
        $this->assertSame(120, $this->runJob(2));
        $this->travel(3)->minutes();
        $this->assertNull($this->runJob(3));

        Mail::assertNothingSent();
        $this->assertSame('email_failed', $request->refresh()->status->value);
        $this->assertSame('result_unknown', $request->lastSend->failure_reason->value);
    }

    public function test_the_last_try_that_crashes_is_recorded(): void
    {
        $request = $this->newRequest();
        $this->act($request, 'send');
        Queue::pushed(SendGpRequestEmail::class)->sole()->failed();

        $this->assertSame('email_failed', $request->refresh()->status->value);
    }

    public function test_a_send_that_no_worker_picked_up_can_be_replaced(): void
    {
        $request = $this->newRequest();
        $this->act($request, 'send')->assertAccepted();
        $old = Queue::pushed(SendGpRequestEmail::class)->sole();

        $this->travel(20)->minutes();
        $this->act($request, 'send')->assertConflict();
        $this->travel(11)->minutes();
        $this->browser->get(self::URL."/{$request->id}")->assertJsonPath('data.gp_request.is_being_sent', false);
        $this->act($request, 'send')->assertAccepted();

        // The worker starts and finds both jobs.
        $service = app(GpRequestSendService::class);
        $service->deliver($old->sendId, 1);
        $this->runJob();
        Mail::assertSentCount(1);
    }

    #[TestWith([['prescription_type' => 'erd'], 'PATIENT_ERD'])]
    #[TestWith([['status' => 'inactive'], 'PATIENT_INACTIVE'])]
    public function test_a_patient_who_changed_is_refused(array $change, string $code): void
    {
        $request = $this->newRequest();
        $this->patient->forceFill($change)->save();

        $this->act($request, 'send')->assertConflict()->assertJsonPath('code', $code);
        $this->act($request, 'mark-sent', ['sent_on' => '2026-12-22'])->assertConflict()->assertJsonPath('code', $code);
        Queue::assertNothingPushed();
    }

    public function test_an_incomplete_request_is_not_sent(): void
    {
        $request = $this->newRequest(['source' => null]);
        $this->surgery->forceFill(['is_active' => false])->save();
        $request->forceFill(['gp_email' => 'gp@fakenhs.net'])->save();

        $this->act($request, 'send')->assertUnprocessable()->assertJsonValidationErrors(['source', 'gp_surgery_id']);

        $this->surgery->forceFill(['is_active' => true])->save();
        $request->forceFill(['source' => 'website'])->save();
        $this->act($request, 'send')->assertUnprocessable()->assertJsonValidationErrors(['gp_email']);
        Queue::assertNothingPushed();
    }

    public function test_the_address_is_checked_again_when_the_email_is_sent(): void
    {
        $request = $this->newRequest();
        $this->act($request, 'send');
        GpRequestSend::query()->update(['to_email' => 'gp@fakenhs.net']);
        $this->runJob();

        Mail::assertNothingSent();
        $this->assertSame('email_failed', $request->refresh()->status->value);
    }

    /** A live system must not write patient details to a log, or drop them without a word. */
    public function test_a_live_system_accepts_only_the_encrypted_nhs_net_account(): void
    {
        $mailer = app(GpMailer::class);
        $this->assertTrue($mailer->isSetUp());

        config(['gp_requests.email.mailer' => 'log']);
        $this->assertFalse($mailer->isSetUp());

        $this->app->detectEnvironment(fn () => 'production');
        foreach (['log', 'array', 'smtp', 'failover', 'unknown', 'nhsmail'] as $name) {
            config(['gp_requests.email.mailer' => $name, 'gp_requests.email.from_address' => 'pharmacy@nhs.net']);
            $this->assertFalse($mailer->isSetUp(), $name);
        }

        config(['mail.mailers.nhsmail.host' => 'smtp.test']);
        $this->assertTrue($mailer->isSetUp());
        config(['gp_requests.email.from_address' => 'pharmacy@example.com']);
        $this->assertFalse($mailer->isSetUp());

        $this->app->detectEnvironment(fn () => 'testing');
        $this->act($this->newRequest(), 'send')->assertConflict()->assertJsonPath('code', 'GP_EMAIL_NOT_SET_UP');
    }

    /** GP-23, GP-24 */
    public function test_records_a_request_sent_on_the_gp_portal(): void
    {
        $request = $this->newRequest(['send_method' => 'gp_portal']);

        foreach (['2026-12-23', '2026-12-21', '22/12/2026', null, ['x']] as $date) {
            $this->act($request, 'mark-sent', ['sent_on' => $date])->assertUnprocessable()->assertJsonValidationErrorFor('sent_on');
        }

        $this->act($request, 'mark-sent', ['sent_on' => '2026-12-22', 'portal_reference' => 'REF-1', 'note' => 'Done'])->assertOk();
        $request->refresh();
        $this->assertSame(['sent', 'gp_portal', '2026-12-22'], [$request->status->value, $request->send_method->value, $request->sent_on]);
        $this->browser->get(self::URL."/{$request->id}/sends")
            ->assertJsonPath('data.sends.0.portal_reference', 'REF-1')
            ->assertJsonPath('data.sends.0.message_text', null);
        Queue::assertNothingPushed();

        // GP-30
        $this->browser->patch(self::URL."/{$request->id}", ['version' => $request->version, 'source' => 'reminder'])->assertConflict();
        $this->act($request, 'mark-sent', ['sent_on' => '2026-12-22'])->assertConflict()->assertJsonPath('code', 'WRONG_STATUS');
    }

    /** "Today" is the date in the UK: 23:30 UTC on 30 June is already 1 July there. */
    public function test_today_is_the_uk_date(): void
    {
        $this->travelTo('2027-06-30 23:30:00');
        [, $this->browser] = $this->signIn('pharmacy_staff');
        $request = $this->newRequest();

        $this->act($request, 'mark-sent', ['sent_on' => '2027-06-30'])->assertUnprocessable();
        $this->act($request, 'mark-sent', ['sent_on' => '2027-07-01'])->assertOk();
    }

    private function mailServerSays(Throwable $error): void
    {
        $this->partialMock(GpMailer::class, fn (MockInterface $mock) => $mock->shouldReceive('send')->andThrow($error));
    }
}
