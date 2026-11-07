<?php

namespace App\Domain\Seo;

use App\Domain\Files\FileStorage;
use Laravel\Head\Enums\OgType;
use Laravel\Head\Enums\TwitterCard;
use Laravel\Head\Facades\Head;
use Laravel\Head\Facades\Schema;
use Throwable;

/**
 * Builds a laravel/head document for one public page and returns Head::toArray()
 * for the Next.js Metadata adapter. Never renders HTML — Next owns <head>.
 */
final class HeadPresenter
{
    /** @var array<string, string> */
    private const KEY_PATHS = [
        'home' => '/',
        'landing.esek' => '/esek',
        'landing.shaliach' => '/shaliach',
        'register.esek' => '/register/esek',
        'register.shaliach' => '/register/shaliach',
        'login' => '/login',
        'terms' => '/terms',
        'privacy' => '/privacy',
        'cookies' => '/cookies',
        'accessibility' => '/accessibility',
    ];

    public function __construct(private readonly FileStorage $files) {}

    /**
     * @param  array<string, mixed>  $fields  Page SEO row (title, description, …)
     * @param  array<string, mixed>  $settings  Site head defaults from PlatformSettings::headValues()
     * @param  list<array{name: string, url: string}>  $breadcrumbs
     * @return array<string, mixed>
     */
    public function present(
        array $fields,
        array $settings,
        string $path,
        array $breadcrumbs = [],
        bool $preview = false,
    ): array {
        Head::flush();

        $siteName = filled($settings['site_name'] ?? null) ? (string) $settings['site_name'] : 'Sabo';
        $publicOrigin = rtrim((string) config('services.platform.url', 'http://localhost:3000'), '/');
        $canonicalPath = str_starts_with($path, '/') ? $path : '/'.$path;
        $canonical = filled($fields['canonical'] ?? $fields['canonical_url'] ?? null)
            ? (string) ($fields['canonical'] ?? $fields['canonical_url'])
            : $publicOrigin.($canonicalPath === '/' ? '/' : $canonicalPath);

        $title = filled($fields['title'] ?? null) ? (string) $fields['title'] : $siteName;
        $description = (string) ($fields['description'] ?? $settings['site_description'] ?? '');
        $ogTitle = filled($fields['og_title'] ?? null) ? (string) $fields['og_title'] : $title;
        $ogDescription = filled($fields['og_description'] ?? null) ? (string) $fields['og_description'] : $description;
        $ogType = ($fields['og_type'] ?? '') === 'article' ? OgType::Article : OgType::Website;
        $image = $this->absoluteImage(
            (string) ($fields['og_image'] ?? $fields['og_image_path'] ?? ''),
        ) ?? $this->absoluteImage((string) ($settings['default_og_image'] ?? ''));
        $imageAlt = filled($fields['og_image_alt'] ?? null) ? (string) $fields['og_image_alt'] : $ogTitle;
        $twitterCard = ($fields['twitter_card'] ?? '') === 'summary'
            ? TwitterCard::Summary
            : TwitterCard::SummaryWithLargeImage;
        $twitterSite = filled($settings['twitter_handle'] ?? null) ? (string) $settings['twitter_handle'] : null;
        $robots = (string) ($fields['robots'] ?? '');
        $schemaType = (string) ($fields['schema_type'] ?? '');
        $faq = is_array($fields['faq'] ?? null) ? $fields['faq'] : [];

        Head::defaults(function ($head) use ($siteName): void {
            $head
                ->title($siteName, suffix: ' | '.$siteName)
                ->og(siteName: $siteName, type: OgType::Website, locale: 'he_IL')
                ->twitter(card: TwitterCard::SummaryWithLargeImage)
                ->searchableByRobots();
        });

        Head::title($title)
            ->description($description)
            ->canonical($canonical)
            ->og(type: $ogType, title: $ogTitle, description: $ogDescription, url: $canonical)
            ->twitter(card: $twitterCard, title: $ogTitle, description: $ogDescription, site: $twitterSite);

        if (filled($fields['keywords'] ?? null)) {
            Head::meta('keywords', (string) $fields['keywords']);
        }

        if ($image !== null) {
            Head::ogImage($image, alt: $imageAlt)
                ->twitterImage($image, alt: $imageAlt);
        }

        if ($preview || str_contains(strtolower($robots), 'noindex')) {
            Head::hiddenFromRobots();
        } elseif ($robots !== '') {
            Head::robots($robots);
        }

        $this->applySchemas(
            $fields,
            $settings,
            $publicOrigin,
            $canonical,
            $title,
            $description,
            $schemaType,
            $faq,
            $breadcrumbs,
            $path,
        );

        $head = Head::toArray();
        Head::flush();

        return $head;
    }

