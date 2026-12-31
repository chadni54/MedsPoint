<?php

namespace App\Domains\Patients\Rules;

use App\Domains\Patients\Support\NhsNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidNhsNumber implements ValidationRule
{
    public const MESSAGE = 'Enter a valid 10-digit NHS number.';

    public function validate(string $attribute, #[\SensitiveParameter] mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! NhsNumber::isValid($value)) {
            $fail(self::MESSAGE);
        }
    }
}
