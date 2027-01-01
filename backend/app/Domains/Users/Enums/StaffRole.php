<?php

namespace App\Domains\Users\Enums;

/** The user types that sign in to the admin panel. Riders are added in Riders. */
enum StaffRole: string
{
    case Administrator = 'administrator';
    case PharmacyStaff = 'pharmacy_staff';
    case Dispatcher = 'dispatcher';
}
