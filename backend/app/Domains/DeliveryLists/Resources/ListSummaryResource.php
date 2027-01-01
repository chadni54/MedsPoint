<?php

namespace App\Domains\DeliveryLists\Resources;

use App\Domains\Deliveries\Enums\DeliveryStatus;
use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\DeliveryLists\Models\DeliveryList;
use App\Domains\Riders\Resources\RiderSummaryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/** @mixin DeliveryList */
class ListSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $deliveries = $this->deliveries;
        $failed = [DeliveryStatus::Failed, DeliveryStatus::Returned];

        return [
            'id' => $this->id,
            'list_code' => $this->list_code,
            'delivery_type' => $this->delivery_type->value,
            'delivery_date' => $this->delivery_date,
            // Null when its last delivery has left: then the list is closed.
            'status' => $this->status()?->value,
            'delivery_count' => $deliveries->count(),
            'failed_count' => $deliveries->whereIn('status', $failed)->count(),
            'slots' => $deliveries->map(fn (DeliveryRequest $delivery) => $delivery->slot())->filter()->unique()->sortBy('from')->values(),
            'riders' => $deliveries
                ->filter(fn (DeliveryRequest $delivery) => $delivery->assignment() !== null)
                ->groupBy(fn (DeliveryRequest $delivery) => $delivery->assignment()->rider_id)
                ->map(fn (Collection $ofRider) => [
                    ...(new RiderSummaryResource($ofRider->first()->assignment()->rider))->toArray($request),
                    'delivery_count' => $ofRider->count(),
                ])
                ->values(),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
