<?php

namespace App\Domains\FailedDeliveries\Models;

use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\FailedDeliveries\Enums\FailureReason;
use App\Domains\Returns\Models\DeliveryReturn;
use App\Domains\Schedule\Models\DeliveryAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

/** One failed attempt. Its date, slot and address are copies, because rescheduling changes the request. */
class DeliveryFailure extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Failed attempts are never deleted.'));
    }

    protected function casts(): array
    {
        return [
            'reason' => FailureReason::class,
            'attempted_at' => 'datetime',
            'rescheduled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<DeliveryRequest, $this> */
    public function delivery(): BelongsTo
    {
        return $this->belongsTo(DeliveryRequest::class, 'delivery_request_id');
    }

    /** @return BelongsTo<DeliveryAssignment, $this> Its rider made the attempt. */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(DeliveryAssignment::class, 'assignment_id');
    }

    /** @return BelongsTo<User, $this> The rider, or staff. */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** @return BelongsTo<User, $this> */
    public function rescheduledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rescheduled_by');
    }

    /** @return HasOne<DeliveryReturn, $this> */
    public function packageReturn(): HasOne
    {
        return $this->hasOne(DeliveryReturn::class);
    }

    /** @return ?string The staff member. Null when the rider recorded it in the app. */
    public function recordedByStaff(): ?string
    {
        return $this->recorded_by === $this->assignment->rider_id ? null : $this->recordedBy->full_name;
    }

    /** @return ?array{from: string, to: string} Without the seconds that MySQL adds. */
    public function slot(): ?array
    {
        return $this->slot_from === null
            ? null
            : ['from' => substr($this->slot_from, 0, 5), 'to' => substr($this->slot_to, 0, 5)];
    }
}
