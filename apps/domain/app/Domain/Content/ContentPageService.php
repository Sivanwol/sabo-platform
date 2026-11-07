<?php

namespace App\Domain\Content;

use App\Enums\ContentPageRevisionKind;
use App\Enums\ContentPageStatus;
use App\Models\ContentPage;
use App\Models\ContentPageRevision;
use App\Models\User;
use App\Support\PlatformSettings;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Sabo\Contracts\Exceptions\ConflictStale;
use Sabo\Contracts\Exceptions\NotFound;
use Sabo\Contracts\Exceptions\PermissionDenied;
use Sabo\Contracts\Exceptions\ValidationFailed;
use Sabo\Contracts\Generated\ReservedSlugs;

/**
 * Draft, publish, restore and republish for staff content pages.
 */
class ContentPageService
{
    public const PREVIEW_TTL_MINUTES = 30;

    public const EDIT_TTL_MINUTES = 120;

    public function __construct(
        private readonly ContentBlockValidator $validator = new ContentBlockValidator,
    ) {}

    /**
     * @param  array{title: string, slug?: string|null}  $input
     */
    public function createDraft(array $input, ?User $actor = null): ContentPage
    {
        $title = trim((string) ($input['title'] ?? ''));
        if ($title === '') {
            $this->fail('title', 'title is required');
        }
        $slug = $this->normalizeSlug((string) ($input['slug'] ?? ''), $title);
        $this->assertSlugAvailable($slug);

        return ContentPage::query()->create([
            'title' => $title,
            'slug' => $slug,
            'status' => ContentPageStatus::Draft,
            'draft_content' => ContentPage::emptyPuckData(),
            'draft_seo' => ContentPage::emptySeo($title),
            'updated_by_user_id' => $actor?->id,
            'version' => 1,
        ]);
    }

    /**
     * @param  array{
     *     title?: string,
     *     slug?: string,
     *     content?: array<string, mixed>,
     *     seo?: array<string, mixed>,
     *     show_in_footer?: bool,
     *     footer_label?: string|null,
     *     footer_order?: int,
     *     version?: int,
     *     note?: string|null,
     *     revision_kind?: string|null
     * }  $input
     */
    public function saveDraft(ContentPage $page, array $input, ?User $actor = null, bool $writeRevision = true): ContentPage
    {
        return DB::transaction(function () use ($page, $input, $actor, $writeRevision): ContentPage {
            $page = ContentPage::query()->lockForUpdate()->findOrFail($page->id);
            $this->assertVersion($page, $input['version'] ?? null);

            $kind = filled($input['revision_kind'] ?? null)
                ? ContentPageRevisionKind::tryFrom((string) $input['revision_kind'])
                : ContentPageRevisionKind::Autosave;
            if (! in_array($kind, [ContentPageRevisionKind::Autosave, ContentPageRevisionKind::Manual], true)) {
                $this->fail('revision_kind', 'revision_kind must be manual or autosave');
            }

            $title = array_key_exists('title', $input) ? trim((string) $input['title']) : $page->title;
            $slug = array_key_exists('slug', $input)
                ? $this->normalizeSlug((string) $input['slug'], $title)
                : $page->slug;
            $this->assertSlugAvailable($slug, $page->id);

            $content = array_key_exists('content', $input)
                ? $this->validator->sanitizeContent(is_array($input['content']) ? $input['content'] : ContentPage::emptyPuckData())
                : ($page->draft_content ?? ContentPage::emptyPuckData());

            // Drafts may be incomplete; still reject unsafe types, size, H1 and unsafe URLs.
            $hardErrors = array_values(array_filter(
                $this->validator->errors($content),
                fn (string $error): bool => str_contains($error, 'unknown type')
                    || str_contains($error, 'Only one H1')
                    || str_contains($error, 'maximum allowed')
                    || str_contains($error, 'at most')
                    || str_contains($error, 'safe link')
                    || str_contains($error, 'safe https'),
            ));

            if ($hardErrors !== []) {
                $this->fail('content', $hardErrors);
            }

            $seo = array_key_exists('seo', $input)
                ? $this->normalizeSeo(is_array($input['seo']) ? $input['seo'] : [], $title)
                : ($page->draft_seo ?? ContentPage::emptySeo($title));

            $page->fill([
                'title' => $title,
                'slug' => $slug,
                'draft_content' => $content,
                'draft_seo' => $seo,
                'show_in_footer' => array_key_exists('show_in_footer', $input)
                    ? (bool) $input['show_in_footer']
                    : $page->show_in_footer,
                'footer_label' => array_key_exists('footer_label', $input)
                    ? (filled($input['footer_label'] ?? null) ? trim((string) $input['footer_label']) : null)
                    : $page->footer_label,
                'footer_order' => array_key_exists('footer_order', $input)
                    ? (int) $input['footer_order']
                    : $page->footer_order,
                'updated_by_user_id' => $actor?->id,
                'version' => ((int) $page->version) + 1,
            ]);
            $page->save();

            if ($writeRevision) {
                $this->writeRevision($page, $kind, $actor, isset($input['note']) ? (string) $input['note'] : null);
                if ($kind === ContentPageRevisionKind::Autosave) {
                    $this->pruneAutosaves($page);
                }
            }

            return $page->refresh();
        });
    }

