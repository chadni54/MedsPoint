<?php

namespace App\Domains\Authentication\Enums;

enum TokenPurpose: string
{
    case PasswordReset = 'password_reset';
    /** The first password of a new user. */
    case Invite = 'invite';
}
