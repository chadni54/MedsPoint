<?php

namespace App\Domains\Schedule\Requests;

use App\Domains\Deliveries\Services\DeliveryDates;
use Illuminate\Foundation\Http\FormRequest;

class ChangeDateRequest extends FormRequest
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
            'version' => ['bail', 'required', 'integer', 'min:1'],
            'delivery_date' => [
                'bail', 'required', 'string', 'date_format:Y-m-d',
                'after_or_equal:'.DeliveryDates::first(), 'before_or_equal:'.DeliveryDates::last(),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'delivery_date.after_or_equal' => 'Enter today or a later date.',
            'delivery_date.before_or_equal' => 'Enter a date within '.config('deliveries.dates.max_days_ahead').' days.',
            'delivery_date.*' => 'Enter a delivery date.',
        ];
    }
}
