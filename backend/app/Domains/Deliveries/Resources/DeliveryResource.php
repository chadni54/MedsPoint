<?php

namespace App\Domains\Deliveries\Resources;

use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Deliveries\Models\DeliveryRequestEvent;
use App\Domains\FailedDeliveries\Models\DeliveryFailure;
use App\Domains\Orders\Enums\OrderEventType;
use App\Domains\Patients\Support\NhsNumber;
use App\Domains\Riders\Resources\RiderSummaryResource;
use App\Domains\Schedule\Models\DeliveryAssignment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin DeliveryRequest */
class DeliveryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $patient = $this->currentPatient();

        return [
            'id' => $this->id,
            'request_code' => $this->request_code,
            'status' => $this->status->value,
            'status_changed_at' => $this->status_changed_at->toIso8601String(),
            'version' => $this->version,
            'patient' => [
                ...$patient->only(['id', 'patient_code', 'full_name', 'mobile']),
                'nhs_number' => NhsNumber::for($request, $patient->nhs_number),
            ],
            'order' => [
                'id' => $this->order->id,
                'order_code' => $this->order->order_code,
                'status' => $this->order->status->value,
                'rxweb_order_ref' => $this->order->rxweb_order_ref,
                'entered_at' => $this->order->created_at->toIso8601String(),
                'entered_by' => $this->order->events->firstWhere('event', OrderEventType::Received)?->doneBy?->full_name,
            ],
            'package' => $this->package === null ? null : [
                ...$this->package->only(['id', 'package_code']),
                'ready_at' => $this->package->ready_at->toIso8601String(),
            ],
            'address' => $this->address,
            'postcode' => $this->postcode,
            'delivery_type' => $this->delivery_type->value,
            'delivery_date' => $this->delivery_date,
            'has_passed' => $this->hasPassed(),
            'delivery_list' => $this->deliveryList?->only(['id', 'list_code']),
            'slot' => $this->slot(),
            // The last one is current while it has no end.
            'assignments' => $this->assignments->map(fn (DeliveryAssignment $assignment) => [
                'rider' => new RiderSummaryResource($assignment->rider),
                'assigned_at' => $assignment->assigned_at->toIso8601String(),
                'assigned_by' => $assignment->assignedBy->full_name,
                'ended_at' => $assignment->ended_at?->toIso8601String(),
                'end_kind' => $assignment->end_kind?->value,
                'end_reason' => $assignment->end_reason,
                'ended_by' => $assignment->endedBy?->full_name,
            ]),
            'failures' => $this->failures->map(fn (DeliveryFailure $failure) => [
                'id' => $failure->id,
                'reason' => $failure->reason->value,
                'attempted_at' => $failure->attempted_at->toIso8601String(),
            ]),
            'neighbour_name' => $this->neighbour_name,
            'neighbour_door' => $this->neighbour_door,
            'note' => $this->note,
            'cancel_reason' => $this->cancel_reason,
            'created_by' => $this->createdBy->full_name,
            'created_at' => $this->created_at->toIso8601String(),
            'events' => $this->events->map(fn (DeliveryRequestEvent $event) => [
                'event' => $event->event->value,
                // Only the names of the fields.
                'changed_fields' => $event->details['fields'] ?? [],
                'done_by' => $event->doneBy?->full_name,
                'created_at' => $event->created_at->toIso8601String(),
            ]),
            'next_reminder_on' => $request->user()->can('reminders.view') ? $this->order->nextReminderOn() : null,
        ];
    }
}
