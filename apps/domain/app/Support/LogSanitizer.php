<?php

namespace App\Support;

/**
 * Single place to strip sensitive keys from log / Nightwatch context.
 */
class LogSanitizer
{
    /**
     * Exact key names (lowercased) that must never be logged.
     *
     * @var list<string>
     */
    private const BLOCKED_KEYS = [
        'password',
        'password_confirmation',
        'password_hash',
        'current_password',
        'token',
        'remember_token',
        'cookie',
        'cookies',
        'session_id',
        'secret',
        'api_key',
        'apikey',
        'authorization',
        'auth',
        'credit_card',
        'card_number',
        'cvv',
        'cvc',
        'ssn',
        'national_id',
        'id_number',
    ];

    /**
     * Substrings that mark a key as sensitive (lowercased).
     *
     * @var list<string>
     */
    private const BLOCKED_FRAGMENTS = [
        'password',
        'secret',
        'token',
        'authorization',
        'api_key',
        'apikey',
        'credit_card',
        'card_number',
        'cvv',
        'ssn',
    ];

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public static function scrub(array $payload): array
    {
        $clean = [];

        foreach ($payload as $key => $value) {
            $name = strtolower((string) $key);

            if (self::isBlocked($name)) {
                $clean[$key] = '[redacted]';

                continue;
            }

            if (is_array($value)) {
                /** @var array<string, mixed> $value */
                $clean[$key] = self::scrub($value);

                continue;
            }

            $clean[$key] = $value;
        }

        return $clean;
    }

    private static function isBlocked(string $key): bool
    {
        if (in_array($key, self::BLOCKED_KEYS, true)) {
            return true;
        }

        foreach (self::BLOCKED_FRAGMENTS as $fragment) {
            if (str_contains($key, $fragment)) {
                return true;
            }
        }

        return false;
    }
}
