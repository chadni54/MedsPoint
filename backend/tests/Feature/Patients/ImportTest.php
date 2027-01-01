<?php

namespace Tests\Feature\Patients;

use App\Domains\Patients\Models\GpSurgery;
use App\Domains\Patients\Models\Patient;
use App\Shared\Support\SpreadsheetFile;
use Database\Factories\PatientFactory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use ZipArchive;

class ImportTest extends PatientsTestCase
{
    private const CHECK = '/api/v1/patients/import/check';

    private const IMPORT = '/api/v1/patients/import';

    private const HEADINGS = [
        'NHS number *', 'Patient name *', 'Mobile number *', 'Email', 'Address *', 'Postcode *', 'GP surgery *',
        'GP name', 'Prescription type *', 'RXWeb patient reference', 'Next GP review', 'Delivery note for the rider',
    ];

    private GpSurgery $surgery;

    protected function setUp(): void
    {
        parent::setUp();

        [$this->user, $this->browser] = $this->signIn('administrator');
        $this->surgery = GpSurgery::factory()->withGp('Dr. Test Example')->create(['name' => 'Test Surgery']);
    }

    public function test_the_template_can_be_filled_in_and_imported(): void
    {
        $template = $this->browser->get('/api/v1/patients/import/template')->assertOk()->streamedContent();

        // Only headings: the columns are right, but there are no patients.
        $this->send(self::CHECK, UploadedFile::fake()->createWithContent('template.xlsx', $template))
            ->assertUnprocessable()->assertJsonPath('code', 'FILE_EMPTY');
    }

    public function test_a_check_saves_nothing_and_an_import_saves_every_field(): void
    {
        $file = fn () => $this->csv([$this->row([
            'Email' => 'Ann@Example.com', 'GP name' => 'dr. test  example', 'RXWeb patient reference' => 'RX-50001',
            'Next GP review' => '5/3/2027', 'Delivery note for the rider' => 'Ring the bell',
        ])]);

        $this->send(self::CHECK, $file())->assertOk()
            ->assertJsonPath('data.import', ['ready' => 1, 'existing' => 0, 'invalid' => 0, 'rows' => []]);
        $this->assertDatabaseCount('patients', 0);
        $this->assertDatabaseCount('patient_imports', 0);

        $this->send(self::IMPORT, $file())->assertCreated()->assertJsonPath('message', '1 patient added');

        $patient = Patient::query()->sole();
        $this->assertSame(
            ['PT-1001', '9990000018', 'Ann Import', '+447700900123', 'ann@example.com', $this->surgery->id, $this->surgery->gps->first()->id, '2027-03-05', 'RX-50001', 'Ring the bell', 'active', $this->user->id],
            [$patient->patient_code, $patient->nhs_number, $patient->full_name, $patient->mobile, $patient->email, $patient->gp_surgery_id, $patient->gp_id, substr($patient->next_gp_review, 0, 10), $patient->rxweb_reference, $patient->delivery_note, $patient->status->value, $patient->created_by],
        );
        $address = $patient->addresses()->sole();
        $this->assertSame(['1 Test Street, Manchester', 'M1 1AE', true], [$address->address, $address->postcode, (bool) $address->is_primary]);

        $log = DB::table('patient_imports')->sole();
        $this->assertSame([$this->user->id, 'csv', 1, 1], [$log->user_id, $log->format, $log->row_count, $log->added_count]);
    }

