<?php

namespace App\Domains\Reminders\Resources;

use App\Domains\Reminders\Models\ReminderMedicine;
use App\Domains\Reminders\Models\ReminderMessage;
use App\Domains\Reminders\Models\ReminderTime;
use Illuminate\Http\Request;

class ReminderResource extends ReminderListResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $patient = $this->currentPatient();

        return [
            ...parent::toArray($request),
            'patient' => [
                ...$patient->only(['id', 'patient_code', 'full_name', 'mobile', 'email', 'reminders_allowed']),
                'prescription_type' => $patient->prescription_type->value,
                'status' => $patient->status->value,
                'gp' => $patient->gp?->full_name ?? $patient->surgery->name,
            ],
            'order' => $this->order?->only(['id', 'order_code']),
            'count_from' => $this->count_from->value,
            'staff_call_days' => $this->staff_call_days,
            'medicines' => $this->medicines->map(fn (ReminderMedicine $medicine) => [
                'medicine_id' => $medicine->medicine_id,
                'label' => $medicine->label(),
                'quantity' => $medicine->quantity,
                'quantity_label' => $medicine->quantityLabel(),
                'start_date' => $medicine->start_date,
                'days_of_supply' => $medicine->days_of_supply,
                'end_date' => $medicine->end_date,
            ]),
            'times' => $this->times->map(fn (ReminderTime $time) => [
                'days_before' => $time->days_before,
                'send_date' => $time->send_date,
                'send_time' => $time->send_time,
                'status' => $time->status->value,
            ]),
            'messages' => $this->messages->map(fn (ReminderMessage $message) => [
                'id' => $message->id,
                'sent_to' => $message->sent_to,
                'text' => $message->message_text,
                'result' => $message->result->value,
                'failure_reason' => $message->failure_reason?->value,
                'finished_at' => $message->finished_at?->toIso8601String(),
                'created_at' => $message->created_at->toIso8601String(),
                'sent_by' => $message->sentBy?->full_name,
            ]),
            'reply_note' => $this->reply_note,
            'replied_at' => $this->replied_at?->toIso8601String(),
            'reply_recorded_by' => $this->replyRecordedBy?->full_name,
            'created_by' => $this->createdBy?->full_name,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
