<?php

namespace App\Domains\DeliveryHistory\Support;

use App\Domains\Deliveries\Enums\DeliveryStatus;
use App\Domains\Deliveries\Enums\DeliveryType;

final readonly class HistoryFilters
{
    public function __construct(
        public ?string $search = null,
        public ?string $riderId = null,
        public ?DeliveryStatus $status = null,
        public ?DeliveryType $type = null,
        /** Null is every date, also later ones. */
        public ?int $days = null,
    ) {}
}
