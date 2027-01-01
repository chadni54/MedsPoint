<?php

namespace App\Domains\Inventory\Resources;

use App\Domains\Inventory\Support\StockDemand;
use App\Domains\Inventory\Support\StockOverview;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property StockOverview $resource */
class StockOverviewResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $medicine = $this->resource->medicine;

        return [
            'id' => $medicine->id,
            'product_code' => $medicine->product_code,
            'label' => $medicine->label(),
            'product_name' => $medicine->product_name,
            // Only in the lists. The website then shows the product too, so that nobody takes the wrong one.
            'is_shared' => $this->resource->isShared,
            'unit' => $medicine->unit->value,
            'pack_size' => $medicine->pack_size,
            'box_size' => $medicine->boxSize(),
            'is_active' => $medicine->is_active,
            // In the unit, and what can be dispensed. Expired stock is on the shelf too, but never counted here.
            'stock_quantity' => $medicine->usableStock(),
            'expired_quantity' => $medicine->expiredStock(),
            'expiring_quantity' => $medicine->expiringStock(),
            'status' => $this->resource->status()->value,
            'demand' => $this->demand($this->resource->demand),
            'forecast' => $this->demand($this->resource->forecast),
            'last_change' => $this->resource->lastChange,
            'batches' => StockBatchResource::collection($medicine->batches),
        ];
    }

    /** @return array<string, int>|null In boxes. */
    private function demand(?StockDemand $demand): ?array
    {
        return $demand === null ? null : [
            'days' => $demand->days,
            'patients' => $demand->patients,
            'boxes' => $demand->boxes,
            'buffer' => $demand->buffer,
            'total' => $demand->total,
            'to_order' => $demand->toOrder,
        ];
    }
}
