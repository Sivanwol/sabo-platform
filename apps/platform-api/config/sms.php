<?php

$apiKey = env('GLOBALSMS_API_KEY');
$hasGlobalSms = filled($apiKey);

return [

    /*
    |--------------------------------------------------------------------------
    | Default SMS Driver
    |--------------------------------------------------------------------------
    |
    | GlobalSMS for production when credentials exist; Mailpit mirrors SMS as
    | email for local/develop when GlobalSMS is unset.
    |
    | Supported: "globalsms", "mailpit"
    |
    */

    'driver' => env('SMS_DRIVER', $hasGlobalSms ? 'globalsms' : 'mailpit'),

    'globalsms' => [
        'api_key' => $apiKey,
        'sender' => env('GLOBALSMS_SENDER'),
        'url' => env('GLOBALSMS_API_URL', 'https://api.globalsms.co.il/v1/send-sms'),
    ],

    'mailpit' => [
        // Catch-all inbox in Mailpit when mirroring SMS as email.
        'to' => env('SMS_MAILPIT_TO', 'sms@localhost'),
    ],

];
