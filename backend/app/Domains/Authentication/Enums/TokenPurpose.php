<?php

namespace App\Domains\Authentication\Enums;

enum TokenPurpose: string
{
    case PasswordReset = 'password_reset';
}
