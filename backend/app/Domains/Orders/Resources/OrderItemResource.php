<?php

namespace App\Domains\Orders\Resources;

use App\Domains\Inventory\Models\StockMovement;
use App\Domains\Inventory\Resources\StockBatchResource;
use App\Domains\Inventory\Support\BatchPicker;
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
        $isWaiting = $this->stock_left === null;
        $usable = $this->medicine->usableBatches();

        return [
            'id' => $this->id,
            'medicine_id' => $this->medicine_id,
            'medicine_name' => $this->medicine_name,
            'strength' => $this->strength,
            'product_name' => $this->product_name,
            'dosage_form' => $this->dosage_form?->value,
            'label' => $this->label(),
            'quantity' => $this->quantity,
            'quantity_unit' => $this->quantity_unit->value,
            'quantity_label' => $this->quantityLabel(),
            'days_of_supply' => $this->days_of_supply,
            'start_date' => $this->start_date,
            'ends_on' => $this->ends_on,
            'in_stock' => $this->medicine->usableStock(),
            'is_checked' => $this->checked_at !== null,
            'stock_left' => $this->stock_left,
            // Until the stock is taken: what staff can choose from, and what Medspoint proposes.
            'batches' => $isWaiting ? StockBatchResource::collection($usable) : [],
            'suggested_batches' => $isWaiting ? BatchPicker::suggest($usable, $this->quantity) : [],
            // After that: what was given. Empty for orders from before batches were recorded.
            'dispensed_batches' => $this->movements
                ->filter(fn (StockMovement $movement) => $movement->batch !== null)
                ->map(fn (StockMovement $movement) => [
                    'batch_number' => $movement->batch->batch_number,
                    'expires_on' => $movement->batch->expires_on,
                    'quantity' => -$movement->quantity_change,
                ])
                ->values(),
        ];
    }
}
