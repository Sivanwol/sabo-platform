<?php

namespace App\Http\Controllers;

use App\Domain\Seo\HeadPresenter;
use App\Support\RespondsWithEnvelope;
use BadMethodCallException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\Envelope;
use Sabo\Contracts\ErrorCode;
use Sabo\Contracts\Exceptions\NotFound;
use Sabo\Contracts\ServiceCode;
use Throwable;

/**
 * Published CMS pages for the Next.js site. Drafts only behind a preview token.
 */
class ContentController extends Controller
{
    /** Next.js Cache Components dummy slug — never a real published page. */
    private const STATIC_PLACEHOLDER_SLUG = '__placeholder__';

    public function __construct(
        private readonly DomainClient $domain,
        private readonly HeadPresenter $head,
    ) {}

    public function show(string $slug): JsonResponse
    {
        if ($slug === self::STATIC_PLACEHOLDER_SLUG) {
            // Quiet 404: do not throw (Nightwatch would report NotFound as an error).
            return response()->json(Envelope::make(ServiceCode::GuestContentPageShow, null, [[
                'code' => ErrorCode::NotFound->value,
                'message' => 'לא נמצא',
            ]]), 404);
        }

        $data = $this->remember('content:page:'.$slug, 300, function () use ($slug): array {
            return $this->withHead(
                $this->found($this->domain->call('GuestContentService', 'GetPublishedBySlug', 'PLATFORM_API', ['slug' => $slug])),
                preview: false,
            );
        });

        return RespondsWithEnvelope::json(ServiceCode::GuestContentPageShow, $data);
    }

    public function footer(): JsonResponse
    {
        $data = $this->remember('content:footer', 300, function (): array {
            $rows = $this->domain->call('GuestContentService', 'ListFooterLinks', 'PLATFORM_API', []);
            $contact = is_array($rows['contact'] ?? null) ? $rows['contact'] : [];

            return [
                'links' => array_values((array) ($rows['links'] ?? [])),
                'contact' => [
                    'email' => filled($contact['email'] ?? null) ? (string) $contact['email'] : null,
                    'phone' => filled($contact['phone'] ?? null) ? (string) $contact['phone'] : null,
                    'whatsapp' => filled($contact['whatsapp'] ?? null) ? (string) $contact['whatsapp'] : null,
                ],
            ];
        });

        return RespondsWithEnvelope::json(ServiceCode::GuestFooter, $data);
    }

    public function preview(string $token): JsonResponse
    {
        // Drafts are never cached.
        $data = $this->withHead(
            $this->found($this->domain->call('GuestContentService', 'GetPreview', 'PLATFORM_API', ['token' => $token])),
            preview: true,
        );

        return RespondsWithEnvelope::json(ServiceCode::GuestContentPagePreview, $data)
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Live editor save. The domain checks the edit token, the staff role and the version.
     */
    public function savePreviewDraft(Request $request, string $token): JsonResponse
    {
        $input = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'content' => ['present', 'array'],
            'revision_kind' => ['sometimes', 'nullable', 'in:manual,autosave'],
        ]);

        $data = $this->domain->call('GuestContentService', 'SaveDraftFromPreview', 'PLATFORM_API', [
            'token' => $token,
            'version' => (int) $input['version'],
            'content' => $input['content'],
            'revision_kind' => $input['revision_kind'] ?? 'autosave',
        ]);

        return RespondsWithEnvelope::json(ServiceCode::GuestContentPagePreviewSave, $data)
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /** Revision history for the live editor / preview. Never cached. */
    public function previewRevisions(string $token): JsonResponse
    {
        $data = $this->found($this->domain->call('GuestContentService', 'ListRevisionsFromPreview', 'PLATFORM_API', [
            'token' => $token,
        ]));

        return RespondsWithEnvelope::json(ServiceCode::GuestContentPagePreviewRevisions, $data)
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Restore a revision through an edit token. Creates a new draft version from that point.
     */
    public function restorePreviewRevision(string $token, string $revisionId): JsonResponse
    {
        $data = $this->domain->call('GuestContentService', 'RestoreRevisionFromPreview', 'PLATFORM_API', [
            'token' => $token,
            'revision_id' => $revisionId,
        ]);

        return RespondsWithEnvelope::json(ServiceCode::GuestContentPagePreviewRestore, $data)
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function markdown(string $slug): JsonResponse
    {
        $data = $this->remember('content:markdown:'.$slug, 300, function () use ($slug): array {
            return $this->found($this->domain->call('GuestContentService', 'GetMarkdown', 'PLATFORM_API', ['slug' => $slug]));
        });

        return RespondsWithEnvelope::json(ServiceCode::GuestContentPageMarkdown, $data);
    }

    /**
     * The domain answers found=false for a miss. Throwing here keeps misses out of the cache.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function found(array $row): array
    {
        if (($row['found'] ?? false) !== true) {
            throw new NotFound;
        }
        unset($row['found']);

        return $row;
    }

    /**
     * Attach a resolved laravel/head document. Site defaults come from SeoService when available;
     * content pages fall back to Sabo branding only.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withHead(array $data, bool $preview): array
    {
        $seo = is_array($data['seo'] ?? null) ? $data['seo'] : [];
        $slug = (string) ($data['slug'] ?? '');
        $title = (string) ($seo['title'] ?? $data['title'] ?? '');
        $publicOrigin = rtrim((string) config('services.platform.url', 'http://localhost:3000'), '/');
        $path = '/'.ltrim($slug, '/');
        $settings = $this->siteSettings();
        $breadcrumbs = [
            ['name' => (string) ($settings['site_name'] ?? 'Sabo'), 'url' => $publicOrigin.'/'],
            ['name' => $title !== '' ? $title : $slug, 'url' => $publicOrigin.$path],
        ];

        $data['head'] = $this->head->present(
            [
                ...$seo,
                'key' => 'content.'.$slug,
                'schema_type' => (string) ($seo['schema_type'] ?? 'WebPage'),
            ],
            $settings,
            $path,
            $breadcrumbs,
            $preview,
        );

        return $data;
    }

    /**
     * Site-wide head defaults. Cached separately from the page so a content hit does not
     * re-fetch home SEO, and the seo cache tag clears both.
     *
     * @return array<string, mixed>
     */
    private function siteSettings(): array
    {
        $load = function (): array {
            try {
                $row = $this->domain->call('SeoService', 'GetPage', 'PLATFORM_API', ['key' => 'home']);
                if (is_array($row['site'] ?? null)) {
                    return $row['site'];
                }
            } catch (Throwable) {
                // fall through
            }

            return [
                'site_name' => 'Sabo',
                'site_description' => '',
                'logo_file_id' => null,
                'default_og_image' => null,
                'twitter_handle' => null,
                'contact_email' => null,
                'contact_phone' => null,
            ];
        };

        try {
            return Cache::tags(['seo'])->remember('seo:site-head', 600, $load);
        } catch (BadMethodCallException) {
            return Cache::remember('seo:site-head', 600, $load);
        }
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function remember(string $key, int $ttl, callable $callback): mixed
    {
        try {
            return Cache::tags(['content'])->remember($key, $ttl, $callback);
        } catch (BadMethodCallException) {
            return Cache::remember($key, $ttl, $callback);
        }
    }
}
