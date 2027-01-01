<?php

namespace App\Domains\Deliveries\Support;

use App\Domains\Deliveries\Enums\DeliveryPeriod;
use App\Domains\Deliveries\Enums\DeliveryStatus;
use App\Domains\Deliveries\Enums\DeliveryTab;
use App\Domains\Deliveries\Enums\DeliveryType;

final readonly class DeliveryFilters
{
    public function __construct(
        /** Null is "All". */
        public ?DeliveryTab $tab = null,
        public ?string $search = null,
        public ?DeliveryStatus $status = null,
        public ?DeliveryType $type = null,
        public ?DeliveryPeriod $period = null,
        public bool $onlyOpen = false,
        public ?string $patientId = null,
        public ?string $orderId = null,
    ) {}
}
