<?php

namespace App\Domains\GpRequests\Enums;

enum ItemDecision: string
{
    case Waiting = 'waiting';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
