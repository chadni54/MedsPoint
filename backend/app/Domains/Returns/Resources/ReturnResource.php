<?php

namespace App\Domains\Returns\Resources;

use App\Domains\Returns\Models\DeliveryReturn;
use Illuminate\Http\Request;

/**
 * Without medicines, address and contact number.
 *
 * @mixin DeliveryReturn
 */
class ReturnResource extends ReturnRowResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $failure = $this->failure;
        $delivery = $failure->delivery;

        return [
            ...parent::toArray($request),
            'delivery' => [
                ...$delivery->only(['id', 'request_code']),
                'status' => $delivery->status->value,
                'delivery_type' => $delivery->delivery_type->value,
            ],
            'order' => $delivery->order->only(['id', 'order_code']),
            'failure' => [
                'id' => $failure->id,
                'attempted_at' => $failure->attempted_at->toIso8601String(),
                'comment' => $failure->comment,
                'is_rescheduled' => $failure->rescheduled_at !== null,
            ],
            'started_by' => $this->startedBy->full_name,
            'confirmed_by' => $this->confirmedBy?->full_name,
            'staff_comment' => $this->staff_comment,
        ];
    }
}
