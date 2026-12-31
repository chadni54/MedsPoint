<?php

namespace App\Domains\Patients\Services;

use App\Domains\Patients\Enums\ExportFormat;
use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Repositories\PatientExportRepository;
use App\Domains\Patients\Repositories\PatientRepository;
use App\Domains\Patients\Support\NhsNumber;
use App\Domains\Patients\Support\PatientFilters;
use App\Domains\Patients\Support\UkMobile;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use App\Shared\Support\SpreadsheetFile;
use Generator;

class PatientExportService
{
    /** The columns of the list. "Next reminder" joins when the Reminders module exists. */
    private const HEADINGS = ['Patient ID', 'Name', 'NHS number', 'Contact number', 'GP', 'Prescription type', 'Status'];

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

        $this->exports->record($user, $format, $filters, $rowCount);

        return $file;
    }

    /** @return Generator<int, list<string>> Counts the patients it has written. */
    private function rows(PatientFilters $filters, bool $showsNhsNumber, int &$rowCount): Generator
    {
        yield self::HEADINGS;

        foreach ($this->patients->each($filters) as $patient) {
            $rowCount++;

            yield $this->row($patient, $showsNhsNumber);
        }
    }

    /** @return list<string> */
    private function row(Patient $patient, bool $showsNhsNumber): array
    {
        $nhsNumber = $showsNhsNumber ? $patient->nhs_number : NhsNumber::mask($patient->nhs_number);

        return [
            $patient->patient_code,
            $patient->full_name,
            // Spaces keep Excel from reading these two as numbers and dropping a zero.
            preg_replace('/\A(.{3})(.{3})(.{4})\z/', '$1 $2 $3', $nhsNumber),
            UkMobile::display($patient->mobile),
            $patient->gp?->full_name ?? $patient->surgery->name,
            $patient->prescription_type->label(),
            $patient->status->label(),
        ];
    }
}
