<?php

namespace App\Domains\Patients\Services;

use App\Domains\Patients\Models\Gp;
use App\Domains\Patients\Models\GpSurgery;
use App\Domains\Patients\Models\Patient;
use App\Domains\Patients\Repositories\GpSurgeryRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class GpSurgeryService
{
    public function __construct(private readonly GpSurgeryRepository $surgeries) {}

    /** @return Collection<int, GpSurgery> */
    public function all(): Collection
    {
        return $this->surgeries->all();
    }

    /** @param array<string, mixed> $attributes */
    public function add(array $attributes): GpSurgery
    {
        return $this->surgeries->save(new GpSurgery, $attributes)->load('gps');
    }

    /** @param array<string, mixed> $attributes */
    public function edit(string $id, array $attributes): GpSurgery
    {
        return $this->surgeries->save($this->surgeries->findOrFail($id), $attributes)->load('gps');
    }

    /** @param array<string, mixed> $attributes */
    public function addGp(string $surgeryId, array $attributes): Gp
    {
        $surgery = $this->surgeries->findOrFail($surgeryId);

        return $this->surgeries->saveGp(new Gp, [...$attributes, 'gp_surgery_id' => $surgery->id]);
    }

    /** @param array<string, mixed> $attributes */
    public function editGp(string $id, array $attributes): Gp
    {
        return $this->surgeries->saveGp($this->surgeries->findGpOrFail($id), $attributes);
    }

    /**
     * Checks what was chosen on the patient form. An inactive surgery or GP is refused,
     * unless this patient already has it.
     *
     * @return array{gp_surgery_id: string, gp_id: ?string}
     */
    public function checkSelection(string $surgeryId, ?string $gpId, ?Patient $patient = null): array
    {
        $surgery = $this->surgeries->find($surgeryId);

        if ($surgery === null || (! $surgery->is_active && $surgery->id !== $patient?->getOriginal('gp_surgery_id'))) {
            throw ValidationException::withMessages(['gp_surgery_id' => 'Select the GP surgery.']);
        }

        if ($gpId === null) {
            return ['gp_surgery_id' => $surgery->id, 'gp_id' => null];
        }

        $gp = $this->surgeries->findGp($gpId);

        if ($gp === null
            || $gp->gp_surgery_id !== $surgery->id
            || (! $gp->is_active && $gp->id !== $patient?->getOriginal('gp_id'))) {
            throw ValidationException::withMessages(['gp_id' => 'Select a GP of this surgery.']);
        }

        return ['gp_surgery_id' => $surgery->id, 'gp_id' => $gp->id];
    }

    /** Some surgeries have no GP saved. Then a form cannot ask for one. */
    public function hasActiveGp(string $surgeryId): bool
    {
        return $this->surgeries->find($surgeryId)?->gps->contains('is_active', true) ?? false;
    }

    public function surgeryName(?string $id): ?string
    {
        return $id === null ? null : $this->surgeries->find($id)?->name;
    }

    public function surgeryEmail(string $id): ?string
    {
        return $this->surgeries->find($id)?->email;
    }

    public function gpName(?string $id): ?string
    {
        return $id === null ? null : $this->surgeries->findGp($id)?->full_name;
    }
}
