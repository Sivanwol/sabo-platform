<?php

namespace Sabo\Contracts\Exceptions;

use Sabo\Contracts\ErrorCode;
use Sabo\Contracts\PlatformException;

/** The actor may not do this. */
final class Forbidden extends PlatformException
{
    public function __construct(string $message = 'אין הרשאה')
    {
        parent::__construct(ErrorCode::Forbidden, $message);
    }
}
