<?php

namespace App\Domains\Inventory\Services;

use App\Domains\Inventory\Enums\MovementKind;
use App\Domains\Inventory\Models\InventorySettings;
use App\Domains\Inventory\Models\StockMovement;
use App\Domains\Inventory\Repositories\InventorySettingsRepository;
use App\Domains\Inventory\Repositories\StockRepository;
use App\Domains\Inventory\Support\InventoryFilters;
use App\Domains\Inventory\Support\StockDemand;
use App\Domains\Inventory\Support\StockOverview;
use App\Domains\Medicines\Models\Medicine;
use App\Domains\Medicines\Repositories\MedicineRepository;
use App\Domains\Orders\Services\OrderLookup;
use App\Domains\Patients\Repositories\PatientRepository;
use App\Models\User;
use App\Shared\Support\UkDate;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Shows the stock and what repeat patients need. StockService changes the stock. */
class InventoryService
{
    public function __construct(
        private readonly MedicineRepository $medicines,
        private readonly StockRepository $stock,
        private readonly InventorySettingsRepository $settings,
        private readonly OrderLookup $orders,
        private readonly PatientRepository $patients,
    ) {}

    /**
     * The status depends on the demand, so it is worked out for every medicine before the page
     * is cut. The medicines list is small.
     *
     * @param  ?int  $forecastDays  Also works out the demand for these days.
     * @return array{page: LengthAwarePaginator<int, StockOverview>, counts: array{all: int, low: int}}
     */
    public function search(InventoryFilters $filters, int $page, ?int $forecastDays = null): array
    {
        $all = $this->shown($forecastDays);
        $rows = $all
            ->filter(fn (StockOverview $row) => $filters->fits($row) && $this->matches($row->medicine, $filters->search))
            // INV-47
            ->sortBy(fn (StockOverview $row) => [
                $row->status()->rank(),
                -($row->demand->total ?? 0),
                $row->medicine->nameKey(),
                $row->medicine->product_code,
            ])
            ->values();

        return [
            'page' => $this->paginate($rows, $page),
            // The numbers of the tabs, so without the search.
            'counts' => ['all' => $all->count(), 'low' => $all->filter->isLow()->count()],
        ];
    }

    /** INV-26 */
    public function lowCount(): int
    {
        return $this->shown()->filter->isLow()->count();
    }

    public function details(string $medicineId, ?int $forecastDays = null): StockOverview
    {
        $medicine = $this->medicines->findOrFail($medicineId)->load('batches');

        return $this->overviews(new Collection([$medicine]), [$medicine->id], $forecastDays)->first();
    }

    /**
     * INV-49: who is behind the number of patients in the forecast. Earliest first.
     *
     * @return LengthAwarePaginator<int, array{id: string, patient_code: string, full_name: string, boxes: ?int, due_on: string, is_overdue: bool}>
     */
    public function patientsDue(Medicine $medicine, int $days, int $page): LengthAwarePaginator
    {
        $rows = collect($this->dueSupplies([$medicine->id], $days))
            ->filter(fn (array $row) => $this->isCounted($row, $medicine))
            ->sortBy(fn (array $row) => [$row['ends_on'], $row['patient_number']])
            ->values();
        $found = $this->paginate($rows, $page);
        $patients = $this->patients->findMany($found->pluck('patient_id')->all())->keyBy('id');
        $boxSize = $medicine->boxSize();

        return $found->through(fn (array $row) => [
            'id' => $row['patient_id'],
            'patient_code' => $patients[$row['patient_id']]->patient_code,
            'full_name' => $patients[$row['patient_id']]->full_name,
            'boxes' => $boxSize === null ? null : StockDemand::boxesFor($row['quantity'], $boxSize),
            'due_on' => $row['ends_on'],
            'is_overdue' => $row['ends_on'] < UkDate::today(),
        ]);
    }

    public function settings(): InventorySettings
    {
        return $this->settings->get();
    }

    public function saveSettings(int $bufferPercent, User $user): InventorySettings
    {
        return $this->settings->save($bufferPercent, $user);
    }

