<?php

namespace App\Domains\Inventory\Requests;

use App\Domains\Inventory\Enums\MovementReason;

class AdjustStockRequest extends StockChangeRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'batch_id' => ['bail', 'required', 'string', 'uuid'],
            'counted_quantity' => $this->quantityRules(0),
            // The number the person saw before counting.
            'seen_quantity' => $this->quantityRules(0),
            ...$this->reasonRules(MovementReason::forAdjustment()),
            'happened_on' => $this->dateRules(),
            'request_id' => $this->requestIdRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'counted_quantity.max' => 'This number is too high.',
            'counted_quantity.*' => 'Enter 0 or more.',
        ];
    }

    /** @return array{batch_id: string, counted_quantity: int, seen_quantity: int, reason: MovementReason, note: ?string, happened_on: string, request_id: string} */
    public function fields(): array
    {
        return [
            'batch_id' => $this->validated('batch_id'),
            'counted_quantity' => (int) $this->validated('counted_quantity'),
            'seen_quantity' => (int) $this->validated('seen_quantity'),
            'reason' => $this->enum('reason', MovementReason::class),
            'note' => $this->validated('note'),
            'happened_on' => $this->validated('happened_on'),
            'request_id' => $this->validated('request_id'),
        ];
    }
}
