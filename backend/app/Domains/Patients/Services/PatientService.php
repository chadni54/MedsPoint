<?php

namespace App\Domains\Patients\Services;

use App\Domains\ActivityLogs\Enums\ActivityAction;
use App\Domains\ActivityLogs\Services\ActivityRecorder;
use App\Domains\ActivityLogs\Support\ActivityRecord;
use App\Domains\Patients\Enums\ChangeSource;
use App\Domains\Patients\Enums\PatientStatus;
use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Models\PatientChange;
use App\Domains\Patients\Repositories\DuplicateRepository;
use App\Domains\Patients\Repositories\PatientAddressRepository;
use App\Domains\Patients\Repositories\PatientChangeRepository;
use App\Domains\Patients\Repositories\PatientRepository;
use App\Domains\Patients\Support\PatientFilters;
use App\Domains\Patients\Support\PatientProfile;
use App\Domains\Reminders\Services\ReminderStops;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use App\Shared\Support\NumberSequence;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Support\Facades\DB;

class PatientService
{
    /** Request field => its name in the change history. */
    private const HISTORY_FIELDS = [
        'nhs_number' => 'nhs_number',
        'full_name' => 'full_name',
        'mobile' => 'mobile',
        'email' => 'email',
        'gp_surgery_id' => 'gp_surgery',
        'gp_id' => 'gp',
        'prescription_type' => 'prescription_type',
        'next_gp_review' => 'next_gp_review',
        'rxweb_reference' => 'rxweb_reference',
        'delivery_note' => 'delivery_note',
        'reminders_allowed' => 'reminders_allowed',
    ];

    public function __construct(
        private readonly PatientRepository $patients,
        private readonly PatientAddressRepository $addresses,
        private readonly PatientChangeRepository $changes,
        private readonly DuplicateRepository $duplicates,
        private readonly GpSurgeryService $surgeries,
        private readonly ReminderStops $reminders,
        private readonly ActivityRecorder $activity,
    ) {}

    /** @return LengthAwarePaginator<int, Patient> */
    public function search(PatientFilters $filters, int $page): LengthAwarePaginator
    {
        return $this->patients->page($filters, $page, config('patients.list.per_page'));
    }

    /**
     * @param  Collection<int, Patient>  $patients
     * @return BaseCollection<string, list<string>> Patient ID => IDs of its possible duplicates.
     */
    public function possibleDuplicates(Collection $patients): BaseCollection
    {
        return $this->duplicates->forPatients($patients->modelKeys());
    }

    /** The ID of a linked record opens its main record. */
    public function profile(string $id): PatientProfile
    {
        $patient = $this->mainRecord($id)->load(['surgery', 'gp', 'addresses', 'addedBy']);
        $duplicateIds = $this->duplicates->forPatients([$patient->id])->get($patient->id, []);

        return new PatientProfile(
            $patient,
            $patient->linkedRecords()->with('addresses')->get(),
            $this->patients->findMany($duplicateIds),
        );
    }

    /** @return LengthAwarePaginator<int, PatientChange> Changes of the linked records are included. */
    public function changes(string $id, int $page): LengthAwarePaginator
    {
        return $this->changes->page($this->profileIds($id), $page, config('patients.changes.per_page'));
    }

    /** @return list<string> The main record first, then the records linked to it. */
    public function profileIds(string $id): array
    {
        return $this->mainRecord($id)->recordIds();
    }

    /** The patient to show, also an inactive one: a linked record stands for its main one. */
    public function currentRecord(string $id): Patient
    {
        return $this->mainRecord($id);
    }

