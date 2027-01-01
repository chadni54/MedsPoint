<?php

namespace App\Domains\Deliveries\Repositories;

use App\Domains\Deliveries\Enums\DeliveryPeriod;
use App\Domains\Deliveries\Enums\DeliveryStatus;
use App\Domains\Deliveries\Enums\DeliveryTab;
use App\Domains\Deliveries\Enums\DeliveryType;
use App\Domains\Deliveries\Models\DeliveryRequest;
use App\Domains\Deliveries\Support\DeliveryFilters;
use App\Domains\Orders\Models\Order;
use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Support\PatientNameSearch;
use App\Domains\Patients\Support\UkMobile;
use App\Shared\Support\LikeSearch;
use App\Shared\Support\UkDate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/** There is no delete method on purpose: delivery requests are kept. */
class DeliveryRepository
{
    private const DETAILS = [
        'patient.mainRecord', 'order.events.doneBy', 'order.reminders.times', 'package', 'createdBy', 'events.doneBy',
        'deliveryList', 'assignments.rider.riderProfile', 'assignments.assignedBy', 'assignments.endedBy', 'failures',
    ];

    /**
     * @param  ?list<string>  $patientIds
     * @return LengthAwarePaginator<int, DeliveryRequest>
     */
    public function page(DeliveryFilters $filters, ?array $patientIds, int $page, int $perPage): LengthAwarePaginator
    {
        return $this->filtered($filters, $patientIds)
            ->when($filters->tab, fn (Builder $query, DeliveryTab $tab) => $query->whereIn('status', $tab->statuses()))
            ->when($filters->status, fn (Builder $query, DeliveryStatus $status) => $query->where('status', $status))
            ->when($filters->search !== null, fn (Builder $query) => $query->where(
                fn (Builder $any) => $this->search($any, Str::lower(Str::squish($filters->search))),
            ))
            ->orderByDesc('request_number')
            ->with(DeliveryRequest::ROW)
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * The search text and the status filter are left out, so the tabs keep their numbers.
     *
     * @param  ?list<string>  $patientIds
     * @return array<string, int> Status => number of requests.
     */
    public function countByStatus(DeliveryFilters $filters, ?array $patientIds): array
    {
        return $this->filtered($filters, $patientIds)
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();
    }

    /**
     * @param  list<string>  $orderIds
     * @return Collection<string, DeliveryRequest> By order ID, without the cancelled ones.
     */
    public function newestForOrders(array $orderIds): Collection
    {
        return DeliveryRequest::query()
            ->whereIn('order_id', $orderIds)
            ->where('status', '!=', DeliveryStatus::Cancelled)
            // The last one of each order is kept.
            ->orderBy('request_number')
            ->get()
            ->keyBy('order_id');
    }

    /** @return Collection<int, DeliveryRequest> Oldest request first. */
    public function outForDelivery(int $limit): Collection
    {
        return DeliveryRequest::query()
            ->where('status', DeliveryStatus::OutForDelivery)
            ->orderBy('request_number')
            ->with(['patient.mainRecord', 'newestAssignment.rider.riderProfile'])
            ->limit($limit)
            ->get();
    }

    public function orderIdOrFail(string $id): string
    {
        return DeliveryRequest::query()->select('order_id')->whereKey($id)->firstOrFail()->order_id;
    }

    public function detailsOrFail(string $id): DeliveryRequest
    {
        return DeliveryRequest::query()->with(self::DETAILS)->findOrFail($id);
    }

    /** Call inside a transaction: the row stays locked until it ends. */
    public function lockOrFail(string $id): DeliveryRequest
    {
        return DeliveryRequest::query()->lockForUpdate()->findOrFail($id);
    }

    /**
     * Call inside a transaction. Always in the order of the ID, so that two people who choose the
     * same requests do not block each other.
     *
     * @param  list<string>  $ids
     * @return Collection<int, DeliveryRequest>
     */
    public function lockMany(array $ids): Collection
    {
        return DeliveryRequest::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
    }

    /** @return Collection<int, DeliveryRequest> Call inside a transaction, after locking the list. */
    public function lockOfList(string $listId): Collection
    {
        return DeliveryRequest::query()->where('delivery_list_id', $listId)->orderBy('id')->lockForUpdate()->get();
    }

    /** Without a new version: a list says nothing about the request that somebody else may be editing. */
    public function setList(DeliveryRequest $delivery, ?string $listId): void
    {
        $delivery->forceFill(['delivery_list_id' => $listId])->save();
    }

    public function openForOrder(string $orderId): ?DeliveryRequest
    {
        return DeliveryRequest::query()->where('open_order_id', $orderId)->first();
    }

    /**
     * @param  list<string>  $patientIds
     * @return Collection<int, DeliveryRequest> Oldest first.
     */
    public function openForPatients(array $patientIds): Collection
    {
        return DeliveryRequest::query()
            ->whereIn('patient_id', $patientIds)
            ->whereNotNull('open_order_id')
            ->orderBy('request_number')
            ->get();
    }

    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): DeliveryRequest
    {
        $delivery = (new DeliveryRequest)->forceFill($attributes);
        $delivery->save();

        return $delivery->refresh();
    }

