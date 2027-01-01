<?php

namespace App\Domains\Orders\Repositories;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Enums\OrderTab;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderItem;
use App\Domains\Orders\Support\OrderFilters;
use App\Domains\Patients\Enums\PatientStatus;
use App\Domains\Patients\Enums\PrescriptionType;
use App\Domains\Patients\Support\PatientNameSearch;
use App\Shared\Support\LikeSearch;
use App\Shared\Support\UkDate;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Str;

/** There is no delete method on purpose: orders are kept. */
class OrderRepository
{
    private const DETAILS = ['items.medicine.batches', 'items.movements.batch', 'patient.mainRecord', 'surgery', 'gp', 'gpRequest', 'events.doneBy', 'reminders.times'];

    /**
     * @param  ?list<string>  $patientIds
     * @return LengthAwarePaginator<int, Order>
     */
    public function page(OrderFilters $filters, ?array $patientIds, int $page, int $perPage): LengthAwarePaginator
    {
        // OR-06: To dispense is a work list, so the longest wait comes first.
        $direction = $filters->tab === OrderTab::ToDispense ? 'asc' : 'desc';

        return $this->filtered($filters, $patientIds)
            ->when($filters->tab, fn (Builder $query, OrderTab $tab) => $query->whereIn('status', $tab->statuses()))
            ->when($filters->status, fn (Builder $query, OrderStatus $status) => $query->where('status', $status))
            ->when($filters->search !== null, fn (Builder $query) => $query->where(
                fn (Builder $any) => $this->search($any, Str::lower(Str::squish($filters->search))),
            ))
            ->orderBy('order_number', $direction)
            ->with(['items.medicine.batches', 'patient.mainRecord'])
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * The search text and the status filter are left out, so the tabs keep their numbers.
     *
     * @param  ?list<string>  $patientIds
     * @return array<string, int> Status => number of orders.
     */
    public function countByStatus(OrderFilters $filters, ?array $patientIds): array
    {
        return $this->filtered($filters, $patientIds)
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();
    }

    public function detailsOrFail(string $id): Order
    {
        return Order::query()->with(self::DETAILS)->findOrFail($id);
    }

    public function findOrFail(string $id): Order
    {
        return Order::query()->findOrFail($id);
    }

    /** Call inside a transaction: the row stays locked until it ends. */
    public function lockOrFail(string $id): Order
    {
        return Order::query()->lockForUpdate()->findOrFail($id);
    }

    /** @param list<string> $patientIds */
    public function findForPatients(string $id, array $patientIds, bool $lock): ?Order
    {
        return Order::query()
            ->whereIn('patient_id', $patientIds)
            ->when($lock, fn (Builder $query) => $query->lockForUpdate())
            ->find($id);
    }

    /** @param list<string> $patientIds */
    public function existsForPatients(array $patientIds): bool
    {
        return Order::query()->whereIn('patient_id', $patientIds)->exists();
    }

    /**
     * @param  list<string>  $patientIds
     * @return Collection<int, Order>
     */
    public function readyForDelivery(array $patientIds): Collection
    {
        $statuses = array_filter(OrderStatus::cases(), fn (OrderStatus $status) => $status->isReadyForDelivery());

        return Order::query()
            ->whereIn('patient_id', $patientIds)
            ->whereIn('status', $statuses)
            ->orderByDesc('order_number')
            ->with('items')
            ->get();
    }

    public function findByReference(string $reference, ?string $exceptId): ?Order
    {
        return Order::query()
            ->where('rxweb_order_ref', $reference)
            ->when($exceptId, fn (Builder $query, string $id) => $query->whereKeyNot($id))
            ->first();
    }

    public function usesMedicine(string $medicineId): bool
    {
        return OrderItem::query()->where('medicine_id', $medicineId)->exists();
    }

    /**
     * Only the newest supply that was dispensed counts, for each person and treatment. An order
     * that still waits ends later, but its boxes are still on the shelf. A failed delivery
     * counts, because its boxes have left.
     *
     * @param  ?list<string>  $medicineIds  Null for all.
     * @param  string  $from  "YYYY-MM-DD"
     * @param  string  $to  This day included.
     * @return list<array{patient_id: string, patient_number: int, medicine_id: string, quantity: int, unit: string, ends_on: string}>
     */
    public function dueSupplies(?array $medicineIds, string $from, string $to): array
    {
        // A linked record stands for its main one. rank() keeps two strengths or forms of one order.
        $supplies = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('patients as own', 'own.id', '=', 'orders.patient_id')
            ->leftJoin('patients as main', 'main.id', '=', 'own.linked_to_patient_id')
            ->whereNotNull('orders.dispensed_at')
            ->select(['order_items.medicine_id', 'order_items.quantity', 'order_items.quantity_unit as unit', 'order_items.ends_on', 'orders.prescription_type'])
            ->selectRaw('coalesce(main.id, own.id) as patient_id')
            ->selectRaw('coalesce(main.code_number, own.code_number) as patient_number')
            ->selectRaw('coalesce(main.status, own.status) as patient_status')
            ->selectRaw('rank() over (partition by coalesce(main.id, own.id), order_items.medicine_key order by orders.dispensed_at desc, orders.order_number desc) as place');

        return DB::query()->fromSub($supplies, 'supplies')
            ->where('place', 1)
            ->whereIn('prescription_type', [PrescriptionType::Repeat->value, PrescriptionType::Erd->value])
            ->where('patient_status', PatientStatus::Active->value)
            ->whereBetween('ends_on', [$from, $to])
            ->when($medicineIds !== null, fn ($query) => $query->whereIn('medicine_id', $medicineIds))
            ->get()
            ->map(fn (object $row) => [
                'patient_id' => $row->patient_id,
                'patient_number' => (int) $row->patient_number,
                'medicine_id' => $row->medicine_id,
                'quantity' => (int) $row->quantity,
                'unit' => $row->unit,
                'ends_on' => $row->ends_on,
            ])
            ->all();
    }

    public function existsForGpRequest(string $gpRequestId, ?string $exceptId = null): bool
    {
        return Order::query()
            ->where('gp_request_id', $gpRequestId)
            ->when($exceptId, fn (Builder $query, string $id) => $query->whereKeyNot($id))
            ->exists();
    }

    /**
     * @param  list<string>  $patientIds
     * @param  list<string>  $medicineIds
     * @return array<string, string> Medicine ID => the latest day that a supply lasts.
     */
    public function lastEndDates(array $patientIds, array $medicineIds): array
    {
        return OrderItem::query()
            ->toBase()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.patient_id', $patientIds)
            // The patient does not have this medicine.
            ->where('orders.status', '!=', OrderStatus::Failed->value)
            ->whereIn('order_items.medicine_id', $medicineIds)
            ->groupBy('order_items.medicine_id')
            ->selectRaw('order_items.medicine_id, max(order_items.ends_on) as last_day')
            ->pluck('last_day', 'medicine_id')
            ->all();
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
        return OrderItem::query()
            ->whereIn('medicine_key', $medicineKeys)
            ->whereIn('order_id', Order::query()
                ->select('id')
                ->whereIn('patient_id', $patientIds)
                ->where('status', '!=', OrderStatus::Failed)
                ->when($own, fn (Builder $query) => $query->where('order_number', '>', $own->order_number))
                ->when($own === null, fn (Builder $query) => $query->where('created_at', '>', $since)))
            ->pluck('order_id', 'medicine_key')
            ->all();
    }

    /**
     * @param  list<string>  $patientIds
     * @return Collection<int, OrderItem> The newest supply of each medicine, newest order first.
     */
    public function lastItems(array $patientIds): Collection
    {
        return OrderItem::query()
            ->select('order_items.*')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.patient_id', $patientIds)
            ->where('orders.status', '!=', OrderStatus::Failed->value)
            ->orderByDesc('orders.order_number')
            ->orderBy('order_items.position')
            ->with('order')
            ->get()
            ->unique('medicine_id')
            ->values();
    }

    /**
     * Repeat orders with a supply that has not ended, for which staff wanted a reminder.
     *
     * @return LazyCollection<int, Order>
     */
    public function currentRepeats(): LazyCollection
    {
        return Order::query()
            ->where('prescription_type', PrescriptionType::Repeat)
            ->where('set_reminder', true)
            ->where('status', '!=', OrderStatus::Failed)
            ->whereHas('items', fn (Builder $items) => $items->where('ends_on', '>=', UkDate::today()))
            ->with(['items', 'patient.mainRecord'])
            ->lazyById(200, 'order_number');
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $items
     */
    public function create(array $attributes, array $items): Order
    {
        $order = (new Order)->forceFill($attributes);
        $order->save();
        $this->addItems($order, $items);

        return $order->refresh();
    }

    /**
     * Makes the medicines of the order equal to the list. Only before dispensing starts.
     *
     * @param  list<array<string, mixed>>  $items
     */
    public function replaceItems(Order $order, array $items): void
    {
        // Removed first, so that a new row can have the same medicine as an old one.
        $order->items()->delete();
        $this->addItems($order, $items);
        $order->unsetRelation('items');
    }

    /** @param array<string, mixed> $attributes */
    public function updateItem(OrderItem $item, array $attributes): void
    {
        $item->forceFill($attributes)->save();
    }

    /**
     * Saves the unsaved attributes and raises the version. Returns false, and saves nothing,
     * when somebody else saved since this record was read.
     */
    public function saveNextVersion(Order $order): bool
    {
        $startedFrom = $order->getOriginal('version');
        $order->forceFill(['version' => $startedFrom + 1]);

        $saved = Order::query()
            ->whereKey($order->getKey())
            ->where('version', $startedFrom)
            ->update($order->getDirty());

        if ($saved === 1) {
            $order->syncOriginal();
        }

        return $saved === 1;
    }

    /** @param list<array<string, mixed>> $items */
    private function addItems(Order $order, array $items): void
    {
        foreach ($items as $position => $item) {
            (new OrderItem)->forceFill([...$item, 'order_id' => $order->id, 'position' => $position])->save();
        }
    }

    /**
     * Everything except the open tab, the status and the search text.
     *
     * @param  ?list<string>  $patientIds
     * @return Builder<Order>
     */
    private function filtered(OrderFilters $filters, ?array $patientIds): Builder
    {
        return Order::query()
            ->when($patientIds !== null, fn (Builder $query) => $query->whereIn('patient_id', $patientIds))
            ->when($filters->source, fn (Builder $query, $source) => $query->where('source', $source))
            // An order that is not delivered is shown however old it is. Nothing else reminds
            // staff of it.
            ->when($filters->days, fn (Builder $query, int $days) => $query->where(fn (Builder $either) => $either
                ->where('status', '!=', OrderStatus::Delivered)
                ->orWhere('created_at', '>=', CarbonImmutable::parse(UkDate::today(), 'Europe/London')->subDays($days)->utc())));
    }

    /** @param Builder<Order> $query */
    private function search(Builder $query, string $text): void
    {
        LikeSearch::orContains($query, 'order_code', $text);
        LikeSearch::orContains($query, 'rxweb_order_ref', $text);

        $query->orWhereHas('items', fn (Builder $items) => $items->where(
            fn (Builder $item) => LikeSearch::orContains($item, 'medicine_key', $text),
        ));

        PatientNameSearch::orMatches($query, 'patient_id', $text);
    }
}
