<?php

namespace App\Domains\GpRequests\Rules;

use App\Domains\GpRequests\Support\NhsMailAddress;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NhsNetAddress implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! NhsMailAddress::isValid($value)) {
            $fail(NhsMailAddress::MESSAGE);
        }
    }
}