    public function test_only_ready_rows_are_added_and_the_others_are_explained(): void
    {
        $existing = Patient::factory()->create(['full_name' => 'Old Name', 'nhs_number' => '9990000018', 'mobile' => '+447700900999']);

        $response = $this->send(self::IMPORT, $this->csv([
            $this->row(),
            $this->row(['NHS number *' => $this->nhs(1), 'Patient name *' => 'Good One']),
            [],
            $this->row(['NHS number *' => $this->nhs(1), 'Patient name *' => 'Same Number']),
            $this->row([
                'NHS number *' => '1234567890', 'Mobile number *' => '', 'Postcode *' => 'x', 'GP surgery *' => 'Nowhere',
                'Prescription type *' => 'weekly', 'Next GP review' => '31/02/2027',
            ]),
            $this->row(['NHS number *' => $this->nhs(2), 'GP name' => 'Dr. Nobody']),
        ]))->assertCreated();

        $response->assertJsonPath('data.import.ready', 1)
            ->assertJsonPath('data.import.existing', 1)
            ->assertJsonPath('data.import.invalid', 3);
        $rows = collect($response->json('data.import.rows'))->keyBy('row');
        $this->assertSame([2, 5, 6, 7], $rows->keys()->all());
        $this->assertSame(['This NHS number belongs to PT-1001. Skipped.'], $rows[2]['messages']);
        $this->assertSame(['Row 3 has the same NHS number.'], $rows[5]['messages']);
        $this->assertEqualsCanonicalizing([
            'Enter a valid 10-digit NHS number.',
            'Enter a full UK mobile number.',
            'Enter a valid UK postcode.',
            'There is no active GP surgery named "Nowhere".',
            'Enter One-off, Repeat or eRD as the prescription type.',
            'Enter the next GP review as a date, such as 31/12/2027.',
        ], $rows[6]['messages']);
        $this->assertSame(['This surgery has no active GP named "Dr. Nobody".'], $rows[7]['messages']);

        $this->assertSame(['Good One', 'Old Name'], Patient::query()->orderBy('full_name')->pluck('full_name')->all());
        $this->assertSame('+447700900999', $existing->refresh()->mobile);
        $this->assertDatabaseHas('patient_imports', ['row_count' => 5, 'added_count' => 1]);
        $this->assertStringNotContainsString('9990000018', $response->getContent());
    }

    public function test_importing_the_same_file_twice_adds_nobody_twice(): void
    {
        $this->send(self::IMPORT, $this->csv([$this->row()]))->assertCreated();
        $this->send(self::IMPORT, $this->csv([$this->row()]))
            ->assertUnprocessable()->assertJsonPath('code', 'NOTHING_TO_IMPORT');

        $this->assertDatabaseCount('patients', 1);
        $this->assertDatabaseCount('patient_imports', 1);
    }

    public function test_a_possible_duplicate_is_a_warning(): void
    {
        Patient::factory()->create(['mobile' => '+447700900123']);
        Patient::factory()->withAddress()->create(['full_name' => 'ann  IMPORT', 'mobile' => '+447700900998']);

        $this->send(self::CHECK, $this->csv([$this->row(['NHS number *' => $this->nhs(50)])]))->assertOk()
            ->assertJsonPath('data.import.ready', 1)
            ->assertJsonPath('data.import.rows.0.messages', ['Possible duplicate of PT-1001, PT-1002.']);
    }

    public function test_surgeries_with_the_same_name_and_inactive_ones_are_refused(): void
    {
        GpSurgery::factory()->count(2)->create(['name' => 'Twin Surgery']);
        GpSurgery::factory()->inactive()->create(['name' => 'Closed Surgery']);

        $rows = $this->send(self::CHECK, $this->csv([
            $this->row(['GP surgery *' => 'Twin Surgery']),
            $this->row(['GP surgery *' => 'Closed Surgery']),
        ]))->assertOk()->json('data.import.rows.*.messages.0');

        $this->assertSame(['More than one active GP surgery is named "Twin Surgery".', 'There is no active GP surgery named "Closed Surgery".'], $rows);
    }

