<?php

namespace App\Domains\Orders\Services;

use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderItem;
use App\Domains\Orders\Repositories\OrderRepository;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\LazyCollection;

/**
 * What other modules need to know about orders. It uses no other module, because Orders needs
 * most of them as well.
 */
class OrderLookup
{
    public function __construct(private readonly OrderRepository $orders) {}

    public function usesMedicine(string $medicineId): bool
    {
        return $this->orders->usesMedicine($medicineId);
    }

    /**
     * The supplies of repeat patients that end in a period, so that they need the medicine again.
     *
     * @param  ?list<string>  $medicineIds  Null for all.
     * @param  string  $from  "YYYY-MM-DD"
     * @param  string  $to  This day included.
     * @return list<array{patient_id: string, patient_number: int, medicine_id: string, quantity: int, unit: string, ends_on: string}>
     */
    public function dueSupplies(?array $medicineIds, string $from, string $to): array
    {
        return $this->orders->dueSupplies($medicineIds, $from, $to);
    }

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

    /**
     * @param  list<string>  $patientIds
     * @param  list<string>  $medicineKeys
     * @param  ?Order  $own  Only orders entered after this one count.
     * @param  CarbonInterface  $since  Used when there is no such order.
     * @return array<string, string> Medicine key => order ID.
     */
    public function newerWith(array $patientIds, array $medicineKeys, ?Order $own, CarbonInterface $since): array
    {
        return $this->orders->newerWith($patientIds, $medicineKeys, $own, $since);
    }

    /**
     * @param  list<string>  $patientIds
     * @return Collection<int, OrderItem> The newest supply of each medicine, newest order first.
     */
    public function lastItems(array $patientIds): Collection
    {
        return $this->orders->lastItems($patientIds);
    }

    /**
     * @param  list<string>  $patientIds  Another patient's order is not found.
     * @param  bool  $lock  Only inside a transaction: the row stays locked until it ends.
     */
    public function find(string $id, array $patientIds, bool $lock = false): ?Order
    {
        return $this->orders->findForPatients($id, $patientIds, $lock);
    }

    /** @param list<string> $patientIds */
    public function existsForPatients(array $patientIds): bool
    {
        return $this->orders->existsForPatients($patientIds);
    }

    /**
     * @param  list<string>  $patientIds
     * @return Collection<int, Order> Packed. Newest first.
     */
    public function readyForDelivery(array $patientIds): Collection
    {
        return $this->orders->readyForDelivery($patientIds);
    }

    /** @return LazyCollection<int, Order> Repeat orders whose supply has not ended. */
    public function currentRepeats(): LazyCollection
    {
        return $this->orders->currentRepeats();
    }
}
