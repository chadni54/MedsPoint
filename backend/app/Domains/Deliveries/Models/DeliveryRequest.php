<?php

namespace App\Domains\Deliveries\Models;

use App\Domains\Deliveries\Enums\DeliveryStatus;
use App\Domains\Deliveries\Enums\DeliveryType;
use App\Domains\DeliveryLists\Models\DeliveryList;
use App\Domains\FailedDeliveries\Models\DeliveryFailure;
use App\Domains\Orders\Models\Order;
use App\Domains\Packages\Models\Package;
use App\Domains\Patients\Models\Patient;
use App\Domains\Schedule\Enums\AssignmentEnd;
use App\Domains\Schedule\Models\DeliveryAssignment;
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

    /** What DeliveryListResource needs. */
    public const ROW = ['patient.mainRecord', 'order', 'deliveryList', 'newestAssignment.rider.riderProfile'];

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

    /** @return BelongsTo<DeliveryList, $this> */
    public function deliveryList(): BelongsTo
    {
        return $this->belongsTo(DeliveryList::class);
    }

    /** @return HasMany<DeliveryAssignment, $this> Oldest first. */
    public function assignments(): HasMany
    {
        return $this->hasMany(DeliveryAssignment::class)->orderBy('assigned_at')->orderBy('id');
    }

    /** @return HasOne<DeliveryAssignment, $this> Also when it has ended. Use assignment() for the current one. */
    public function newestAssignment(): HasOne
    {
        return $this->hasOne(DeliveryAssignment::class)->ofMany(['assigned_at' => 'max', 'id' => 'max']);
    }

    /** @return HasMany<DeliveryFailure, $this> Every failed attempt, oldest first. */
    public function failures(): HasMany
    {
        return $this->hasMany(DeliveryFailure::class)->orderBy('attempted_at')->orderBy('created_at');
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

    /** The rider who has it now, or who had it last when it is finished. */
    public function assignment(): ?DeliveryAssignment
    {
        return $this->newestAssignment?->ended_at === null ? $this->newestAssignment : null;
    }

    /** "Rider cancelled" is not a status: the request is scheduled again. Null when it does not apply. */
    public function cancelledAssignment(): ?DeliveryAssignment
    {
        return $this->status === DeliveryStatus::Scheduled && $this->newestAssignment?->end_kind === AssignmentEnd::RiderCancelled
            ? $this->newestAssignment
            : null;
    }

    /** @return ?array{from: string, to: string} Without the seconds that MySQL adds. */
    public function slot(): ?array
    {
        return $this->slot_from === null
            ? null
            : ['from' => substr($this->slot_from, 0, 5), 'to' => substr($this->slot_to, 0, 5)];
    }

    /** DEL-06: only a mark for staff. Nothing changes by itself. */
    public function hasPassed(): bool
    {
        return $this->status->isOpen() && $this->delivery_date < UkDate::today();
    }
}
