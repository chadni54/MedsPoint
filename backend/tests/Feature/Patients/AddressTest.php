<?php

namespace Tests\Feature\Patients;

use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Models\PatientAddress;

class AddressTest extends PatientsTestCase
{
    /** PAT-30, PAT-31, PAT-32 */
    public function test_a_new_primary_address_replaces_the_old_choice(): void
    {
        $patient = Patient::factory()->withAddress()->create();

        $this->browser->post("/api/v1/patients/{$patient->id}/addresses", [
            'address' => '2 Work Road, Manchester', 'postcode' => 'm22ae', 'label' => 'Work', 'is_primary' => true,
        ])->assertCreated()->assertJsonPath('data.address.is_primary', true);

        $addresses = $this->browser->get("/api/v1/patients/{$patient->id}")->json('data.patient.addresses');
        $this->assertSame(['2 Work Road, Manchester', '1 Test Street, Manchester'], array_column($addresses, 'address'));
        $this->assertSame([true, false], array_column($addresses, 'is_primary'));

        $this->browser->patch("/api/v1/patients/{$patient->id}/addresses/{$addresses[1]['id']}", ['is_primary' => true])->assertOk();
        $this->assertSame(1, PatientAddress::query()->where('is_primary', true)->count());
        $this->assertDatabaseHas('patient_changes', [
            'field' => 'primary_address',
            'old_value' => 'Work: 2 Work Road, Manchester, M2 2AE',
            'new_value' => '1 Test Street, Manchester, M1 1AE',
        ]);
        $this->assertSame(3, $patient->refresh()->version);
    }

    public function test_address_and_postcode_are_required(): void
    {
        $patient = Patient::factory()->create();

        $this->browser->post("/api/v1/patients/{$patient->id}/addresses", ['label' => 'Work'])
            ->assertUnprocessable()
            ->assertJsonPath('errors', ['address' => ['Enter the delivery address.'], 'postcode' => ['Enter a valid UK postcode.']]);
    }

    /** PAT-33 */
    public function test_the_primary_address_stays_while_others_exist(): void
    {
        $patient = Patient::factory()->withAddress()->create();
        $primary = $patient->addresses()->sole();
        $second = $this->browser->post("/api/v1/patients/{$patient->id}/addresses", ['address' => '2 Road', 'postcode' => 'M2 2AE'])
            ->json('data.address.id');

        $this->browser->delete("/api/v1/patients/{$patient->id}/addresses/{$primary->id}")
            ->assertConflict()
            ->assertJsonPath('message', 'Choose another primary address first.');
        $this->browser->patch("/api/v1/patients/{$patient->id}/addresses/{$primary->id}", ['is_primary' => false])->assertConflict();

        $this->browser->delete("/api/v1/patients/{$patient->id}/addresses/{$second}")->assertOk();
        $this->browser->delete("/api/v1/patients/{$patient->id}/addresses/{$primary->id}")->assertOk();

        // Removed addresses stay in the table for past deliveries.
        $this->assertSame(2, PatientAddress::query()->where('is_active', false)->count());
        $this->assertFalse($this->search()->json('data.patients.0.has_address'));

        // The first new address is primary without asking.
        $this->browser->post("/api/v1/patients/{$patient->id}/addresses", ['address' => '3 Road', 'postcode' => 'M3 3AE'])
            ->assertJsonPath('data.address.is_primary', true);
    }

    public function test_an_address_of_another_patient_is_not_found(): void
    {
        $patient = Patient::factory()->withAddress()->create();
        $foreign = Patient::factory()->withAddress()->create()->addresses()->sole();

        $this->browser->patch("/api/v1/patients/{$patient->id}/addresses/{$foreign->id}", ['address' => 'Changed'])->assertNotFound();
        $this->browser->delete("/api/v1/patients/{$patient->id}/addresses/{$foreign->id}")->assertNotFound();
        $this->assertSame('1 Test Street, Manchester', $foreign->refresh()->address);
    }
}
