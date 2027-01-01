<?php

namespace App\Domains\Reminders\Resources;

use App\Domains\Reminders\Models\Reminder;
use App\Domains\Reminders\Models\ReminderMedicine;
use App\Shared\Support\UkDate;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Reminder */
class ReminderListResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $patient = $this->currentPatient();
        $first = $this->medicines->sortBy('end_date')->first();
        $next = $this->nextTime();
        $last = $this->lastAccepted();

        return [
            'id' => $this->id,
            'patient' => $patient->only(['id', 'patient_code', 'full_name', 'mobile']),
            'medicines' => $this->medicines->map(fn (ReminderMedicine $medicine) => $medicine->label()),
            // Of the medicine that ends first.
            'medicine_start_date' => $first?->start_date,
            'medicine_end_date' => $this->medicine_end_date,
            'days_left' => $this->daysLeft(),
            'next_reminder' => $next?->only(['send_date', 'send_time']),
            'last_sent_at' => $last?->finished_at->toIso8601String(),
            'status' => $this->status->value,
            'failure_reason' => $this->failure_reason?->value,
            'close_reason' => $this->close_reason?->value,
            'is_being_sent' => $this->isBeingSent(),
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'reply_channel' => $this->reply_channel?->value,
            'gp_request' => $this->nextGpRequest()?->only(['id', 'request_code']),
            'next_order' => $this->orderedOrder?->only(['id', 'order_code']),
            'version' => $this->version,
        ];
    }

    /** Below zero when the medicine has ended. */
    private function daysLeft(): ?int
    {
        return $this->medicine_end_date === null
            ? null
            : (int) CarbonImmutable::parse(UkDate::today())->diffInDays(CarbonImmutable::parse($this->medicine_end_date));
    }
}