    /**
     * Public path for a marketing SEO key.
     */
    public function pathForKey(string $key): string
    {
        return self::KEY_PATHS[$key] ?? '/';
    }

    /**
     * @param  array<string, mixed>  $fields
     * @param  array<string, mixed>  $settings
     * @param  list<array{question?: string, answer?: string}>  $faq
     * @param  list<array{name: string, url: string}>  $breadcrumbs
     */
    private function applySchemas(
        array $fields,
        array $settings,
        string $publicOrigin,
        string $canonical,
        string $title,
        string $description,
        string $schemaType,
        array $faq,
        array $breadcrumbs,
        string $path,
    ): void {
        $isHome = $path === '/' || ($fields['key'] ?? '') === 'home';

        if ($isHome) {
            $org = Schema::organization()
                ->name((string) ($settings['site_name'] ?? 'Sabo'))
                ->url($publicOrigin);
            if (filled($settings['contact_email'] ?? null)) {
                $org->email((string) $settings['contact_email']);
            }
            if (filled($settings['contact_phone'] ?? null)) {
                $org->telephone((string) $settings['contact_phone']);
            }
            $logo = $this->logoUrl($settings['logo_file_id'] ?? null);
            if ($logo !== null) {
                $org->logo($logo);
            }
            Head::schema($org);
            Head::schema(Schema::webSite()->name((string) ($settings['site_name'] ?? 'Sabo'))->url($publicOrigin));
        }

        if ($schemaType === 'FAQPage' && $faq !== []) {
            $questions = [];
            foreach ($faq as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $q = trim((string) ($item['question'] ?? ''));
                $a = trim((string) ($item['answer'] ?? ''));
                if ($q !== '' && $a !== '') {
                    $questions[$q] = $a;
                }
            }
            if ($questions !== []) {
                Head::schema(Schema::faq()->questions($questions));
            }
        } elseif (in_array($schemaType, ['WebPage', 'AboutPage', 'ContactPage'], true) && ! $isHome && $title !== '') {
            $page = match ($schemaType) {
                'AboutPage' => Schema::aboutPage(),
                'ContactPage' => Schema::contactPage(),
                default => Schema::webPage(),
            };
            $page->name($title)->url($canonical);
            if ($description !== '') {
                $page->description($description);
            }
            Head::schema($page);
        }

        if ($breadcrumbs !== []) {
            $items = [];
            foreach ($breadcrumbs as $crumb) {
                $items[(string) $crumb['name']] = (string) $crumb['url'];
            }
            Head::schema(Schema::breadcrumbs()->items($items));
        }
    }

    private function absoluteImage(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (str_starts_with($value, 'https://')) {
            return $value;
        }

        try {
            $url = $this->files->disk()->url(ltrim($value, '/'));
        } catch (Throwable) {
            return null;
        }

        return str_starts_with($url, 'http://') || str_starts_with($url, 'https://') ? $url : null;
    }

    private function logoUrl(mixed $fileId): ?string
    {
        if (! filled($fileId)) {
            return null;
        }

        try {
            $url = $this->files->url((string) $fileId);
        } catch (Throwable) {
            return null;
        }

        return str_starts_with($url, 'http') ? $url : null;
    }
}
