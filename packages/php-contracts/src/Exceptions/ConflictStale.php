<?php

namespace Sabo\Contracts\Exceptions;

use Sabo\Contracts\ErrorCode;
use Sabo\Contracts\PlatformException;

/** The version is older than the stored row. */
final class ConflictStale extends PlatformException
{
    public function __construct(string $message = 'הרשומה השתנתה. טענו מחדש')
    {
        parent::__construct(ErrorCode::ConflictStale, $message);
    }
}
