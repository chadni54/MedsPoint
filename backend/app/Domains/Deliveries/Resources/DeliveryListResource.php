<?php

namespace App\Domains\Deliveries\Resources;

use App\Domains\Deliveries\Models\DeliveryRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin DeliveryRequest */
class DeliveryListResource extends JsonResource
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
            'patient' => $patient->only(['id', 'patient_code', 'full_name']),
            'order' => $this->order->only(['id', 'order_code']),
            'delivery_type' => $this->delivery_type->value,
            'delivery_date' => $this->delivery_date,
            'has_passed' => $this->hasPassed(),
            'status' => $this->status->value,
            'status_changed_at' => $this->status_changed_at->toIso8601String(),
            'note' => $this->note,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
