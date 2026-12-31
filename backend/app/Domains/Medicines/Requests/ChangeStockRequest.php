<?php

namespace App\Domains\Medicines\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChangeStockRequest extends FormRequest
{
    private const MAX = 1_000_000;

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
            'stock_quantity' => ['bail', 'required', 'integer', 'min:0', 'max:'.self::MAX],
            // The number the person saw before typing the new one.
            'seen_quantity' => ['bail', 'required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'stock_quantity.max' => 'This number is too high.',
            'stock_quantity.*' => 'Enter the stock as a whole number, 0 or more.',
        ];
    }

    public function newQuantity(): int
    {
        return (int) $this->validated('stock_quantity');
    }

    public function seenQuantity(): int
    {
        return (int) $this->validated('seen_quantity');
    }
}
