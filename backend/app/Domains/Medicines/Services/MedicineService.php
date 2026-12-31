<?php

namespace App\Domains\Medicines\Services;

use App\Domains\Medicines\Models\Medicine;
use App\Domains\Medicines\Repositories\MedicineRepository;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class MedicineService
{
    public function __construct(private readonly MedicineRepository $medicines) {}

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
        return $this->refusingRepeats(fn () => $this->medicines->save($this->medicines->findOrFail($id), $attributes));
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
