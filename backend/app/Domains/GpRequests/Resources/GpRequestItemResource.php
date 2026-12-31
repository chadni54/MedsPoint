<?php

namespace App\Domains\GpRequests\Resources;

use App\Domains\GpRequests\Models\GpRequestItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin GpRequestItem */
class GpRequestItemResource extends JsonResource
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
            'due_date' => $this->due_date,
            'decision' => $this->decision->value,
            'rejection_reason' => $this->rejection_reason,
        ];
    }
}
