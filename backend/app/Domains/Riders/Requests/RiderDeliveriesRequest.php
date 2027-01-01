<?php

namespace App\Domains\Riders\Requests;

use App\Shared\Support\UkDate;
use Illuminate\Foundation\Http\FormRequest;

class RiderDeliveriesRequest extends FormRequest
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
            'date' => ['bail', 'nullable', 'string', 'date_format:Y-m-d', 'after:1999-12-31', 'before:2100-01-01'],
            'only_open' => ['boolean'],
            'page' => ['integer', 'min:1', 'max:100000'],
        ];
    }

    /** Null for the unfinished deliveries of every date. */
    public function day(): ?string
    {
        return $this->boolean('only_open') ? null : $this->validated('date') ?? UkDate::today();
    }

    public function page(): int
    {
        return (int) $this->validated('page', 1);
    }
}
