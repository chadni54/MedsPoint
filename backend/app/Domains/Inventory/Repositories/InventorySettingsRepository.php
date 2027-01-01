<?php

namespace App\Domains\Inventory\Repositories;

use App\Domains\ActivityLogs\Enums\ActivityAction;
use App\Domains\ActivityLogs\Services\ActivityRecorder;
use App\Domains\Inventory\Models\InventorySettings;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class InventorySettingsRepository
{
    private const ROW = 1;

    public function __construct(private readonly ActivityRecorder $activity) {}

    public function get(): InventorySettings
    {
        return InventorySettings::query()->findOrFail(self::ROW);
    }

    public function save(int $bufferPercent, User $user): InventorySettings
    {
        return DB::transaction(function () use ($bufferPercent, $user): InventorySettings {
            $settings = InventorySettings::query()->lockForUpdate()->findOrFail(self::ROW);
            $old = $settings->safety_buffer_percent;
            $settings->forceFill(['safety_buffer_percent' => $bufferPercent, 'updated_by' => $user->id])->save();

            if ($old !== $bufferPercent) {
                $this->activity->record(ActivityAction::InventorySettingsChanged, $user, changes: ['safety_buffer_percent' => [$old, $bufferPercent]]);
            }

            return $settings;
        });
    }
}
