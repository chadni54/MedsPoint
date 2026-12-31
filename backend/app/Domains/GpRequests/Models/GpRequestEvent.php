<?php

namespace App\Domains\GpRequests\Models;

use App\Domains\GpRequests\Enums\RequestEventType;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/** One line of the history. Rows are only ever added. */
class GpRequestEvent extends Model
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
        return ['event' => RequestEventType::class, 'details' => 'array'];
    }
}
