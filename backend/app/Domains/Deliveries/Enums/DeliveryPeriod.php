<?php

namespace App\Domains\Deliveries\Enums;

/** The choices of the delivery date filter. */
enum DeliveryPeriod: string
{
    case Today = 'today';
    case Tomorrow = 'tomorrow';
    /** Today and the 6 days after it. */
    case Week = 'week';
    /** Open requests whose date has passed. */
    case Passed = 'passed';
}
