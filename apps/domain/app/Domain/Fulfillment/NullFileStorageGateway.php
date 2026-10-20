<?php

namespace App\Domain\Fulfillment;

use Sabo\Contracts\Exceptions\ProviderFailed;

/**
 * Placeholder bound in domain. The platform-api worker binds the real one.
 */
final class NullFileStorageGateway implements FileStorageGateway
{
    public function store(string $path, string $contents, string $originalName, string $mime): string
    {
        throw new ProviderFailed('file storage runs in platform-api, not in domain');
    }
}
