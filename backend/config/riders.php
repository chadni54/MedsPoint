<?php

// Most of these numbers still need client approval, so change them only here.
return [

    'list' => [
        'per_page' => 25,
    ],

    'search' => [
        'max_length' => 120,
    ],

    'limits' => [
        'writes_per_minute' => 60,
        // Each one ends the sessions of a rider.
        'pin_resets_per_minute' => 10,
    ],

];
