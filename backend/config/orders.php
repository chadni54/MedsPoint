<?php

// Most of these numbers still need client approval, so change them only here.
return [

    'list' => [
        'per_page' => 25,
        // The date filter starts here. It never hides an order that is not delivered yet.
        'days' => 30,
        'days_choices' => [7, 30, 90, 365],
    ],

    'search' => [
        'max_length' => 120,
    ],

    'items' => [
        'max' => 50,
        'max_quantity' => 10000,
        'max_days_of_supply' => 366,
    ],

    'limits' => [
        // Each tick while dispensing is one request.
        'writes_per_minute' => 60,
    ],

];
