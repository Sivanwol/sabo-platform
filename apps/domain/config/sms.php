<?php

return [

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
