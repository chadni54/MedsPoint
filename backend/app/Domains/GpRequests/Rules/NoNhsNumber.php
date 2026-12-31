<?php

namespace App\Domains\GpRequests\Rules;

use App\Domains\GpRequests\Support\NhsNumbersInText;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Notes are shown to people who may see only the last 4 digits. */
class NoNhsNumber implements ValidationRule
{
    public function __construct(
        private readonly string $message = 'Remove the NHS number. Medspoint adds it to the email.',
    ) {}

    public function validate(string $attribute, #[\SensitiveParameter] mixed $value, Closure $fail): void
    {
        // The database refuses such text, and it cannot be searched for a number.
        if (is_string($value) && ! mb_check_encoding($value, 'UTF-8')) {
            $fail('This text cannot be read. Type it again.');

            return;
        }

        if (is_string($value) && NhsNumbersInText::contains($value)) {
            $fail($this->message);
        }
    }
}
