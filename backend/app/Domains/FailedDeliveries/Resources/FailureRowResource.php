<?php

namespace App\Domains\FailedDeliveries\Resources;

use App\Domains\FailedDeliveries\Enums\FailureStatus;
use App\Domains\FailedDeliveries\Models\DeliveryFailure;
use App\Domains\Riders\Resources\RiderSummaryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin DeliveryFailure */
class FailureRowResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => FailureStatus::of($this->resource)->value,
            'delivery' => $this->delivery->only(['id', 'request_code']),
            'patient' => $this->delivery->currentPatient()->only(['id', 'patient_code', 'full_name']),
            // Who made this attempt, not who has the delivery now.
            'rider' => new RiderSummaryResource($this->assignment->rider),
            'reason' => $this->reason->value,
            'attempted_at' => $this->attempted_at->toIso8601String(),
        ];
    }
}
