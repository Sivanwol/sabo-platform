<?php

return [
    'email_code' => [
        'max_attempts' => (int) env('EMAIL_CODE_MAX_ATTEMPTS', 5),
        'lock_minutes' => (int) env('EMAIL_CODE_LOCK_MINUTES', 60),
        'expires_minutes' => (int) env('EMAIL_CODE_EXPIRES_MINUTES', 10),
    ],
    'phone_code' => [
        'max_attempts' => (int) env('PHONE_CODE_MAX_ATTEMPTS', 8),
        'lock_minutes' => (int) env('PHONE_CODE_LOCK_MINUTES', 60),
        'expires_minutes' => (int) env('PHONE_CODE_EXPIRES_MINUTES', 7),
    ],
    'login' => [
        'max_attempts' => (int) env('LOGIN_MAX_ATTEMPTS', 5),
        'lock_minutes' => (int) env('LOGIN_LOCK_MINUTES', 60),
    ],
    'staff_login' => [
        'max_attempts' => (int) env('STAFF_LOGIN_MAX_ATTEMPTS', 5),
        'lock_minutes' => (int) env('STAFF_LOGIN_LOCK_MINUTES', 60),
    ],
    'staff' => [
        'email_mfa_enabled' => env('STAFF_EMAIL_MFA_ENABLED', true),
        'trusted_device_days' => (int) env('STAFF_TRUSTED_DEVICE_DAYS', 7),
    ],
    'social_link_ttl_minutes' => (int) env('SOCIAL_LINK_TTL_MINUTES', 120),
];
