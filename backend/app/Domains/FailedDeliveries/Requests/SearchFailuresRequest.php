<?php

namespace App\Domains\FailedDeliveries\Requests;

use App\Domains\FailedDeliveries\Enums\FailureReason;
use App\Domains\FailedDeliveries\Enums\FailureStatus;
use App\Domains\FailedDeliveries\Support\FailureFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchFailuresRequest extends FormRequest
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
            'tab' => ['nullable', Rule::enum(FailureStatus::class)->except(FailureStatus::Returned)],
            'search' => ['bail', 'nullable', 'string', 'max:'.config('failed_deliveries.search.max_length')],
            'rider_id' => ['bail', 'nullable', 'string', 'uuid'],
            'reason' => ['nullable', Rule::enum(FailureReason::class)],
            'days' => ['bail', 'nullable', 'integer', Rule::in(config('failed_deliveries.list.days_choices'))],
            'page' => ['integer', 'min:1', 'max:100000'],
        ];
    }

    public function filters(): FailureFilters
    {
        // Left out means the usual period. An empty value means every date.
        $days = $this->has('days') ? $this->validated('days') : config('failed_deliveries.list.days');

        return new FailureFilters(
            tab: $this->enum('tab', FailureStatus::class),
            search: $this->validated('search'),
            riderId: $this->validated('rider_id'),
            reason: $this->enum('reason', FailureReason::class),
            days: $days === null ? null : (int) $days,
        );
    }

    public function page(): int
    {
        return (int) $this->validated('page', 1);
    }
}
