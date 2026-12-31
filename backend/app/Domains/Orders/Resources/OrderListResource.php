<?php

namespace App\Domains\Orders\Resources;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class OrderListResource extends JsonResource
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
            'patient' => ['id' => $patient->id, 'full_name' => $patient->full_name],
            'rxweb_order_ref' => $this->rxweb_order_ref,
            'items' => $this->items->map(fn (OrderItem $item) => [
                'label' => $item->label(),
                'quantity_label' => $item->quantityLabel(),
                'days_of_supply' => $item->days_of_supply,
            ]),
            'source' => $this->source->value,
            'entered_at' => $this->created_at->toIso8601String(),
            'status' => $this->status->value,
            // Only while the order waits. After that, staff see it on the order itself.
            'is_short' => $this->status === OrderStatus::Received && $this->shortages() !== [],
        ];
    }
}
