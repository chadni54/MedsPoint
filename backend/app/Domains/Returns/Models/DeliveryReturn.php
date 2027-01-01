<?php

namespace App\Domains\Returns\Models;

use App\Domains\FailedDeliveries\Models\DeliveryFailure;
use App\Domains\Returns\Enums\ReturnStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** The way back of one package after one failed attempt. "return" is a reserved word in PHP. */
class DeliveryReturn extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Returns are never deleted.'));
    }

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'brought_back_at' => 'datetime', 'confirmed_at' => 'datetime'];
    }

    /** @return BelongsTo<DeliveryFailure, $this> */
    public function failure(): BelongsTo
    {
        return $this->belongsTo(DeliveryFailure::class, 'delivery_failure_id');
    }

    /** @return BelongsTo<User, $this> */
    public function startedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by');
    }

    /** @return BelongsTo<User, $this> */
    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function status(): ReturnStatus
    {
        return $this->confirmed_at === null ? ReturnStatus::Waiting : ReturnStatus::Returned;
    }
}
