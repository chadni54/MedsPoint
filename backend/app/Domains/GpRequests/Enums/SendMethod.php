<?php

namespace App\Domains\GpRequests\Enums;

enum SendMethod: string
{
    case Nhsmail = 'nhsmail';
    case GpPortal = 'gp_portal';
}
