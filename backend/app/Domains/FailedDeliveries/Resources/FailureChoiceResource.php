<?php

namespace App\Domains\FailedDeliveries\Resources;

use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Riders\Resources\RiderSummaryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A delivery that is out with a rider.
 *
 * @mixin DeliveryRequest
 */
class FailureChoiceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $assignment = $this->assignment();

        return [
            ...$this->only(['id', 'request_code', 'version']),
            'patient' => $this->currentPatient()->only(['id', 'patient_code', 'full_name']),
            'rider' => $assignment === null ? null : new RiderSummaryResource($assignment->rider),
            'picked_up_at' => $this->status_changed_at->toIso8601String(),
        ];
    }
}
