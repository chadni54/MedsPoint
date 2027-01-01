<?php

namespace App\Domains\Inventory\Repositories;

use App\Domains\Inventory\Enums\MovementKind;
use App\Domains\Inventory\Models\StockBatch;
use App\Domains\Inventory\Models\StockMovement;
use App\Domains\Medicines\Models\Medicine;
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
     * The last one that was typed in comes first, so that the stock after each change follows on.
     *
     * @return LengthAwarePaginator<int, StockMovement>
     */
    public function movements(
        string $medicineId,
        ?MovementKind $kind,
        ?string $from,
        ?string $to,
        int $page,
        int $perPage,
    ): LengthAwarePaginator {
        return StockMovement::query()
            ->where('medicine_id', $medicineId)
            ->when($kind, fn (Builder $query) => $query->where('kind', $kind))
            ->when($from, fn (Builder $query) => $query->where('happened_on', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('happened_on', '<=', $to))
            ->orderByDesc('id')
            // Not the patient: who gets a medicine is health data, and nobody needs it here.
            ->with(['batch', 'doneBy', 'orderItem.order'])
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * @param  ?list<string>  $medicineIds  Null for all.
     * @return array<string, array{on: string, by: ?string}> By medicine ID. "by" is null for Medspoint itself.
     */
    public function lastChanges(?array $medicineIds): array
    {
        $last = StockMovement::query()
            ->toBase()
            ->when($medicineIds !== null, fn ($query) => $query->whereIn('medicine_id', $medicineIds))
            ->groupBy('medicine_id')
            ->selectRaw('max(id)');

        return StockMovement::query()->whereIn('id', $last)->with('doneBy')->get()
            ->mapWithKeys(fn (StockMovement $movement) => [
                $movement->medicine_id => ['on' => $movement->happened_on, 'by' => $movement->doneBy?->full_name],
            ])
            ->all();
    }
}
