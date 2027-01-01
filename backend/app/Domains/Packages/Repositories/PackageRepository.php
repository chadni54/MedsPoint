<?php

namespace App\Domains\Packages\Repositories;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Packages\Enums\PackageStatus;
use App\Domains\Packages\Models\Package;
use App\Domains\Packages\Support\PackageFilters;
use App\Domains\Patients\Support\PatientNameSearch;
use App\Shared\Support\LikeSearch;
use App\Shared\Support\UkDate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/** Reads orders, but never changes them. There is no delete method on purpose: packages are kept. */
class PackageRepository
{
    private const DETAILS = ['order.items', 'order.patient.mainRecord', 'order.events.doneBy', 'order.reminders.times', 'packedBy'];

    /** @return LengthAwarePaginator<int, Order> Dispensed orders. What is not packed yet comes first. */
    public function page(PackageFilters $filters, int $page, int $perPage): LengthAwarePaginator
    {
        return $this->filtered($filters)
            ->select('orders.*')
            ->when($filters->tab, fn (Builder $query) => $query->whereIn('orders.status', $this->orderStatuses($filters->tab->statuses())))
            ->when($filters->status, fn (Builder $query, PackageStatus $status) => $query->where('orders.status', $status->orderStatus()))
            ->when($filters->search !== null, fn (Builder $query) => $query->where(
                fn (Builder $any) => $this->search($any, Str::lower(Str::squish($filters->search))),
            ))
            ->orderByRaw('packages.package_number is null desc')
            ->orderByDesc('packages.package_number')
            // The longest wait first.
            ->orderBy('orders.dispensed_at')
            ->orderBy('orders.order_number')
            ->with('patient.mainRecord')
            ->paginate($perPage, ['orders.*'], 'page', $page);
    }

    /**
     * The search text and the status filter are left out, so the tabs keep their numbers.
     *
     * @return array<string, int> Order status => number of rows.
     */
    public function countByOrderStatus(PackageFilters $filters): array
    {
        return $this->filtered($filters)
            ->toBase()
            ->selectRaw('orders.status, count(*) as total')
            ->groupBy('orders.status')
            ->pluck('total', 'status')
            ->all();
    }

    /**
     * @param  list<string>  $orderIds
     * @return Collection<string, Package> By order ID.
     */
    public function forOrders(array $orderIds): Collection
    {
        return Package::query()->whereIn('order_id', $orderIds)->get()->keyBy('order_id');
    }

    public function findForOrder(string $orderId): ?Package
    {
        return Package::query()->where('order_id', $orderId)->first();
    }

    public function findByBarcode(string $barcode): ?Package
    {
        return Package::query()->where('barcode', $barcode)->first();
    }

    public function findOrFail(string $id): Package
    {
        return Package::query()->findOrFail($id);
    }

    public function detailsOrFail(string $id): Package
    {
        return Package::query()->with(self::DETAILS)->findOrFail($id);
    }

    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): Package
    {
        $package = (new Package)->forceFill($attributes);
        $package->save();

        return $package;
    }

    public function changeBarcode(Package $package, string $barcode): void
    {
        $package->forceFill(['barcode' => $barcode])->save();
    }

    /** @return Builder<Order> Everything except the open tab, the status and the search text. */
    private function filtered(PackageFilters $filters): Builder
    {
        return Order::query()
            ->leftJoin('packages', 'packages.order_id', '=', 'orders.id')
            ->whereNotNull('orders.dispensed_at')
            ->when($filters->orderId, fn (Builder $query, string $id) => $query->where('orders.id', $id))
            // Work that is not finished is shown however old it is.
            ->when($filters->days, fn (Builder $query, int $days) => $query->where(fn (Builder $either) => $either
                ->where('orders.status', '!=', OrderStatus::Delivered)
                ->orWhere('packages.ready_at', '>=', CarbonImmutable::parse(UkDate::today(), 'Europe/London')->subDays($days)->utc())));
    }

    /**
     * @param  list<PackageStatus>  $statuses
     * @return list<OrderStatus>
     */
    private function orderStatuses(array $statuses): array
    {
        return array_map(fn (PackageStatus $status) => $status->orderStatus(), $statuses);
    }

    /** @param Builder<Order> $query */
    private function search(Builder $query, string $text): void
    {
        LikeSearch::orContains($query, 'packages.package_code', $text);
        LikeSearch::orContains($query, 'orders.order_code', $text);
        PatientNameSearch::orMatches($query, 'orders.patient_id', $text);

        // Only the whole number, as a scanner types it.
        $query->orWhere('packages.barcode', Str::upper($text));
    }
}
