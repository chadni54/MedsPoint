<?php

return [

    'driver' => env('HASH_DRIVER', 'argon2id'),

    // SRS 01 minimum: 19 MiB of memory and 2 iterations.
    'argon' => [
        'memory' => (int) env('ARGON_MEMORY', 19456),
        'threads' => (int) env('ARGON_THREADS', 1),
        'time' => (int) env('ARGON_TIME', 2),
        'verify' => env('HASH_VERIFY', true),
    ],

    'rehash_on_login' => true,

];
