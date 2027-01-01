<?php

namespace App\Domains\Returns\Resources;

use App\Domains\Returns\Models\DeliveryReturn;
use App\Domains\Riders\Resources\RiderSummaryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin DeliveryReturn */
class ReturnRowResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $failure = $this->failure;
        $delivery = $failure->delivery;

        return [
            'id' => $this->id,
            'status' => $this->status()->value,
            'package' => $delivery->package->only(['id', 'package_code']),
            'delivery' => $delivery->only(['id', 'request_code']),
            'patient' => $delivery->currentPatient()->only(['id', 'patient_code', 'full_name']),
            'rider' => new RiderSummaryResource($failure->assignment->rider),
            'rider_comment' => $this->rider_comment,
            // The list shows it when the rider wrote nothing.
            'reason' => $failure->reason->value,
            'started_at' => $this->started_at->toIso8601String(),
            'brought_back_at' => $this->brought_back_at?->toIso8601String(),
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
        ];
    }
}
