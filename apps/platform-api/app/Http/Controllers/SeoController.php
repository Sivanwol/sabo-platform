<?php

namespace App\Http\Controllers;

use App\Domain\Seo\HeadPresenter;
use App\Support\RespondsWithEnvelope;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\Exceptions\ProviderFailed;
use Sabo\Contracts\ServiceCode;

/**
 * Guest SEO for marketing and static pages. Returns raw fields plus a resolved laravel/head array.
 */
class SeoController extends Controller
{
    public function __construct(
        private readonly DomainClient $domain,
        private readonly HeadPresenter $head,
    ) {}

    public function show(string $key): JsonResponse
    {
        try {
            $row = $this->domain->call('SeoService', 'GetPage', 'PLATFORM_API', ['key' => $key]);
        } catch (ProviderFailed $e) {
            // ponytail: missing seo_pages (or domain down) must not 503 marketing pages
            Log::warning('SEO page provider unavailable', ['key' => $key, 'message' => $e->getMessage()]);
            $row = ['key' => $key];
        }

        $fields = [
            'key' => $row['key'] ?? $key,
            'title' => $row['title'] ?? '',
            'description' => $row['description'] ?? '',
            'keywords' => $row['keywords'] ?? '',
            'canonical' => $row['canonical'] ?? '',
            'robots' => $row['robots'] ?? '',
            'og_title' => $row['og_title'] ?? '',
            'og_description' => $row['og_description'] ?? '',
            'og_image' => $row['og_image'] ?? '',
            'twitter_card' => $row['twitter_card'] ?? '',
            'og_type' => $row['og_type'] ?? '',
            'og_image_alt' => $row['og_image_alt'] ?? '',
            'schema_type' => $row['schema_type'] ?? (($key === 'home') ? 'none' : 'WebPage'),
            'faq' => is_array($row['faq'] ?? null) ? $row['faq'] : [],
        ];
        $settings = is_array($row['site'] ?? null) ? $row['site'] : [
            'site_name' => 'Sabo',
            'site_description' => '',
            'logo_file_id' => null,
            'default_og_image' => null,
            'twitter_handle' => null,
            'contact_email' => null,
            'contact_phone' => null,
        ];
        $path = $this->head->pathForKey($key);

        return RespondsWithEnvelope::json(ServiceCode::GuestSeoPageShow, [
            ...$fields,
            'head' => $this->head->present($fields, $settings, $path),
        ]);
    }
}
