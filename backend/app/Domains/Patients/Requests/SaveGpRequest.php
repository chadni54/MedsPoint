<?php

namespace App\Domains\Patients\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/** Adds or edits a GP. When editing, only the fields that are sent are changed. */
class SaveGpRequest extends FormRequest
{
    /** The route checks the permission. */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('full_name'))) {
            $this->merge(['full_name' => Str::squish($this->input('full_name'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $presence = $this->isMethod('POST') ? ['required'] : ['sometimes', 'required'];

        return [
            'full_name' => ['bail', ...$presence, 'string', 'max:120'],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'full_name.required' => 'Enter the GP name.',
            'full_name.max' => 'Use 120 characters or fewer.',
        ];
    }
}
