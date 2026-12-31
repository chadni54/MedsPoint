<?php

namespace App\Domains\GpRequests\Models;

use App\Domains\GpRequests\Enums\FailureReason;
use App\Domains\GpRequests\Enums\SendMethod;
use App\Domains\GpRequests\Enums\SendResult;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class GpRequestSend extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['*'];

    /** Contains the full NHS number. GpRequestSendResource masks it when needed. */
    protected $hidden = ['message_text'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Sends are never deleted.'));
    }

    protected function casts(): array
    {
        return [
            'method' => SendMethod::class,
            'result' => SendResult::class,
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

    /** False when it took too long: then staff may send again, and that send gives this one up. */
    public function isWaiting(): bool
    {
        return $this->result === SendResult::Queued
            && $this->created_at->gt(now()->subMinutes(config('gp_requests.email.give_up_minutes')));
    }
}
