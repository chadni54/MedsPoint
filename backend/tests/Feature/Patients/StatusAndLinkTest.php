<?php

namespace Tests\Feature\Patients;

use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Services\PatientService;
use App\Shared\Exceptions\ApiException;

class StatusAndLinkTest extends PatientsTestCase
{
    /** PAT-35, PAT-38 */
    public function test_a_patient_can_be_made_inactive_and_active_again(): void
    {
        $patient = Patient::factory()->create(['full_name' => 'Test Patient']);

        $this->browser->post("/api/v1/patients/{$patient->id}/deactivate")
            ->assertOk()->assertJsonPath('message', 'Test Patient marked inactive');
        // Doing it twice changes nothing.
        $this->browser->post("/api/v1/patients/{$patient->id}/deactivate")->assertOk()->assertJsonPath('data.patient.version', 2);
        $this->assertDatabaseHas('patient_changes', ['field' => 'status', 'old_value' => 'Active', 'new_value' => 'Inactive']);

        $this->browser->post("/api/v1/patients/{$patient->id}/activate")->assertOk()->assertJsonPath('data.patient.status', 'active');
        $this->assertDatabaseCount('patient_changes', 2);
    }

    /** PAT-39, PAT-47: what the Orders, GP requests and Deliveries modules call. */
    public function test_new_work_goes_to_the_main_record_and_needs_an_active_patient(): void
    {
        $main = Patient::factory()->create();
        $linked = Patient::factory()->create(['linked_to_patient_id' => $main->id]);
        $patients = app(PatientService::class);

        $this->assertSame($main->id, $patients->forNewWork($linked->id)->id);

        $main->forceFill(['status' => 'inactive'])->save();
        $this->expectExceptionObject(new ApiException('This patient is inactive. Make the patient active first.', 409));
        $patients->forNewWork($linked->id);
    }

    /** PAT-41, PAT-42, PAT-44, PAT-47 */
    public function test_the_older_record_becomes_the_main_one_and_the_link_can_be_undone(): void
    {
        $old = Patient::factory()->withAddress()->create(['full_name' => 'Old Record', 'mobile' => '+447700900999']);
        $new = Patient::factory()->withAddress()->create(['full_name' => 'New Record', 'mobile' => '+447700900999']);

        $this->browser->get("/api/v1/patients/{$old->id}")->assertJsonPath('data.patient.possible_duplicates.0.id', $new->id);

        // Named in the "wrong" order on purpose.
        $this->browser->post("/api/v1/patients/{$new->id}/link", ['other_patient_id' => $old->id])
            ->assertOk()->assertJsonPath('data.patient.id', $old->id);

        $this->browser->get("/api/v1/patients/{$new->id}")
            ->assertJsonPath('data.patient.id', $old->id)
            ->assertJsonPath('data.patient.linked_records.0.id', $new->id)
            ->assertJsonPath('data.patient.possible_duplicates', []);
        $this->assertSame(['Old Record'], $this->search()->json('data.patients.*.full_name'));
        $this->assertFalse($this->search()->json('data.patients.0.is_possible_duplicate'));
        // Details of the linked record still find the profile.
        $this->assertSame(['Old Record'], $this->namesFound('New Record'));

        $this->browser->delete("/api/v1/patients/{$new->id}/link")->assertOk();
        $this->assertCount(2, $this->search()->json('data.patients'));
        $this->browser->delete("/api/v1/patients/{$new->id}/link")->assertConflict()->assertJsonPath('code', 'RECORD_NOT_LINKED');
        $this->assertDatabaseCount('patients', 2);
    }

    public function test_impossible_links_are_refused(): void
    {
        [$a, $b, $c, $d] = Patient::factory()->count(4)->create()->all();
        $link = fn (Patient $one, Patient $other) => $this->browser->post("/api/v1/patients/{$one->id}/link", ['other_patient_id' => $other->id]);

        $link($a, $a)->assertUnprocessable();
        $this->browser->post("/api/v1/patients/{$a->id}/link", ['other_patient_id' => strtoupper($a->id)])->assertUnprocessable();
        $this->browser->post("/api/v1/patients/{$a->id}/link", ['other_patient_id' => '019b7400-0000-7000-8000-000000000000'])->assertNotFound();

        $link($b, $c)->assertOk();
        $link($d, $c)->assertConflict()->assertJsonPath('code', 'RECORD_LINKED');
        $link($a, $b)->assertConflict()->assertJsonPath('code', 'RECORD_HAS_LINKS');
        $link($b, $d)->assertOk();
    }

    public function test_a_linked_record_cannot_be_changed(): void
    {
        $main = Patient::factory()->create();
        $linked = Patient::factory()->withAddress()->create(['linked_to_patient_id' => $main->id]);

        $message = "This record is linked to {$main->patient_code}. Open that record.";
        $this->browser->patch("/api/v1/patients/{$linked->id}", ['version' => 1, 'full_name' => 'X'])->assertConflict()->assertJsonPath('message', $message);
        $this->browser->post("/api/v1/patients/{$linked->id}/deactivate")->assertConflict();
        $this->browser->delete("/api/v1/patients/{$linked->id}/addresses/{$linked->addresses()->sole()->id}")->assertConflict();
    }

    /** PAT-46 */
    public function test_not_a_duplicate_does_not_come_back_for_that_pair(): void
    {
        [$a, $b] = Patient::factory()->count(2)->create(['mobile' => '+447700900999'])->all();

        $this->browser->post("/api/v1/patients/{$b->id}/not-duplicate", ['other_patient_id' => $a->id])->assertOk();
        $this->browser->post("/api/v1/patients/{$a->id}/not-duplicate", ['other_patient_id' => $b->id])->assertOk();
        $this->assertDatabaseCount('patient_duplicate_dismissals', 1);
        $this->assertSame([false, false], $this->search()->json('data.patients.*.is_possible_duplicate'));

        // A third record with the same mobile is a new question for both.
        Patient::factory()->create(['mobile' => '+447700900999']);
        $this->assertSame([true, true, true], $this->search()->json('data.patients.*.is_possible_duplicate'));
    }
}
