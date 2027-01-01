<?php

namespace App\Domains\Reminders\Models;

use App\Domains\GpRequests\Models\GpRequest;
use App\Domains\Orders\Models\Order;
use App\Domains\Patients\Models\Patient;
use App\Domains\Reminders\Enums\CloseReason;
use App\Domains\Reminders\Enums\CountFrom;
use App\Domains\Reminders\Enums\FailureReason;
use App\Domains\Reminders\Enums\MessageResult;
use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Enums\ReplyChannel;
use App\Domains\Reminders\Enums\TimeStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * One reminder for the medicines that end within the same 7 days. Its messages are in
 * "times" (the plan) and "messages" (the emails). Dates stay "YYYY-MM-DD" text.
 */
class Reminder extends Model
{
    use HasUuids;

    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Reminders are never deleted.'));
    }

    protected function casts(): array
    {
        return [
            'count_from' => CountFrom::class,
            'staff_call_days' => 'integer',
            'status' => ReminderStatus::class,
            'failure_reason' => FailureReason::class,
            'close_reason' => CloseReason::class,
            'reply_channel' => ReplyChannel::class,
            'replied_at' => 'datetime',
            'confirmed_at' => 'datetime',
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

    /** @return HasMany<ReminderTime, $this> In the order in which they are sent. */
    public function times(): HasMany
    {
        return $this->hasMany(ReminderTime::class)->orderByDesc('days_before');
    }

    /** @return HasMany<ReminderMedicine, $this> */
    public function medicines(): HasMany
    {
        return $this->hasMany(ReminderMedicine::class)->orderBy('position');
    }

    /** @return HasMany<ReminderMessage, $this> Oldest first. */
    public function messages(): HasMany
    {
        return $this->hasMany(ReminderMessage::class)->orderBy('id');
    }

    /** @return HasMany<GpRequest, $this> Requests that staff created from it. */
    public function gpRequests(): HasMany
    {
        return $this->hasMany(GpRequest::class)->orderBy('code_number');
    }

    /** @return BelongsTo<Order, $this> */
    public function orderedOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'ordered_order_id');
    }

    /** @return BelongsTo<GpRequest, $this> */
    public function orderedGpRequest(): BelongsTo
    {
        return $this->belongsTo(GpRequest::class, 'ordered_gp_request_id');
    }

    /** @return BelongsTo<User, $this> */
    public function replyRecordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reply_recorded_by');
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** The record to show and to write to: a linked record stands for its main one. */
    public function currentPatient(): Patient
    {
        return $this->patient->mainRecord ?? $this->patient;
    }

    /** The next message that is still planned. */
    public function nextTime(): ?ReminderTime
    {
        return $this->times
            ->filter(fn (ReminderTime $time) => $time->status === TimeStatus::Planned)
            ->sortBy('send_date')
            ->first();
    }

    /** The last email that the mail server accepted. */
    public function lastAccepted(): ?ReminderMessage
    {
        return $this->messages->last(fn (ReminderMessage $message) => in_array($message->result, MessageResult::ACCEPTED, true));
    }

    public function isBeingSent(): bool
    {
        return $this->messages->contains(fn (ReminderMessage $message) => $message->result === MessageResult::Queued);
    }

    /** The GP request that follows it, or the one that made it unnecessary. */
    public function nextGpRequest(): ?GpRequest
    {
        return $this->gpRequests->first() ?? $this->orderedGpRequest;
    }

    /** The next supply is under way, so there is no GP request to create. */
    public function hasNextStep(): bool
    {
        return $this->nextGpRequest() !== null || $this->ordered_order_id !== null;
    }
}
