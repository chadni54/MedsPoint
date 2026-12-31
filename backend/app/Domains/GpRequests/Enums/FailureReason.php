<?php

namespace App\Domains\GpRequests\Enums;

/** Saved in place of the mail server's own words, which can repeat the address or the email. */
enum FailureReason: string
{
    case AddressRefused = 'address_refused';
    case ServerUnavailable = 'server_unavailable';
    case NotSetUp = 'not_set_up';
    /** The worker stopped while it was sending, so the email may have arrived. */
    case ResultUnknown = 'result_unknown';
    /** No queue worker finished it in time. */
    case TimedOut = 'timed_out';
}
