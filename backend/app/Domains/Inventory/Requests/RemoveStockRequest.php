<?php

namespace App\Domains\Inventory\Requests;

use App\Domains\Inventory\Enums\MovementReason;

class RemoveStockRequest extends StockChangeRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'batch_id' => ['bail', 'required', 'string', 'uuid'],
            'quantity' => $this->quantityRules(1),
            ...$this->reasonRules(MovementReason::forStockOut()),
            'happened_on' => $this->dateRules(),
            'request_id' => $this->requestIdRules(),
        ];
    }

    /** @return array{batch_id: string, quantity: int, reason: MovementReason, note: ?string, happened_on: string, request_id: string} */
    public function fields(): array
    {
        return [
            'batch_id' => $this->validated('batch_id'),
            'quantity' => (int) $this->validated('quantity'),
            'reason' => $this->enum('reason', MovementReason::class),
            'note' => $this->validated('note'),
            'happened_on' => $this->validated('happened_on'),
            'request_id' => $this->validated('request_id'),
        ];
    }
}
