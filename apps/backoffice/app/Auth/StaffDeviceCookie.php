<?php

namespace App\Auth;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Opaque device token for staff email-OTP MFA skip. Domain stores the hash; backoffice only holds the cookie.
 */
final class StaffDeviceCookie
{
    public const NAME = 'staff_device';

    public static function read(Request $request): string
    {
        $token = $request->cookie(self::NAME);

        return is_string($token) ? $token : '';
    }

    /**
     * Mint a new token and queue the cookie. Returns the plaintext for the VerifyStaffLoginCode RPC.
     */
    public static function mintAndQueue(): string
    {
        $token = Str::random(40);
        $days = (int) env('STAFF_TRUSTED_DEVICE_DAYS', 7);

        Cookie::queue(Cookie::make(
            name: self::NAME,
            value: $token,
            minutes: $days * 24 * 60,
            httpOnly: true,
            secure: app()->isProduction(),
        ));

        return $token;
    }
}
