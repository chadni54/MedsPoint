<?php

namespace App\Domains\DeliveryLists\Requests;

use App\Domains\Deliveries\Enums\DeliveryType;
use App\Domains\DeliveryLists\Enums\DeliveryListStatus;
use App\Domains\DeliveryLists\Support\DeliveryListFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchDeliveryListsRequest extends FormRequest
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
            'tab' => ['nullable', Rule::enum(DeliveryType::class)],
            'search' => ['bail', 'nullable', 'string', 'max:'.config('delivery_lists.search.max_length')],
            'date' => ['bail', 'nullable', 'string', 'date_format:Y-m-d', 'after:1999-12-31', 'before:2100-01-01'],
            'rider_id' => ['bail', 'nullable', 'string', 'uuid'],
            'status' => ['nullable', Rule::enum(DeliveryListStatus::class)],
            'page' => ['integer', 'min:1', 'max:100000'],
        ];
    }

    public function filters(): DeliveryListFilters
    {
        return new DeliveryListFilters(
            type: $this->enum('tab', DeliveryType::class),
            search: $this->validated('search'),
            date: $this->validated('date'),
            riderId: $this->validated('rider_id'),
            status: $this->enum('status', DeliveryListStatus::class),
        );
    }

    public function page(): int
    {
        return (int) $this->validated('page', 1);
    }
}
