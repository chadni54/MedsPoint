<?php

namespace App\Domains\Authentication\Services;

use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Validation\ValidationException;

/** One set of rules for every place where a password is chosen. */
class PasswordPolicy
{
    public function __construct(private readonly UncompromisedVerifier $leakedPasswords) {}

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return [
            'password' => [
                'required',
                'string',
                'min:'.config('authentication.password.min'),
                'max:'.config('authentication.password.max'),
            ],
            'password_confirmation' => ['required', 'string', 'same:password'],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        $tooShort = 'Use at least '.config('authentication.password.min').' characters.';

        return [
            'password.required' => $tooShort,
            'password.min' => $tooShort,
            'password.max' => 'Use '.config('authentication.password.max').' characters or fewer.',
            'password_confirmation.required' => 'The passwords do not match.',
            'password_confirmation.same' => 'The passwords do not match.',
        ];
    }

    /** Sends the first 5 characters of the password's SHA-1 hash to an outside service. */
    public function refuseLeaked(#[\SensitiveParameter] string $password): void
    {
        if (! $this->leakedPasswords->verify(['value' => $password, 'threshold' => 0])) {
            throw ValidationException::withMessages([
                'password' => ['This password is too common. Choose a different one.'],
            ]);
        }
    }
}
