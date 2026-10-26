<?php

namespace App\Grpc;

use App\Models\SeoPage;
use App\Support\CurrentStaffActor;
use App\Support\StaffAuthorizer;
use Illuminate\Support\Facades\DB;
use Sabo\Contracts\ContractValidator;
use Sabo\Contracts\Exceptions\ConflictStale;
use Sabo\Contracts\Exceptions\ValidationFailed;
use Sabo\Contracts\ProcessLog;
use Sabo\Contracts\SchemaRegistry;

/**
 * Reads and writes domain tables for gRPC. No mail or SMS.
 */
final class CatalogHandler
{
    public function __construct(
        private readonly ProcessLog $log = new ProcessLog,
        private readonly ContractValidator $validator = new ContractValidator,
        private readonly SchemaRegistry $schemas = new SchemaRegistry,
        private readonly StaffAuthorizer $staff = new StaffAuthorizer,
    ) {}

    /**
     * Load one SEO row.
     *
     * @return array<string, mixed>
     */
    public function seoGet(string $key): array
    {
        $this->log->begin('seo.get', ['key' => $key]);
        $row = SeoPage::query()->where('key', $key)->first();
        $this->log->end('seo.get', 'ok');

        return $row?->only(['key', 'title', 'description', 'version'])
            ?? ['key' => $key, 'title' => '', 'description' => '', 'version' => 1];
    }

    /**
     * Save SEO when the version matches.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function seoUpsert(array $payload): array
    {
        $actor = $this->staff->requireCanMutateAds(CurrentStaffActor::require());
        $errors = $this->validator->errors($payload, $this->schemas->get('seo-page'));
        if ($errors !== []) {
            throw new ValidationFailed(errors: $errors);
        }

        $this->log->begin('seo.upsert', ['key' => $payload['key']]);
        $current = SeoPage::query()->where('key', $payload['key'])->first();
        if ($current !== null && (int) ($payload['version'] ?? 0) !== (int) $current->version) {
            $this->log->mismatch('seo.upsert', 'version', ['key' => $payload['key']]);
            $this->log->end('seo.upsert', 'error');
            throw new ConflictStale;
        }

        $version = (int) ($current->version ?? 0) + 1;
        $saved = SeoPage::query()->updateOrCreate(
            ['key' => $payload['key']],
            ['title' => $payload['title'], 'description' => $payload['description'] ?? '', 'version' => $version],
        );
        $this->staff->log($actor, 'seo.page.upserted', $saved, ['key' => $saved->key]);
        $this->log->end('seo.upsert', 'ok');

        return $saved->only(['key', 'title', 'description', 'version']);
    }

    /**
     * @return array{items: list<array{id: string, name: string}>}
     */
    public function listTable(string $table, string $nameColumn): array
    {
        $this->log->begin('catalog.list', ['table' => $table]);
        $items = DB::table($table)
            ->orderBy('id')
            ->limit(50)
            ->get(['id', $nameColumn])
            ->map(fn ($row): array => ['id' => (string) $row->id, 'name' => (string) $row->{$nameColumn}])
            ->all();
        $this->log->end('catalog.list', 'ok', ['count' => count($items)]);

        return ['items' => array_values($items)];
    }
}
