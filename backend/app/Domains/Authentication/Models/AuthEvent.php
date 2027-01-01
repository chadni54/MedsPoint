<?php

namespace App\Domains\Authentication\Models;

use App\Domains\Authentication\Enums\AuthEventType;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/** One line of the activity log. Rows are only ever added. */
class AuthEvent extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('The history of accounts is never changed.'));
        static::deleting(fn () => throw new LogicException('The history of accounts is never deleted.'));
    }

    protected function casts(): array
    {
        return ['event' => AuthEventType::class, 'details' => 'array'];
    }
}
