<?php

namespace Tests\Feature\Patients;

use App\Domains\Patients\Models\GpSurgery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Support\Browser;
use Tests\TestCase;

abstract class PatientsTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Browser $browser;

    protected function setUp(): void
    {
        parent::setUp();

        [$this->user, $this->browser] = $this->signIn('pharmacy_staff');
    }

    /** @return array{User, Browser} */
    protected function signIn(string $userType): array
    {
        $user = User::factory()->create(['user_type' => $userType]);
        $browser = new Browser($this);
        $browser->login($user->email)->assertOk();

        return [$user, $browser];
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    protected function form(array $changes = []): array
    {
        return [
            'nhs_number' => '999 000 0018',
            'full_name' => 'Test Patient',
            'mobile' => '07700 900123',
            'address' => ['address' => '1 Test Street, Manchester', 'postcode' => 'm11ae'],
            'gp_surgery_id' => $changes['gp_surgery_id'] ?? GpSurgery::factory()->create()->id,
            'prescription_type' => 'repeat',
            ...$changes,
        ];
    }

    /** @param array<string, mixed> $filters */
    protected function search(array $filters = [], ?Browser $browser = null): TestResponse
    {
        return ($browser ?? $this->browser)->post('/api/v1/patients/search', $filters)->assertOk();
    }

    /** @return list<string> */
    protected function namesFound(string $search, ?Browser $browser = null): array
    {
        return $this->search(['search' => $search], $browser)->json('data.patients.*.full_name');
    }
}
