<?php

namespace App\Support;

use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\Cookie;

class BoardCookieConsent
{
    public const CONSENT_NAME = 'sabo_cookie_consent';

    public const AUTO_CONSENT_NAME = 'sabo_cookie_consent_auto';

    public const CONSENT_VALUE = 'accepted';

    public const AUTO_CONSENT_VALUE = '1';

    public const MAX_AGE_SECONDS = 60 * 60 * 24 * 365;

    public static function attachAutoConsent(RedirectResponse $response): RedirectResponse
    {
        return $response->withCookie(self::consentCookie())
            ->withCookie(self::autoConsentCookie());
    }

    public static function consentCookie(): Cookie
    {
        return cookie(
            self::CONSENT_NAME,
            self::CONSENT_VALUE,
            self::MAX_AGE_SECONDS,
            '/',
            null,
            false,
            false,
            false,
            Cookie::SAMESITE_LAX,
        );
    }

    public static function autoConsentCookie(): Cookie
    {
        return cookie(
            self::AUTO_CONSENT_NAME,
            self::AUTO_CONSENT_VALUE,
            self::MAX_AGE_SECONDS,
            '/',
            null,
            false,
            false,
            false,
            Cookie::SAMESITE_LAX,
        );
    }
}