    public function publish(ContentPage $page, ?User $actor = null, ?string $note = null): ContentPage
    {
        return DB::transaction(function () use ($page, $actor, $note): ContentPage {
            $page = ContentPage::query()->lockForUpdate()->findOrFail($page->id);
            $content = $this->validator->sanitizeContent($page->draft_content ?? ContentPage::emptyPuckData());
            $errors = $this->validator->errors($content);

            if ($errors !== []) {
                $this->fail('content', $errors);
            }

            $this->assertSlugAvailable($page->slug, $page->id);

            $page->draft_content = $content;
            $page->save();

            $revision = $this->writeRevision($page, ContentPageRevisionKind::Publish, $actor, $note);

            $page->fill([
                'status' => ContentPageStatus::Published,
                'published_revision_id' => $revision->id,
                'published_at' => now(),
                'updated_by_user_id' => $actor?->id,
                'version' => ((int) $page->version) + 1,
            ]);
            $page->save();

            return $page->refresh();
        });
    }

    public function unpublish(ContentPage $page, ?User $actor = null): ContentPage
    {
        $page->fill([
            'status' => ContentPageStatus::Unpublished,
            'updated_by_user_id' => $actor?->id,
            'version' => ((int) $page->version) + 1,
        ]);
        $page->save();

        return $page->refresh();
    }

    public function restoreRevision(ContentPage $page, ContentPageRevision $revision, ?User $actor = null): ContentPage
    {
        $this->assertOwns($page, $revision);

        return DB::transaction(function () use ($page, $revision, $actor): ContentPage {
            $restored = $this->saveDraft($page, [
                'title' => $revision->title,
                'slug' => $revision->slug,
                'content' => $revision->content,
                'seo' => $revision->seo,
                'version' => $page->version,
            ], $actor, writeRevision: false);
            $this->writeRevision($restored, ContentPageRevisionKind::Restore, $actor, null, $revision->number);

            return $restored;
        });
    }

    public function republishRevision(ContentPage $page, ContentPageRevision $revision, ?User $actor = null): ContentPage
    {
        $this->assertOwns($page, $revision);

        $this->restoreRevision($page, $revision, $actor);

        return $this->publish($page->fresh(), $actor);
    }

    public function delete(ContentPage $page): void
    {
        $page->delete();
    }

    public function findPublishedBySlug(string $slug): ?ContentPage
    {
        return ContentPage::query()
            ->published()
            ->where('slug', $slug)
            ->with('publishedRevision')
            ->first();
    }

    /**
     * @return list<array{label: string, href: string}>
     */
    public function footerLinks(): array
    {
        return ContentPage::query()
            ->inFooter()
            ->get()
            ->map(fn (ContentPage $page): array => [
                'label' => filled($page->footer_label) ? (string) $page->footer_label : $page->title,
                'href' => '/'.$page->slug,
            ])
            ->all();
    }

    /**
     * CMS footer links plus site contact from general settings.
     *
     * @return array{links: list<array{label: string, href: string}>, contact: array{email: string|null, phone: string|null, whatsapp: string|null}}
     */
    public function footerPayload(): array
    {
        return [
            'links' => $this->footerLinks(),
            'contact' => app(PlatformSettings::class)->contact(),
        ];
    }

