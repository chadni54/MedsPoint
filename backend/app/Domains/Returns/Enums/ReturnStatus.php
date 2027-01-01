<?php

namespace App\Domains\Returns\Enums;

enum ReturnStatus: string
{
    /** Until staff confirm that the package is there. */
    case Waiting = 'waiting';
    case Returned = 'returned';
}
