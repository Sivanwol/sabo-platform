<?php

$accountSid = env('TWILIO_ACCOUNT_SID') ?: env('TWILIO_SID');
$authToken = env('TWILIO_AUTH_TOKEN') ?: env('TWILIO_TOKEN');
$hasTwilio = filled($accountSid) && filled($authToken);

return [

    /*
    |--------------------------------------------------------------------------
    | Default SMS Driver
    |--------------------------------------------------------------------------
    |
    | Twilio for production when credentials exist; Mailpit mirrors SMS as
    | email for local/develop when Twilio is unset.
    |
    | Supported: "twilio", "mailpit"
    |
    */

    'driver' => env('SMS_DRIVER', $hasTwilio ? 'twilio' : 'mailpit'),

    'twilio' => [
        'account_sid' => $accountSid,
        'auth_token' => $authToken,
        'from' => env('TWILIO_FROM'),
        'messaging_service_sid' => env('TWILIO_MESSAGING_SERVICE_SID'),
    ],

    'mailpit' => [
        // Catch-all inbox in Mailpit when mirroring SMS as email.
        'to' => env('SMS_MAILPIT_TO', 'sms@localhost'),
    ],

];