    /**
     * Sanitized document for the public site. Never trust stored JSON at render time.
     *
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public function renderableContent(array $content): array
    {
        $sanitized = $this->validator->sanitizeContent($content);
        $sanitized['content'] = $this->secureBlocksForRender((array) ($sanitized['content'] ?? []));

        if (is_array($sanitized['zones'] ?? null)) {
            foreach ($sanitized['zones'] as $key => $blocks) {
                $sanitized['zones'][$key] = $this->secureBlocksForRender(is_array($blocks) ? $blocks : []);
            }
        }

        return $sanitized;
    }

    /**
     * @param  list<mixed>  $blocks
     * @return list<array<string, mixed>>
     */
    private function secureBlocksForRender(array $blocks): array
    {
        $out = [];

        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }

            $props = is_array($block['props'] ?? null) ? $block['props'] : [];

            if (($block['type'] ?? '') === 'Cta') {
                $props['href'] = ContentRichTextHtml::safeHref((string) ($props['href'] ?? '')) ?? '#';
            }

            if (($block['type'] ?? '') === 'Columns') {
                foreach (['left', 'center', 'right'] as $slot) {
                    $props[$slot] = $this->secureBlocksForRender(is_array($props[$slot] ?? null) ? $props[$slot] : []);
                }
            }

            $out[] = [
                'type' => (string) ($block['type'] ?? ''),
                'props' => $props,
            ];
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public function toMarkdown(string $title, array $content): string
    {
        $lines = ['# '.$title, ''];

        foreach ((array) ($content['content'] ?? []) as $block) {
            if (! is_array($block)) {
                continue;
            }

            $lines = [...$lines, ...$this->blockToMarkdownLines($block), ''];
        }

        return rtrim(implode("\n", $lines))."\n";
    }

    /**
     * @param  array<string, mixed>  $block
     * @return list<string>
     */
    private function blockToMarkdownLines(array $block): array
    {
        $type = (string) ($block['type'] ?? '');
        $props = is_array($block['props'] ?? null) ? $block['props'] : [];

        if ($type === 'Columns') {
            $lines = [];

            foreach (['left', 'center', 'right'] as $slot) {
                foreach (array_values(array_filter((array) ($props[$slot] ?? []), 'is_array')) as $nested) {
                    $lines = [...$lines, ...$this->blockToMarkdownLines($nested), ''];
                }
            }

            return $lines === [] ? [] : array_slice($lines, 0, -1);
        }

        return $this->blockToMarkdown($type, $props);
    }

    /**
     * Signed, expiring token for the platform to read (view) or live-edit (edit) one draft.
     * An edit token carries the staff user id so every save is re-authorized.
     *
     * @return array{token: string, expires_at: string}
     */
    public function mintPreviewToken(ContentPage $page, string $mode = 'view', ?User $actor = null): array
    {
        if (! in_array($mode, ['view', 'edit'], true)) {
            $this->fail('mode', 'mode must be view or edit');
        }
        if ($mode === 'edit' && $actor === null) {
            throw new PermissionDenied;
        }

        $expires = now()->addMinutes($mode === 'edit' ? self::EDIT_TTL_MINUTES : self::PREVIEW_TTL_MINUTES);
        $payload = json_encode([
            'page' => $page->id,
            'exp' => $expires->getTimestamp(),
            'mode' => $mode,
            'actor' => $mode === 'edit' ? (string) $actor?->id : null,
        ]);

        return [
            'token' => rtrim(strtr(base64_encode(Crypt::encryptString((string) $payload)), '+/', '-_'), '='),
            'expires_at' => $expires->toAtomString(),
        ];
    }

    /**
     * The draft behind a preview token, or null when the token is bad, expired or the page is gone.
     */
    public function pageForPreviewToken(string $token): ?ContentPage
    {
        return $this->decodePreviewToken($token)['page'] ?? null;
    }

    /**
     * Token contents, or null when it is bad, expired or the page is gone. editable only says the
     * token is an edit token; the caller still re-checks the staff user.
     *
     * @return array{page: ContentPage, mode: string, actor_id: string|null, editable: bool}|null
     */
    public function decodePreviewToken(string $token): ?array
    {
        try {
            $payload = json_decode(Crypt::decryptString((string) base64_decode(strtr($token, '-_', '+/'), true)), true);
        } catch (DecryptException) {
            return null;
        }

        if (! is_array($payload) || (int) ($payload['exp'] ?? 0) < now()->getTimestamp()) {
            return null;
        }

        $page = ContentPage::query()->find((int) ($payload['page'] ?? 0));
        if ($page === null) {
            return null;
        }

        $actorId = filled($payload['actor'] ?? null) ? (string) $payload['actor'] : null;
        $editable = ($payload['mode'] ?? 'view') === 'edit' && $actorId !== null;

        return ['page' => $page, 'mode' => $editable ? 'edit' : 'view', 'actor_id' => $actorId, 'editable' => $editable];
    }

