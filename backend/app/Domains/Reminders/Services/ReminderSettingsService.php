<?php

namespace App\Domains\Reminders\Services;

use App\Domains\Reminders\Jobs\PlanCurrentSupplies;
use App\Domains\Reminders\Repositories\ReminderSettingsRepository;
use App\Domains\Reminders\Support\GeneralSettings;
use App\Models\User;
use App\Shared\Exceptions\ApiException;
use Illuminate\Support\Facades\DB;

class ReminderSettingsService
{
    public function __construct(
        private readonly ReminderSettingsRepository $settings,
        private readonly CurrentSupplies $supplies,
    ) {}

    public function get(): GeneralSettings
    {
        return $this->settings->get();
    }

    /**
     * REM-13: reminders that exist already stay as they are. When the settings become complete,
     * the current supplies get reminders too (REM-49). That can email many patients at once, so
     * the person must confirm it.
     *
     * @param  array<string, mixed>  $input
     */
    public function save(array $input, bool $isConfirmed, User $user): GeneralSettings
    {
        return DB::transaction(function () use ($input, $isConfirmed, $user): GeneralSettings {
            $old = $this->settings->get(lock: true);

            if (! $old->isComplete()) {
                $counts = $this->supplies->count($input['times']);

                if ($counts['patients'] > 0 && ! $isConfirmed) {
                    throw new ApiException(
                        'These settings also create reminders for the medicines that patients have now. Check the numbers and confirm.',
                        409,
                        $counts,
                        errorCode: 'CONFIRM_CURRENT_SUPPLIES',
                    );
                }

                PlanCurrentSupplies::dispatch()->afterCommit();
            }

            return $this->settings->save($old, $input, $user);
        });
    }
}
