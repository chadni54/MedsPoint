<?php

namespace App\Domains\Packages\Requests;

use App\Domains\Packages\Enums\PackageStatus;
use App\Domains\Packages\Enums\PackageTab;
use App\Domains\Packages\Support\PackageFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchPackagesRequest extends FormRequest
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
            'tab' => ['nullable', Rule::enum(PackageTab::class)],
            'status' => ['nullable', Rule::enum(PackageStatus::class)],
            'search' => ['bail', 'nullable', 'string', 'max:'.config('packages.search.max_length')],
            'days' => ['bail', 'nullable', 'integer', Rule::in(config('packages.list.days_choices'))],
            'order_id' => ['bail', 'nullable', 'string', 'uuid'],
            'page' => ['integer', 'min:1', 'max:100000'],
        ];
    }

    public function filters(): PackageFilters
    {
        // Left out means the usual period. An empty value means every date.
        $days = $this->has('days') ? $this->validated('days') : config('packages.list.days');

        return new PackageFilters(
            tab: $this->enum('tab', PackageTab::class),
            status: $this->enum('status', PackageStatus::class),
            search: $this->validated('search'),
            days: $days === null ? null : (int) $days,
            orderId: $this->validated('order_id'),
        );
    }

    public function page(): int
    {
        return (int) $this->validated('page', 1);
    }
}
