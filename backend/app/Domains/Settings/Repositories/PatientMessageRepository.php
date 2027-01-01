<?php

namespace App\Domains\Settings\Repositories;

use App\Domains\Settings\Enums\PatientMessage;
use App\Domains\Settings\Models\PatientMessageSetting;

class PatientMessageRepository
{
    /** @param bool $lock Inside a transaction, before the setting changes. */
    public function get(PatientMessage $message, bool $lock = false): PatientMessageSetting
    {
        return PatientMessageSetting::query()
            ->with('updatedBy')
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->findOrFail($message->value);
    }

    /** @param array<string, mixed> $attributes */
    public function save(PatientMessageSetting $setting, array $attributes): PatientMessageSetting
    {
        $setting->forceFill($attributes)->save();

        return $setting->load('updatedBy');
    }
}
