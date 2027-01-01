<?php

namespace App\Domains\Patients\Services;

use App\Domains\Patients\Enums\ExportFormat;
use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Repositories\PatientExportRepository;
use App\Domains\Patients\Repositories\PatientRepository;
use App\Domains\Patients\Support\NhsNumber;
use App\Domains\Patients\Support\PatientFileColumns;
use App\Domains\Patients\Support\PatientFilters;
use App\Domains\Patients\Support\UkMobile;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use App\Shared\Support\SpreadsheetFile;
use Generator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PatientExportService
{
    /** After the columns of the import template. Import ignores them. */
    private const EXTRA_HEADINGS = ['Patient ID', 'Status'];

    public function __construct(
        private readonly PatientRepository $patients,
        private readonly PatientExportRepository $exports,
    ) {}

    /**
     * Returns an open temporary file. The system removes it when it is closed, or when the
     * request ends, so no export stays on the server.
     *
     * @return resource
     */
    public function export(PatientFilters $filters, ExportFormat $format, bool $showsNhsNumber, User $user)
    {
        $rowCount = 0;
        $rows = $this->rows($filters, $showsNhsNumber, $rowCount);

        $file = match ($format) {
            ExportFormat::Csv => SpreadsheetFile::csv($rows),
            ExportFormat::Xlsx => SpreadsheetFile::xlsx($rows, 'Patients'),
        };

        if ($rowCount === 0) {
            throw new ApiException('No patients match these filters.', 422, errorCode: 'NOTHING_TO_EXPORT');
        }

        DB::transaction(fn () => $this->exports->record($user, $format, $filters, $rowCount));

        return $file;
    }

    /** @return Generator<int, list<string>> Counts the patients it has written. */
    private function rows(PatientFilters $filters, bool $showsNhsNumber, int &$rowCount): Generator
    {
        yield [...array_keys(PatientFileColumns::ALL), ...self::EXTRA_HEADINGS];

        foreach ($this->patients->each($filters) as $patient) {
            $rowCount++;

            yield $this->row($patient, $showsNhsNumber);
        }
    }

    /** @return list<string> */
    private function row(Patient $patient, bool $showsNhsNumber): array
    {
        $nhsNumber = $showsNhsNumber ? $patient->nhs_number : NhsNumber::mask($patient->nhs_number);

        $address = $patient->addresses->first();

        $values = [
            // Spaces keep Excel from reading these two as numbers and dropping a zero.
            'nhs_number' => preg_replace('/\A(.{3})(.{3})(.{4})\z/', '$1 $2 $3', $nhsNumber),
            'mobile' => UkMobile::display($patient->mobile),
            'full_name' => $patient->full_name,
            'email' => $patient->email,
            'address' => $address?->address,
            'postcode' => $address?->postcode,
            'gp_surgery' => $patient->surgery->name,
            'gp' => $patient->gp?->full_name,
            'prescription_type' => $patient->prescription_type->label(),
            'rxweb_reference' => $patient->rxweb_reference,
            'next_gp_review' => $patient->next_gp_review === null ? null : Carbon::parse($patient->next_gp_review)->format('d/m/Y'),
            'delivery_note' => $patient->delivery_note,
        ];

        return [
            ...array_map(fn (string $field) => (string) $values[$field], array_values(PatientFileColumns::ALL)),
            $patient->patient_code,
            $patient->status->label(),
        ];
    }
}
