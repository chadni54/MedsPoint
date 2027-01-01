<?php

namespace App\Domains\Medicines\Services;

use App\Domains\GpRequests\Services\RequestLookup;
use App\Domains\Inventory\Repositories\StockRepository;
use App\Domains\Medicines\Models\Medicine;
use App\Domains\Medicines\Repositories\MedicineRepository;
use App\Domains\Orders\Services\OrderLookup;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MedicineService
{
    public function __construct(
        private readonly MedicineRepository $medicines,
        private readonly StockRepository $stock,
        private readonly OrderLookup $orders,
        private readonly RequestLookup $requests,
    ) {}

    /** @return Collection<int, Medicine> */
    public function all(): Collection
    {
        return $this->medicines->all();
    }

    /**
     * @param  list<string>  $ids
     * @return Collection<string, Medicine> By ID. Unknown IDs are left out.
     */
    public function findMany(array $ids): Collection
    {
        return $this->medicines->findMany($ids);
    }

    /** @param array<string, mixed> $attributes */
    public function add(array $attributes): Medicine
    {
        return $this->refusingRepeats(fn () => $this->medicines->save(new Medicine, $attributes));
    }

    /**
     * Requests that already exist keep the old name, because they hold a copy.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function edit(string $id, array $attributes): Medicine
    {
        return $this->refusingRepeats(fn () => DB::transaction(function () use ($id, $attributes): Medicine {
            $medicine = $this->medicines->lockOrFail($id);

            if (isset($attributes['unit']) && $attributes['unit'] !== $medicine->unit->value && $this->isUsed($id)) {
                throw ValidationException::withMessages([
                    'unit' => 'The unit cannot change because this medicine has stock, orders or GP requests. Add a new medicine instead.',
                ]);
            }

            return $this->medicines->save($medicine, $attributes);
        }));
    }

    /** INV-20: its quantities count the unit, so 420 tablets would become 420 packs. */
    private function isUsed(string $id): bool
    {
        return $this->stock->hasMovements($id) || $this->orders->usesMedicine($id) || $this->requests->usesMedicine($id);
    }

    /** @param Closure(): Medicine $save */
    private function refusingRepeats(Closure $save): Medicine
    {
        try {
            return $save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'This medicine is already in the list.']);
        }
    }
}
