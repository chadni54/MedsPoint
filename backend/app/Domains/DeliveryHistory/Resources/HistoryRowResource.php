<?php

namespace App\Domains\DeliveryHistory\Resources;

use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Riders\Resources\RiderSummaryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin DeliveryRequest */
class HistoryRowResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $last = $this->newestAssignment;

        return [
            'id' => $this->id,
            'request_code' => $this->request_code,
            'status' => $this->status->value,
            'status_changed_at' => $this->status_changed_at->toIso8601String(),
            'patient' => $this->currentPatient()->only(['id', 'patient_code', 'full_name']),
            'order' => $this->order->only(['id', 'order_code']),
            // Who has it, or had it last.
            'rider' => $last === null ? null : new RiderSummaryResource($last->rider),
            'delivery_type' => $this->delivery_type->value,
            'delivery_date' => $this->delivery_date,
        ];
    }
}
