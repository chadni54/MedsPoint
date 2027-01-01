<?php

namespace App\Domains\Inventory\Requests;

class CorrectBatchRequest extends StockChangeRequest
{
    /**
     * A date that has passed is allowed: that may be the mistake.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'batch_number' => ['bail', 'required', 'string', 'max:50'],
            'expires_on' => ['bail', 'required', 'string', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [...parent::messages(), 'expires_on.*' => 'Enter a valid expiry date.'];
    }

    /** @return array{batch_number: string, expires_on: string} */
    public function fields(): array
    {
        return $this->validated();
    }
}
