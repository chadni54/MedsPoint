<?php

namespace App\Domains\Patients\Repositories;

use App\Domains\Patients\Models\Gp;
use App\Domains\Patients\Models\GpSurgery;
use Illuminate\Database\Eloquent\Collection;

class GpSurgeryRepository
{
    /** @return Collection<int, GpSurgery> With their GPs, inactive ones included. */
    public function all(): Collection
    {
        return GpSurgery::query()->with('gps')->orderBy('name')->get();
    }

    public function find(string $id): ?GpSurgery
    {
        return GpSurgery::query()->find($id);
    }

    public function findOrFail(string $id): GpSurgery
    {
        return GpSurgery::query()->findOrFail($id);
    }

    /** Call inside a transaction: the row stays locked until it ends. */
    public function lockOrFail(string $id): GpSurgery
    {
        return GpSurgery::query()->lockForUpdate()->findOrFail($id);
    }

    public function hasSame(GpSurgery $surgery): bool
    {
        return GpSurgery::query()
            ->where('name', $surgery->name)
            ->where('email', $surgery->email)
            ->whereKeyNot($surgery->id)
            ->exists();
    }

    public function findGp(string $id): ?Gp
    {
        return Gp::query()->find($id);
    }

    /** Call inside a transaction: the row stays locked until it ends. */
    public function lockGpOrFail(string $id): Gp
    {
        return Gp::query()->lockForUpdate()->findOrFail($id);
    }

    /** @param array<string, mixed> $attributes */
    public function save(GpSurgery $surgery, array $attributes): GpSurgery
    {
        $surgery->forceFill($attributes)->save();

        return $surgery->refresh();
    }

    /** @param array<string, mixed> $attributes */
    public function saveGp(Gp $gp, array $attributes): Gp
    {
        $gp->forceFill($attributes)->save();

        return $gp->refresh();
    }
}
