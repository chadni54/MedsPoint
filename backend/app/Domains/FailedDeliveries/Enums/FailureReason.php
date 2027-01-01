<?php

namespace App\Domains\FailedDeliveries\Enums;

enum FailureReason: string
{
    case NoOneHome = 'no_one_home';
    case AddressNotFound = 'address_not_found';
    case PatientMoved = 'patient_moved';
    case Refused = 'refused';
    /** Needs a comment. */
    case Other = 'other';
}
