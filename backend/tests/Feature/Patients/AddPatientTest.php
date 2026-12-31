<?php

namespace Tests\Feature\Patients;

use App\Domains\Patients\Models\GpSurgery;
use App\Domains\Patients\Models\Patient;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class AddPatientTest extends PatientsTestCase
{
    /** PAT-16, PAT-18 */
    public function test_a_valid_patient_is_saved_in_the_stored_formats(): void
    {
        $surgery = GpSurgery::factory()->withGp()->create();

        $response = $this->browser->post('/api/v1/patients', $this->form([
            'full_name' => '  Test   Patient ',
            'email' => 'Test@Example.com',
            'gp_surgery_id' => $surgery->id,
            'gp_id' => $surgery->gps->first()->id,
            'next_gp_review' => '2027-03-15',
            'rxweb_reference' => 'RX-50001',
            'delivery_note' => 'Ring the side door bell',
        ]));

        $response->assertCreated()
            ->assertJsonPath('message', 'Patient PT-1001 added')
            ->assertJsonPath('data.patient.patient_code', 'PT-1001')
            ->assertJsonPath('data.patient.status', 'active')
            ->assertJsonPath('data.patient.version', 1);

        $this->assertDatabaseHas('patients', [
            'nhs_number' => '9990000018',
            'full_name' => 'Test Patient',
            'mobile' => '+447700900123',
            'email' => 'test@example.com',
            'next_gp_review' => '2027-03-15',
            'created_by' => $this->user->id,
        ]);
        $this->assertDatabaseHas('patient_addresses', ['postcode' => 'M1 1AE', 'is_primary' => true]);
        $this->assertDatabaseCount('patient_changes', 0);
    }

    /** PAT-13, PAT-14 */
    public function test_each_missing_field_has_its_own_error_and_nothing_is_saved(): void
    {
        $this->browser->post('/api/v1/patients', ['full_name' => 'Only A Name'])
            ->assertUnprocessable()
            ->assertJsonPath('errors', [
                'nhs_number' => ['Enter a valid 10-digit NHS number.'],
                'mobile' => ['Enter a full UK mobile number.'],
                'gp_surgery_id' => ['Select the GP surgery.'],
                'prescription_type' => ['Select the prescription type.'],
                'address.address' => ['Enter the delivery address.'],
                'address.postcode' => ['Enter a valid UK postcode.'],
            ]);

        $this->assertDatabaseCount('patients', 0);
    }

    public function test_wrong_values_and_types_are_refused(): void
    {
        $wrong = [
            'nhs_number' => ['9990000019', 9990000018, ['9990000018']],
            'full_name' => [str_repeat('a', 121), ['x'], 5],
            'mobile' => ['0161 496 0000', ['07700900123']],
            'email' => ['not-an-email', ['a@example.com']],
            'next_gp_review' => ['15/03/2027', '2027-02-30', '0001-01-01'],
            'prescription_type' => ['weekly', ['repeat']],
            'gp_surgery_id' => ['1', '019b7400-0000-7000-8000-000000000000', ['x']],
            'gp_id' => ['1', '019b7400-0000-7000-8000-000000000000'],
            'rxweb_reference' => [str_repeat('a', 31)],
            'delivery_note' => [str_repeat('a', 251)],
        ];

        config(['patients.limits.writes_per_minute' => 100]);

        foreach ($wrong as $field => $values) {
            foreach ($values as $value) {
                $this->browser->post('/api/v1/patients', $this->form([$field => $value]))
                    ->assertUnprocessable()
                    ->assertJsonStructure(['errors' => [$field]]);
            }
        }

        $this->browser->post('/api/v1/patients', $this->form(['address' => 'text']))->assertUnprocessable();
        $this->assertDatabaseCount('patients', 0);
    }

    /** PAT-15, PAT-53: pressing Save twice sends the same number twice. */
    public function test_a_used_nhs_number_is_refused_with_the_other_record(): void
    {
        $this->browser->post('/api/v1/patients', $this->form())->assertCreated();
        $first = Patient::query()->sole();

        $this->browser->post('/api/v1/patients', $this->form(['full_name' => 'Somebody Else']))
            ->assertConflict()
            ->assertJsonPath('code', 'NHS_NUMBER_USED')
            ->assertJsonPath('errors.nhs_number.0', 'This NHS number belongs to PT-1001. Open that record.')
            ->assertJsonPath('errors.patient', ['id' => $first->id, 'patient_code' => 'PT-1001']);

        $this->assertDatabaseCount('patients', 1);

        // The refused save gave its number back.
        $this->browser->post('/api/v1/patients', $this->form(['nhs_number' => '9990000026']))
            ->assertCreated()
            ->assertJsonPath('data.patient.patient_code', 'PT-1002');
    }

    /** PAT-49 */
    public function test_an_inactive_surgery_or_a_gp_of_another_surgery_is_refused(): void
    {
        $this->browser->post('/api/v1/patients', $this->form(['gp_surgery_id' => GpSurgery::factory()->inactive()->create()->id]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.gp_surgery_id.0', 'Select the GP surgery.');

        $other = GpSurgery::factory()->withGp()->create();
        $this->browser->post('/api/v1/patients', $this->form(['gp_id' => $other->gps->first()->id]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.gp_id.0', 'Select a GP of this surgery.');

        $gp = $other->gps->first();
        $gp->forceFill(['is_active' => false])->save();
        $this->browser->post('/api/v1/patients', $this->form(['gp_surgery_id' => $other->id, 'gp_id' => $gp->id]))
            ->assertUnprocessable();
    }

    public function test_system_fields_in_the_request_are_ignored(): void
    {
        $this->browser->post('/api/v1/patients', $this->form([
            'id' => '019b7400-0000-7000-8000-000000000000',
            'patient_code' => 'PT-1',
            'code_number' => 1,
            'status' => 'inactive',
            'version' => 99,
            'created_by' => '019b7400-0000-7000-8000-000000000000',
            'linked_to_patient_id' => '019b7400-0000-7000-8000-000000000000',
        ]))->assertCreated();

        $patient = Patient::query()->sole();
        $this->assertSame(['PT-1001', 1001, 'active', 1, $this->user->id, null], [
            $patient->patient_code, $patient->code_number, $patient->status->value, $patient->version,
            $patient->created_by, $patient->linked_to_patient_id,
        ]);
        $this->assertNotSame('019b7400-0000-7000-8000-000000000000', $patient->id);
    }

    public function test_adding_is_limited_so_that_nhs_numbers_cannot_be_guessed(): void
    {
        config(['patients.limits.writes_per_minute' => 2]);

        $this->browser->post('/api/v1/patients')->assertUnprocessable();
        $this->browser->post('/api/v1/patients')->assertUnprocessable();
        $this->browser->post('/api/v1/patients')->assertTooManyRequests();
    }

    public function test_the_database_refuses_a_second_primary_address(): void
    {
        $patient = Patient::factory()->withAddress()->create();
        $row = (array) DB::table('patient_addresses')->first();
        unset($row['primary_for_patient_id']);

        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('patient_addresses')->insert([...$row, 'id' => '019b7400-0000-7000-8000-000000000001', 'patient_id' => $patient->id]);
    }
}
