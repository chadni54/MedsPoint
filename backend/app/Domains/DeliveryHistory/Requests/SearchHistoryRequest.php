<?php

namespace App\Domains\DeliveryHistory\Requests;

use App\Domains\Deliveries\Enums\DeliveryStatus;
use App\Domains\Deliveries\Enums\DeliveryType;
use App\Domains\DeliveryHistory\Support\HistoryFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchHistoryRequest extends FormRequest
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
            'search' => ['bail', 'nullable', 'string', 'max:'.config('delivery_history.search.max_length')],
            'rider_id' => ['bail', 'nullable', 'string', 'uuid'],
            'status' => ['nullable', Rule::enum(DeliveryStatus::class)],
            'type' => ['nullable', Rule::enum(DeliveryType::class)],
            'days' => ['bail', 'nullable', 'integer', Rule::in(config('delivery_history.list.days_choices'))],
            'page' => ['integer', 'min:1', 'max:100000'],
        ];
    }

    public function filters(): HistoryFilters
    {
        // Left out means the usual period. An empty value means every date.
        $days = $this->has('days') ? $this->validated('days') : config('delivery_history.list.days');

        return new HistoryFilters(
            search: $this->validated('search'),
            riderId: $this->validated('rider_id'),
            status: $this->enum('status', DeliveryStatus::class),
            type: $this->enum('type', DeliveryType::class),
            days: $days === null ? null : (int) $days,
        );
    }

    public function page(): int
    {
        return (int) $this->validated('page', 1);
    }
}
