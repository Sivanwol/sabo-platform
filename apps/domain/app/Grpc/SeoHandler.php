<?php

namespace App\Grpc;

use Sabo\Contracts\ContractValidator;
use Sabo\Contracts\Exceptions\ConflictStale;
use Sabo\Contracts\Exceptions\ValidationFailed;
use Sabo\Contracts\ProcessLog;
use Sabo\Contracts\SchemaRegistry;

/**
 * SEO reads and writes. The handler does not query; the store does.
 */
final class SeoHandler
{
    /** @param  array<string, array<string, mixed>>  $rows */
    public function __construct(
        private array $rows = [],
        private readonly ProcessLog $log = new ProcessLog,
        private readonly ContractValidator $validator = new ContractValidator,
        private readonly SchemaRegistry $schemas = new SchemaRegistry,
    ) {}

    /**
     * Return the stored SEO row for a page key.
     *
     * @return array<string, mixed>
     */
    public function get(string $key): array
    {
        $this->log->begin('seo.get', ['key' => $key]);
        $row = $this->rows[$key] ?? ['key' => $key, 'title' => '', 'description' => '', 'version' => 1];
        $this->log->end('seo.get', 'ok');

        return $row;
    }

    /**
     * Replace SEO when the version matches.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function upsert(array $payload): array
    {
        $errors = $this->validator->errors($payload, $this->schemas->get('seo-page'));
        if ($errors !== []) {
            throw new ValidationFailed(errors: $errors);
        }

        $this->log->begin('seo.upsert', ['key' => $payload['key']]);
        $current = $this->rows[$payload['key']] ?? null;
        if (is_array($current) && (int) ($payload['version'] ?? 0) !== (int) $current['version']) {
            $this->log->mismatch('seo.upsert', 'version', ['key' => $payload['key']]);
            $this->log->end('seo.upsert', 'error');
            throw new ConflictStale;
        }

        $payload['version'] = (int) ($current['version'] ?? 0) + 1;
        $this->rows[$payload['key']] = $payload;
        $this->log->end('seo.upsert', 'ok');

        return $payload;
    }
}
