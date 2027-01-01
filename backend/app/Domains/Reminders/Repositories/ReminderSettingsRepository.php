<?php

namespace App\Domains\Reminders\Repositories;

use App\Domains\Reminders\Models\ReminderSettings;
use App\Domains\Reminders\Support\GeneralSettings;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReminderSettingsRepository
{
    private const ROW = 1;

    private const FIELDS = ['count_from', 'staff_call_days', 'show_website', 'show_bewell', 'show_gp', 'show_staff'];

    /** @param bool $lock Inside a transaction, before the settings change. */
    public function get(bool $lock = false): GeneralSettings
    {
        $row = ReminderSettings::query()->with('updatedBy')->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail(self::ROW);
        $times = DB::table('reminder_setting_times')->orderByDesc('days_before')->get(['days_before', 'send_time']);

        return new GeneralSettings($row, $times->map(fn (object $time) => [
            'days_before' => (int) $time->days_before,
            'send_time' => $time->send_time === null ? null : substr($time->send_time, 0, 5),
        ])->all());
    }

    /**
     * REM-16: saves the settings and keeps the old values.
     *
     * @param  array<string, mixed>  $input
     */
    public function save(GeneralSettings $old, array $input, User $user): GeneralSettings
    {
        $old->row->forceFill([...Arr::only($input, self::FIELDS), 'updated_by' => $user->id])->save();
        DB::table('reminder_setting_times')->delete();

        foreach ($input['times'] as $time) {
            DB::table('reminder_setting_times')->insert([
                'id' => (string) Str::uuid7(),
                'days_before' => $time['days_before'],
                'send_time' => "{$time['send_time']}:00",
            ]);
        }

        $before = $old->toArray();
        $new = $this->get();

        if ($before !== $new->toArray()) {
            DB::table('reminder_setting_changes')->insert([
                'details' => json_encode(['old' => $before, 'new' => $new->toArray()]),
                'changed_by' => $user->id,
                'created_at' => now(),
            ]);
        }

        return $new;
    }
}
