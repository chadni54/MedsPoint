<?php

namespace App\Domains\Inventory\Repositories;

use App\Domains\Inventory\Models\InventorySettings;
use App\Models\User;

class InventorySettingsRepository
{
    private const ROW = 1;

    public function get(): InventorySettings
    {
        return InventorySettings::query()->findOrFail(self::ROW);
    }

    public function save(int $bufferPercent, User $user): InventorySettings
    {
        $settings = $this->get();
        $settings->forceFill(['safety_buffer_percent' => $bufferPercent, 'updated_by' => $user->id])->save();

        return $settings;
    }
}
