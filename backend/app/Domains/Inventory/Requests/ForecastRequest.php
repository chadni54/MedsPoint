<?php

namespace App\Domains\Inventory\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The forecast, and the patients behind one of its numbers. */
class ForecastRequest extends FormRequest
{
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
            // Also the days of the alert, so that staff can see who is behind a low stock.
            'days' => ['required', 'integer', Rule::in([...config('inventory.forecast_days'), config('inventory.low_stock_days')])],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ];
    }

    public function days(): int
    {
        return (int) $this->validated('days');
    }

    public function page(): int
    {
        return (int) ($this->validated('page') ?? 1);
    }
}
