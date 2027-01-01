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
            'product_code' => $this->product_code,
            'rxweb_product_ref' => $this->rxweb_product_ref,
            'dmd_code' => $this->dmd_code,
            'name' => $this->name,
            'product_name' => $this->product_name,
            'strength' => $this->strength,
            'dosage_form' => $this->dosage_form?->value,
            'unit' => $this->unit->value,
            'pack_size' => $this->pack_size,
            'is_active' => $this->is_active,
            // Without expired batches. The Inventory module has the details.
            'stock_quantity' => $this->usableStock(),
            // Null for medicines from before this was saved.
            'added_by' => $this->whenLoaded('addedBy', fn () => $this->addedBy?->full_name),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
