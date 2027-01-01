<?php

namespace App\Domains\DeliveryLists\Resources;

use App\Domains\Deliveries\Resources\DeliveryListResource;
use Illuminate\Http\Request;

/** A delivery inside a list, or one that can be added: the row of Delivery requests with its address and package. */
class ListedDeliveryResource extends DeliveryListResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'address' => $this->address,
            'postcode' => $this->postcode,
            'package_code' => $this->package?->package_code,
        ];
    }
}
