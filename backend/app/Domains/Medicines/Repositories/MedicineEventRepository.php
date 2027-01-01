<?php

namespace App\Domains\Medicines\Repositories;

use App\Domains\ActivityLogs\Enums\ActivityAction;
use App\Domains\ActivityLogs\Services\ActivityRecorder;
use App\Domains\ActivityLogs\Support\ActivityRecord;
use App\Domains\Medicines\Enums\MedicineEventType;
use App\Domains\Medicines\Models\Medicine;
use App\Domains\Medicines\Models\MedicineEvent;
use App\Models\User;

class MedicineEventRepository
{
    public function __construct(private readonly ActivityRecorder $activity) {}

    /**
     * Call inside the transaction that saves the change.
     *
     * @param  array<string, array{old: mixed, new: mixed}>  $changes  By field.
     */
    public function record(Medicine $medicine, MedicineEventType $event, User $user, array $changes): void
    {
        (new MedicineEvent)->forceFill([
            'medicine_id' => $medicine->id,
            'event' => $event,
            'details' => $changes,
            'done_by' => $user->id,
        ])->save();

        $action = match ($event) {
            MedicineEventType::Added => ActivityAction::MedicinesAdded,
            MedicineEventType::Edited => ActivityAction::MedicinesChanged,
        };
        $this->activity->record($action, $user, new ActivityRecord($medicine->product_code, 'medicine', $medicine->id), $changes);
    }
}
