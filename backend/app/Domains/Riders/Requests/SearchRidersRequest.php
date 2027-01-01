<?php

namespace App\Domains\Riders\Requests;

use App\Domains\Authentication\Enums\UserStatus;
use App\Domains\Riders\Enums\RiderType;
use App\Domains\Riders\Support\RiderFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchRidersRequest extends FormRequest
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
            'tab' => ['nullable', 'string', Rule::in([UserStatus::Active->value, UserStatus::Inactive->value])],
            'search' => ['bail', 'nullable', 'string', 'max:'.config('riders.search.max_length')],
            'type' => ['nullable', Rule::enum(RiderType::class)],
            'page' => ['integer', 'min:1', 'max:100000'],
        ];
    }

    public function filters(): RiderFilters
    {
        return new RiderFilters(
            status: $this->enum('tab', UserStatus::class),
            search: $this->validated('search'),
            type: $this->enum('type', RiderType::class),
        );
    }

    public function page(): int
    {
        return (int) $this->validated('page', 1);
    }
}
