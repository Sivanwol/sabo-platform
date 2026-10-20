<?php

namespace Sabo\Contracts\Exceptions;

use Sabo\Contracts\ErrorCode;
use Sabo\Contracts\PlatformException;

/** Input failed schema or field rules. */
final class ValidationFailed extends PlatformException
{
    /** @param  list<array{code: string, message: string, field?: string}>  $errors */
    public function __construct(string $message = 'הנתונים אינם תקינים', public readonly array $errors = [])
    {
        parent::__construct(ErrorCode::ValidationFailed, $message);
    }
}
