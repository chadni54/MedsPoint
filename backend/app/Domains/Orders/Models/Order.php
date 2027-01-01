<?php

namespace App\Domains\Orders\Models;

use App\Domains\GpRequests\Models\GpRequest;
use App\Domains\Medicines\Models\Medicine;
use App\Domains\Orders\Enums\EntryWay;
use App\Domains\Orders\Enums\OrderSource;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Patients\Enums\PrescriptionType;
use App\Domains\Patients\Models\Gp;
use App\Domains\Patients\Models\GpSurgery;
use App\Domains\Patients\Models\Patient;
use App\Domains\Reminders\Models\Reminder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use LogicException;

/** Dates without a time, such as prescription_date, stay "YYYY-MM-DD" text, so no time zone moves them. */
class Order extends Model
{
    use HasUuids;

    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Orders are never deleted.'));
    }

    protected function casts(): array
    {
        return [
            'entry_way' => EntryWay::class,
            'source' => OrderSource::class,
            'prescription_type' => PrescriptionType::class,
            'status' => OrderStatus::class,
            'set_reminder' => 'boolean',
            'dispensing_started_at' => 'datetime',
            'dispensed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Patient, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /** @return BelongsTo<GpSurgery, $this> */
    public function surgery(): BelongsTo
    {
        return $this->belongsTo(GpSurgery::class, 'gp_surgery_id');
    }

    /** @return BelongsTo<Gp, $this> */
    public function gp(): BelongsTo
    {
        return $this->belongsTo(Gp::class);
    }

    /** @return BelongsTo<GpRequest, $this> */
    public function gpRequest(): BelongsTo
    {
        return $this->belongsTo(GpRequest::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('position');
    }

    /** @return HasMany<OrderEvent, $this> Oldest first. */
    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class)->orderBy('id');
    }

    /** @return HasMany<Reminder, $this> The ones that end first come first. */
    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class)->orderBy('medicine_end_date')->orderBy('id');
    }

    /** The record to show: a linked record stands for its main one. */
    public function currentPatient(): Patient
    {
        return $this->patient->mainRecord ?? $this->patient;
    }

    /** "YYYY-MM-DD" of the next message of the reminder that ends first. */
    public function nextReminderOn(): ?string
    {
        return $this->reminders->first()?->nextTime()?->send_date;
    }

    public function isDispensed(): bool
    {
        return $this->dispensed_at !== null;
    }

    /**
     * What is missing right now. It is never saved, so it clears by itself when stock is added.
     *
     * @param  ?Collection<string, Medicine>  $stock  Locked rows by ID, when they were just read.
     *                                                Expired batches do not count.
     * @return list<array{medicine: string, needed: int, in_stock: int}>
     */
    public function shortages(?Collection $stock = null): array
    {
        if ($this->isDispensed()) {
            return [];
        }

        return $this->items
            ->map(fn (OrderItem $item) => [
                'medicine' => $item->label(),
                'needed' => $item->quantity,
                'in_stock' => ($stock?->get($item->medicine_id) ?? $item->medicine)->usableStock(),
            ])
            ->filter(fn (array $row) => $row['needed'] > $row['in_stock'])
            ->values()
            ->all();
    }
}
