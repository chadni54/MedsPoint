<?php

namespace App\Domains\Inventory\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveInventorySettingsRequest extends FormRequest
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
        return ['safety_buffer_percent' => [
            'bail', 'required', 'integer', 'min:'.config('inventory.buffer.min_percent'), 'max:'.config('inventory.buffer.max_percent'),
        ]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['safety_buffer_percent.*' => sprintf(
            'Select a safety buffer from %d%% to %d%%.', config('inventory.buffer.min_percent'), config('inventory.buffer.max_percent'),
        )];
    }
}
