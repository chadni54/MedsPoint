<?php

namespace App\Domains\Reminders\Models;

use App\Domains\Reminders\Enums\TimeStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/** One planned message of a reminder. */
class ReminderTime extends Model
{
    use HasUuids;

    public const CREATED_AT = null;

    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Messages are stopped, never deleted.'));
    }

    protected function casts(): array
    {
        return ['days_before' => 'integer', 'status' => TimeStatus::class];
    }

    /** @return Attribute<string, string> "09:00" here, and "09:00:00" in every database. */
    protected function sendTime(): Attribute
    {
        return Attribute::make(
            get: fn (string $value) => substr($value, 0, 5),
            set: fn (string $value) => substr($value, 0, 5).':00',
        );
    }
}
