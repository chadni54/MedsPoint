<?php

// Every number from SRS 01. Most still need client approval, so change them only here.
return [

    'sign_in' => [
        'max_attempts' => 5,
        'block_minutes' => 15,
        'address_max_failures' => 20,
        'address_minutes' => 15,
        // Every refusal takes at least this long, so its speed shows nothing about the account.
        'refusal_milliseconds' => 500,
    ],

    'session' => [
        'idle_minutes' => 30,
        'remember_days' => 7,
    ],

    'password' => [
        'min' => 8,
        'max' => 128,
    ],

    // Wrong guesses at the current password on the Change password form, for each user.
    'change_password' => [
        'max_attempts' => 5,
        'minutes' => 15,
    ],

    'reset_link' => [
        'expires_minutes' => 60,
        'per_minute' => 1,
        'per_hour' => 5,
        // Reset requests from one network address, whatever the email.
        'address_max_requests' => 30,
        'address_minutes' => 15,
    ],

    // Links in emails open the website, not the API.
    'website_url' => rtrim((string) env('FRONTEND_URL', 'http://localhost:5174'), '/'),

];
