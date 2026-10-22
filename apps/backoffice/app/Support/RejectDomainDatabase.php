<?php

namespace App\Support;

use RuntimeException;

/**
 * Backoffice never receives the domain Postgres URL.
 */
final class RejectDomainDatabase
{
    /**
     * Throw when a domain database URL is configured.
     */
    public static function check(?string $databaseUrl = null, ?string $dbUrl = null): void
    {
        foreach ([$databaseUrl, $dbUrl] as $url) {
            if (is_string($url) && $url !== '') {
                throw new RuntimeException('backoffice must not use the domain database');
            }
        }
    }
}
