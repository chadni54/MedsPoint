<?php

namespace App\Domains\DeliveryLists\Requests;

use App\Domains\Deliveries\Enums\DeliveryType;
use App\Domains\Deliveries\Services\DeliveryDates;
use Illuminate\Validation\Rule;

class CreateDeliveryListRequest extends AddDeliveriesRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isSameDay = $this->input('delivery_type') === DeliveryType::SameDay->value;

        return [
            'delivery_type' => ['bail', 'required', 'string', Rule::enum(DeliveryType::class)],
            // The server sets the date of a same-day list.
            'delivery_date' => $isSameDay ? ['exclude'] : [
                'bail', 'required', 'string', 'date_format:Y-m-d',
                'after_or_equal:'.DeliveryDates::first(), 'before_or_equal:'.DeliveryDates::last(),
            ],
            ...parent::rules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'delivery_type.*' => 'Select the delivery type.',
            'delivery_date.after_or_equal' => 'Enter today or a later date.',
            'delivery_date.before_or_equal' => 'Enter a date within '.config('deliveries.dates.max_days_ahead').' days.',
            'delivery_date.*' => 'Enter a delivery date.',
            ...parent::messages(),
        ];
    }

    public function type(): DeliveryType
    {
        return $this->enum('delivery_type', DeliveryType::class);
    }

    /** Null for a same-day list. */
    public function day(): ?string
    {
        return $this->validated('delivery_date');
    }
}
