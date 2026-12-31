<?php

namespace App\Domains\Orders\Requests;

use App\Domains\Orders\Enums\OrderSource;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Enums\OrderTab;
use App\Domains\Orders\Support\OrderFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchOrdersRequest extends FormRequest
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
            'tab' => ['nullable', Rule::enum(OrderTab::class)],
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'search' => ['bail', 'nullable', 'string', 'max:'.config('orders.search.max_length')],
            'source' => ['nullable', Rule::enum(OrderSource::class)],
            'days' => ['bail', 'nullable', 'integer', Rule::in(config('orders.list.days_choices'))],
            'patient_id' => ['bail', 'nullable', 'string', 'uuid'],
            'page' => ['integer', 'min:1', 'max:100000'],
        ];
    }

    public function filters(): OrderFilters
    {
        // Left out means the usual period. An empty value means every date.
        $days = $this->has('days') ? $this->validated('days') : config('orders.list.days');

        return new OrderFilters(
            tab: $this->enum('tab', OrderTab::class),
            status: $this->enum('status', OrderStatus::class),
            search: $this->validated('search'),
            source: $this->enum('source', OrderSource::class),
            days: $days === null ? null : (int) $days,
            patientId: $this->validated('patient_id'),
        );
    }

    public function page(): int
    {
        return (int) $this->validated('page', 1);
    }
}
