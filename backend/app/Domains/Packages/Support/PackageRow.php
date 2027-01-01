<?php

namespace App\Domains\Packages\Support;

use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Orders\Models\Order;
use App\Domains\Packages\Models\Package;

/** One line of the list: a dispensed order, with its package once it is packed. */
final readonly class PackageRow
{
    public function __construct(
        public Order $order,
        public ?Package $package,
        /** The newest request that is not cancelled. */
        public ?DeliveryRequest $delivery,
    ) {}
}
