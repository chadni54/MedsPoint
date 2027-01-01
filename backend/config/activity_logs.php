<?php

// Most of these numbers still need client approval, so change them only here.
return [

    'list' => [
        'per_page' => 25,
        // UK days, today included. There is no "every date": this table grows fastest.
        'days' => 7,
        'days_choices' => [1, 7, 30, 365],
    ],

    'search' => [
        'max_length' => 120,
    ],

];
