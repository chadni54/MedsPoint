<?php

namespace App\Domains\Deliveries\Services;

use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Deliveries\Repositories\DeliveryRepository;
use Illuminate\Database\Eloquent\Collection;

/** What the Packages module needs to know about deliveries. It uses no other module's service. */
class DeliveryLookup
{
    public function __construct(private readonly DeliveryRepository $deliveries) {}

    /**
     * @param  list<string>  $orderIds
     * @return Collection<string, DeliveryRequest> By order ID. A cancelled request does not count.
     */
    public function newestForOrders(array $orderIds): Collection
    {
        return $this->deliveries->newestForOrders($orderIds);
    }
}
