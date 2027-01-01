<?php

namespace App\Domains\DeliveryLists\Models;

use App\Domains\Deliveries\Enums\DeliveryType;
use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\DeliveryLists\Enums\DeliveryListStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/** Deliveries of one type and date that are planned together. Its riders and status come from them. */
class DeliveryList extends Model
{
    use HasUuids;

    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Delivery lists are never deleted.'));
    }

    protected function casts(): array
    {
        return ['delivery_type' => DeliveryType::class];
    }

    /** @return HasMany<DeliveryRequest, $this> Lowest request ID first. */
    public function deliveries(): HasMany
    {
        return $this->hasMany(DeliveryRequest::class)->orderBy('request_number');
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function status(): ?DeliveryListStatus
    {
        return DeliveryListStatus::of($this->deliveries->pluck('status')->all());
    }
}