    /**
     * @param  array<string, mixed>  $props
     * @return list<string>
     */
    private function blockToMarkdown(string $type, array $props): array
    {
        return match ($type) {
            'Title' => [str_repeat('#', match ((string) ($props['level'] ?? 'h2')) {
                'h1' => 1,
                'h3' => 3,
                default => 2,
            }).' '.trim((string) ($props['text'] ?? ''))],
            'RichText' => [trim(html_entity_decode(strip_tags(ContentRichTextHtml::sanitize((string) ($props['html'] ?? '')))))],
            'Image' => ['!['.trim((string) ($props['alt'] ?? '')).']('.trim((string) (ContentRichTextHtml::safeImageSrc((string) ($props['src'] ?? '')) ?? '')).')'],
            'YouTube' => ['[YouTube video](https://www.youtube.com/watch?v='.trim((string) ($props['video_id'] ?? '')).')'],
            'Bullets' => array_map(
                fn (array $item): string => '- '.trim((string) ($item['text'] ?? '')),
                array_values(array_filter((array) ($props['items'] ?? []), 'is_array')),
            ),
            'Carousel' => array_map(
                fn (array $slide): string => '!['.trim((string) ($slide['alt'] ?? '')).']('.trim((string) (ContentRichTextHtml::safeImageSrc((string) ($slide['src'] ?? '')) ?? '')).')',
                array_values(array_filter((array) ($props['slides'] ?? []), 'is_array')),
            ),
            'QA' => (static function (array $items): array {
                $lines = [];
                foreach ($items as $item) {
                    $lines[] = '### '.trim((string) ($item['question'] ?? ''));
                    $lines[] = trim((string) ($item['answer'] ?? ''));
                }

                return $lines;
            })(array_values(array_filter((array) ($props['items'] ?? []), 'is_array'))),
            'Cta' => ['['.trim((string) ($props['label'] ?? '')).']('.trim((string) (ContentRichTextHtml::safeHref((string) ($props['href'] ?? '')) ?? '')).')'],
            'Table' => $this->tableToMarkdown($props),
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $props
     * @return list<string>
     */
    private function tableToMarkdown(array $props): array
    {
        $headers = array_values(array_filter((array) ($props['headers'] ?? []), 'is_array'));
        $rows = array_values(array_filter((array) ($props['rows'] ?? []), 'is_array'));

        if ($headers === []) {
            return [];
        }

        $head = array_map(fn (array $cell): string => trim((string) ($cell['text'] ?? '')), $headers);
        $width = count($head);
        $lines = [
            '| '.implode(' | ', $head).' |',
            '| '.implode(' | ', array_fill(0, $width, '---')).' |',
        ];

        foreach ($rows as $row) {
            $cells = is_array($row['cells'] ?? null) ? $row['cells'] : [];
            $texts = [];

            for ($i = 0; $i < $width; $i++) {
                $cell = $cells[$i] ?? null;
                $texts[] = is_array($cell) ? trim((string) ($cell['text'] ?? '')) : '';
            }

            $lines[] = '| '.implode(' | ', $texts).' |';
        }

        return $lines;
    }

    private function writeRevision(
        ContentPage $page,
        ContentPageRevisionKind $kind,
        ?User $actor,
        ?string $note,
        ?int $restoredFromNumber = null,
    ): ContentPageRevision {
        $number = ((int) $page->revisions()->max('number')) + 1;

        return ContentPageRevision::query()->create([
            'content_page_id' => $page->id,
            'number' => $number,
            'kind' => $kind,
            'title' => $page->title,
            'slug' => $page->slug,
            'content' => $page->draft_content ?? ContentPage::emptyPuckData(),
            'seo' => $page->draft_seo ?? ContentPage::emptySeo($page->title),
            'note' => $note,
            'restored_from_number' => $restoredFromNumber,
            'created_by_user_id' => $actor?->id,
        ]);
    }

    private function pruneAutosaves(ContentPage $page): void
    {
        $keepIds = $page->revisions()
            ->where('kind', ContentPageRevisionKind::Autosave)
            ->orderByDesc('number')
            ->limit(ContentPage::AUTOSAVE_KEEP)
            ->pluck('id');

        $page->revisions()
            ->where('kind', ContentPageRevisionKind::Autosave)
            ->whereNotIn('id', $keepIds)
            ->delete();
    }

    private function normalizeSlug(string $slug, string $title): string
    {
        $base = $slug !== '' ? $slug : $title;
        $normalized = Str::slug($base, '-', 'he');

        if ($normalized === '') {
            $normalized = Str::slug($base) ?: 'page';
        }

        return $normalized;
    }

    private function assertSlugAvailable(string $slug, ?int $exceptId = null): void
    {
        if (in_array($slug, ReservedSlugs::all(), true)) {
            $this->fail('slug', 'This slug is reserved by the platform.');
        }

        $exists = ContentPage::query()
            ->where('slug', $slug)
            ->when($exceptId !== null, fn ($query) => $query->whereKeyNot($exceptId))
            ->exists();

        if ($exists) {
            $this->fail('slug', 'This slug is already in use.');
        }
    }

    private function assertVersion(ContentPage $page, mixed $version): void
    {
        if ($version !== null && (int) $version !== (int) $page->version) {
            throw new ConflictStale;
        }
    }

    private function assertOwns(ContentPage $page, ContentPageRevision $revision): void
    {
        if ($revision->content_page_id !== $page->id) {
            throw new NotFound;
        }
    }

    /**
     * @param  string|list<string>  $messages
     */
    private function fail(string $field, string|array $messages): never
    {
        throw new ValidationFailed(errors: array_map(
            fn (string $message): array => ['code' => 'invalid', 'message' => $message, 'field' => $field],
            (array) $messages,
        ));
    }

    /**
     * @param  array<string, mixed>  $seo
     * @return array{
     *     title: string,
     *     description: string,
     *     keywords: string,
     *     og_title: string,
     *     og_description: string,
     *     og_image: string|null,
     *     og_image_path: string|null,
     *     canonical: string,
     *     canonical_url: string,
     *     robots: string,
     *     noindex: bool,
     *     twitter_card: string,
     *     og_type: string,
     *     og_image_alt: string,
     *     schema_type: string,
     *     faq: list<array{question: string, answer: string}>
     * }
     */
    private function normalizeSeo(array $seo, string $fallbackTitle): array
    {
        $canonical = trim((string) ($seo['canonical'] ?? $seo['canonical_url'] ?? ''));
        if ($canonical !== '' && ContentRichTextHtml::safeHref($canonical) === null) {
            $canonical = '';
        }

        $ogImage = filled($seo['og_image'] ?? null)
            ? (string) $seo['og_image']
            : (filled($seo['og_image_path'] ?? null) ? (string) $seo['og_image_path'] : null);
        if ($ogImage !== null && ! str_starts_with($ogImage, 'https://') && preg_match('#^seo/[A-Za-z0-9._/-]+$#', $ogImage) !== 1) {
            $ogImage = null;
        }

        $robots = trim((string) ($seo['robots'] ?? ''));
        if ($robots === '' && (bool) ($seo['noindex'] ?? false)) {
            $robots = 'noindex,nofollow';
        }

        return [
            'title' => trim((string) ($seo['title'] ?? $fallbackTitle)),
            'description' => trim((string) ($seo['description'] ?? '')),
            'keywords' => trim((string) ($seo['keywords'] ?? '')),
            'og_title' => trim((string) ($seo['og_title'] ?? '')),
            'og_description' => trim((string) ($seo['og_description'] ?? '')),
            'og_image' => $ogImage,
            'og_image_path' => $ogImage,
            'canonical' => $canonical,
            'canonical_url' => $canonical,
            'robots' => $robots,
            'noindex' => str_contains(strtolower($robots), 'noindex'),
            'twitter_card' => in_array($seo['twitter_card'] ?? null, ['summary', 'summary_large_image'], true)
                ? (string) $seo['twitter_card']
                : 'summary_large_image',
            'og_type' => in_array($seo['og_type'] ?? null, ['website', 'article'], true)
                ? (string) $seo['og_type']
                : 'website',
            'og_image_alt' => trim((string) ($seo['og_image_alt'] ?? '')),
            'schema_type' => in_array($seo['schema_type'] ?? null, ['none', 'WebPage', 'AboutPage', 'ContactPage', 'FAQPage'], true)
                ? (string) $seo['schema_type']
                : 'WebPage',
            'faq' => ContentPage::normalizeFaq($seo['faq'] ?? []),
        ];
    }
}
