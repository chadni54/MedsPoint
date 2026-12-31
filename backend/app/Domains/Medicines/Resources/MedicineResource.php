<?php

namespace App\Domains\Medicines\Resources;

use App\Domains\Medicines\Models\Medicine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Medicine */
class MedicineResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'strength' => $this->strength,
            'unit' => $this->unit->value,
            'is_active' => $this->is_active,
            'stock_quantity' => $this->stock_quantity,
        ];
    }
}
