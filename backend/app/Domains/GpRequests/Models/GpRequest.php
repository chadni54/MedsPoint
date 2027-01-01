<?php

namespace App\Domains\GpRequests\Models;

use App\Domains\GpRequests\Enums\ItemDecision;
use App\Domains\GpRequests\Enums\ReplyChannel;
use App\Domains\GpRequests\Enums\RequestSource;
use App\Domains\GpRequests\Enums\RequestStatus;
use App\Domains\GpRequests\Enums\SendMethod;
use App\Domains\Orders\Models\Order;
use App\Domains\Patients\Models\Gp;
use App\Domains\Patients\Models\GpSurgery;
use App\Domains\Patients\Models\Patient;
use App\Domains\Reminders\Models\Reminder;
use App\Models\User;
use App\Shared\Support\UkDate;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

/** Dates without a time, such as sent_on, stay "YYYY-MM-DD" text, so no time zone moves them. */
class GpRequest extends Model
{
    use HasUuids;

    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('GP requests are never deleted.'));
    }

    protected function casts(): array
    {
        return [
            'source' => RequestSource::class,
            'status' => RequestStatus::class,
            'send_method' => SendMethod::class,
            'reply_channel' => ReplyChannel::class,
            'patient_told_at' => 'datetime',
            'requested_at' => 'datetime',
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

    /** @return HasMany<GpRequestItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(GpRequestItem::class)->orderBy('position');
    }

    /** @return HasOne<Order, $this> The order that was entered for it. */
    public function order(): HasOne
    {
        return $this->hasOne(Order::class);
    }

    /** @return Collection<int, GpRequestItem> The only medicines an order may have. */
    public function approvedItems(): Collection
    {
        return $this->items->filter(fn (GpRequestItem $item) => $item->decision === ItemDecision::Approved)->values();
    }

    /** @return BelongsTo<Reminder, $this> The reminder that it was created from. */
    public function reminder(): BelongsTo
    {
        return $this->belongsTo(Reminder::class);
    }

    /** @return HasMany<GpRequestSend, $this> Newest first. */
    public function sends(): HasMany
    {
        return $this->hasMany(GpRequestSend::class)->orderByDesc('id');
    }

    /** @return HasOne<GpRequestSend, $this> */
    public function lastSend(): HasOne
    {
        return $this->hasOne(GpRequestSend::class)->latestOfMany();
    }

    /** @return BelongsTo<GpRequest, $this> */
    public function previousRequest(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_request_id');
    }

    /** @return HasMany<GpRequest, $this> New requests made from the rejected medicines. */
    public function copies(): HasMany
    {
        return $this->hasMany(self::class, 'previous_request_id')->orderBy('code_number');
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /** @return BelongsTo<User, $this> */
    public function patientToldBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_told_by');
    }

    /** The record to show and to write to the GP about: a linked record stands for its main one. */
    public function currentPatient(): Patient
    {
        return $this->patient->mainRecord ?? $this->patient;
    }

    public function gpOrSurgeryName(): string
    {
        return $this->gp?->full_name ?? $this->surgery->name;
    }

    /** An email is waiting or being tried again. */
    public function isBeingSent(): bool
    {
        return $this->lastSend?->isWaiting() ?? false;
    }

    /** GP-19: a review date of today has not passed. */
    public function reviewWasDueOn(): ?string
    {
        $review = $this->currentPatient()->next_gp_review;

        return $this->status->canBeSent() && $review !== null && $review < UkDate::today() ? $review : null;
    }

    /** GP-20 */
    public function isTooEarly(): bool
    {
        return $this->status->canBeSent() && $this->send_from !== null && UkDate::today() < $this->send_from;
    }
}
