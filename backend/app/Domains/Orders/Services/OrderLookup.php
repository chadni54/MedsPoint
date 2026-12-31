<?php

namespace App\Domains\Orders\Services;

use App\Domains\Orders\Repositories\OrderRepository;

/**
 * What the GP requests module needs to know about orders. It uses no other module, because
 * entering an order needs GP requests as well.
 */
class OrderLookup
{
    public function __construct(private readonly OrderRepository $orders) {}

    public function existsForGpRequest(string $gpRequestId): bool
    {
        return $this->orders->existsForGpRequest($gpRequestId);
    }

    /**
     * @param  list<string>  $patientIds  A patient and the records linked to it.
     * @param  list<string>  $medicineIds
     * @return array<string, string> Medicine ID => "YYYY-MM-DD". Unknown ones are left out.
     */
    public function lastEndDates(array $patientIds, array $medicineIds): array
    {
        return $this->orders->lastEndDates($patientIds, $medicineIds);
    }
}
