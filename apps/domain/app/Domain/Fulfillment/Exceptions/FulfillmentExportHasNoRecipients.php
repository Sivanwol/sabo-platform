<?php

namespace App\Domain\Fulfillment\Exceptions;

use RuntimeException;

class FulfillmentExportHasNoRecipients extends RuntimeException
{
    public static function forExport(int|string $exportId): self
    {
        return new self("Fulfillment export [{$exportId}] has no recipients.");
    }
}
