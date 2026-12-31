<?php

namespace App\Domains\Orders\Resources;

use App\Domains\GpRequests\Models\GpRequest;
use App\Domains\GpRequests\Models\GpRequestItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin GpRequest What the order form is filled with. */
class ApprovedGpRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'request_code' => $this->request_code,
            'approved_on' => $this->reply_date,
            'source' => $this->source?->value,
            'items' => $this->approvedItems()->map(fn (GpRequestItem $item) => [
                'medicine_id' => $item->medicine_id,
                'medicine_name' => $item->medicine_name,
                'strength' => $item->strength,
                'quantity' => $item->quantity,
                'quantity_unit' => $item->quantity_unit->value,
            ])->values(),
        ];
    }
}
