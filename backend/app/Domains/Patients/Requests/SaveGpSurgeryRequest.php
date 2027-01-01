<?php

namespace App\Domains\Patients\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/** Adds a surgery with its first GP, or edits a surgery. When editing, only the fields that are sent are changed. */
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
            'gp_name' => is_string($this->input('gp_name')) ? Str::squish($this->input('gp_name')) : null,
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
            ...$this->isMethod('POST')
                ? ['gp_name' => ['bail', 'required', 'string', 'max:120']]
                : ['version' => ['bail', 'required', 'integer', 'min:1']],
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
            'gp_name.required' => 'Enter the GP name.',
            'gp_name.max' => 'Use 120 characters or fewer.',
            'email.regex' => 'Enter an nhs.net address. Patient details can only be sent there.',
            'email.*' => 'Enter a valid email address.',
        ];
    }

    /** @return array<string, mixed> The fields of the surgery itself. */
    public function fields(): array
    {
        return Arr::only($this->validated(), ['name', 'email', 'is_active']);
    }
}
