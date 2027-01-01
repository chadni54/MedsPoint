<?php

namespace App\Domains\DeliveryLists\Support;

use App\Domains\Deliveries\Enums\DeliveryType;
use App\Domains\DeliveryLists\Enums\DeliveryListStatus;

final readonly class DeliveryListFilters
{
    public function __construct(
        /** The open tab. Null is "All". */
        public ?DeliveryType $type = null,
        public ?string $search = null,
        public ?string $date = null,
        public ?string $riderId = null,
        public ?DeliveryListStatus $status = null,
    ) {}
}
