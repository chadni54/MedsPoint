<?php

// Most of these numbers still need client approval, so change them only here.
return [

    'list' => [
        'per_page' => 25,
        // The date filter starts here. It never hides an attempt that needs work.
        'days' => 30,
        'days_choices' => [7, 30, 90, 365],
    ],

    'search' => [
        'max_length' => 120,
    ],

    'form' => [
        // Deliveries that are out with a rider at the same time.
        'max_choices' => 200,
    ],

    'limits' => [
        'writes_per_minute' => 60,
    ],

];
