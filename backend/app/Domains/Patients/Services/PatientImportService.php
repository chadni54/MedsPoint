<?php

namespace App\Domains\Patients\Services;

use App\Domains\Patients\Enums\ExportFormat;
use App\Domains\Patients\Enums\ImportRowStatus;
use App\Domains\Patients\Enums\PrescriptionType;
use App\Domains\Patients\Models\Gp;
use App\Domains\Patients\Models\GpSurgery;
use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Repositories\PatientImportRepository;
use App\Domains\Patients\Requests\StorePatientRequest;
use App\Domains\Patients\Support\PatientFileColumns;
use App\Domains\Patients\Support\PatientImportRow;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use App\Shared\Support\SpreadsheetFile;
use App\Shared\Support\SpreadsheetReader;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/** Adds many patients from a file, with the rules of the Add patient form. */
class PatientImportService
{
    public function __construct(
        private readonly PatientImportRepository $imports,
        private readonly PatientService $patients,
        private readonly GpSurgeryService $surgeries,
    ) {}

    /** @return resource An open temporary Excel file with only the headings. */
    public function template()
    {
        return SpreadsheetFile::xlsx([array_keys(PatientFileColumns::ALL)], 'Patients');
    }

    /**
     * Saves nothing. The result says what import would do with each row.
     *
     * @return Collection<int, PatientImportRow>
     */
    public function check(string $path): Collection
    {
        $surgeries = $this->surgeries->all()->where('is_active', true)->groupBy(fn (GpSurgery $surgery) => $this->nameKey($surgery->name));
        $request = new StorePatientRequest;
        $rules = $request->rules();
        $messages = [
            'gp_surgery_id.*' => 'Enter the GP surgery.',
            'prescription_type.*' => 'Enter One-off, Repeat or eRD as the prescription type.',
            'next_gp_review.*' => 'Enter the next GP review as a date, such as 31/12/2027.',
            'rxweb_reference.max' => 'Use 30 characters or fewer for the RXWeb patient reference.',
            'delivery_note.max' => 'Use 250 characters or fewer for the delivery note.',
            'full_name.max' => 'Use 120 characters or fewer for the patient name.',
            'address.address.max' => 'Use 250 characters or fewer for the address.',
        ] + $request->messages();

        $rows = collect($this->read($path))->map(function (array $cells, int $number) use ($surgeries, $request, $rules, $messages): PatientImportRow {
            [$selection, $selectionErrors] = $this->gpSelection($cells['gp_surgery'], $cells['gp'], $surgeries);
            $input = [...$this->patientInput($cells), ...$selection];
            $row = new PatientImportRow($number, [...$input, ...$request->normalize($input)]);
            $errors = [
                ...Arr::except(Validator::make($row->input, $rules, $messages)->errors()->messages(), array_keys($selectionErrors)),
                ...$selectionErrors,
            ];

            if ($errors !== []) {
                $row->mark(ImportRowStatus::Invalid, ...Arr::flatten($errors));
            }

            return $row;
        })->values();

        $this->findUsedNumbers($rows);
        $this->findPossibleDuplicates($rows);

        return $rows;
    }

    /**
     * Checks the file again, because patients may have been added since the first check, and
     * saves the rows that are ready. They are saved together or not at all.
     *
     * @return Collection<int, PatientImportRow> A row that is still ready was added.
     */
    public function import(string $path, ExportFormat $format, User $user): Collection
    {
        $rows = $this->check($path);
        $ready = $rows->filter(fn (PatientImportRow $row) => $row->is(ImportRowStatus::Ready));

        DB::transaction(function () use ($rows, $ready, $format, $user): void {
            foreach ($ready as $row) {
                try {
                    $this->patients->add($row->input, $user, isImport: true);
                } catch (ApiException|UniqueConstraintViolationException) {
                    // Somebody added this patient a moment ago.
                    $row->mark(ImportRowStatus::Existing, 'A patient with this NHS number was just added. Skipped.');
                }
            }

            $added = $ready->filter(fn (PatientImportRow $row) => $row->is(ImportRowStatus::Ready))->count();

            if ($added === 0) {
                throw new ApiException('This file has no new patients to add.', 422, errorCode: 'NOTHING_TO_IMPORT');
            }

            $this->imports->record($user, $format, $rows->count(), $added);
        });

        return $rows;
    }

    /** @return array<int, array<string, ?string>> Row number => field => text, or null when empty. */
    private function read(string $path): array
    {
        $max = config('patients.import.max_rows');
        $columns = null;
        $rows = [];

        foreach (SpreadsheetReader::rows($path) as $number => $cells) {
            if (array_filter($cells, fn (string $cell) => $cell !== '') === []) {
                continue;
            }

            if ($columns === null) {
                $columns = $this->columns($cells);

                continue;
            }

            if (count($rows) === $max) {
                throw new ApiException("This file has more than {$max} patients. Split it into smaller files.", 422, errorCode: 'TOO_MANY_ROWS');
            }

            $rows[$number] = array_map(
                fn (?int $column) => $column === null || ($cells[$column] ?? '') === '' ? null : $cells[$column],
                $columns,
            );
        }

        if ($rows === []) {
            throw new ApiException('This file has no patients.', 422, errorCode: 'FILE_EMPTY');
        }

        return $rows;
    }

    /**
     * The columns can be in any order, and others are ignored.
     *
     * @param  array<int, string>  $headings
     * @return array<string, ?int> Field => column.
     */
    private function columns(array $headings): array
    {
        $found = [];

        foreach ($headings as $column => $heading) {
            $found[$this->headingKey($heading)] ??= $column;
        }

        $columns = [];
        $missing = [];

        foreach (PatientFileColumns::ALL as $heading => $field) {
            $columns[$field] = $found[$this->headingKey($heading)] ?? null;

            if ($columns[$field] === null && str_ends_with($heading, '*')) {
                $missing[] = rtrim($heading, ' *');
            }
        }

        if ($missing !== []) {
            throw new ApiException(
                'These columns are missing: '.implode(', ', $missing).'. Download the template to see every column.',
                422,
                errorCode: 'COLUMNS_MISSING',
            );
        }

        return $columns;
    }

