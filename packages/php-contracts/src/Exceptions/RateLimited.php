<?php

namespace Sabo\Contracts\Exceptions;

use Sabo\Contracts\ErrorCode;
use Sabo\Contracts\PlatformException;

/** Too many attempts. */
final class RateLimited extends PlatformException
{
    public function __construct(string $message = 'יותר מדי ניסיונות')
    {
        parent::__construct(ErrorCode::RateLimited, $message);
    }
}
