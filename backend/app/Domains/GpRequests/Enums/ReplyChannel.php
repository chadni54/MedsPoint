<?php

namespace App\Domains\GpRequests\Enums;

enum ReplyChannel: string
{
    case Nhsmail = 'nhsmail';
    case GpPortal = 'gp_portal';
    case Rxweb = 'rxweb';
    case Phone = 'phone';
}
