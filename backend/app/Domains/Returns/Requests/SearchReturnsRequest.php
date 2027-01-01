<?php

namespace App\Domains\Returns\Requests;

use App\Domains\Returns\Enums\ReturnStatus;
use App\Domains\Returns\Support\ReturnFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchReturnsRequest extends FormRequest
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
            'tab' => ['nullable', Rule::enum(ReturnStatus::class)],
            'search' => ['bail', 'nullable', 'string', 'max:'.config('returns.search.max_length')],
            'rider_id' => ['bail', 'nullable', 'string', 'uuid'],
            'days' => ['bail', 'nullable', 'integer', Rule::in(config('returns.list.days_choices'))],
            'page' => ['integer', 'min:1', 'max:100000'],
        ];
    }

    public function filters(): ReturnFilters
    {
        // Left out means the usual period. An empty value means every date.
        $days = $this->has('days') ? $this->validated('days') : config('returns.list.days');

        return new ReturnFilters(
            tab: $this->enum('tab', ReturnStatus::class),
            search: $this->validated('search'),
            riderId: $this->validated('rider_id'),
            days: $days === null ? null : (int) $days,
        );
    }

    public function page(): int
    {
        return (int) $this->validated('page', 1);
    }
}
