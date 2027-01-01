<?php

// The safety buffer itself is in the table inventory_settings, because staff change it.
return [

    'list' => [
        'per_page' => 25,
    ],

    // Stock is low when it is below the demand of these days plus the safety buffer.
    'low_stock_days' => 14,

    // What staff can choose on the Forecast tab.
    'forecast_days' => [7, 15, 30],

    // A repeat patient whose medicine ended is still expected for this many days.
    'overdue_days' => 14,

    'buffer' => [
        'min_percent' => 15,
        'max_percent' => 20,
    ],

    // A batch that expires within this many days is shown as expiring soon.
    'expiring_days' => 90,

    // How far back the date of a stock change may be.
    'change_days_back' => 30,

    'max_stock' => 1_000_000,

    'limits' => [
        'writes_per_minute' => 60,
    ],

];
