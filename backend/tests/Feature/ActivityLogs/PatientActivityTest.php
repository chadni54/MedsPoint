<?php

namespace Tests\Feature\ActivityLogs;

use App\Domains\ActivityLogs\Models\ActivityLog;
use App\Domains\ActivityLogs\Services\ActivityRecorder;
use App\Domains\Patients\Models\Patient;
use RuntimeException;
use Tests\Feature\Patients\PatientsTestCase;
use Tests\Support\ReadsActivityLog;

class PatientActivityTest extends PatientsTestCase
{
    use ReadsActivityLog;

    public function test_patients_without_their_details(): void
    {
        $id = null;
        $this->assertLogs('patients.added', 'PT-1001', function () use (&$id): void {
            $id = $this->browser->post('/api/v1/patients', $this->form(['delivery_note' => 'Blue door']))->assertCreated()->json('data.patient.id');
        });
        $patient = Patient::query()->findOrFail($id);
        $url = "/api/v1/patients/{$id}";

        $entry = $this->assertLogs('patients.changed', 'PT-1001', fn () => $this->browser->patch($url, [
            'version' => $patient->version, 'full_name' => 'Secret Name', 'mobile' => '07700 900999', 'prescription_type' => 'erd',
        ])->assertOk());
        $this->assertSame(['patient', $id], [$entry->record_type, $entry->record_id]);
        $changes = $this->changesOf($entry);
        $this->assertSame('Repeat > eRD', $changes['Prescription type']);
        $this->assertSame('changed', $changes['Full name']);
        $this->assertSame('changed', $changes['Mobile']);

        $this->assertLogs('patients.address_added', 'PT-1001', fn () => $this->browser
            ->post("{$url}/addresses", ['address' => '9 Hidden Road', 'postcode' => 'M1 1AE'])->assertCreated());

        foreach (['Secret Name', 'Test Patient', '900999', '9990000018', 'Hidden Road', 'Blue door'] as $private) {
            $this->assertStringNotContainsString($private, ActivityLog::query()->get()->toJson());
        }
    }

    public function test_status_and_linking_are_one_entry_each(): void
    {
        [, $browser] = $this->signIn('administrator');
        $main = Patient::factory()->create();
        $other = Patient::factory()->create();

        $entry = $this->assertLogs('patients.linked', $main->patient_code, fn () => $browser
            ->post("/api/v1/patients/{$other->id}/link", ['other_patient_id' => $main->id])->assertOk());
        $this->assertSame(['Linked record' => "- > {$other->patient_code}"], $this->changesOf($entry));
        $this->assertLogs('patients.unlinked', $main->patient_code, fn () => $browser->delete("/api/v1/patients/{$other->id}/link")->assertOk());
        $entry = $this->assertLogs('patients.status_changed', $main->patient_code, fn () => $browser
            ->post("/api/v1/patients/{$main->id}/deactivate", ['version' => $main->refresh()->version])->assertOk());
        $this->assertSame(['Status' => 'Active > Inactive'], $this->changesOf($entry));
    }

    public function test_an_export_is_one_entry_with_the_number(): void
    {
        [, $browser] = $this->signIn('administrator');
        Patient::factory()->count(2)->create();

        $this->assertLogs('patients.exported', '2 patients', fn () => $browser->post('/api/v1/patients/export', ['format' => 'csv'])->assertOk());
    }

    public function test_gp_surgeries(): void
    {
        [, $browser] = $this->signIn('administrator');
        $id = null;
        $entry = $this->assertLogs('settings.surgery_added', 'Test Surgery', function () use ($browser, &$id): void {
            $id = $browser->post('/api/v1/gp-surgeries', ['name' => 'Test Surgery', 'email' => 'old@nhs.net', 'gp_name' => 'Dr. One'])
                ->assertCreated()->json('data.gp_surgery.id');
        });
        $this->assertSame(['Surgery name' => '- > Test Surgery', 'GP email address' => '- > old@nhs.net', 'GP name' => '- > Dr. One'], $this->changesOf($entry));

        $entry = $this->assertLogs('settings.surgery_changed', 'Test Surgery', fn () => $browser
            ->patch("/api/v1/gp-surgeries/{$id}", ['version' => 1, 'email' => 'new@nhs.net'])->assertOk());
        $this->assertSame(['GP email address' => 'old@nhs.net > new@nhs.net'], $this->changesOf($entry));
        $this->assertLogs('settings.gp_added', 'Test Surgery', fn () => $browser->post("/api/v1/gp-surgeries/{$id}/gps", ['full_name' => 'Dr. Two'])->assertCreated());
    }

    /** The change and its entry are saved together, or not at all. */
    public function test_a_change_is_not_saved_without_its_entry(): void
    {
        $patient = Patient::factory()->create();
        $this->mock(ActivityRecorder::class)->shouldReceive('record')->andThrow(new RuntimeException('no entry'));

        $this->browser->patch("/api/v1/patients/{$patient->id}", ['version' => 1, 'full_name' => 'Other Name'])->assertServerError();

        $this->assertSame($patient->full_name, $patient->refresh()->full_name);
    }

    public function test_saving_without_a_change_adds_nothing(): void
    {
        $patient = Patient::factory()->create()->refresh();

        $this->assertCount(0, $this->logOf(fn () => $this->browser
            ->patch("/api/v1/patients/{$patient->id}", ['version' => $patient->version, 'full_name' => $patient->full_name])->assertOk()));
    }
}
