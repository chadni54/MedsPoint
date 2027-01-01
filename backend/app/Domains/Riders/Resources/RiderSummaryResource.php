<?php

namespace App\Domains\Riders\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A rider on the pages of other modules. Without the contact number.
 *
 * @mixin User
 */
class RiderSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rider_code' => $this->riderProfile->rider_code,
            'full_name' => $this->full_name,
            'rider_type' => $this->riderProfile->rider_type->value,
        ];
    }
}
