<?php

namespace App\Domains\GpRequests\Enums;

enum SendResult: string
{
    case Queued = 'queued';
    case Sent = 'sent';
    case Failed = 'failed';
}
