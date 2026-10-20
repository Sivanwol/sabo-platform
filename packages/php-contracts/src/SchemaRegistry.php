<?php

namespace Sabo\Contracts;

/** Loads JSON Schemas shipped with the contracts package. */
final class SchemaRegistry
{
    /**
     * Load one schema by file name.
     */
    public function get(string $name): object
    {
        $path = dirname(__DIR__, 2).'/contracts/schemas/'.$name.'.schema.json';
        $decoded = json_decode((string) file_get_contents($path));
        if (! is_object($decoded)) {
            throw new \RuntimeException('Schema missing: '.$name);
        }

        return $decoded;
    }
}
