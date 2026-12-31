<?php

namespace Tests\Feature\Patients;

use App\Domains\Patients\Enums\ChangeSource;
use App\Domains\Patients\Models\GpSurgery;
use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Models\PatientChange;
use App\Domains\Patients\Repositories\PatientRepository;
use LogicException;

class EditPatientTest extends PatientsTestCase
{
    /** PAT-24, PAT-26 */
    public function test_only_changed_fields_are_in_the_history(): void
    {
        $patient = Patient::factory()->withAddress()->create(['full_name' => 'Test Patient', 'mobile' => '+447700900123']);

        $this->browser->patch("/api/v1/patients/{$patient->id}", [
            'version' => 1,
            'full_name' => 'Test Patient',
            'mobile' => '07700 900456',
            'next_gp_review' => '2027-03-15',
            'address' => ['address' => '1 Test Street, Manchester', 'postcode' => 'M2 2AE'],
        ])->assertOk()
            ->assertJsonPath('message', 'Changes saved for Test Patient')
            ->assertJsonPath('data.patient.version', 2);

        $changes = $this->browser->get("/api/v1/patients/{$patient->id}/changes")->assertOk()->json('data.changes');

        $this->assertCount(3, $changes);
        $byField = array_column($changes, null, 'field');
        $this->assertSame(['+447700900123', '+447700900456'], [$byField['mobile']['old_value'], $byField['mobile']['new_value']]);
        $this->assertSame([null, '2027-03-15'], [$byField['next_gp_review']['old_value'], $byField['next_gp_review']['new_value']]);
        $this->assertSame(['M1 1AE', 'M2 2AE'], [$byField['postcode']['old_value'], $byField['postcode']['new_value']]);
        $this->assertSame($this->user->full_name, $byField['mobile']['changed_by']);
        $this->assertSame('edit_patient', $byField['mobile']['source']);
    }

    public function test_saving_without_a_change_changes_nothing(): void
    {
        $patient = Patient::factory()->create();

        $this->browser->patch("/api/v1/patients/{$patient->id}", ['version' => 1, 'full_name' => $patient->full_name])
            ->assertOk()
            ->assertJsonPath('data.patient.version', 1);

        $this->assertDatabaseCount('patient_changes', 0);
    }

    /** PAT-29 */
    public function test_the_second_person_to_save_must_reload(): void
    {
        $patient = Patient::factory()->create();

        $this->browser->patch("/api/v1/patients/{$patient->id}", ['version' => 1, 'full_name' => 'First Save'])->assertOk();
        $this->browser->patch("/api/v1/patients/{$patient->id}", ['version' => 1, 'full_name' => 'Second Save'])
            ->assertConflict()
            ->assertJsonPath('code', 'VERSION_CONFLICT')
            ->assertJsonPath('message', 'This patient was changed by someone else. Reload the page to see the latest details.');

        $this->assertSame('First Save', $patient->refresh()->full_name);
        $this->assertDatabaseCount('patient_changes', 1);
        $this->browser->patch("/api/v1/patients/{$patient->id}", ['full_name' => 'No Version'])->assertUnprocessable();
    }

    /** The update itself checks the version, for databases or code paths without the lock. */
    public function test_the_update_refuses_an_old_version(): void
    {
        $stale = Patient::factory()->create();
        Patient::query()->whereKey($stale->id)->update(['version' => 2]);

        $saved = app(PatientRepository::class)->saveNextVersion($stale->forceFill(['full_name' => 'Late']), $this->user);

        $this->assertFalse($saved);
        $this->assertNotSame('Late', $stale->fresh()->full_name);
    }

    /** PAT-15, PAT-25 */
    public function test_a_used_nhs_number_is_refused_and_the_code_cannot_change(): void
    {
        $patient = Patient::factory()->create();
        $other = Patient::factory()->create(['nhs_number' => '9990000018']);

        $this->browser->patch("/api/v1/patients/{$patient->id}", ['version' => 1, 'nhs_number' => '9990000018'])
            ->assertConflict()
            ->assertJsonPath('errors.patient.id', $other->id);

        $this->browser->patch("/api/v1/patients/{$patient->id}", ['version' => 1, 'patient_code' => 'PT-1', 'status' => 'inactive'])->assertOk();
        $this->assertSame([$patient->patient_code, 'active'], [$patient->refresh()->patient_code, $patient->status->value]);
    }

