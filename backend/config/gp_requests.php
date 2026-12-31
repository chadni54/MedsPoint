<?php

// Every number from SRS 03. Most still need client approval, so change them only here.
return [

    'list' => [
        'per_page' => 25,
        // The date filter starts here. It never hides a request that still needs work.
        'days' => 30,
        'days_choices' => [7, 30, 90, 365],
    ],

    'search' => [
        'max_length' => 120,
    ],

    'grouping' => [
        // The first end date and the next 6 days go in one request.
        'days' => 7,
        // Becomes a setting of the Reminders module. The count includes the end date.
        'reminder_days_before' => 10,
    ],

    'items' => [
        'max' => 50,
        'max_quantity' => 10000,
    ],

    'email' => [
        // "nhsmail" is the only one that is accepted on a live system. See GpMailer.
        'mailer' => env('GP_REQUESTS_MAILER', 'nhsmail'),
        'from_address' => env('NHSMAIL_FROM_ADDRESS', env('NHSMAIL_USERNAME')),
        // The waits between tries, in seconds: 3 tries in 15 minutes.
        'retry_after' => [300, 600],
        // A send that has no result after this time is given up, for example because no queue
        // worker is running. Staff can then send again.
        'give_up_minutes' => 30,
    ],

    'pharmacy' => [
        'name' => env('PHARMACY_NAME', 'Medspoint Pharmacy'),
        'phone' => env('PHARMACY_PHONE'),
    ],

    'limits' => [
        'writes_per_minute' => 30,
    ],

];
