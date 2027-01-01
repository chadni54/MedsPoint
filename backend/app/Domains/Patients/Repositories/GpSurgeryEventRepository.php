<?php

namespace App\Domains\Patients\Repositories;

use App\Domains\ActivityLogs\Enums\ActivityAction;
use App\Domains\ActivityLogs\Services\ActivityRecorder;
use App\Domains\ActivityLogs\Support\ActivityRecord;
use App\Domains\Patients\Enums\GpSurgeryEventType;
use App\Domains\Patients\Models\GpSurgery;
use App\Domains\Patients\Models\GpSurgeryEvent;
use App\Models\User;
use Illuminate\Support\Arr;

class GpSurgeryEventRepository
{
    public function __construct(private readonly ActivityRecorder $activity) {}

    /**
     * Call inside the transaction that saves the change.
     *
     * @param  array<string, array{old: mixed, new: mixed}>  $changes  By field.
     * @param  ?string  $gpId  When it is about one GP of the surgery.
     * @param  ?string  $gpName  The GP who is added together with the surgery, for the one entry in the activity log.
     * @param  bool  $isOwnAction  False for a GP who is added together with the surgery.
     */
    public function record(GpSurgeryEventType $event, User $user, array $changes, GpSurgery $surgery, ?string $gpId = null, bool $isOwnAction = true, ?string $gpName = null): void
    {
        (new GpSurgeryEvent)->forceFill([
            'gp_surgery_id' => $surgery->id,
            'gp_id' => $gpId,
            'event' => $event,
            'details' => $changes,
            'done_by' => $user->id,
        ])->save();

        if ($isOwnAction) {
            $this->activity->record(match ($event) {
                GpSurgeryEventType::SurgeryAdded => ActivityAction::SettingsSurgeryAdded,
                GpSurgeryEventType::SurgeryEdited => ActivityAction::SettingsSurgeryChanged,
                GpSurgeryEventType::GpAdded => ActivityAction::SettingsGpAdded,
                GpSurgeryEventType::GpEdited => ActivityAction::SettingsGpChanged,
            }, $user, new ActivityRecord($surgery->name, 'gp_surgery', $surgery->id), [
                ...Arr::except($changes, 'gp_surgery_id'),
                ...$gpName === null ? [] : ['gp_name' => ['old' => null, 'new' => $gpName]],
            ]);
        }
    }
}
