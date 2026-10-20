<?php

namespace Sabo\Contracts;

use RuntimeException;

/**
 * Shared exception. Carries an ErrorCode so both sides render the same envelope.
 */
class PlatformException extends RuntimeException
{
    public function __construct(
        public readonly ErrorCode $errorCode,
        string $message,
        public readonly bool $retryable = false,
        public readonly int $attemptsMade = 1,
    ) {
        parent::__construct($message);
    }
}
