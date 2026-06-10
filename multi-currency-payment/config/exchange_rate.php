<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Exchange Rate API Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the external exchange rate API used to fetch
    | real-time currency conversion rates.
    |
    */

    'base_url' => env('EXCHANGE_RATE_API_URL', 'https://api.exchangerate-api.com/v4/latest'),
    'timeout' => env('EXCHANGE_RATE_API_TIMEOUT', 10),
];
