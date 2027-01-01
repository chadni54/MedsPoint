<?php

namespace App\Domains\Packages\Resources;

use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class PackFormResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'order' => [
                ...$this->only(['id', 'order_code', 'rxweb_order_ref']),
                'dispensed_at' => $this->dispensed_at->toIso8601String(),
            ],
            'patient' => $this->currentPatient()->only(['id', 'patient_code', 'full_name']),
            'medicines' => $this->items->map(fn (OrderItem $item) => [
                'id' => $item->id,
                'label' => $item->label(),
                'quantity_label' => $item->quantityLabel(),
            ]),
        ];
    }
}
