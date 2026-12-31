<?php

namespace App\Domains\Patients\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/** Adds or edits a surgery. When editing, only the fields that are sent are changed. */
class SaveGpSurgeryRequest extends FormRequest
{
    /** The route checks the permission. */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(array_filter([
            'name' => is_string($this->input('name')) ? Str::squish($this->input('name')) : null,
            'email' => is_string($this->input('email')) ? Str::lower($this->input('email')) : null,
        ], fn (?string $value) => $value !== null));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $presence = $this->isMethod('POST') ? ['required'] : ['sometimes', 'required'];

        return [
            'name' => ['bail', ...$presence, 'string', 'max:150'],
            // GP requests with patient details go to this address.
            'email' => ['bail', ...$presence, 'string', 'email', 'max:254', 'regex:/@nhs\.net\z/'],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Enter the surgery name.',
            'name.max' => 'Use 150 characters or fewer.',
            'email.regex' => 'Enter an nhs.net address. Patient details can only be sent there.',
            'email.*' => 'Enter a valid email address.',
        ];
    }
}
