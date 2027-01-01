<?php

namespace App\Domains\Patients\Services;

use App\Domains\ActivityLogs\Enums\ActivityAction;
use App\Domains\ActivityLogs\Services\ActivityRecorder;
use App\Domains\ActivityLogs\Support\ActivityRecord;
use App\Domains\Patients\Enums\ChangeSource;
use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Repositories\DuplicateRepository;
use App\Domains\Patients\Repositories\PatientRepository;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class PatientLinkService
{
    public function __construct(
        private readonly PatientRepository $records,
        private readonly PatientService $patients,
        private readonly DuplicateRepository $duplicates,
        private readonly ActivityRecorder $activity,
    ) {}

    /** The older record becomes the main one, whichever was named first. Returns the main record. */
    public function link(string $id, string $otherId, User $user): Patient
    {
        return DB::transaction(function () use ($id, $otherId, $user): Patient {
            [$main, $duplicate] = $this->lockBoth($id, $otherId);

            if ($main->isLinked() || $duplicate->isLinked()) {
                throw new ApiException(
                    'One of these records is already linked. Undo that link first.',
                    409,
                    errorCode: 'RECORD_LINKED',
                );
            }

            if ($duplicate->linkedRecords()->exists()) {
                throw new ApiException(
                    "Other records are linked to {$duplicate->patient_code}. Undo those links first.",
                    409,
                    errorCode: 'RECORD_HAS_LINKS',
                );
            }

            $duplicate->forceFill(['linked_to_patient_id' => $main->id]);
            $this->saveBoth($main, $duplicate, $user, ChangeSource::LinkRecords, isLinked: true);

            return $main;
        });
    }

    /** @param string $id The linked record, not its main record. */
    public function undo(string $id, User $user): Patient
    {
        return DB::transaction(function () use ($id, $user): Patient {
            $mainId = $this->records->findOrFail($id)->linked_to_patient_id;

            if ($mainId === null) {
                throw $this->notLinked();
            }

            [$main, $duplicate] = $this->lockBoth($id, $mainId);

            // Read again now that both are locked: somebody else may have undone it.
            if ($duplicate->linked_to_patient_id !== $main->id) {
                throw $this->notLinked();
            }

            $duplicate->forceFill(['linked_to_patient_id' => null]);
            $this->saveBoth($main, $duplicate, $user, ChangeSource::UndoLink, isLinked: false);

            return $duplicate;
        });
    }

    /** The "Duplicate" flag does not come back for this pair. */
    public function markNotDuplicate(string $id, string $otherId, User $user): void
    {
        DB::transaction(function () use ($id, $otherId, $user): void {
            [$one, $other] = $this->lockBoth($id, $otherId);
            $this->duplicates->dismiss($one, $other, $user);
            $this->activity->record(ActivityAction::PatientsNotDuplicate, $user, new ActivityRecord("{$one->patient_code}, {$other->patient_code}", 'patient', $one->id));
        });
    }

    /** @return Collection<int, Patient> Two records, the older one first. */
    private function lockBoth(string $id, string $otherId): Collection
    {
        $records = $this->records->lockPair($id, $otherId);

        if ($records->count() !== 2) {
            throw (new ModelNotFoundException)->setModel(Patient::class);
        }

        return $records;
    }

    /** Both records keep the event in their own history, also after the link is undone. */
    private function saveBoth(Patient $main, Patient $duplicate, User $user, ChangeSource $source, bool $isLinked): void
    {
        $values = fn (string $code): array => $isLinked ? [null, $code] : [$code, null];

        $this->patients->saveChanges($main, $user, $source, ['linked_record' => $values($duplicate->patient_code)]);
        $this->patients->saveChanges($duplicate, $user, $source, ['linked_to' => $values($main->patient_code)]);
        $this->activity->record(
            $isLinked ? ActivityAction::PatientsLinked : ActivityAction::PatientsUnlinked,
            $user,
            new ActivityRecord($main->patient_code, 'patient', $main->id),
            ['linked_record' => $values($duplicate->patient_code)],
        );
    }

    private function notLinked(): ApiException
    {
        return new ApiException('This record is not linked to another one.', 409, errorCode: 'RECORD_NOT_LINKED');
    }
}
