<?php

namespace Sabo\Contracts\Exceptions;

use Sabo\Contracts\ErrorCode;
use Sabo\Contracts\PlatformException;

/** The record does not exist. */
final class NotFound extends PlatformException
{
    public function __construct(string $message = 'לא נמצא')
    {
        parent::__construct(ErrorCode::NotFound, $message);
    }
}
