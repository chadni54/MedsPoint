<?php

namespace App\Domains\Patients\Models;

use App\Domains\Patients\Enums\GpSurgeryEventType;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** One line of the history. Rows are only ever added. */
class GpSurgeryEvent extends Model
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
        return ['event' => GpSurgeryEventType::class, 'details' => 'array'];
    }

    /** @return BelongsTo<User, $this> */
    public function doneBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'done_by');
    }
}
