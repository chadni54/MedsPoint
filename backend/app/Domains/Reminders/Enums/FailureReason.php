<?php

namespace App\Domains\Reminders\Enums;

/** Saved in place of the mail server's own words, which can repeat the address. */
enum FailureReason: string
{
    case NoEmail = 'no_email';
    case NoReminders = 'no_reminders';
    /** An Administrator switched the reminder emails off. */
    case SwitchedOff = 'switched_off';
    case MedicineEnded = 'medicine_ended';
    case AddressRefused = 'address_refused';
    case ServerUnavailable = 'server_unavailable';
    case NotSetUp = 'not_set_up';
    /** The worker stopped while it was sending, so the email may have arrived. */
    case ResultUnknown = 'result_unknown';
    /** No queue worker finished it in time. */
    case TimedOut = 'timed_out';

    /** Nothing was sent, and sending again does not help: staff call (No reply tab). */
    public const CALL_PATIENT = [self::NoEmail, self::NoReminders, self::SwitchedOff, self::MedicineEnded];
}