    /**
     * Saves the unsaved attributes and raises the version. Returns false, and saves nothing,
     * when somebody else saved since this record was read.
     */
    public function saveNextVersion(DeliveryRequest $delivery): bool
    {
        $startedFrom = $delivery->getOriginal('version');
        $delivery->forceFill(['version' => $startedFrom + 1]);

        $saved = DeliveryRequest::query()
            ->whereKey($delivery->getKey())
            ->where('version', $startedFrom)
            ->update($delivery->getDirty());

        if ($saved === 1) {
            $delivery->syncOriginal();
        }

        return $saved === 1;
    }

    /**
     * Everything except the open tab, the status and the search text.
     *
     * @param  ?list<string>  $patientIds
     * @return Builder<DeliveryRequest>
     */
    private function filtered(DeliveryFilters $filters, ?array $patientIds): Builder
    {
        return DeliveryRequest::query()
            ->when($patientIds !== null, fn (Builder $query) => $query->whereIn('patient_id', $patientIds))
            ->when($filters->orderId, fn (Builder $query, string $id) => $query->where('order_id', $id))
            ->when($filters->onlyOpen, fn (Builder $query) => $query->whereNotNull('open_order_id'))
            ->when($filters->type, fn (Builder $query, DeliveryType $type) => $query->where('delivery_type', $type))
            ->when($filters->period, fn (Builder $query, DeliveryPeriod $period) => $this->inPeriod($query, $period));
    }

    /** @param Builder<DeliveryRequest> $query */
    private function inPeriod(Builder $query, DeliveryPeriod $period): void
    {
        $today = UkDate::today();
        $inDays = fn (int $days) => CarbonImmutable::parse($today)->addDays($days)->toDateString();

        match ($period) {
            DeliveryPeriod::Today => $query->where('delivery_date', $today),
            DeliveryPeriod::Tomorrow => $query->where('delivery_date', $inDays(1)),
            DeliveryPeriod::Week => $query->whereBetween('delivery_date', [$today, $inDays(6)]),
            DeliveryPeriod::Passed => $query->whereNotNull('open_order_id')->where('delivery_date', '<', $today),
        };
    }

    /** @param Builder<DeliveryRequest> $query */
    private function search(Builder $query, string $text): void
    {
        LikeSearch::orContains($query, 'request_code', $text);

        $orders = Order::query()->select('id')->where(fn (Builder $order) => LikeSearch::orContains($order, 'order_code', $text));
        $query->orWhereIn('order_id', $orders);

        PatientNameSearch::orMatches($query, 'patient_id', $text);

        // Only for text that looks like a phone number, so that "DR-1001" does not find numbers.
        if (preg_match('/\A[\d\s().+\-]+\z/', $text) === 1 && ($digits = preg_replace('/\D/', '', $text)) !== '') {
            $query->orWhereIn('patient_id', Patient::query()->select('id')->where(function (Builder $patient) use ($digits): void {
                foreach (UkMobile::searchPatterns($digits) as $pattern) {
                    LikeSearch::orLike($patient, 'mobile', $pattern);
                }
            }));
        }
    }
}
