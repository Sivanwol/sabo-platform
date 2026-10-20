<?php

namespace Sabo\Contracts\Generated;

/**
 * Generated from packages/contracts/proto. Do not edit.
 */
enum ErrorCode: string
{
    case ValidationFailed = 'VALIDATION_FAILED';
    case NotFound = 'NOT_FOUND';
    case Forbidden = 'FORBIDDEN';
    case ConflictStale = 'CONFLICT_STALE';
    case ResourceBusy = 'RESOURCE_BUSY';
    case RateLimited = 'RATE_LIMITED';
    case ProviderFailed = 'PROVIDER_FAILED';
    case Internal = 'INTERNAL';
    case TransactionFailed = 'TRANSACTION_FAILED';
    case PermissionDenied = 'PERMISSION_DENIED';

    /**
     * Whether the shared client may retry this code.
     */
    public function retryable(): bool
    {
        return in_array($this, [self::ResourceBusy, self::TransactionFailed, self::ProviderFailed], true);
    }
}
