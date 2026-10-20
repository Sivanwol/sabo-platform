<?php

namespace App\Support;

use App\Models\User;

class PublicNumberGenerator
{
    /**
     * Minimum length of a generated public number.
     */
    public const MIN_LENGTH = 7;

    /**
     * Generate a unique public number: numeric, at least 7 digits, never starting with 1.
     *
     * The DB unique index is the source of truth; this performs a best-effort
     * existence check and the caller may additionally retry on a unique violation.
     */
    public static function generate(): string
    {
        do {
            $candidate = self::candidate();
        } while (User::query()->where('public_number', $candidate)->exists());

        return $candidate;
    }

    /**
     * Build a single candidate number (first digit 2-9, remaining digits 0-9).
     */
    public static function candidate(): string
    {
        $number = (string) random_int(2, 9);

        for ($i = 1; $i < self::MIN_LENGTH; $i++) {
            $number .= (string) random_int(0, 9);
        }

        return $number;
    }
}
