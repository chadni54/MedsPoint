<?php

// Most of these numbers still need client approval, so change them only here.
return [

    'list' => [
        'per_page' => 25,
    ],

    'assign' => [
        'max_deliveries' => 50,
    ],

    // Start and end times that staff can choose, UK time.
    'slots' => [
        'first' => '08:00',
        'last' => '20:00',
        'minutes' => 30,
    ],

    'dates' => [
        // How far staff can look back.
        'max_days_back' => 366,
    ],

    'limits' => [
        'writes_per_minute' => 60,
    ],

];
