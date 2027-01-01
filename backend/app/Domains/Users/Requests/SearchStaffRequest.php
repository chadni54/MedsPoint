<?php

namespace App\Domains\Users\Requests;

use App\Domains\Authentication\Enums\UserStatus;
use App\Domains\Users\Enums\StaffRole;
use App\Domains\Users\Support\StaffFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchStaffRequest extends FormRequest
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
            'search' => ['bail', 'nullable', 'string', 'max:'.config('users.search.max_length')],
            'role' => ['nullable', Rule::enum(StaffRole::class)],
            'status' => ['nullable', Rule::enum(UserStatus::class)],
            'page' => ['integer', 'min:1', 'max:100000'],
        ];
    }

    public function filters(): StaffFilters
    {
        return new StaffFilters(
            search: $this->validated('search'),
            role: $this->enum('role', StaffRole::class),
            status: $this->enum('status', UserStatus::class),
        );
    }

    public function page(): int
    {
        return (int) $this->validated('page', 1);
    }
}
