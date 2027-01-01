<?php

namespace App\Domains\Inventory\Repositories;

use App\Domains\Inventory\Enums\MovementKind;
use App\Domains\Inventory\Models\StockBatch;
use App\Domains\Inventory\Models\StockMovement;
use App\Domains\Medicines\Models\Medicine;
use App\Shared\Support\UkDate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

/** There is no delete method on purpose: batches and movements are kept. */
class StockRepository
{
    /**
     * Call inside a transaction: the medicines and their batches stay locked until it ends.
     * Always in one order, so that two orders with the same medicines cannot block each other
     * for good.
     *
     * The batches are read with a lock too. MySQL would otherwise answer with what they were
     * when the transaction began.
     *
     * @param  list<string>  $medicineIds
     * @return Collection<string, Medicine> By ID.
     */
    public function lock(array $medicineIds): Collection
    {
        return Medicine::query()
            ->whereKey($medicineIds)
            ->orderBy('id')
            ->with(['batches' => fn ($batches) => $batches->lockForUpdate()])
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
    }

    /** Also one that is used up. Call after lock(). */
    public function batchByNumber(string $medicineId, string $number): ?StockBatch
    {
        return StockBatch::query()->where('medicine_id', $medicineId)->where('batch_number', $number)->lockForUpdate()->first();
    }

    public function batchOrFail(string $medicineId, string $batchId): StockBatch
    {
        return StockBatch::query()->where('medicine_id', $medicineId)->lockForUpdate()->findOrFail($batchId);
    }

    /** @param array<string, mixed> $attributes */
    public function saveBatch(StockBatch $batch, array $attributes): void
    {
        $batch->forceFill($attributes)->save();
    }

    /** @param array<string, mixed> $attributes */
    public function addMovement(array $attributes): StockMovement
    {
        $movement = (new StockMovement)->forceFill($attributes);
        $movement->save();

        return $movement;
    }

    public function movementOfRequest(string $requestId): ?StockMovement
    {
        return StockMovement::query()->where('request_id', $requestId)->first();
    }

    public function hasMovements(string $medicineId): bool
    {
        return StockMovement::query()->where('medicine_id', $medicineId)->exists();
    }

    /**
     * Newest first.
     *
     * @return LengthAwarePaginator<int, StockMovement>
     */
    public function movements(
        string $medicineId,
        ?MovementKind $kind,
        ?CarbonImmutable $from,
        ?CarbonImmutable $before,
        int $page,
        int $perPage,
    ): LengthAwarePaginator {
        return StockMovement::query()
            ->where('medicine_id', $medicineId)
            ->when($kind, fn (Builder $query) => $query->where('kind', $kind))
            ->when($from, fn (Builder $query) => $query->where('created_at', '>=', $from->utc()))
            ->when($before, fn (Builder $query) => $query->where('created_at', '<', $before->utc()))
            ->orderByDesc('id')
            // Not the patient: who gets a medicine is health data, and nobody needs it here.
            ->with(['batch', 'doneBy', 'orderItem.order'])
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * @param  ?list<string>  $medicineIds  Null for all.
     * @return array<string, int> Medicine ID => dispensed quantity. Others are left out.
     */
    public function dispensedBetween(?array $medicineIds, CarbonImmutable $from, CarbonImmutable $before): array
    {
        return StockMovement::query()
            ->toBase()
            ->where('kind', MovementKind::Dispensed->value)
            ->when($medicineIds !== null, fn ($query) => $query->whereIn('medicine_id', $medicineIds))
            ->where('created_at', '>=', $from->utc())
            ->where('created_at', '<', $before->utc())
            ->groupBy('medicine_id')
            ->selectRaw('medicine_id, -sum(quantity_change) as used')
            ->pluck('used', 'medicine_id')
            ->map(fn ($used) => (int) $used)
            ->all();
    }

    /**
     * @param  ?list<string>  $medicineIds  Null for all.
     * @return array<string, string> Medicine ID => the UK day of its first movement.
     */
    public function firstDays(?array $medicineIds): array
    {
        return StockMovement::query()
            ->toBase()
            ->when($medicineIds !== null, fn ($query) => $query->whereIn('medicine_id', $medicineIds))
            ->groupBy('medicine_id')
            ->selectRaw('medicine_id, min(created_at) as first_at')
            ->pluck('first_at', 'medicine_id')
            ->map(fn (string $time) => UkDate::of(CarbonImmutable::parse($time, 'UTC')))
            ->all();
    }

    /** @return array<string, int> UK day => dispensed quantity. Days without usage are left out. */
    public function dispensedByDay(string $medicineId, CarbonImmutable $from): array
    {
        $days = [];

        // Grouped here, because MySQL and SQLite turn UTC into UK days differently.
        $rows = StockMovement::query()
            ->where('medicine_id', $medicineId)
            ->where('kind', MovementKind::Dispensed)
            ->where('created_at', '>=', $from->utc())
            ->get(['quantity_change', 'created_at']);

        foreach ($rows as $row) {
            $day = UkDate::of($row->created_at);
            $days[$day] = ($days[$day] ?? 0) - $row->quantity_change;
        }

        return $days;
    }
}
