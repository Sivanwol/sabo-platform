<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'posthog' => [
        'enabled' => env('POSTHOG_ENABLED', false),
        'project_key' => env('POSTHOG_PROJECT_KEY'),
        'host' => env('POSTHOG_HOST', env('VITE_POSTHOG_HOST', 'https://app.posthog.com')),
        'sample_rate' => env('POSTHOG_SAMPLE_RATE', 0.94),
        'timeout' => env('POSTHOG_TIMEOUT', 0.5),
        'connect_timeout' => env('POSTHOG_CONNECT_TIMEOUT', 0.25),
    ],

    'railway' => [
        'active' => env('RAILWAY_ENVIRONMENT') !== null
            || env('RAILWAY_SERVICE_NAME') !== null
            || env('RAILWAY_PUBLIC_DOMAIN') !== null,
        'service_name' => env('RAILWAY_SERVICE_NAME'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'cardcom' => [
        'base_url' => env('CARDCOM_BASE_URL', 'https://secure.cardcom.solutions'),
        'terminal' => env('CARDCOM_TERMINAL'),
        'api_name' => env('CARDCOM_API_NAME'),
    ],

    'system_export_email' => env('SYSTEM_EXPORT_EMAIL'),

    'social_login_enabled' => env('SOCIAL_LOGIN_ENABLED', false),

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID', ''),
        'client_secret' => env('GOOGLE_CLIENT_SECRET', ''),
        'redirect' => env('GOOGLE_REDIRECT_URI', ''),
    ],

    'facebook' => [
        'client_id' => env('FACEBOOK_CLIENT_ID', ''),
        'client_secret' => env('FACEBOOK_CLIENT_SECRET', ''),
        'redirect' => env('FACEBOOK_REDIRECT_URI', ''),
    ],

];
