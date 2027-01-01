<?php

namespace App\Domains\Reminders\Models;

use App\Domains\Reminders\Enums\CountFrom;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** The one row of general settings. Its messages are in reminder_setting_times. */
class ReminderSettings extends Model
{
    public const CREATED_AT = null;

    public $incrementing = false;

    protected $table = 'reminder_settings';

    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('The settings are never deleted.'));
    }

    protected function casts(): array
    {
        return [
            'count_from' => CountFrom::class,
            'staff_call_days' => 'integer',
            'show_website' => 'boolean',
            'show_bewell' => 'boolean',
            'show_gp' => 'boolean',
            'show_staff' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
