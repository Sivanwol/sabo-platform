<?php

namespace Sabo\Contracts\Exceptions;

use Sabo\Contracts\ErrorCode;
use Sabo\Contracts\PlatformException;

/** The transaction failed after every attempt. */
final class TransactionFailed extends PlatformException
{
    public function __construct(string $message = 'הפעולה נכשלה. נסו שוב', int $attemptsMade = 3)
    {
        parent::__construct(ErrorCode::TransactionFailed, $message, true, $attemptsMade);
    }
}
