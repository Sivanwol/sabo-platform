<?php

namespace Sabo\Contracts;

use Sabo\Contracts\Exceptions\ConflictStale;
use Sabo\Contracts\Exceptions\Forbidden;
use Sabo\Contracts\Exceptions\NotFound;
use Sabo\Contracts\Exceptions\PermissionDenied;
use Sabo\Contracts\Exceptions\ProviderFailed;
use Sabo\Contracts\Exceptions\RateLimited;
use Sabo\Contracts\Exceptions\ResourceBusy;
use Sabo\Contracts\Exceptions\TransactionFailed;
use Sabo\Contracts\Exceptions\ValidationFailed;

/**
 * Rebuilds a typed PlatformException from the domain/platform-api JSON-line error string.
 * Wire format is "{FQCN}: {message}". Mapping matters: ProviderFailed is retryable, ValidationFailed is not.
 */
final class WireError
{
    /**
     * @var array<string, class-string<PlatformException>>
     */
    private const MAP = [
        ValidationFailed::class => ValidationFailed::class,
        Forbidden::class => Forbidden::class,
        NotFound::class => NotFound::class,
        PermissionDenied::class => PermissionDenied::class,
        ConflictStale::class => ConflictStale::class,
        ResourceBusy::class => ResourceBusy::class,
        RateLimited::class => RateLimited::class,
        TransactionFailed::class => TransactionFailed::class,
        ProviderFailed::class => ProviderFailed::class,
    ];

    public static function toException(string $error): PlatformException
    {
        foreach (self::MAP as $fqcn => $class) {
            $prefix = $fqcn.': ';
            if (str_starts_with($error, $prefix)) {
                return new $class(substr($error, strlen($prefix)));
            }
        }

        return new ProviderFailed($error !== '' ? $error : 'call failed');
    }
}
