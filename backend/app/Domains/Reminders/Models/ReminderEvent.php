<?php

namespace App\Domains\Reminders\Models;

use App\Domains\Reminders\Enums\ReminderEventType;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/** One line of the history. Rows are only ever added. */
class ReminderEvent extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('The history cannot be edited.'));
        static::deleting(fn () => throw new LogicException('The history cannot be deleted.'));
    }

    protected function casts(): array
    {
        return ['event' => ReminderEventType::class, 'details' => 'array'];
    }
}