    /**
     * For the modules that create orders, GP requests and deliveries: returns the record to
     * save on, or refuses because the patient is inactive.
     */
    public function forNewWork(string $id): Patient
    {
        $patient = $this->mainRecord($id);

        if (! $patient->isActive()) {
            throw new ApiException(
                'This patient is inactive. Make the patient active first.',
                409,
                errorCode: 'PATIENT_INACTIVE',
            );
        }

        return $patient;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  bool  $isImport  The import is one entry in the activity log, not one for each patient.
     */
    public function add(#[\SensitiveParameter] array $input, User $user, bool $isImport = false): Patient
    {
        return $this->refusingUsedNumber($input, fn () => DB::transaction(function () use ($input, $user, $isImport): Patient {
            $selection = $this->surgeries->checkSelection($input['gp_surgery_id'], $input['gp_id'] ?? null);
            $number = NumberSequence::next('patients');

            $patient = $this->patients->create([
                ...Arr::only($input, array_keys(self::HISTORY_FIELDS)),
                ...$selection,
                'code_number' => $number,
                'patient_code' => "PT-{$number}",
                'status' => PatientStatus::Active,
                'created_by' => $user->id,
            ]);

            $this->addresses->create($patient, [...$input['address'], 'is_primary' => true], $user);

            if (! $isImport) {
                $this->activity->record(ActivityAction::PatientsAdded, $user, new ActivityRecord($patient->patient_code, 'patient', $patient->id));
            }

            return $patient;
        }));
    }

    /**
     * Fields that are not in the input stay as they are.
     *
     * @param  int  $version  The version the person started from.
     * @param  array<string, mixed>  $input
     */
    public function edit(string $id, int $version, #[\SensitiveParameter] array $input, User $user): Patient
    {
        return $this->refusingUsedNumber($input, fn () => DB::transaction(function () use ($id, $version, $input, $user): Patient {
            $patient = $this->lockForEdit($id);

            if ($patient->version !== $version) {
                throw $this->versionConflict();
            }

            $patient->forceFill([
                ...Arr::only($input, array_keys(self::HISTORY_FIELDS)),
                ...$this->selection($patient, $input),
            ]);

            $changes = [
                ...$this->fieldChanges($patient),
                ...isset($input['address']) ? $this->editPrimaryAddress($patient, $input['address'], $user) : [],
            ];

            if ($changes !== []) {
                $this->saveChanges($patient, $user, ChangeSource::EditPatient, $changes);
            }

            return $patient;
        }));
    }

    public function changeStatus(string $id, PatientStatus $status, User $user): Patient
    {
        return DB::transaction(function () use ($id, $status, $user): Patient {
            $patient = $this->lockForEdit($id);
            $old = $patient->status;

            if ($old !== $status) {
                $patient->forceFill(['status' => $status]);
                $this->saveChanges($patient, $user, ChangeSource::ChangeStatus, [
                    'status' => [$old->label(), $status->label()],
                ]);

                // PAT-37: making the patient active again does not bring them back.
                if ($status === PatientStatus::Inactive) {
                    $this->reminders->closeForInactive($patient->recordIds(), $user);
                }
            }

            return $patient;
        });
    }

    /**
     * Call inside a transaction. The row stays locked until it ends. A linked record is
     * read-only: its main record is the one to change.
     */
    public function lockForEdit(string $id): Patient
    {
        $patient = $this->patients->lockOrFail($id);

        if ($patient->isLinked()) {
            throw new ApiException(
                "This record is linked to {$patient->mainRecord->patient_code}. Open that record.",
                409,
                errorCode: 'RECORD_LINKED',
            );
        }

        return $patient;
    }

    /**
     * Saves the patient with its next version, and the change history with it.
     *
     * @param  array<string, array{0: ?string, 1: ?string}>  $changes
     */
    public function saveChanges(
        Patient $patient,
        User $user,
        ChangeSource $source,
        #[\SensitiveParameter] array $changes,
    ): void {
        if (! $this->patients->saveNextVersion($patient, $user)) {
            throw $this->versionConflict();
        }

        $this->changes->record($patient, $user, $source, $changes);
    }

    private function mainRecord(string $id): Patient
    {
        $patient = $this->patients->findOrFail($id);

        return $patient->mainRecord ?? $patient;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{gp_surgery_id?: string, gp_id?: ?string}
     */
    private function selection(Patient $patient, array $input): array
    {
        if (! array_key_exists('gp_surgery_id', $input) && ! array_key_exists('gp_id', $input)) {
            return [];
        }

        $surgeryId = $input['gp_surgery_id'] ?? $patient->gp_surgery_id;
        // A GP belongs to one surgery, so a new surgery clears the old GP.
        $currentGpId = $surgeryId === $patient->gp_surgery_id ? $patient->gp_id : null;

        return $this->surgeries->checkSelection(
            $surgeryId,
            array_key_exists('gp_id', $input) ? $input['gp_id'] : $currentGpId,
            $patient,
        );
    }

    /** @return array<string, array{0: ?string, 1: ?string}> */
    private function fieldChanges(Patient $patient): array
    {
        $changes = [];

        foreach (self::HISTORY_FIELDS as $column => $field) {
            if ($patient->isDirty($column)) {
                $changes[$field] = [
                    $this->historyValue($column, $patient->getRawOriginal($column)),
                    $this->historyValue($column, $patient->getAttributes()[$column]),
                ];
            }
        }

        return $changes;
    }

    /** The history keeps names, because a surgery can be renamed later. */
    private function historyValue(string $column, #[\SensitiveParameter] string|int|bool|null $value): ?string
    {
        return match ($column) {
            'gp_surgery_id' => $this->surgeries->surgeryName($value),
            'gp_id' => $this->surgeries->gpName($value),
            'reminders_allowed' => $value ? 'Yes' : 'No',
            default => $value,
        };
    }

    /**
     * @param  array{address: string, postcode: string}  $input
     * @return array<string, array{0: ?string, 1: ?string}>
     */
    private function editPrimaryAddress(Patient $patient, array $input, User $user): array
    {
        $address = $this->addresses->primary($patient);

        if ($address === null) {
            $this->addresses->create($patient, [...$input, 'is_primary' => true], $user);

            return ['address' => [null, $input['address']], 'postcode' => [null, $input['postcode']]];
        }

        $address->forceFill($input);
        $changes = [];

        foreach (array_keys($address->getDirty()) as $column) {
            $changes[$column] = [$address->getOriginal($column), $address->getAttribute($column)];
        }

        $this->addresses->save($address);

        return $changes;
    }

    /**
     * The unique index decides whether an NHS number is used, so that two people saving at
     * the same moment cannot both succeed.
     *
     * @param  array<string, mixed>  $input
     * @param  Closure(): Patient  $save
     */
    private function refusingUsedNumber(#[\SensitiveParameter] array $input, Closure $save): Patient
    {
        try {
            return $save();
        } catch (UniqueConstraintViolationException $e) {
            $other = isset($input['nhs_number']) ? $this->patients->findByNhsNumber($input['nhs_number']) : null;

            if ($other === null) {
                throw $e;
            }

            $message = "This NHS number belongs to {$other->patient_code}. Open that record.";

            // Without $e as the previous exception: its message contains the number.
            throw new ApiException($message, 409, [
                'nhs_number' => [$message],
                'patient' => ['id' => $other->id, 'patient_code' => $other->patient_code],
            ], errorCode: 'NHS_NUMBER_USED');
        }
    }

    private function versionConflict(): ApiException
    {
        return new ApiException(
            'This patient was changed by someone else. Reload the page to see the latest details.',
            409,
            errorCode: 'VERSION_CONFLICT',
        );
    }
}
