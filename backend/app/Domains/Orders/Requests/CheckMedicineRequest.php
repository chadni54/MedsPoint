<?php

namespace App\Domains\Orders\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckMedicineRequest extends FormRequest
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
            'item_id' => ['bail', 'required', 'string', 'uuid'],
            'is_checked' => ['required', 'boolean'],
        ];
    }
}
