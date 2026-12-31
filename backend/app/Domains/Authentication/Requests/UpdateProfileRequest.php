<?php

namespace App\Domains\Authentication\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Only an Administrator changes an email or user type, so they are not accepted here.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['bail', 'required', 'string', 'max:120'],
            // Landlines and foreign numbers are allowed, so only the characters are checked.
            'phone' => ['bail', 'nullable', 'string', 'max:20', 'regex:/\A\+?[0-9 ()\-]{7,20}\z/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'full_name.required' => 'Enter your name.',
            'full_name.max' => 'Use 120 characters or fewer.',
            'phone.*' => 'Enter a valid phone number.',
        ];
    }
}