    /**
     * @param  ?string  $from  UK date
     * @param  ?string  $to  UK date, this day included
     * @return LengthAwarePaginator<int, StockMovement>
     */
    public function movements(string $medicineId, ?MovementKind $kind, ?string $from, ?string $to, int $page): LengthAwarePaginator
    {
        $this->medicines->findOrFail($medicineId);

        return $this->stock->movements($medicineId, $kind, $from, $to, $page, config('inventory.list.per_page'));
    }

    private function matches(Medicine $medicine, ?string $search): bool
    {
        return $search === null
            || Str::contains("{$medicine->label()}\n{$medicine->product_name}\n{$medicine->product_code}", $search, ignoreCase: true);
    }

    /** @return Collection<int, StockOverview> INV-06: inactive medicines only while they have stock. */
    private function shown(?int $forecastDays = null): Collection
    {
        $medicines = $this->medicines->all()
            ->filter(fn (Medicine $medicine) => $medicine->is_active || $medicine->stockOnShelf() > 0);

        return $this->overviews($medicines->toBase()->values(), null, $forecastDays);
    }

    /**
     * @param  Collection<int, Medicine>  $medicines  With their batches.
     * @param  ?list<string>  $ids  Null when there are many.
     * @return Collection<int, StockOverview>
     */
    private function overviews(Collection $medicines, ?array $ids, ?int $forecastDays): Collection
    {
        $alertDays = config('inventory.low_stock_days');
        $buffer = $this->settings->get()->safety_buffer_percent;
        $supplies = collect($this->dueSupplies($ids, max($alertDays, $forecastDays ?? 0)))->groupBy('medicine_id');
        $changes = $this->stock->lastChanges($ids);
        $names = $medicines->countBy(fn (Medicine $medicine) => $medicine->nameKey());

        return $medicines->map(function (Medicine $medicine) use ($alertDays, $forecastDays, $buffer, $supplies, $changes, $names): StockOverview {
            $due = $supplies->get($medicine->id, new Collection)->filter(fn (array $row) => $this->isCounted($row, $medicine));

            return new StockOverview(
                $medicine,
                $this->demand($medicine, $due, $alertDays, $buffer),
                $forecastDays === null ? null : $this->demand($medicine, $due, $forecastDays, $buffer),
                $changes[$medicine->id] ?? null,
                $names[$medicine->nameKey()] > 1,
            );
        });
    }

    /** @param Collection<int, array<string, mixed>> $due */
    private function demand(Medicine $medicine, Collection $due, int $days, int $buffer): ?StockDemand
    {
        $boxSize = $medicine->boxSize();

        if ($boxSize === null) {
            return null;
        }

        $lastDay = $this->daysAhead($days);
        $due = $due->filter(fn (array $row) => $row['ends_on'] <= $lastDay);

        return new StockDemand(
            $days,
            $due->count(),
            $due->sum(fn (array $row) => StockDemand::boxesFor($row['quantity'], $boxSize)),
            intdiv($medicine->usableStock(), $boxSize),
            $buffer,
            $medicine->is_active,
        );
    }

    /**
     * @param  ?list<string>  $medicineIds
     * @return list<array{patient_id: string, patient_number: int, medicine_id: string, quantity: int, unit: string, ends_on: string}>
     */
    private function dueSupplies(?array $medicineIds, int $days): array
    {
        return $this->orders->dueSupplies($medicineIds, $this->daysAhead(-config('inventory.overdue_days')), $this->daysAhead($days));
    }

    /**
     * A supply from before a change of the unit counts something else.
     *
     * @param  array<string, mixed>  $supply
     */
    private function isCounted(array $supply, Medicine $medicine): bool
    {
        return $supply['unit'] === $medicine->unit->value;
    }

    private function daysAhead(int $days): string
    {
        return CarbonImmutable::parse(UkDate::today())->addDays($days)->toDateString();
    }

    /**
     * @template T
     *
     * @param  Collection<int, T>  $rows
     * @return LengthAwarePaginator<int, T>
     */
    private function paginate(Collection $rows, int $page): LengthAwarePaginator
    {
        $perPage = config('inventory.list.per_page');

        return new LengthAwarePaginator($rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page);
    }
}
