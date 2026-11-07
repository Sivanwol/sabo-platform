<?php

namespace App\Grpc;

use App\Models\SeoPage;
use App\Support\CurrentStaffActor;
use App\Support\PlatformSettings;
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

        return $row !== null
            ? $this->presentSeo($row)
            : $this->emptySeo($key);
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
            [
                'title' => $payload['title'],
                'description' => (string) ($payload['description'] ?? ''),
                'keywords' => (string) ($payload['keywords'] ?? ''),
                'canonical' => (string) ($payload['canonical'] ?? ''),
                'robots' => (string) ($payload['robots'] ?? ''),
                'og_title' => (string) ($payload['og_title'] ?? ''),
                'og_description' => (string) ($payload['og_description'] ?? ''),
                'og_image' => (string) ($payload['og_image'] ?? ''),
                'twitter_card' => (string) ($payload['twitter_card'] ?? ''),
                'og_type' => (string) ($payload['og_type'] ?? ''),
                'og_image_alt' => (string) ($payload['og_image_alt'] ?? ''),
                'schema_type' => (string) ($payload['schema_type'] ?? ''),
                'faq' => $this->faqList($payload['faq'] ?? null),
                'version' => $version,
            ],
        );
        $this->staff->log($actor, 'seo.page.upserted', $saved, ['key' => $saved->key]);
        $this->log->end('seo.upsert', 'ok');

        return $this->presentSeo($saved);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentSeo(SeoPage $row): array
    {
        return [
            'key' => (string) $row->key,
            'title' => (string) $row->title,
            'description' => (string) ($row->description ?? ''),
            'keywords' => (string) ($row->keywords ?? ''),
            'canonical' => (string) ($row->canonical ?? ''),
            'robots' => (string) ($row->robots ?? ''),
            'og_title' => (string) ($row->og_title ?? ''),
            'og_description' => (string) ($row->og_description ?? ''),
            'og_image' => (string) ($row->og_image ?? ''),
            'twitter_card' => (string) ($row->twitter_card ?? ''),
            'og_type' => (string) ($row->og_type ?? ''),
            'og_image_alt' => (string) ($row->og_image_alt ?? ''),
            'schema_type' => (string) ($row->schema_type ?? ''),
            'faq' => $this->faqList($row->faq),
            'version' => (int) $row->version,
            'site' => app(PlatformSettings::class)->headValues(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptySeo(string $key): array
    {
        return [
            'key' => $key,
            'title' => '',
            'description' => '',
            'keywords' => '',
            'canonical' => '',
            'robots' => '',
            'og_title' => '',
            'og_description' => '',
            'og_image' => '',
            'twitter_card' => '',
            'og_type' => '',
            'og_image_alt' => '',
            'schema_type' => '',
            'faq' => [],
            'version' => 1,
            'site' => app(PlatformSettings::class)->headValues(),
        ];
    }

    /**
     * @return list<array{question: string, answer: string}>
     */
    private function faqList(mixed $faq): array
    {
        if (! is_array($faq)) {
            return [];
        }

        $rows = [];
        foreach ($faq as $item) {
            if (! is_array($item)) {
                continue;
            }
            $question = trim((string) ($item['question'] ?? ''));
            $answer = trim((string) ($item['answer'] ?? ''));
            if ($question === '' || $answer === '') {
                continue;
            }
            $rows[] = ['question' => $question, 'answer' => $answer];
        }

        return $rows;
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
