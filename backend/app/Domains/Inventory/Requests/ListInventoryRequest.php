<?php

namespace App\Domains\Inventory\Requests;

use App\Domains\Inventory\Support\InventoryFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ListInventoryRequest extends FormRequest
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
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'string', Rule::in(InventoryFilters::statuses())],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ];
    }

    public function filters(): InventoryFilters
    {
        $search = Str::squish($this->validated('search') ?? '');

        return new InventoryFilters($search === '' ? null : $search, $this->validated('status'));
    }

    public function page(): int
    {
        return (int) ($this->validated('page') ?? 1);
    }
}
