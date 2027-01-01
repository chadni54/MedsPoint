<?php

namespace App\Domains\Medicines\Services;

use App\Domains\GpRequests\Services\RequestLookup;
use App\Domains\Inventory\Repositories\StockRepository;
use App\Domains\Medicines\Models\Medicine;
use App\Domains\Medicines\Repositories\MedicineRepository;
use App\Domains\Orders\Services\OrderLookup;
use App\Shared\Support\NumberSequence;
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
        return $this->refusingRepeats(fn () => DB::transaction(function () use ($attributes): Medicine {
            $medicine = (new Medicine)->forceFill($attributes);
            $this->refuse($this->formProblem($medicine));

            // Medicines from before the dosage form have none. The index cannot see that they are the same.
            if ($this->medicines->keyExists($medicine->uniqueKey(withForm: false))) {
                throw ValidationException::withMessages([
                    'name' => 'This medicine is already in the list without a dosage form. Edit that one instead.',
                ]);
            }

            return $this->medicines->save($medicine, ['product_code' => 'MED-'.NumberSequence::next('medicines')]);
        }), $attributes);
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

            $old = clone $medicine;
            $medicine->forceFill($attributes);
            $problems = $this->fixedFieldProblems($old, $medicine);

            // Only when it is about the form, so that the status of an old medicine can always change.
            if (! isset($problems['unit']) && $medicine->isDirty(['unit', 'dosage_form'])) {
                $problems += $this->formProblem($medicine);
            }

            $this->refuse($problems);

            return $this->medicines->save($medicine, []);
        }), $attributes, $id);
    }

    /**
     * MED-12: the stock on the shelf would become another medicine.
     *
     * @return array<string, string> Field => message.
     */
    private function fixedFieldProblems(Medicine $old, Medicine $new): array
    {
        $changed = array_filter([
            'unit' => $new->unit !== $old->unit,
            // "20mg" to "20 mg" is only another spelling.
            'strength' => Medicine::plain($new->strength) !== Medicine::plain($old->strength),
        ]);

        if ($changed === [] || ! $this->isUsed($old->id)) {
            return [];
        }

        return array_intersect_key([
            'unit' => 'The unit cannot change because this medicine has stock, orders or GP requests. Add a new medicine instead.',
            'strength' => 'The strength cannot change because this medicine has stock, orders or GP requests. Add a new medicine instead.',
        ], $changed);
    }

    /** @return array<string, string> MED-13 */
    private function formProblem(Medicine $medicine): array
    {
        return $medicine->dosage_form === null || $medicine->dosage_form->fits($medicine->unit)
            ? []
            : ['unit' => 'Select a unit that fits the dosage form.'];
    }

    /** @param array<string, string> $problems */
    private function refuse(array $problems): void
    {
        if ($problems !== []) {
            throw ValidationException::withMessages($problems);
        }
    }

    /** INV-20: its quantities count the unit, so 420 tablets would become 420 packs. */
    private function isUsed(string $id): bool
    {
        return $this->stock->hasMovements($id) || $this->orders->usesMedicine($id) || $this->requests->usesMedicine($id);
    }

    /**
     * The unique indexes decide. Which one it was is looked up afterwards, for the message.
     *
     * @param  Closure(): Medicine  $save
     * @param  array<string, mixed>  $attributes
     */
    private function refusingRepeats(Closure $save, array $attributes, ?string $id = null): Medicine
    {
        try {
            return $save();
        } catch (UniqueConstraintViolationException) {
            $reference = $attributes['rxweb_product_ref'] ?? null;
            $other = $reference === null ? null : $this->medicines->findByReference($reference, $id);

            if ($other !== null) {
                throw ValidationException::withMessages([
                    'rxweb_product_ref' => "This RXWeb reference is already used for {$other->label()} ({$other->product_code}).",
                ]);
            }

            throw ValidationException::withMessages(['name' => 'This medicine is already in the list.']);
        }
    }
}
