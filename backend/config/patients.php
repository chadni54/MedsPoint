<?php

// Every number from SRS 02. Most still need client approval, so change them only here.
return [

    'list' => [
        'per_page' => 25,
    ],

    'changes' => [
        'per_page' => 25,
    ],

    'search' => [
        'max_length' => 120,
    ],

    'import' => [
        'max_rows' => 1000,
        'max_kilobytes' => 2048,
    ],

    // Limits for each signed-in person, on top of the general API limit.
    'limits' => [
        // The "already used" error tells whose NHS number it is, so guessing must be slow.
        'writes_per_minute' => 30,
        'exports_per_minute' => 5,
        'imports_per_minute' => 10,
    ],

];
