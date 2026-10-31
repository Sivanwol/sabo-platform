<?php

/**
 * Mail templates by kind. Tags are flat {{ name }} placeholders (escaped on render).
 *
 * @return array<string, array<string, array{subject: string, file: string, required: list<string>, optional: list<string>}>>
 */
return [
    'admin' => [
        'staff-login' => [
            'subject' => 'קוד התחברות לניהול סאבו',
            'file' => 'admin/staff-login.html',
            'required' => ['name', 'code', 'expires_minutes'],
            'optional' => [],
        ],
        'password-reset' => [
            'subject' => 'הגדרת סיסמה — ניהול סאבו',
            'file' => 'admin/password-reset.html',
            'required' => ['name', 'reset_url'],
            'optional' => [],
        ],
    ],
    'platform' => [
        'welcome-esek' => [
            'subject' => 'ברוכים הבאים לסאבו',
            'file' => 'platform/welcome-esek.html',
            'required' => ['name'],
            'optional' => [],
        ],
        'password-reset' => [
            'subject' => 'איפוס סיסמה — סאבו',
            'file' => 'platform/password-reset.html',
            'required' => ['name', 'reset_url'],
            'optional' => [],
        ],
        'login-code' => [
            'subject' => 'קוד התחברות לסאבו',
            'file' => 'platform/login-code.html',
            'required' => ['name', 'code', 'expires_minutes'],
            'optional' => [],
        ],
    ],
];
