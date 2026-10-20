<?php

namespace Sabo\Contracts\Exceptions;

use Sabo\Contracts\ErrorCode;
use Sabo\Contracts\PlatformException;

/** A lock was not acquired in time. */
final class ResourceBusy extends PlatformException
{
    public function __construct(string $message = 'המערכת עמוסה. נסו שוב', int $attemptsMade = 1)
    {
        parent::__construct(ErrorCode::ResourceBusy, $message, true, $attemptsMade);
    }
}
