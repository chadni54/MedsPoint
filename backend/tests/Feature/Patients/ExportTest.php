<?php

namespace Tests\Feature\Patients;

use App\Domains\Patients\Models\GpSurgery;
use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Support\PatientFileColumns;
use App\Shared\Support\SpreadsheetReader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use ZipArchive;

class ExportTest extends PatientsTestCase
{
    /** PAT-10, PAT-11, PAT-12 */
    public function test_the_csv_has_the_matching_patients_and_the_export_is_recorded(): void
    {
        Patient::factory()->create(['full_name' => 'Active One', 'nhs_number' => '9990000018', 'mobile' => '+447700900123']);
        Patient::factory()->inactive()->create(['full_name' => 'Inactive One']);
        Patient::factory()->create(['linked_to_patient_id' => Patient::query()->first()->id, 'full_name' => 'Linked One']);

        $response = $this->browser->post('/api/v1/patients/export', ['format' => 'csv', 'status' => 'active'])->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringContainsString('"999 000 0018","Active One","07700 900123"', $csv);
        $this->assertStringNotContainsString('Inactive One', $csv);
        $this->assertStringNotContainsString('Linked One', $csv);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        $log = DB::table('patient_exports')->sole();
        $this->assertSame([$this->user->id, 'csv', 1], [$log->user_id, $log->format, $log->row_count]);
        $this->assertSame(['status' => 'active'], json_decode($log->filters, true));
    }

    public function test_an_export_has_the_columns_and_values_of_the_import_template(): void
    {
        $surgery = GpSurgery::factory()->withGp('Dr. Test Example')->create(['name' => 'Test Surgery']);
        Patient::factory()->withAddress()->create([
            'full_name' => '-Ann Export', 'nhs_number' => '9990000018', 'mobile' => '+447700900123', 'email' => 'ann@example.com',
            'gp_surgery_id' => $surgery->id, 'gp_id' => $surgery->gps->first()->id, 'prescription_type' => 'erd',
            'next_gp_review' => '2027-03-05', 'rxweb_reference' => 'RX-50001', 'delivery_note' => 'Ring the bell',
        ]);
        Patient::factory()->create(['full_name' => 'No Address']);
        [, $administrator] = $this->signIn('administrator');

        foreach (['csv', 'xlsx'] as $format) {
            $content = $administrator->post('/api/v1/patients/export', ['format' => $format])->assertOk()->streamedContent();
            $path = tempnam(sys_get_temp_dir(), 'test');
            file_put_contents($path, $content);
            $rows = iterator_to_array(SpreadsheetReader::rows($path));
            unlink($path);

            $this->assertSame([...array_keys(PatientFileColumns::ALL), 'Patient ID', 'Status'], $rows[1]);
            $this->assertSame([
                '999 000 0018', '-Ann Export', '07700 900123', 'ann@example.com', '1 Test Street, Manchester', 'M1 1AE', 'Test Surgery',
                'Dr. Test Example', 'eRD', 'RX-50001', '05/03/2027', 'Ring the bell', 'PT-1001', 'Active',
            ], $rows[2]);
            $this->assertSame(['', ''], [$rows[3][4], $rows[3][5]]);

            // The file can be imported as it is: this patient is found, not refused.
            $administrator->upload('/api/v1/patients/import/check', UploadedFile::fake()->createWithContent("p.{$format}", $content))
                ->assertOk()->assertJsonPath('data.import.existing', 1)->assertJsonPath('data.import.invalid', 1);
        }
    }

    public function test_formulas_are_not_run_by_excel(): void
    {
        foreach (['=HYPERLINK("http://example.com")', '+1', '-1', '@SUM(A1)'] as $name) {
            Patient::factory()->create(['full_name' => $name]);
        }

        $csv = $this->browser->post('/api/v1/patients/export', ['format' => 'csv'])->streamedContent();

        $this->assertStringContainsString('"\'=HYPERLINK(""http://example.com"")"', $csv);
        $this->assertSame(0, preg_match('/(^|,)"?[=+\-@]/m', $csv));
    }

    public function test_the_excel_file_opens_and_holds_text(): void
    {
        Patient::factory()->create(['full_name' => '=1+1 <b>&"\' Zoë']);

        $content = $this->browser->post('/api/v1/patients/export', ['format' => 'xlsx'])->assertOk()->streamedContent();
        $path = tempnam(sys_get_temp_dir(), 'test');
        file_put_contents($path, $content);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path));
        $sheet = simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'));
        $zip->close();
        unlink($path);

        $this->assertCount(2, $sheet->sheetData->row);
        $this->assertSame('=1+1 <b>&"\' Zoë', (string) $sheet->sheetData->row[1]->c[1]->is->t);
        $this->assertSame('inlineStr', (string) $sheet->sheetData->row[1]->c[1]['t']);
    }

    public function test_nothing_to_export_and_wrong_formats_are_refused(): void
    {
        $this->browser->post('/api/v1/patients/export', ['format' => 'csv'])
            ->assertUnprocessable()->assertJsonPath('message', 'No patients match these filters.');
        $this->browser->post('/api/v1/patients/export', ['format' => 'pdf'])->assertUnprocessable();
        $this->assertDatabaseCount('patient_exports', 0);
    }

    public function test_an_export_permission_does_not_show_full_nhs_numbers(): void
    {
        DB::table('user_type_permissions')->insert(['user_type' => 'dispatcher', 'permission_code' => 'patients.export']);
        Patient::factory()->create(['nhs_number' => '9990000018']);
        [, $dispatcher] = $this->signIn('dispatcher');

        $csv = $dispatcher->post('/api/v1/patients/export', ['format' => 'csv'])->streamedContent();

        $this->assertStringContainsString('*** *** 0018', $csv);
        $this->assertStringNotContainsString('999 000', $csv);
    }

    public function test_exports_are_limited(): void
    {
        config(['patients.limits.exports_per_minute' => 1]);

        $this->browser->post('/api/v1/patients/export', ['format' => 'pdf'])->assertUnprocessable();
        $this->browser->post('/api/v1/patients/export', ['format' => 'pdf'])->assertTooManyRequests();
    }
}
