<?php

namespace App\Domains\Deliveries\Models;

use App\Domains\Deliveries\Enums\DeliveryStatus;
use App\Domains\Deliveries\Enums\DeliveryType;
use App\Domains\Orders\Models\Order;
use App\Domains\Packages\Models\Package;
use App\Domains\Patients\Models\Patient;
use App\Models\User;
use App\Shared\Support\UkDate;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

/**
 * One packed order that goes to one address. The address and note are copies, so that later
 * changes to the patient do not move a delivery. delivery_date stays "YYYY-MM-DD" text.
 */
class DeliveryRequest extends Model
{
    use HasUuids;

    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Delivery requests are never deleted.'));
    }

    protected function casts(): array
    {
        return [
            'delivery_type' => DeliveryType::class,
            'status' => DeliveryStatus::class,
            'status_changed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Patient, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return HasOne<Package, $this> The package of its order. */
    public function package(): HasOne
    {
        return $this->hasOne(Package::class, 'order_id', 'order_id');
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<DeliveryRequestEvent, $this> Oldest first. */
    public function events(): HasMany
    {
        return $this->hasMany(DeliveryRequestEvent::class)->orderBy('id');
    }

    /** The record to show: a linked record stands for its main one. */
    public function currentPatient(): Patient
    {
        return $this->patient->mainRecord ?? $this->patient;
    }

    /** DEL-06: only a mark for staff. Nothing changes by itself. */
    public function hasPassed(): bool
    {
        return $this->status->isOpen() && $this->delivery_date < UkDate::today();
    }
}
