<?php

namespace App\Support;

class IsraeliPhone
{
    /**
     * Canonical Israeli mobile pattern: 05[0-8] followed by 7 digits (10 digits total).
     * 059 is excluded because it is a Palestinian (Jawwal) prefix, not an Israeli carrier.
     */
    public const PATTERN = '/^05[0-8][0-9]{7}$/';

    /**
     * Normalize a raw phone input into the canonical national form (e.g. 0501234567).
     *
     * Strips spaces, dashes, parentheses and any country code (+972 / 972 / 00972),
     * re-adding the leading zero. Returns the digit string, or null when empty.
     */
    public static function normalize(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '00972')) {
            $digits = substr($digits, 5);
        } elseif (str_starts_with($digits, '972')) {
            $digits = substr($digits, 3);
        }

        if (! str_starts_with($digits, '0')) {
            $digits = '0'.$digits;
        }

        return $digits;
    }

    /**
     * Determine whether the input normalizes to a valid Israeli mobile number (050-058).
     */
    public static function isValidMobile(?string $phone): bool
    {
        $normalized = self::normalize($phone);

        return $normalized !== null && preg_match(self::PATTERN, $normalized) === 1;
    }
}
