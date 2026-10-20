<?php

namespace App\Domain\Mail\Exceptions;

use RuntimeException;

class MailTemplateNotFoundException extends RuntimeException
{
    public static function forKey(string $templateKey): self
    {
        return new self("Mail template [{$templateKey}] is not registered.");
    }
}
