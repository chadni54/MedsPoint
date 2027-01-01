<?php

namespace App\Domains\Deliveries\Enums;

enum DeliveryType: string
{
    case Normal = 'normal';
    /** Always today. The client's feature table calls it "Special". */
    case SameDay = 'same_day';
}
