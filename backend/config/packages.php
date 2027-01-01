<?php

// Most of these numbers still need client approval, so change them only here.
return [

    'list' => [
        'per_page' => 25,
        // The date filter starts here. It never hides a package that is not delivered yet.
        'days' => 30,
        'days_choices' => [7, 30, 90, 365],
    ],

    'search' => [
        'max_length' => 120,
    ],

    'limits' => [
        'writes_per_minute' => 60,
    ],

];
