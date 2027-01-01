<?php

namespace App\Domains\DeliveryHistory\Resources;

use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\DeliveryHistory\Support\DeliveryTimeline;
use App\Domains\Orders\Models\OrderItem;
use Illuminate\Http\Request;

/**
 * Without the address, contact number, NHS number and the neighbour's name.
 *
 * @mixin DeliveryRequest
 */
class HistoryResource extends HistoryRowResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $timeline = new DeliveryTimeline($this->resource);

        return [
            ...parent::toArray($request),
            'slot' => $this->slot(),
            'first_attempt_on' => $timeline->firstAttemptOn(),
            'package' => $this->package?->only(['id', 'package_code']),
            ...$request->user()->can('orders.view')
                ? ['medicines' => $this->order->items->map(fn (OrderItem $item) => $item->label())]
                : [],
            'history' => $timeline->lines(),
        ];
    }
}
