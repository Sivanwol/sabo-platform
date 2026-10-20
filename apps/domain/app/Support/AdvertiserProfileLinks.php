<?php

namespace App\Support;

class AdvertiserProfileLinks
{
    public const WEBSITE_FIELD = 'website_url';

    public const FACEBOOK_FIELD = 'facebook_url';

    public const TIKTOK_FIELD = 'tiktok_url';

    /**
     * @return array<int, string>
     */
    public static function fields(): array
    {
        return [
            self::WEBSITE_FIELD,
            self::FACEBOOK_FIELD,
            self::TIKTOK_FIELD,
        ];
    }

    public static function normalize(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $url = trim($url);

        if (! preg_match('/^[a-z][a-z0-9+.-]*:\/\//i', $url)) {
            $url = "https://{$url}";
        }

        return $url;
    }

    public static function isValid(?string $url): bool
    {
        $url = self::normalize($url);

        if ($url === null) {
            return true;
        }

        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = parse_url($url, PHP_URL_HOST);

        return in_array($scheme, ['http', 'https'], true) && is_string($host) && $host !== '';
    }

    public static function isValidForField(string $field, ?string $url): bool
    {
        $url = self::normalize($url);

        if (! self::isValid($url) || $url === null) {
            return $url === null;
        }

        return match ($field) {
            self::FACEBOOK_FIELD => self::hostMatches($url, ['facebook.com', 'fb.com']),
            self::TIKTOK_FIELD => self::hostMatches($url, ['tiktok.com']),
            default => true,
        };
    }

    private static function hostMatches(string $url, array $domains): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $host = preg_replace('/^www\./', '', $host) ?? $host;

        foreach ($domains as $domain) {
            if ($host === $domain || str_ends_with($host, ".{$domain}")) {
                return true;
            }
        }

        return false;
    }
}
