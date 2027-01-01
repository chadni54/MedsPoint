<?php

namespace App\Domains\Orders\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** The batches are optional: without them, those that expire first are used. */
class FinishDispensingRequest extends FormRequest
{
    private const MAX_ROWS = 200;

    /** The route checks the permission. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'batches' => ['sometimes', 'array', 'list', 'max:'.self::MAX_ROWS],
            'batches.*.item_id' => ['bail', 'required', 'string', 'uuid'],
            'batches.*.batch_id' => ['bail', 'required', 'string', 'uuid'],
            'batches.*.quantity' => ['bail', 'required', 'integer', 'min:1', 'max:'.config('orders.items.max_quantity')],
        ];
    }

    /**
     * A batch that is sent twice for a medicine is added up.
     *
     * @return array<string, list<array{batch_id: string, quantity: int}>> By order item ID.
     */
    public function picks(): array
    {
        $sums = [];

        foreach ($this->validated('batches') ?? [] as $row) {
            $sums[$row['item_id']][$row['batch_id']] = ($sums[$row['item_id']][$row['batch_id']] ?? 0) + (int) $row['quantity'];
        }

        return array_map(fn (array $batches) => array_map(
            fn (string $batchId, int $quantity) => ['batch_id' => $batchId, 'quantity' => $quantity],
            array_keys($batches),
            $batches,
        ), $sums);
    }
}
