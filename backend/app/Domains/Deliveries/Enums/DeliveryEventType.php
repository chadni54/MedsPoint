<?php

namespace App\Domains\Deliveries\Enums;

enum DeliveryEventType: string
{
    case Created = 'created';
    case Edited = 'edited';
    case Cancelled = 'cancelled';
}