    private function headingKey(string $heading): string
    {
        return rtrim($this->nameKey($heading), ' *');
    }

    /**
     * @param  array<string, ?string>  $cells
     * @return array<string, mixed>
     */
    private function patientInput(#[\SensitiveParameter] array $cells): array
    {
        return [
            ...Arr::only($cells, ['nhs_number', 'full_name', 'email', 'rxweb_reference', 'delivery_note']),
            // Excel drops the first zero of a number.
            'mobile' => preg_replace('/\A(?=7[\d\s]{9,}\z)/', '0', $cells['mobile'] ?? '') ?: null,
            'address' => Arr::only($cells, ['address', 'postcode']),
            'prescription_type' => $this->prescriptionType($cells['prescription_type']),
            'next_gp_review' => $this->date($cells['next_gp_review']),
        ];
    }

    private function prescriptionType(?string $text): ?string
    {
        $key = fn (string $value) => preg_replace('/[^a-z]/', '', Str::lower($value));

        foreach ($text === null ? [] : PrescriptionType::cases() as $type) {
            if ($key($text) === $key($type->value)) {
                return $type->value;
            }
        }

        return $text;
    }

    /** UK dates, and the day numbers that Excel stores. Anything else is left for the rules to refuse. */
    private function date(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }

        if (preg_match('/\A(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{4})\z/', $text, $part) === 1) {
            return sprintf('%04d-%02d-%02d', $part[3], $part[2], $part[1]);
        }

        // Day 1 is 1 January 1900.
        return preg_match('/\A\d{5}\z/', $text) === 1
            ? Carbon::create(1899, 12, 30)->addDays((int) $text)->toDateString()
            : $text;
    }

    /**
     * Surgeries and GPs are found by name and never created. Names may repeat, so a name that
     * fits two of them is refused.
     *
     * @param  Collection<string, Collection<int, GpSurgery>>  $surgeries  Active ones by name.
     * @return array{array{gp_surgery_id: ?string, gp_id: ?string}, array<string, string>}
     */
    private function gpSelection(?string $surgeryName, ?string $gpName, Collection $surgeries): array
    {
        $none = ['gp_surgery_id' => null, 'gp_id' => null];

        if ($surgeryName === null) {
            return [$none, []];
        }

        $matches = $surgeries->get($this->nameKey($surgeryName), collect());

        if ($matches->count() !== 1) {
            return [$none, ['gp_surgery_id' => $matches->isEmpty()
                ? "There is no active GP surgery named \"{$this->short($surgeryName)}\"."
                : "More than one active GP surgery is named \"{$this->short($surgeryName)}\"."]];
        }

        $selection = ['gp_surgery_id' => $matches->first()->id, 'gp_id' => null];

        if ($gpName === null) {
            return [$selection, []];
        }

        $gps = $matches->first()->gps->filter(
            fn (Gp $gp) => $gp->is_active && $this->nameKey($gp->full_name) === $this->nameKey($gpName),
        );

        if ($gps->count() !== 1) {
            return [$selection, ['gp_id' => $gps->isEmpty()
                ? "This surgery has no active GP named \"{$this->short($gpName)}\"."
                : "This surgery has more than one active GP named \"{$this->short($gpName)}\"."]];
        }

        return [[...$selection, 'gp_id' => $gps->first()->id], []];
    }

    /** @param Collection<int, PatientImportRow> $rows */
    private function findUsedNumbers(Collection $rows): void
    {
        $ready = $rows->filter(fn (PatientImportRow $row) => $row->is(ImportRowStatus::Ready));
        $codes = $this->imports->codesByNhsNumber($ready->pluck('input.nhs_number')->all());
        $firstRows = [];

        foreach ($ready as $row) {
            $number = $row->input['nhs_number'];

            if ($codes->has($number)) {
                $row->mark(ImportRowStatus::Existing, "This NHS number belongs to {$codes[$number]}. Skipped.");
            } elseif (isset($firstRows[$number])) {
                $row->mark(ImportRowStatus::Invalid, "Row {$firstRows[$number]} has the same NHS number.");
            } else {
                $firstRows[$number] = $row->number;
            }
        }
    }

    /**
     * Only a warning: a family can share a mobile number.
     *
     * @param  Collection<int, PatientImportRow>  $rows
     */
    private function findPossibleDuplicates(Collection $rows): void
    {
        $ready = $rows->filter(fn (PatientImportRow $row) => $row->is(ImportRowStatus::Ready));
        $nameKey = fn (PatientImportRow $row) => Patient::nameKey($row->input['full_name']);
        $byMobile = $this->imports->codesByMobile($ready->pluck('input.mobile')->all());
        $byName = $this->imports->codesByNameAndPostcode($ready->map($nameKey)->values()->all());

        foreach ($ready as $row) {
            $codes = $byMobile->get($row->input['mobile'], collect())
                ->merge($byName->get("{$nameKey($row)}|{$row->input['address']['postcode']}", []))
                ->unique();

            if ($codes->isNotEmpty()) {
                $row->mark(ImportRowStatus::Ready, "Possible duplicate of {$codes->take(3)->implode(', ')}.");
            }
        }
    }

    private function nameKey(string $name): string
    {
        return Str::lower(Str::squish($name));
    }

    private function short(string $text): string
    {
        return Str::limit($text, 60);
    }
}
