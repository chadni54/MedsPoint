<?php

namespace App\Domains\Authentication\Enums;

/** Codes come from SRS 01. Add the others with the features that record them. */
enum AuthEventType: string
{
    case LoginOk = 'login_ok';
    case LoginFailed = 'login_failed';
    case LoginBlocked = 'login_blocked';
    case Logout = 'logout';
    case PasswordResetRequested = 'password_reset_requested';
    case PasswordReset = 'password_reset';
    case PasswordChanged = 'password_changed';
    case UserCreated = 'user_created';
    case UserUpdated = 'user_updated';
    case UserActivated = 'user_activated';
    case UserDeactivated = 'user_deactivated';
    case PinReset = 'pin_reset';
    case UserInvited = 'user_invited';
    case UserTypeChanged = 'user_type_changed';
    case LoginUnblocked = 'login_unblocked';
    case PermissionsChanged = 'permissions_changed';
}
