<?php

namespace App\Domains\Inventory\Resources;

use App\Domains\Inventory\Models\StockBatch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin StockBatch */
class StockBatchResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'batch_number' => $this->batch_number,
            'expires_on' => $this->expires_on,
            'quantity' => $this->quantity,
            'is_expired' => $this->isExpired(),
            'expires_soon' => $this->expiresSoon(),
        ];
    }
}
