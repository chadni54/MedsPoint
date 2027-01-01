<?php

namespace App\Domains\Deliveries\Support;

use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Orders\Models\Order;
use App\Domains\Packages\Models\Package;
use App\Domains\Patients\Models\Patient;
use Illuminate\Support\Collection;

/** What staff can choose from when they create a request for one patient. */
final readonly class DeliveryForm
{
    /**
     * @param  Collection<int, Order>  $orders  With a ready package, and without an open request.
     * @param  Collection<string, Package>  $packages  By order ID.
     * @param  Collection<int, DeliveryRequest>  $openDeliveries
     */
    public function __construct(
        public Patient $patient,
        public Collection $orders,
        public Collection $packages,
        public bool $hasOrders,
        public Collection $openDeliveries,
    ) {}
}