    public function test_a_new_surgery_clears_the_gp(): void
    {
        [$old, $new] = [GpSurgery::factory()->withGp()->create(), GpSurgery::factory()->create()];
        $patient = Patient::factory()->create(['gp_surgery_id' => $old->id, 'gp_id' => $old->gps->first()->id]);

        $this->browser->patch("/api/v1/patients/{$patient->id}", ['version' => 1, 'gp_surgery_id' => $new->id])->assertOk();

        $this->assertNull($patient->refresh()->gp_id);
        $this->assertDatabaseHas('patient_changes', ['field' => 'gp', 'old_value' => 'Dr. Test Example', 'new_value' => null]);
        $this->assertDatabaseHas('patient_changes', ['field' => 'gp_surgery', 'old_value' => $old->name, 'new_value' => $new->name]);
    }

    /** PAT-49 */
    public function test_a_patient_keeps_an_inactive_surgery_but_nobody_can_choose_it(): void
    {
        $inactive = GpSurgery::factory()->inactive()->create();
        $has = Patient::factory()->create(['gp_surgery_id' => $inactive->id]);
        $hasNot = Patient::factory()->create();

        $this->browser->patch("/api/v1/patients/{$has->id}", ['version' => 1, 'gp_surgery_id' => $inactive->id, 'full_name' => 'New'])->assertOk();
        $this->browser->get("/api/v1/patients/{$has->id}")->assertJsonPath('data.patient.gp_surgery.is_active', false);
        $this->browser->patch("/api/v1/patients/{$hasNot->id}", ['version' => 1, 'gp_surgery_id' => $inactive->id])->assertUnprocessable();
    }

    public function test_required_fields_cannot_be_emptied_and_optional_ones_can(): void
    {
        $patient = Patient::factory()->withAddress()->create(['email' => 'a@example.com']);

        foreach (['nhs_number', 'full_name', 'mobile', 'gp_surgery_id', 'prescription_type', 'address'] as $field) {
            $this->browser->patch("/api/v1/patients/{$patient->id}", ['version' => 1, $field => null])->assertUnprocessable();
        }
        $this->browser->patch("/api/v1/patients/{$patient->id}", ['version' => 1, 'address' => ['address' => 'Only']])->assertUnprocessable();

        $this->browser->patch("/api/v1/patients/{$patient->id}", ['version' => 1, 'email' => ''])->assertOk();
        $this->assertNull($patient->refresh()->email);
    }

    /** PAT-27: the Deliveries module will write these rows. */
    public function test_a_change_by_the_patient_shows_patient_as_the_person(): void
    {
        $patient = Patient::factory()->create();
        (new PatientChange)->forceFill([
            'patient_id' => $patient->id, 'field' => 'delivery_note', 'new_value' => 'Back door',
            'changed_by_type' => PatientChange::BY_PATIENT, 'source' => 'secure_link', 'reference' => 'DR-3101',
        ])->save();

        $this->browser->get("/api/v1/patients/{$patient->id}/changes")
            ->assertJsonPath('data.changes.0.changed_by', 'Patient')
            ->assertJsonPath('data.changes.0.reference', 'DR-3101');
    }

    /** PAT-28, PAT-35 */
    public function test_patients_and_history_cannot_be_deleted_or_rewritten(): void
    {
        $patient = Patient::factory()->create();
        $change = (new PatientChange)->forceFill([
            'patient_id' => $patient->id, 'field' => 'email', 'changed_by_type' => 'user',
            'changed_by' => $this->user->id, 'source' => ChangeSource::EditPatient->value,
        ]);
        $change->save();

        foreach ([
            fn () => $patient->delete(),
            fn () => $change->delete(),
            fn () => $change->forceFill(['new_value' => 'x'])->save(),
        ] as $forbidden) {
            try {
                $forbidden();
                $this->fail('This should have been refused.');
            } catch (LogicException) {
                $this->assertModelExists($patient);
            }
        }

        $this->browser->delete("/api/v1/patients/{$patient->id}")->assertStatus(405);
    }
}
