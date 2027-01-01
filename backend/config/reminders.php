<?php

// Most of these numbers still need client approval, so change them only here. Days before, send
// times and staff call days are settings that staff change on the Reminder settings page.
return [

    'list' => [
        'per_page' => 25,
        // Confirmed reminders that have a GP request or an order are shown for this long.
        'confirmed_days' => 30,
    ],

    'search' => [
        'max_length' => 120,
    ],

    'times' => [
        'max' => 10,
        'max_days_before' => 365,
        // UK time. Staff cannot choose another time, and a late message goes only in between.
        'earliest' => '08:00',
        'latest' => '20:00',
        'max_staff_call_days' => 60,
    ],

    'medicines' => [
        'max' => 50,
        'max_days_of_supply' => 366,
    ],

    'email' => [
        // "log" is never accepted: it writes the address and the text to the log. See ReminderMailer.
        'mailer' => env('REMINDERS_MAILER', 'reminders'),
        'from_address' => env('REMINDERS_FROM_ADDRESS'),
        'subject' => 'Your medicine from :pharmacy',
        // The waits between tries, in seconds: 3 tries in 15 minutes.
        'retry_after' => [300, 600],
        // Given up after this time, for example because no queue worker is running.
        'give_up_minutes' => 30,
    ],

    'limits' => [
        'writes_per_minute' => 30,
    ],

];
