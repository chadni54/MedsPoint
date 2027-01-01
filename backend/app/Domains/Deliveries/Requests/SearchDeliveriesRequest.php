<?php

namespace App\Domains\Deliveries\Requests;

use App\Domains\Deliveries\Enums\DeliveryPeriod;
use App\Domains\Deliveries\Enums\DeliveryStatus;
use App\Domains\Deliveries\Enums\DeliveryTab;
use App\Domains\Deliveries\Enums\DeliveryType;
use App\Domains\Deliveries\Support\DeliveryFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchDeliveriesRequest extends FormRequest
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
            'tab' => ['nullable', Rule::enum(DeliveryTab::class)],
            'search' => ['bail', 'nullable', 'string', 'max:'.config('deliveries.search.max_length')],
            'status' => ['nullable', Rule::enum(DeliveryStatus::class)],
            'type' => ['nullable', Rule::enum(DeliveryType::class)],
            'period' => ['nullable', Rule::enum(DeliveryPeriod::class)],
            'only_open' => ['boolean'],
            'patient_id' => ['bail', 'nullable', 'string', 'uuid'],
            'order_id' => ['bail', 'nullable', 'string', 'uuid'],
            'page' => ['integer', 'min:1', 'max:100000'],
        ];
    }

    public function filters(): DeliveryFilters
    {
        return new DeliveryFilters(
            tab: $this->enum('tab', DeliveryTab::class),
            search: $this->validated('search'),
            status: $this->enum('status', DeliveryStatus::class),
            type: $this->enum('type', DeliveryType::class),
            period: $this->enum('period', DeliveryPeriod::class),
            onlyOpen: $this->boolean('only_open'),
            patientId: $this->validated('patient_id'),
            orderId: $this->validated('order_id'),
        );
    }

    public function page(): int
    {
        return (int) $this->validated('page', 1);
    }
}
