<?php

namespace App\Domains\Medicines\Repositories;

use App\Domains\Medicines\Models\Medicine;
use Illuminate\Database\Eloquent\Collection;

/** There is no delete method on purpose: medicines are marked inactive. */
class MedicineRepository
{
    /** @return Collection<int, Medicine> Inactive ones included, with their batches. */
    public function all(): Collection
    {
        return Medicine::query()->with('batches')->orderBy('name')->orderBy('strength')->orderBy('unit')->get();
    }

    /**
     * @param  list<string>  $ids
     * @return Collection<string, Medicine> By ID.
     */
    public function findMany(array $ids): Collection
    {
        return Medicine::query()->whereKey($ids)->get()->keyBy('id');
    }

    public function findOrFail(string $id): Medicine
    {
        return Medicine::query()->findOrFail($id);
    }

    /**
     * Call inside a transaction: the row stays locked until it ends. To change stock, use the
     * StockService of the Inventory module.
     */
    public function lockOrFail(string $id): Medicine
    {
        return Medicine::query()->lockForUpdate()->findOrFail($id);
    }

    /** @param array<string, mixed> $attributes */
    public function save(Medicine $medicine, array $attributes): Medicine
    {
        $medicine->forceFill($attributes)->save();

        return $medicine->refresh();
    }
}
