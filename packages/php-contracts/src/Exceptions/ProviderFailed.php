<?php

namespace Sabo\Contracts\Exceptions;

use Sabo\Contracts\ErrorCode;
use Sabo\Contracts\PlatformException;

/** An external provider failed. */
final class ProviderFailed extends PlatformException
{
    public function __construct(string $message = 'הספק החיצוני נכשל')
    {
        parent::__construct(ErrorCode::ProviderFailed, $message, true);
    }
}
