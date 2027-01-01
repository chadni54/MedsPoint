<?php

namespace App\Domains\Patients\Repositories;

use App\Domains\ActivityLogs\Enums\ActivityAction;
use App\Domains\ActivityLogs\Services\ActivityRecorder;
use App\Domains\ActivityLogs\Support\ActivityRecord;
use App\Domains\Patients\Enums\ChangeSource;
use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Models\PatientChange;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

/** The change history. It can only be added to and read. */
class PatientChangeRepository
{
    public function __construct(private readonly ActivityRecorder $activity) {}

    /**
     * Call inside the transaction that saves the change.
     *
     * @param  array<string, array{0: ?string, 1: ?string}>  $changes  Field => [old value, new value].
     */
    public function record(
        Patient $patient,
        User $user,
        ChangeSource $source,
        #[\SensitiveParameter] array $changes,
    ): void {
        foreach ($changes as $field => [$old, $new]) {
            (new PatientChange)->forceFill([
                'patient_id' => $patient->id,
                'field' => $field,
                'old_value' => $old,
                'new_value' => $new,
                'changed_by_type' => PatientChange::BY_USER,
                'changed_by' => $user->id,
                'source' => $source->value,
            ])->save();
        }

        $action = match ($source) {
            ChangeSource::EditPatient => ActivityAction::PatientsChanged,
            ChangeSource::ChangeStatus => ActivityAction::PatientsStatusChanged,
            ChangeSource::AddAddress => ActivityAction::PatientsAddressAdded,
            ChangeSource::EditAddress => ActivityAction::PatientsAddressChanged,
            ChangeSource::RemoveAddress => ActivityAction::PatientsAddressRemoved,
            // These change two records. PatientLinkService writes one entry for both.
            ChangeSource::LinkRecords, ChangeSource::UndoLink => null,
        };

        if ($action !== null) {
            $this->activity->record($action, $user, new ActivityRecord($patient->patient_code, 'patient', $patient->id), $changes);
        }
    }

    /**
     * @param  list<string>  $patientIds
     * @return LengthAwarePaginator<int, PatientChange> Newest first.
     */
    public function page(array $patientIds, int $page, int $perPage): LengthAwarePaginator
    {
        return PatientChange::query()
            ->whereIn('patient_id', $patientIds)
            ->with(['user:id,full_name', 'patient:id,patient_code'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', $page);
    }
}
