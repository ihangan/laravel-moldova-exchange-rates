<?php

declare(strict_types=1);

return [

    /*
     * Table the rates are stored in. Prefixed so it does not collide with a
     * table your application may already own.
     */
    'table' => 'bnm_exchange_rates',

    /*
     * Database connection for the model. Null uses the default connection.
     */
    'connection' => null,

    /*
     * BNM publishes everything against the Moldovan leu, so MDL is the pivot and
     * never needs a stored rate (it is always 1.0).
     */
    'base' => 'MDL',

    /*
     * The foreign currencies to pull from the feed and store. Anything BNM
     * publishes is fair game (EUR, USD, RON, UAH, GBP, RUB, ...).
     */
    'currencies' => ['EUR', 'USD', 'RON', 'UAH'],

    /*
     * The official BNM exchange-rate feed. `?get_xml=1&date=dd.mm.yyyy` returns
     * the rates for a given day; the response root carries the effective date.
     */
    'endpoint' => env('BNM_RATES_ENDPOINT', 'https://www.bnm.md/en/official_exchange_rates'),

    'http' => [
        'timeout' => 15,
        'retries' => 2,
        // BNM doesn't publish on weekends/holidays; walk back this many days
        // until a valid response is returned.
        'lookback_days' => 4,
    ],

    'cache' => [
        'key' => 'bnm-rates:snapshot',
        'ttl' => 6 * 60 * 60,
        // Cache store to use. Null uses the default store.
        'store' => null,
    ],

    /*
     * Optional auto-scheduling. Leave false and schedule the command yourself,
     * or set one of: 'twice_daily' (09:00 & 15:00), 'daily' (09:00), 'hourly'.
     */
    'schedule' => false,

];
