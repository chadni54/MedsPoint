<?php

namespace App\Domains\Orders\Resources;

use App\Domains\Orders\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin OrderItem */
class OrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'medicine_id' => $this->medicine_id,
            'medicine_name' => $this->medicine_name,
            'strength' => $this->strength,
            'label' => $this->label(),
            'quantity' => $this->quantity,
            'quantity_unit' => $this->quantity_unit->value,
            'quantity_label' => $this->quantityLabel(),
            'days_of_supply' => $this->days_of_supply,
            'start_date' => $this->start_date,
            'ends_on' => $this->ends_on,
            'in_stock' => $this->medicine->stock_quantity,
            'is_checked' => $this->checked_at !== null,
            'stock_left' => $this->stock_left,
        ];
    }
}
