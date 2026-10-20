<?php

namespace Sabo\Contracts\Exceptions;

use Sabo\Contracts\ErrorCode;
use Sabo\Contracts\PlatformException;

/** The caller is not in the RPC access list. */
final class PermissionDenied extends PlatformException
{
    public function __construct(string $message = 'השירות אינו מורשה')
    {
        parent::__construct(ErrorCode::PermissionDenied, $message);
    }
}
