<?php

namespace App\Domains\Packages\Services;

use App\Domains\Packages\Models\Package;
use App\Domains\Packages\Repositories\PackageRepository;
use Illuminate\Database\Eloquent\Collection;

/** What other modules need to know about packages. It uses no other module's service. */
class PackageLookup
{
    public function __construct(private readonly PackageRepository $packages) {}

    /**
     * @param  list<string>  $orderIds
     * @return Collection<string, Package> By order ID. Orders without a package are left out.
     */
    public function forOrders(array $orderIds): Collection
    {
        return $this->packages->forOrders($orderIds);
    }

    public function existsForOrder(string $orderId): bool
    {
        return $this->packages->findForOrder($orderId) !== null;
    }
}
