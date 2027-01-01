<?php

namespace App\Domains\Schedule\Resources;

use App\Domains\Riders\Resources\RiderSummaryResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A rider with the numbers of one day. Without the contact number.
 *
 * @property array{rider: User, deliveries: array{count: int, from: ?string, to: ?string}} $resource
 */
class DayRiderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $rider = $this->resource['rider'];

        return [
            ...(new RiderSummaryResource($rider))->toArray($request),
            'status' => $rider->status->value,
            'is_available' => $rider->riderProfile->is_available,
            'is_pin_locked' => $rider->riderProfile->pin_locked_at !== null,
            'deliveries' => $this->resource['deliveries'],
        ];
    }
}
