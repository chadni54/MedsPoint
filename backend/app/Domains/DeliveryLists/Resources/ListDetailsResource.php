<?php

namespace App\Domains\DeliveryLists\Resources;

use App\Domains\DeliveryLists\Models\DeliveryList;
use Illuminate\Http\Request;

/** @mixin DeliveryList */
class ListDetailsResource extends ListSummaryResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $newest = $this->deliveries->map->assignment()->filter()->sortByDesc('assigned_at')->first();

        return [
            ...parent::toArray($request),
            'created_by' => $this->createdBy->full_name,
            // The newest assignment of its deliveries.
            'assigned_at' => $newest?->assigned_at->toIso8601String(),
            'assigned_by' => $newest?->assignedBy->full_name,
            'deliveries' => ListedDeliveryResource::collection($this->deliveries),
        ];
    }
}
