<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default SMS Driver
    |--------------------------------------------------------------------------
    |
    | This option controls the default driver used to deliver SMS messages.
    | When set to "twilio" the Twilio REST API is used. Any other value
    | (default "log") routes messages to the local log driver instead.
    |
    | Supported: "twilio", "log"
    |
    */

    'driver' => env('SMS_DRIVER', 'log'),

    /*
    |--------------------------------------------------------------------------
    | Twilio Credentials
    |--------------------------------------------------------------------------
    |
    | The credentials and sender used when the Twilio driver is active.
    |
    */

    'twilio' => [
        'sid' => env('TWILIO_SID'),
        'token' => env('TWILIO_TOKEN'),
        'from' => env('TWILIO_FROM'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Phone Multi-Factor Authentication
    |--------------------------------------------------------------------------
    |
    | Master switch for phone-based verification flows that rely on SMS.
    |
    */

    'phone_mfa_enabled' => env('PHONE_MFA_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Default SMS Templates
    |--------------------------------------------------------------------------
    |
    | Generic, provider-agnostic message bodies keyed by purpose. Supported
    | tags rendered by App\Support\SmsTemplateRenderer:
    | {{ code }}, {{ first_name }}, {{ app_name }}, {{ expires_minutes }}.
    | These defaults can be overridden via the "sms.templates" application
    | setting from the Filament SMS template settings page.
    |
    */

    'templates' => [
        'registration_code' => 'קוד האימות שלך ל{{ app_name }} הוא {{ code }}. הקוד בתוקף ל-{{ expires_minutes }} דקות.',
    ],

];
