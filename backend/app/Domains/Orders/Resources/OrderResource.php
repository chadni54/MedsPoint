<?php

namespace App\Domains\Orders\Resources;

use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderEvent;
use App\Domains\Patients\Support\NhsNumber;
use App\Domains\Reminders\Models\Reminder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $patient = $this->currentPatient();

        return [
            'id' => $this->id,
            'order_code' => $this->order_code,
            'status' => $this->status->value,
            'version' => $this->version,
            'patient' => [
                'id' => $patient->id,
                'patient_code' => $patient->patient_code,
                'full_name' => $patient->full_name,
                'nhs_number' => NhsNumber::for($request, $patient->nhs_number),
                'mobile' => $patient->mobile,
            ],
            'rxweb_order_ref' => $this->rxweb_order_ref,
            'entry_way' => $this->entry_way->value,
            'source' => $this->source->value,
            'gp_surgery' => $this->surgery?->only(['id', 'name']),
            'gp' => $this->gp?->only(['id', 'full_name']),
            'gp_request' => $this->gpRequest?->only(['id', 'request_code']),
            'prescription_date' => $this->prescription_date,
            'prescription_type' => $this->prescription_type->value,
            'set_reminder' => $this->set_reminder,
            // Without the reminder settings or a time before the end date, there is none.
            'reminders' => ! $request->user()->can('reminders.view') ? [] : $this->reminders->map(fn (Reminder $reminder) => [
                'id' => $reminder->id,
                'status' => $reminder->status->value,
                'next_reminder_on' => $reminder->nextTime()?->send_date,
            ]),
            'note' => $this->note,
            'items' => OrderItemResource::collection($this->items),
            'shortages' => $this->shortages(),
            'entered_at' => $this->created_at->toIso8601String(),
            'dispensing_started_at' => $this->dispensing_started_at?->toIso8601String(),
            'dispensed_at' => $this->dispensed_at?->toIso8601String(),
            // Without the details: they are for looking into a problem.
            'events' => $this->events->map(fn (OrderEvent $event) => [
                'event' => $event->event->value,
                'done_by' => $event->doneBy?->full_name,
                'created_at' => $event->created_at->toIso8601String(),
            ]),
        ];
    }
}
