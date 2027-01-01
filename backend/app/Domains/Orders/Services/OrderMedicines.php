<?php

namespace App\Domains\Orders\Services;

use App\Domains\Medicines\Models\Medicine;
use App\Domains\Medicines\Services\MedicineService;
use App\Domains\Orders\Models\OrderItem;
use App\Domains\Orders\Support\SupplyDates;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/** Turns the medicines typed on the form into the rows of an order. */
class OrderMedicines
{
    public function __construct(private readonly MedicineService $medicines) {}

    /**
     * @param  array<int|string, mixed>  $items  As typed, not checked yet.
     * @return array<int|string, ?Medicine> For each row. Null when the medicine is unknown.
     */
    public function typed(array $items): array
    {
        // A longer list is refused anyway.
        $items = array_slice($items, 0, config('orders.items.max'), true);
        $ids = array_map(
            fn (mixed $item) => is_array($item) && is_string($item['medicine_id'] ?? null) ? $item['medicine_id'] : null,
            $items,
        );
        $known = $this->medicines->findMany(array_values(array_unique(array_filter($ids))));

        return array_map(fn (?string $id) => $id === null ? null : $known->get($id), $ids);
    }

    /**
     * @param  array<int|string, ?Medicine>  $typed
     * @param  list<string>  $keptIds  Inactive medicines that this order may have.
     * @return array<string, string> Field => message.
     */
    public function problems(array $typed, array $keptIds): array
    {
        $problems = [];
        $used = [];

        foreach ($typed as $index => $medicine) {
            $field = "items.{$index}.medicine_id";

            if ($medicine === null) {
                $problems[$field] = 'Select a medicine.';
            } elseif (isset($used[$medicine->id])) {
                $problems[$field] = "{$medicine->label()} is added twice. Remove one row.";
            } elseif (! $medicine->is_active && ! in_array($medicine->id, $keptIds, true)) {
                $problems[$field] = "{$medicine->label()} is not in use any more. Select another one.";
            } else {
                $used[$medicine->id] = true;
            }
        }

        return $problems;
    }

    /**
     * @param  list<array{medicine_id: string, quantity: int|string, days_of_supply: int|string, start_date: string}>  $items
     * @param  ?EloquentCollection<int, OrderItem>  $current  The rows of the order that is edited.
     * @return list<array<string, mixed>>
     */
    public function rows(array $items, ?EloquentCollection $current = null): array
    {
        $known = $this->medicines->findMany(array_column($items, 'medicine_id'));
        $current = $current?->keyBy('medicine_id') ?? new Collection;

        return array_map(function (array $item) use ($known, $current): array {
            $days = (int) $item['days_of_supply'];

            return [
                ...$this->copyOf($known[$item['medicine_id']], $current->get($item['medicine_id'])),
                'quantity' => (int) $item['quantity'],
                'days_of_supply' => $days,
                'start_date' => $item['start_date'],
                'ends_on' => SupplyDates::endsOn($item['start_date'], $days),
            ];
        }, $items);
    }

    /**
     * For the history.
     *
     * @param  iterable<array<string, mixed>|OrderItem>  $rows
     * @return list<string> Such as "Amlodipine 5 mg, 30 tablets, 30 days from 2026-12-23".
     */
    public function summary(iterable $rows): array
    {
        $summary = [];

        foreach ($rows as $row) {
            $name = Medicine::describe($row['medicine_name'], $row['strength'], $row['product_name'], $row['dosage_form']);
            $quantity = $row['quantity_unit']->quantity($row['quantity']);
            $summary[] = "{$name}, {$quantity}, {$row['days_of_supply']} days from {$row['start_date']}";
        }

        return $summary;
    }

    /** @return array<string, mixed> */
    private function copyOf(Medicine $medicine, ?OrderItem $current): array
    {
        // A row that stays keeps the words that staff saw when they chose it.
        return $current?->only(['medicine_id', 'medicine_name', 'strength', 'product_name', 'dosage_form', 'medicine_key', 'quantity_unit']) ?? [
            'medicine_id' => $medicine->id,
            'medicine_name' => $medicine->name,
            'strength' => $medicine->strength,
            'product_name' => $medicine->product_name,
            'dosage_form' => $medicine->dosage_form,
            'medicine_key' => $medicine->nameKey(),
            'quantity_unit' => $medicine->unit,
        ];
    }
}
