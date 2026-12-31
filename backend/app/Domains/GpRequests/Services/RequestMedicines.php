<?php

namespace App\Domains\GpRequests\Services;

use App\Domains\GpRequests\Models\GpRequest;
use App\Domains\GpRequests\Models\GpRequestItem;
use App\Domains\Medicines\Models\Medicine;
use App\Domains\Medicines\Services\MedicineService;
use App\Domains\Patients\Models\Patient;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/** Turns the medicines chosen on the form into the rows of a request. */
class RequestMedicines
{
    public function __construct(
        private readonly MedicineService $medicines,
        private readonly SupplyEndDates $endDates,
    ) {}

    /**
     * Problems that need the medicines list, so that the form shows them together with the
     * other errors.
     *
     * @param  array<int, mixed>  $items  As typed, not checked yet.
     * @return array<string, string> Field => message.
     */
    public function problems(array $items): array
    {
        $ids = array_filter(
            array_map(fn (mixed $item) => is_array($item) ? ($item['medicine_id'] ?? null) : null, $items),
            fn (mixed $id) => is_string($id) && $id !== '',
        );
        $known = $this->medicines->findMany(array_values(array_unique($ids)));
        $problems = [];
        $used = [];

        foreach ($ids as $index => $id) {
            $medicine = $known->get($id);
            $field = "items.{$index}.medicine_id";

            if ($medicine === null) {
                $problems[$field] = 'Select a medicine.';
            } elseif (isset($used[$medicine->nameKey()])) {
                $problems[$field] = "{$medicine->label()} is added twice. Remove one row.";
            } else {
                $used[$medicine->nameKey()] = true;
            }
        }

        return $problems;
    }

    /**
     * @param  list<array{medicine_id: string, quantity: int|string}>  $items
     * @param  ?GpRequest  $request  Its medicines may stay, also when they became inactive.
     * @return list<array<string, mixed>>
     */
    public function rows(array $items, Patient $patient, ?GpRequest $request = null): array
    {
        $ids = array_column($items, 'medicine_id');
        $known = $this->medicines->findMany($ids);
        $current = $request?->items->keyBy('medicine_id') ?? new Collection;
        $dates = $this->endDates->of($patient, $ids);
        $rows = [];

        foreach ($items as $index => $item) {
            $medicine = $known->get($item['medicine_id']);

            if ($medicine === null || (! $medicine->is_active && ! $current->has($medicine->id))) {
                throw ValidationException::withMessages([
                    "items.{$index}.medicine_id" => 'This medicine is not in use any more. Select another one.',
                ]);
            }

            $rows[] = [
                ...$this->copyOf($medicine, $current->get($medicine->id)),
                'quantity' => (int) $item['quantity'],
                'due_date' => $dates[$medicine->id] ?? null,
            ];
        }

        return $rows;
    }

    /**
     * GP-44
     *
     * @param  Collection<int, GpRequestItem>  $items
     * @return list<array<string, mixed>>
     */
    public function rowsFrom(Collection $items, Patient $patient): array
    {
        $dates = $this->endDates->of($patient, $items->pluck('medicine_id')->all());

        return $items->map(fn (GpRequestItem $item) => [
            ...$this->rowOf($item),
            'quantity' => $item->quantity,
            'due_date' => $dates[$item->medicine_id] ?? null,
        ])->values()->all();
    }

    /** @return array<string, mixed> */
    private function copyOf(Medicine $medicine, ?GpRequestItem $current): array
    {
        // A row that stays keeps the words that staff saw when they chose it.
        return $current !== null ? $this->rowOf($current) : [
            'medicine_id' => $medicine->id,
            'medicine_name' => $medicine->name,
            'strength' => $medicine->strength,
            'medicine_key' => $medicine->nameKey(),
            'quantity_unit' => $medicine->unit,
        ];
    }

    /** @return array<string, mixed> */
    private function rowOf(GpRequestItem $item): array
    {
        return $item->only(['medicine_id', 'medicine_name', 'strength', 'medicine_key', 'quantity_unit']);
    }
}
