<?php

namespace App\Domains\Inventory\Services;

use App\Domains\Inventory\Enums\MovementKind;
use App\Domains\Inventory\Enums\StockState;
use App\Domains\Inventory\Models\StockMovement;
use App\Domains\Inventory\Repositories\StockRepository;
use App\Domains\Inventory\Support\InventoryFilters;
use App\Domains\Inventory\Support\StockForecast;
use App\Domains\Inventory\Support\StockOverview;
use App\Domains\Medicines\Models\Medicine;
use App\Domains\Medicines\Repositories\MedicineRepository;
use App\Domains\Orders\Services\OrderLookup;
use App\Shared\Support\UkDate;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Shows the stock. StockService changes it. */
class InventoryService
{
    private const USAGE_WEEKS = 12;

    public function __construct(
        private readonly MedicineRepository $medicines,
        private readonly StockRepository $stock,
        private readonly OrderLookup $orders,
    ) {}

    /**
     * The state depends on the forecast, so it is worked out for every medicine before the page
     * is cut. The medicines list is small.
     *
     * @return array{page: LengthAwarePaginator<int, StockOverview>, counts: array<string, int>}
     */
    public function search(InventoryFilters $filters, int $page): array
    {
        $found = $this->shown()->filter(fn (StockOverview $row) => $filters->search === null
            || str_contains(Str::lower("{$row->medicine->nameKey()} {$row->medicine->product_name}"), Str::lower($filters->search)));

        $counts = [
            'all' => $found->count(),
            'attention' => $found->filter->needsAttention()->count(),
            'expired' => $found->filter(fn (StockOverview $row) => $row->medicine->expiredStock() > 0)->count(),
            'expiring_soon' => $found->filter(fn (StockOverview $row) => $row->medicine->expiringStock() > 0)->count(),
        ];

        foreach (StockState::cases() as $state) {
            $counts[$state->value] = $found->filter(fn (StockOverview $row) => $row->state === $state)->count();
        }

        $rows = $found
            ->filter(fn (StockOverview $row) => match ($filters->view) {
                null => true,
                'attention' => $row->needsAttention(),
                'expired' => $row->medicine->expiredStock() > 0,
                'expiring_soon' => $row->medicine->expiringStock() > 0,
                default => $row->state->value === $filters->view,
            })
            // INV-04
            ->sortBy(fn (StockOverview $row) => [
                $row->isAlert() ? $row->state->rank() : count(StockState::cases()),
                $row->forecast->daysLeft ?? PHP_INT_MAX,
                $row->medicine->nameKey(),
            ])
            ->values();
        $perPage = config('inventory.list.per_page');

        return [
            'page' => new LengthAwarePaginator($rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page),
            'counts' => $counts,
        ];
    }

    /** INV-26 */
    public function alertCount(): int
    {
        return $this->shown()->filter->needsAttention()->count();
    }

    public function details(string $medicineId): StockOverview
    {
        $medicine = $this->medicines->findOrFail($medicineId)->load('batches');

        return $this->overviews(new Collection([$medicine]), [$medicine->id])->first();
    }

    public function setLevels(string $medicineId, ?int $minimum, ?int $reorderLevel): void
    {
        $this->medicines->save($this->medicines->findOrFail($medicineId), [
            'minimum_stock' => $minimum,
            'reorder_level' => $reorderLevel,
        ]);
    }

    /**
     * @param  ?string  $from  UK date
     * @param  ?string  $to  UK date, this day included
     * @return LengthAwarePaginator<int, StockMovement>
     */
    public function movements(string $medicineId, ?MovementKind $kind, ?string $from, ?string $to, int $page): LengthAwarePaginator
    {
        $this->medicines->findOrFail($medicineId);

        return $this->stock->movements(
            $medicineId,
            $kind,
            $from === null ? null : $this->startOf($from),
            $to === null ? null : $this->startOf($to, 1),
            $page,
            config('inventory.list.per_page'),
        );
    }

    /**
     * INV-29. Today is included here, although the average leaves it out.
     *
     * @return list<array{from: string, to: string, quantity: int}> Oldest first, without gaps.
     */
    public function usage(string $medicineId, string $by): array
    {
        $this->medicines->findOrFail($medicineId);
        $days = $by === 'week' ? 7 : 1;
        $count = $by === 'week' ? self::USAGE_WEEKS : config('inventory.forecast.usage_days');
        $start = CarbonImmutable::parse(UkDate::today())->subDays($days * $count - 1);
        $used = $this->stock->dispensedByDay($medicineId, $this->startOf($start->toDateString()));
        $periods = [];

        for ($index = 0; $index < $count; $index++) {
            $from = $start->addDays($index * $days)->toDateString();
            $to = $start->addDays(($index + 1) * $days - 1)->toDateString();
            $periods[] = [
                'from' => $from,
                'to' => $to,
                'quantity' => array_sum(array_filter($used, fn (string $day) => $day >= $from && $day <= $to, ARRAY_FILTER_USE_KEY)),
            ];
        }

        return $periods;
    }

    /** @return Collection<int, StockOverview> INV-06: inactive medicines only while they have stock. */
    private function shown(): Collection
    {
        $medicines = $this->medicines->all()
            ->filter(fn (Medicine $medicine) => $medicine->is_active || $medicine->stockOnShelf() > 0);

        return $this->overviews($medicines->toBase()->values(), null);
    }

    /**
     * @param  Collection<int, Medicine>  $medicines  With their batches.
     * @param  ?list<string>  $ids  Null when there are many.
     * @return Collection<int, StockOverview>
     */
    private function overviews(Collection $medicines, ?array $ids): Collection
    {
        $today = CarbonImmutable::parse(UkDate::today());
        $usageDays = config('inventory.forecast.usage_days');
        $used = $this->stock->dispensedBetween(
            $ids,
            $this->startOf($today->subDays($usageDays)->toDateString()),
            $this->startOf($today->toDateString()),
        );
        $firstDays = $this->stock->firstDays($ids);
        $waiting = $this->orders->waitingQuantities($ids);

        return $medicines->map(function (Medicine $medicine) use ($today, $usageDays, $used, $firstDays, $waiting): StockOverview {
            $firstDay = $firstDays[$medicine->id] ?? null;
            $historyDays = $firstDay === null ? 0 : (int) min($usageDays, CarbonImmutable::parse($firstDay)->diffInDays($today));
            // An order from before a change of the unit counts something else.
            $waitingFor = $waiting[$medicine->id][$medicine->unit->value] ?? 0;
            $forecast = StockForecast::of(
                $medicine->usableStock(),
                $used[$medicine->id] ?? 0,
                $historyDays,
                $waitingFor,
                $medicine->minimum_stock,
                $medicine->is_active,
            );

            return new StockOverview($medicine, $waitingFor, $forecast, StockState::of(
                $medicine->usableStock(),
                $medicine->minimum_stock,
                $medicine->reorder_level,
                $forecast->daysLeft,
            ));
        });
    }

    /** The moment when a UK day begins. */
    private function startOf(string $date, int $daysLater = 0): CarbonImmutable
    {
        return UkDate::at(CarbonImmutable::parse($date)->addDays($daysLater)->toDateString(), '00:00');
    }
}
