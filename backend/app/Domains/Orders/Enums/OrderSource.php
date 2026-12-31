<?php

namespace App\Domains\Orders\Enums;

/** "How it came" in the list. The last four are the codes of GpRequests\Enums\RequestSource. */
enum OrderSource: string
{
    case NewFromGp = 'new_from_gp';
    case NhsApp = 'nhs_app';
    case GpSurgery = 'gp_surgery';
    case GpWebsite = 'gp_website';
    case ErdBatch = 'erd_batch';
    case Website = 'website';
    case BewellApp = 'bewell_app';
    case PharmacyStaff = 'pharmacy_staff';
    case Reminder = 'reminder';
}
