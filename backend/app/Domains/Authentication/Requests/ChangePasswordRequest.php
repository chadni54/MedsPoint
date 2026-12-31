<?php

namespace App\Domains\Authentication\Requests;

use App\Domains\Authentication\Services\PasswordPolicy;
use Illuminate\Foundation\Http\FormRequest;

class ChangePasswordRequest extends FormRequest
{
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
            'current_password' => ['required', 'string', 'max:'.config('authentication.password.max')],
            ...PasswordPolicy::rules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Enter your current password.',
            'current_password.max' => 'Your current password is incorrect.',
            ...PasswordPolicy::messages(),
        ];
    }
}
