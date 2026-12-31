<?php

namespace App\Domains\Medicines\Repositories;

use App\Domains\Medicines\Models\Medicine;
use Illuminate\Database\Eloquent\Collection;

/** There is no delete method on purpose: medicines are marked inactive. */
class MedicineRepository
{
    /** @return Collection<int, Medicine> Inactive ones included. */
    public function all(): Collection
    {
        return Medicine::query()->orderBy('name')->orderBy('strength')->orderBy('unit')->get();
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
     * Call inside a transaction: the rows stay locked until it ends. Always in one order, so
     * that two orders with the same medicines cannot block each other for good.
     *
     * @param  list<string>  $ids
     * @return Collection<string, Medicine> By ID.
     */
    public function lockMany(array $ids): Collection
    {
        return Medicine::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
    }

    /** @param array<string, mixed> $attributes */
    public function save(Medicine $medicine, array $attributes): Medicine
    {
        $medicine->forceFill($attributes)->save();

        return $medicine->refresh();
    }
}