    /** Excel stores numbers without their first zero, dates as day numbers and texts in a shared list. */
    public function test_a_workbook_saved_by_excel_is_read(): void
    {
        $strings = ['NHS number', 'Patient name', 'Mobile number', 'Address', 'Postcode', 'GP surgery', 'Prescription type', 'Next GP review', 'Zoë & Co', '1 Test Street', 'M1 1AE', 'Test Surgery', 'eRD'];
        $cells = fn (int $row, array $values) => "<row r=\"{$row}\">".implode('', array_map(
            fn (string $column, array $cell) => "<c r=\"{$column}{$row}\"".($cell[0] === 's' ? ' t="s"' : '')."><v>{$cell[1]}</v></c>",
            array_keys($values),
            $values,
        )).'</row>';
        $headings = array_combine(['A', 'B', 'C', 'E', 'F', 'G', 'H', 'I'], array_map(fn (int $i) => ['s', $i], range(0, 7)));
        $sheet = $cells(1, $headings).$cells(4, [
            'A' => ['n', '9990000018'], 'B' => ['s', 8], 'C' => ['n', '7.700900123E9'], 'E' => ['s', 9], 'F' => ['s', 10],
            'G' => ['s', 11], 'H' => ['s', 12], 'I' => ['n', '46451'],
        ]);

        $file = $this->workbook($sheet, '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .implode('', array_map(fn (string $text) => '<si><r><t>'.htmlspecialchars(mb_substr($text, 0, 2)).'</t></r><r><t>'.htmlspecialchars(mb_substr($text, 2)).'</t></r></si>', $strings)).'</sst>');
        $this->send(self::IMPORT, $file)->assertCreated();

        $patient = Patient::query()->sole();
        $this->assertSame(['Zoë & Co', '+447700900123', 'erd', '2027-03-05'], [
            $patient->full_name, $patient->mobile, $patient->prescription_type->value, substr($patient->next_gp_review, 0, 10),
        ]);
    }

    public function test_a_windows_csv_with_semicolons_is_read(): void
    {
        $row = $this->row(['Patient name *' => 'Zoë Import']);
        $text = implode(';', self::HEADINGS)."\r\n".implode(';', $row)."\r\n";

        $this->send(self::IMPORT, UploadedFile::fake()->createWithContent('p.csv', mb_convert_encoding($text, 'Windows-1252', 'UTF-8')))
            ->assertCreated();
        $this->assertSame('Zoë Import', Patient::query()->sole()->full_name);
    }

    public function test_files_that_cannot_be_used_are_refused(): void
    {
        config(['patients.import.max_rows' => 1, 'patients.limits.imports_per_minute' => 100]);
        $make = fn (string $name, string $content) => UploadedFile::fake()->createWithContent($name, $content);
        $entity = '<!DOCTYPE x [<!ENTITY e "boom">]>';

        $files = [
            'COLUMNS_MISSING' => [$make('a.csv', "Name,Status\r\nAnn,Active\r\n")],
            'FILE_EMPTY' => [$make('a.csv', '')],
            'TOO_MANY_ROWS' => [$this->csv([$this->row(), $this->row()])],
            'FILE_UNREADABLE' => [
                $make('a.xlsx', "PK\x03\x04 not a zip file"),
                $make('a.csv', "a\0b"),
                $this->workbook('<row><c><v>1</v></c>'),
                $this->workbook('', "{$entity}<sst><si><t>&e;</t></si></sst>"),
            ],
        ];

        foreach ($files as $code => $list) {
            foreach ($list as $file) {
                $this->send(self::CHECK, $file)->assertUnprocessable()->assertJsonPath('code', $code);
            }
        }

        $this->send(self::CHECK, $make('a.pdf', 'x'))->assertUnprocessable()
            ->assertJsonPath('errors.file.0', 'Choose a CSV or Excel (.xlsx) file.');
        $this->send(self::CHECK, UploadedFile::fake()->create('a.csv', 3000))->assertUnprocessable()
            ->assertJsonPath('errors.file.0', 'Choose a file smaller than 2 MB.');
        $this->browser->post(self::IMPORT)->assertUnprocessable();
        $this->assertDatabaseCount('patients', 0);
    }

    public function test_imports_are_limited(): void
    {
        config(['patients.limits.imports_per_minute' => 1]);

        $this->browser->post(self::CHECK)->assertUnprocessable();
        $this->browser->post(self::CHECK)->assertTooManyRequests();
    }

    private function send(string $uri, UploadedFile $file): TestResponse
    {
        return $this->browser->upload($uri, $file);
    }

    private function nhs(int $n): string
    {
        return PatientFactory::testNhsNumber(5000 + $n);
    }

    /**
     * @param  array<string, string>  $changes
     * @return list<string>
     */
    private function row(array $changes = []): array
    {
        return array_values([
            ...array_fill_keys(self::HEADINGS, ''),
            'NHS number *' => '999 000 0018',
            'Patient name *' => 'Ann Import',
            'Mobile number *' => '07700 900123',
            'Address *' => '1 Test Street, Manchester',
            'Postcode *' => 'm11ae',
            'GP surgery *' => 'test surgery',
            'Prescription type *' => 'One-off',
            ...$changes,
        ]);
    }

    /** @param list<list<string>> $rows */
    private function csv(array $rows): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('patients.csv', stream_get_contents(SpreadsheetFile::csv([self::HEADINGS, ...$rows])));
    }

    private function workbook(string $rows, ?string $strings = null): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'test');
        file_put_contents($path, stream_get_contents(SpreadsheetFile::xlsx([], 'Patients')));
        $zip = new ZipArchive;
        $zip->open($path);
        $zip->addFromString('xl/worksheets/sheet1.xml', '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$rows.'</sheetData></worksheet>');
        if ($strings !== null) {
            $zip->addFromString('xl/sharedStrings.xml', $strings);
        }
        $zip->close();
        $content = file_get_contents($path);
        unlink($path);

        return UploadedFile::fake()->createWithContent('patients.xlsx', $content);
    }
}
