<?php

// Most of these numbers still need client approval, so change them only here.
return [

    'list' => [
        'per_page' => 25,
    ],

    'search' => [
        'max_length' => 120,
    ],

    'dates' => [
        // "3 to 4 days" for a normal delivery. The form proposes the last of them.
        'normal_days' => 4,
        'max_days_ahead' => 60,
    ],

    'limits' => [
        'writes_per_minute' => 60,
    ],

];
