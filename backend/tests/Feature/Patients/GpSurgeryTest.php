<?php

namespace Tests\Feature\Patients;

use App\Domains\Patients\Models\GpSurgery;

class GpSurgeryTest extends PatientsTestCase
{
    /** PAT-48 */
    public function test_an_administrator_manages_surgeries_and_gps(): void
    {
        [, $admin] = $this->signIn('administrator');

        $id = $admin->post('/api/v1/gp-surgeries', ['name' => 'Test  Surgery', 'email' => 'Test.Surgery@NHS.net'])
            ->assertCreated()
            ->assertJsonPath('data.gp_surgery.name', 'Test Surgery')
            ->assertJsonPath('data.gp_surgery.email', 'test.surgery@nhs.net')
            ->assertJsonPath('data.gp_surgery.is_active', true)
            ->json('data.gp_surgery.id');

        $gpId = $admin->post("/api/v1/gp-surgeries/{$id}/gps", ['full_name' => 'Dr. Test Example'])->assertCreated()->json('data.gp.id');
        $admin->patch("/api/v1/gps/{$gpId}", ['is_active' => false])->assertOk()->assertJsonPath('data.gp.full_name', 'Dr. Test Example');
        $admin->patch("/api/v1/gp-surgeries/{$id}", ['is_active' => false])->assertOk();

        $this->browser->get('/api/v1/gp-surgeries')->assertOk()
            ->assertJsonPath('data.gp_surgeries.0.is_active', false)
            ->assertJsonPath('data.gp_surgeries.0.gps.0.is_active', false);
    }

    public function test_requests_can_only_go_to_an_nhs_net_address(): void
    {
        [, $admin] = $this->signIn('administrator');
        $refused = [
            'x' => 'Enter a valid email address.',
            'gp@example.com' => 'Enter an nhs.net address. Patient details can only be sent there.',
            'gp@fakenhs.net' => 'Enter an nhs.net address. Patient details can only be sent there.',
            'gp@nhs.net.example.com' => 'Enter an nhs.net address. Patient details can only be sent there.',
        ];

        foreach ($refused as $email => $message) {
            $admin->post('/api/v1/gp-surgeries', ['name' => 'Test', 'email' => $email])
                ->assertUnprocessable()->assertJsonPath('errors.email.0', $message);
        }

        $surgery = GpSurgery::factory()->create();
        $admin->patch("/api/v1/gp-surgeries/{$surgery->id}", ['email' => 'gp@example.com'])->assertUnprocessable();
        $admin->patch("/api/v1/gp-surgeries/{$surgery->id}", ['name' => null])->assertUnprocessable();
    }
}
