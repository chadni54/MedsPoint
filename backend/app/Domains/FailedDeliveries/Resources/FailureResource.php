<?php

namespace App\Domains\FailedDeliveries\Resources;

use App\Domains\FailedDeliveries\Models\DeliveryFailure;
use App\Domains\Riders\Resources\RiderSummaryResource;
use Illuminate\Http\Request;

/**
 * Without medicines and the NHS number.
 *
 * @mixin DeliveryFailure
 */
class FailureResource extends FailureRowResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $delivery = $this->delivery;
        $now = $delivery->assignment();

        return [
            ...parent::toArray($request),
            'comment' => $this->comment,
            // Null when the rider recorded it.
            'recorded_by' => $this->recordedByStaff(),
            'recorded_at' => $this->created_at->toIso8601String(),
            // Of this attempt, also after it was rescheduled.
            'delivery_date' => $this->delivery_date,
            'slot' => $this->slot(),
            'address' => $this->address,
            'postcode' => $this->postcode,
            'mobile' => $delivery->currentPatient()->mobile,
            // The request as it is now.
            'delivery' => [
                ...$delivery->only(['id', 'request_code', 'version', 'delivery_date', 'address', 'postcode', 'note']),
                'status' => $delivery->status->value,
                'delivery_type' => $delivery->delivery_type->value,
                'slot' => $delivery->slot(),
                'rider' => $now === null ? null : new RiderSummaryResource($now->rider),
            ],
            'order' => $delivery->order->only(['id', 'order_code', 'rxweb_order_ref']),
            'package' => $delivery->package?->only(['id', 'package_code']),
            'rescheduled' => $this->rescheduled_at === null ? null : [
                'at' => $this->rescheduled_at->toIso8601String(),
                'by' => $this->rescheduledBy->full_name,
            ],
            'return' => $this->packageReturn === null ? null : [
                'id' => $this->packageReturn->id,
                'started_at' => $this->packageReturn->started_at->toIso8601String(),
                'confirmed_at' => $this->packageReturn->confirmed_at?->toIso8601String(),
                'confirmed_by' => $this->packageReturn->confirmedBy?->full_name,
            ],
            'other_attempts' => $delivery->failures->where('id', '!=', $this->id)->map(fn (DeliveryFailure $failure) => [
                'id' => $failure->id,
                'reason' => $failure->reason->value,
                'attempted_at' => $failure->attempted_at->toIso8601String(),
            ])->values(),
        ];
    }
}
