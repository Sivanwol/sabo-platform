<?php

namespace App\Domain\Fulfillment;

/**
 * Stores file bytes through platform-api. Domain never holds bucket credentials.
 */
interface FileStorageGateway
{
    /**
     * Store one file in the private bucket and return its stored file id.
     */
    public function store(string $path, string $contents, string $originalName, string $mime): string;
}
