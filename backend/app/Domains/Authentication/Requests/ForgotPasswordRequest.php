<?php

namespace App\Domains\Authentication\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ForgotPasswordRequest extends FormRequest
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
        return ['email' => ['bail', 'required', 'string', 'email', 'max:254']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['email.*' => 'Enter a valid email address.'];
    }
}
