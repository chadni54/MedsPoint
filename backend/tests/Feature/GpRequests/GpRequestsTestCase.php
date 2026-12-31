<?php

namespace Tests\Feature\GpRequests;

use App\Domains\GpRequests\Jobs\SendGpRequestEmail;
use App\Domains\GpRequests\Models\GpRequest;
use App\Domains\GpRequests\Services\GpRequestSendService;
use App\Domains\Medicines\Models\Medicine;
use App\Domains\Patients\Models\GpSurgery;
use App\Domains\Patients\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\Support\Browser;
use Tests\TestCase;

/** Emails are always faked, and the job runs only when a test calls it. */
abstract class GpRequestsTestCase extends TestCase
{
    use RefreshDatabase;

    protected const URL = '/api/v1/gp-requests';

    protected User $user;

    protected Browser $browser;

    protected GpSurgery $surgery;

    protected Patient $patient;

    protected Medicine $medicine;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Queue::fake();
        $this->travelTo('2026-12-22 10:00:00');

        [$this->user, $this->browser] = $this->signIn('pharmacy_staff');
        $this->surgery = GpSurgery::factory()->withGp('Dr. Test Example')->create(['email' => 'test.surgery@nhs.net']);
        $this->patient = $this->newPatient(['full_name' => 'Ann Example', 'nhs_number' => '9990000018']);
        $this->medicine = Medicine::factory()->create(['name' => 'Omeprazole', 'strength' => '20 mg', 'unit' => 'capsules']);
    }

    /** @return array{User, Browser} */
    protected function signIn(string $userType): array
    {
        $user = User::factory()->create(['user_type' => $userType]);
        $browser = new Browser($this);
        $browser->login($user->email)->assertOk();

        return [$user, $browser];
    }

    /** @param array<string, mixed> $attributes */
    protected function newPatient(array $attributes = []): Patient
    {
        return Patient::factory()->create([
            'gp_surgery_id' => $this->surgery->id,
            'gp_id' => $this->surgery->gps->first()->id,
            ...$attributes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    protected function form(array $changes = []): array
    {
        return [
            'patient_id' => $this->patient->id,
            'source' => 'website',
            'gp_surgery_id' => $this->surgery->id,
            'gp_id' => $this->surgery->gps->first()->id,
            'send_method' => 'nhsmail',
            'items' => [$this->item($this->medicine)],
            ...$changes,
        ];
    }

    /** @return array{medicine_id: string, quantity: int} */
    protected function item(Medicine $medicine, int $quantity = 28): array
    {
        return ['medicine_id' => $medicine->id, 'quantity' => $quantity];
    }

    /** @param array<string, mixed> $changes */
    protected function newRequest(array $changes = []): GpRequest
    {
        $id = $this->browser->post(self::URL, $this->form(['allow_repeats' => true, ...$changes]))
            ->assertCreated()
            ->json('data.gp_requests.0.id');

        return GpRequest::query()->findOrFail($id);
    }

    /** @param array<string, mixed> $changes */
    protected function sentRequest(array $changes = []): GpRequest
    {
        $request = $this->newRequest($changes);
        $this->act($request, 'send')->assertAccepted();
        $this->runJob();

        return $request->refresh();
    }

    /**
     * @param  array<string, string>  $rejected  Medicine name => reason. The others are approved.
     */
    protected function decide(GpRequest $request, array $rejected = [], ?Browser $browser = null): TestResponse
    {
        return ($browser ?? $this->browser)->put(self::URL."/{$request->id}/decision", [
            'version' => $request->refresh()->version,
            'reply_date' => '2026-12-22',
            'reply_channel' => 'nhsmail',
            'items' => $request->items->map(fn ($item) => isset($rejected[$item->medicine_name])
                ? ['id' => $item->id, 'decision' => 'rejected', 'reason' => $rejected[$item->medicine_name]]
                : ['id' => $item->id, 'decision' => 'approved'])->all(),
        ]);
    }

    /** @param array<string, mixed> $input */
    protected function act(GpRequest $request, string $action, array $input = [], ?Browser $browser = null): TestResponse
    {
        return ($browser ?? $this->browser)->post(
            self::URL."/{$request->id}/{$action}",
            ['version' => $request->refresh()->version, ...$input],
        );
    }

    /** One try of the newest job. Returns the seconds until the next one. */
    protected function runJob(int $try = 1): ?int
    {
        $job = Queue::pushed(SendGpRequestEmail::class)->last();

        return app(GpRequestSendService::class)->deliver($job->sendId, $try);
    }

    /** @param array<string, mixed> $filters */
    protected function search(array $filters = [], ?Browser $browser = null): TestResponse
    {
        return ($browser ?? $this->browser)->post(self::URL.'/search', $filters)->assertOk();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<string>
     */
    protected function codesFound(array $filters = []): array
    {
        return $this->search($filters)->json('data.gp_requests.*.request_code');
    }
}
