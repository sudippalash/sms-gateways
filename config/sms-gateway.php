<?php

use Sudip\SmsGateway\Drivers\AlphaSms;
use Sudip\SmsGateway\Drivers\BulkSmsBd;
use Sudip\SmsGateway\Drivers\SslWireless;

/*
|--------------------------------------------------------------------------
| SMS Gateways
|--------------------------------------------------------------------------
|
| The credentials are not kept here: the app passes them to Sms::send(), so
| they can live wherever the app keeps them (database, .env, ...).
|
| driver: the class that sends through the gateway (implements SmsInterface).
| fields: the credentials the gateway needs, "text" or "secret". An app can
| use them to build its settings form; secrets should be stored encrypted.
|
*/

return [
    // Replaces the leading 0 of a local number, e.g. 01712345678 is sent as 8801712345678.
    'country_code' => '880',

    // Seconds to wait for a gateway to answer.
    'timeout' => 15,

    'gateways' => [
        'bulksmsbd' => [
            'name' => 'BulkSMSBD',
            'driver' => BulkSmsBd::class,
            'url' => 'https://bulksmsbd.net/api/smsapi',
            'fields' => [
                'api_key' => 'secret',
                'sender_id' => 'text',
            ],
        ],

        'ssl_wireless' => [
            'name' => 'SSL Wireless',
            'driver' => SslWireless::class,
            'url' => 'https://smsplus.sslwireless.com/api/v3/send-sms',
            'fields' => [
                'api_token' => 'secret',
                'sender_id' => 'text',
            ],
        ],

        'alpha_sms' => [
            'name' => 'Alpha SMS',
            'driver' => AlphaSms::class,
            'url' => 'https://api.sms.net.bd/sendsms',
            'fields' => [
                'api_key' => 'secret',
            ],
        ],
    ],
];
