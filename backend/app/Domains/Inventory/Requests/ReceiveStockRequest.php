<?php

namespace App\Domains\Inventory\Requests;

use App\Domains\GpRequests\Rules\NoNhsNumber;
use App\Shared\Support\UkDate;

class ReceiveStockRequest extends StockChangeRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'quantity' => $this->quantityRules(1),
            'batch_number' => ['bail', 'required', 'string', 'max:50'],
            'expires_on' => ['bail', 'required', 'string', 'date_format:Y-m-d', 'after_or_equal:'.UkDate::today(), 'before:2100-01-01'],
            'reference' => ['nullable', 'string', 'max:60', new NoNhsNumber('Remove the NHS number.')],
            'note' => ['nullable', 'string', 'max:500', new NoNhsNumber('Remove the NHS number.')],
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
            'expires_on.after_or_equal' => 'This batch has already expired.',
            'expires_on.*' => 'Enter a valid expiry date.',
        ];
    }

    /** @return array{batch_number: string, expires_on: string, quantity: int, reference: ?string, note: ?string, happened_on: string, request_id: string} */
    public function fields(): array
    {
        return [
            'batch_number' => $this->validated('batch_number'),
            'expires_on' => $this->validated('expires_on'),
            'quantity' => (int) $this->validated('quantity'),
            'reference' => $this->validated('reference'),
            'note' => $this->validated('note'),
            'happened_on' => $this->validated('happened_on'),
            'request_id' => $this->validated('request_id'),
        ];
    }
}
