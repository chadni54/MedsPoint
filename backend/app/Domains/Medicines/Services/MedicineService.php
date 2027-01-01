<?php

namespace App\Domains\Medicines\Services;

use App\Domains\GpRequests\Services\RequestLookup;
use App\Domains\Inventory\Repositories\StockRepository;
use App\Domains\Medicines\Enums\MedicineEventType;
use App\Domains\Medicines\Models\Medicine;
use App\Domains\Medicines\Repositories\MedicineEventRepository;
use App\Domains\Medicines\Repositories\MedicineRepository;
use App\Domains\Orders\Services\OrderLookup;
use App\Models\User;
use App\Shared\Support\FieldChanges;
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
        private readonly MedicineEventRepository $events,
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

    public function details(string $id): Medicine
    {
        return $this->medicines->findOrFail($id)->load(['addedBy', 'batches']);
    }

    /** @param array<string, mixed> $attributes */
    public function add(array $attributes, User $user): Medicine
    {
        return $this->refusingRepeats(fn () => DB::transaction(function () use ($attributes, $user): Medicine {
            $medicine = (new Medicine)->forceFill($attributes);
            $this->refuse($this->formProblem($medicine));

            $this->refuse($this->incompleteTwin($medicine));

            $medicine->forceFill(['product_code' => 'MD-'.NumberSequence::next('medicines')]);
            $changes = FieldChanges::of($medicine);
            $saved = $this->medicines->save($medicine, ['created_by' => $user->id]);
            $this->events->record($saved, MedicineEventType::Added, $user, $changes);

            return $saved;
        }), $attributes);
    }

    /**
     * Requests that already exist keep the old name, because they hold a copy.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function edit(string $id, array $attributes, User $user): Medicine
    {
        return $this->refusingRepeats(fn () => DB::transaction(function () use ($id, $attributes, $user): Medicine {
            $medicine = $this->medicines->lockOrFail($id);

            $old = clone $medicine;
            $medicine->forceFill($attributes);
            $problems = $this->fixedFieldProblems($old, $medicine);

            // Only when it is about the form, so that the status of an old medicine can always change.
            if (! isset($problems['unit']) && $medicine->isDirty(['unit', 'dosage_form'])) {
                $problems += $this->formProblem($medicine);
            }

            $this->refuse($problems);

            $changes = FieldChanges::of($medicine);
            $saved = $this->medicines->save($medicine, []);

            if ($changes !== []) {
                $this->events->record($saved, MedicineEventType::Edited, $user, $changes);
            }

            return $saved;
        }), $attributes, $id);
    }

    /**
     * MED-12: the stock on the shelf would become another medicine.
     *
     * @return array<string, string> Field => message.
     */
    private function fixedFieldProblems(Medicine $old, Medicine $new): array
    {
        $problems = [];

        // MED-28: the boxes on the shelf would become more or fewer. Filling in an empty one is fine.
        if ($old->pack_size !== null && $new->pack_size !== $old->pack_size && $old->stockOnShelf() > 0) {
            $problems['pack_size'] = 'The pack size cannot change because this medicine has stock. Add a new medicine instead.';
        }

        $changed = array_filter([
            'unit' => $new->unit !== $old->unit,
            // "20mg" to "20 mg" is only another spelling.
            'strength' => Medicine::plain($new->strength) !== Medicine::plain($old->strength),
        ]);

        if ($changed === [] || ! $this->isUsed($old->id)) {
            return $problems;
        }

        return $problems + array_intersect_key([
            'unit' => 'The unit cannot change because this medicine has stock, orders or GP requests. Add a new medicine instead.',
            'strength' => 'The strength cannot change because this medicine has stock, orders or GP requests. Add a new medicine instead.',
        ], $changed);
    }

    /**
     * Medicines from before some fields do not have them. The index cannot see that they are the
     * same, and the stock would be counted in two places.
     *
     * @return array<string, string>
     */
    private function incompleteTwin(Medicine $medicine): array
    {
        $keys = [];

        // Every choice of empty fields: 1 to 7 in binary.
        for ($choice = 1; $choice < 2 ** count(Medicine::DETAILS); $choice++) {
            $without = array_values(array_filter(Medicine::DETAILS, fn (int $index) => ($choice >> $index) & 1, ARRAY_FILTER_USE_KEY));
            $keys[] = $medicine->uniqueKey($without);
        }

        $twin = $this->medicines->findByKeys($keys);

        return $twin === null ? [] : [
            'name' => "This medicine is already in the list as {$twin->product_code}, but its details are not complete. Edit that one instead.",
        ];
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
            $problems = [];

            foreach (['rxweb_product_ref' => 'RXWeb reference', 'dmd_code' => 'dm+d code'] as $field => $name) {
                $value = $attributes[$field] ?? null;
                $other = $value === null ? null : $this->medicines->findByReference($field, $value, $id);

                if ($other !== null) {
                    $problems[$field] = "This {$name} is already used for {$other->label()} ({$other->product_code}).";
                }
            }

            $this->refuse($problems);

            throw ValidationException::withMessages(['name' => 'This medicine is already in the list.']);
        }
    }
}
