<?php

namespace App\Support;

class EmailAddressMasker
{
    public static function mask(?string $email): string
    {
        if (! is_string($email) || ! str_contains($email, '@')) {
            return '***';
        }

        [$local, $domain] = explode('@', $email, 2);

        if ($local === '' || ! str_contains($domain, '.')) {
            return '***';
        }

        $domainParts = explode('.', $domain);
        $domainName = array_shift($domainParts) ?: '';
        $suffix = $domainParts === [] ? '' : '.'.implode('.', $domainParts);

        if ($domainName === '' || $suffix === '') {
            return '***';
        }

        return self::maskPart($local).'@'.self::maskPart($domainName).$suffix;
    }

    private static function maskPart(string $value): string
    {
        if ($value === '') {
            return '***';
        }

        return substr($value, 0, 1).'***';
    }
}
