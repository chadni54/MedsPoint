<?php

namespace App\Domains\GpRequests\Enums;

/** "Order from" on the screens. */
enum RequestSource: string
{
    case Website = 'website';
    case BewellApp = 'bewell_app';
    case PharmacyStaff = 'pharmacy_staff';
    case Reminder = 'reminder';
}
