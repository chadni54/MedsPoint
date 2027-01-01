<?php

namespace App\Domains\Inventory\Resources;

use App\Domains\Inventory\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin StockMovement */
class StockMovementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $order = $this->orderItem?->order;

        return [
            'id' => $this->id,
            'kind' => $this->kind->value,
            'quantity_change' => $this->quantity_change,
            'stock_after' => $this->stock_after,
            'batch_number' => $this->batch?->batch_number,
            'reason' => $this->reason?->value,
            'reference' => $this->reference,
            'note' => $this->note,
            // Only the code. INV-37: no patient details in the history.
            'order' => $order === null ? null : ['id' => $order->id, 'order_code' => $order->order_code],
            'done_by' => $this->doneBy?->full_name,
            // The day that staff chose. "created_at" is when it was typed in.
            'happened_on' => $this->happened_on,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
