<?php

namespace App\Domains\DeliveryLists\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class AddDeliveriesRequest extends FormRequest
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
            'delivery_ids' => ['bail', 'required', 'array', 'list', 'max:'.config('delivery_lists.deliveries.max_in_list')],
            'delivery_ids.*' => ['bail', 'string', 'uuid', 'distinct:ignore_case'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'delivery_ids.max' => 'A list can have :max deliveries.',
            'delivery_ids.*' => 'Choose at least one delivery request.',
        ];
    }

    /** @return list<string> */
    public function deliveryIds(): array
    {
        return array_map(Str::lower(...), $this->validated('delivery_ids'));
    }
}
