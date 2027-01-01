<?php

namespace App\Domains\Riders\Enums;

/** Worked out from the profile, never saved. */
enum PinStatus: string
{
    case Locked = 'locked';
    /** Staff gave it out, and the rider did not choose their own yet. */
    case Temporary = 'temporary';
    case Set = 'set';
}
