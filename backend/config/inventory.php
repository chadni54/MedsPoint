<?php

// The forecast rules still need MedPoint's approval, so change these numbers only here.
return [

    'list' => [
        'per_page' => 25,
    ],

    'forecast' => [
        // The average is taken over this many days, without today.
        'usage_days' => 30,
        // With fewer days of history there is no forecast.
        'min_history_days' => 14,
        // Days from ordering to receiving. "Runs out soon" starts here.
        'lead_days' => 7,
        // How long a new order must last.
        'cover_days' => 30,
    ],

    // A batch that expires within this many days is shown as expiring soon.
    'expiring_days' => 90,

    'max_stock' => 1_000_000,

    'limits' => [
        'writes_per_minute' => 60,
    ],

];
