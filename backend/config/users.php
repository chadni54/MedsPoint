<?php

// Most of these numbers still need client approval, so change them only here.
return [

    'list' => [
        'per_page' => 25,
    ],

    'search' => [
        'max_length' => 120,
    ],

    'invite' => [
        'expires_hours' => 72,
    ],

    'limits' => [
        'writes_per_minute' => 30,
        // Each one sends an email.
        'invites_per_minute' => 10,
    ],

];
