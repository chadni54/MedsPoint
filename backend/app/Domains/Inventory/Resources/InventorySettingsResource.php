<?php

namespace App\Domains\Inventory\Resources;

use App\Domains\Inventory\Models\InventorySettings;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin InventorySettings */
class InventorySettingsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'safety_buffer_percent' => $this->safety_buffer_percent,
            'safety_buffer_choices' => range(config('inventory.buffer.min_percent'), config('inventory.buffer.max_percent')),
            'low_stock_days' => config('inventory.low_stock_days'),
            'updated_by' => $this->updatedBy?->full_name,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
