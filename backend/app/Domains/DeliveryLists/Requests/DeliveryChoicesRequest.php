<?php

namespace App\Domains\DeliveryLists\Requests;

use App\Domains\Deliveries\Enums\DeliveryType;
use App\Shared\Support\UkDate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeliveryChoicesRequest extends FormRequest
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
            'type' => ['bail', 'required', Rule::enum(DeliveryType::class)],
            'date' => [
                'bail', Rule::requiredIf($this->input('type') !== DeliveryType::SameDay->value),
                'nullable', 'string', 'date_format:Y-m-d', 'after:1999-12-31', 'before:2100-01-01',
            ],
        ];
    }

    public function type(): DeliveryType
    {
        return $this->enum('type', DeliveryType::class);
    }

    /** Without a date, a same-day list is for today. */
    public function day(): string
    {
        return $this->validated('date') ?? UkDate::today();
    }
}
