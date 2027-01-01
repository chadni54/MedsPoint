<?php

namespace App\Domains\Reminders\Models;

use App\Domains\Reminders\Enums\FailureReason;
use App\Domains\Reminders\Enums\MessageResult;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** One email. A retry uses the same row. */
class ReminderMessage extends Model
{
    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Messages are never deleted.'));
    }

    protected function casts(): array
    {
        return [
            'result' => MessageResult::class,
            'failure_reason' => FailureReason::class,
            'attempt_started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function sentBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
