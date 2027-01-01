<?php

namespace App\Domains\Inventory\Resources;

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
        $forecast = $this->resource->forecast;

        return [
            'id' => $medicine->id,
            'product_code' => $medicine->product_code,
            'name' => $medicine->name,
            'strength' => $medicine->strength,
            'label' => $medicine->fullLabel(),
            'unit' => $medicine->unit->value,
            'pack_size' => $medicine->pack_size,
            'is_active' => $medicine->is_active,
            // What can be dispensed. Expired stock is on the shelf too, but never counted here.
            'stock_quantity' => $medicine->usableStock(),
            'expired_quantity' => $medicine->expiredStock(),
            'expiring_quantity' => $medicine->expiringStock(),
            'minimum_stock' => $medicine->minimum_stock,
            'reorder_level' => $medicine->reorder_level,
            'state' => $this->resource->state->value,
            'is_alert' => $this->resource->isAlert(),
            'waiting_quantity' => $this->resource->waiting,
            'forecast' => [
                'history_days' => $forecast->historyDays,
                'average_daily_use' => $forecast->averageDailyUse,
                'days_left' => $forecast->daysLeft,
                'runs_out_on' => $forecast->runsOutOn,
                'projected_demand' => $forecast->projectedDemand,
                'cover_days' => config('inventory.forecast.cover_days'),
                'suggested_quantity' => $forecast->suggestedQuantity,
                'missing_reason' => $forecast->missingReason,
            ],
            'batches' => StockBatchResource::collection($medicine->batches),
        ];
    }
}
