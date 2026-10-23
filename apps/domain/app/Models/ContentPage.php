<?php

namespace App\Models;

use App\Enums\ContentPageStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContentPage extends Model
{
    public const AUTOSAVE_KEEP = 50;

    public const Q_AND_A_MAX = 10;

    protected $guarded = [];

    protected $attributes = [
        'status' => 'draft',
        'show_in_footer' => false,
        'footer_order' => 0,
        'version' => 1,
    ];

    protected function casts(): array
    {
        return [
            'status' => ContentPageStatus::class,
            'draft_content' => 'array',
            'draft_seo' => 'array',
            'published_at' => 'datetime',
            'show_in_footer' => 'boolean',
            'footer_order' => 'integer',
            'version' => 'integer',
        ];
    }

    /**
     * @return HasMany<ContentPageRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(ContentPageRevision::class)->orderByDesc('number');
    }

    /**
     * @return BelongsTo<ContentPageRevision, $this>
     */
    public function publishedRevision(): BelongsTo
    {
        return $this->belongsTo(ContentPageRevision::class, 'published_revision_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }

    /**
     * @param  Builder<ContentPage>  $query
     * @return Builder<ContentPage>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', ContentPageStatus::Published)
            ->whereNotNull('published_revision_id');
    }

    /**
     * @param  Builder<ContentPage>  $query
     * @return Builder<ContentPage>
     */
    public function scopeInFooter(Builder $query): Builder
    {
        return $query
            ->published()
            ->where('show_in_footer', true)
            ->orderBy('footer_order')
            ->orderBy('title');
    }

    public function hasUnpublishedChanges(): bool
    {
        if ($this->status !== ContentPageStatus::Published || $this->publishedRevision === null) {
            return false;
        }

        $published = $this->publishedRevision;

        return json_encode($this->draft_content ?? []) !== json_encode($published->content ?? [])
            || json_encode($this->draft_seo ?? []) !== json_encode($published->seo ?? [])
            || $this->title !== $published->title
            || $this->slug !== $published->slug;
    }

    /**
     * SEO fields for the platform. Site-wide fallbacks and image URLs are the platform's job.
     *
     * @param  array<string, mixed>|null  $seo
     * @return array{title: string, description: string, keywords: string, og_title: string, og_description: string, og_image_path: string|null, canonical_url: string, noindex: bool, twitter_card: string}
     */
    public function resolveSeo(?array $seo = null): array
    {
        $seo ??= $this->liveSeo();
        $title = filled($seo['title'] ?? null) ? (string) $seo['title'] : $this->title;
        $description = (string) ($seo['description'] ?? '');

        return [
            'title' => $title,
            'description' => $description,
            'keywords' => (string) ($seo['keywords'] ?? ''),
            'og_title' => filled($seo['og_title'] ?? null) ? (string) $seo['og_title'] : $title,
            'og_description' => filled($seo['og_description'] ?? null) ? (string) $seo['og_description'] : $description,
            'og_image_path' => filled($seo['og_image_path'] ?? null) ? (string) $seo['og_image_path'] : null,
            'canonical_url' => (string) ($seo['canonical_url'] ?? ''),
            'noindex' => (bool) ($seo['noindex'] ?? false),
            'twitter_card' => in_array($seo['twitter_card'] ?? null, ['summary', 'summary_large_image'], true)
                ? (string) $seo['twitter_card']
                : 'summary_large_image',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function liveSeo(): array
    {
        if ($this->status === ContentPageStatus::Published && $this->publishedRevision !== null) {
            return is_array($this->publishedRevision->seo) ? $this->publishedRevision->seo : [];
        }

        return is_array($this->draft_seo) ? $this->draft_seo : [];
    }

    /**
     * @return array<string, mixed>
     */
    public function liveContent(): array
    {
        if ($this->status === ContentPageStatus::Published && $this->publishedRevision !== null) {
            return is_array($this->publishedRevision->content) ? $this->publishedRevision->content : $this->emptyPuckData();
        }

        return is_array($this->draft_content) ? $this->draft_content : $this->emptyPuckData();
    }

    /**
     * @return array{root: array<string, mixed>, content: list<array<string, mixed>>, zones: array<string, mixed>}
     */
    public static function emptyPuckData(): array
    {
        return [
            'root' => ['props' => []],
            'content' => [],
            'zones' => [],
        ];
    }

    /**
     * @return array{title: string, description: string, keywords: string, og_title: string, og_description: string, og_image_path: string|null, canonical_url: string, noindex: bool, twitter_card: string}
     */
    public static function emptySeo(string $title = ''): array
    {
        return [
            'title' => $title,
            'description' => '',
            'keywords' => '',
            'og_title' => '',
            'og_description' => '',
            'og_image_path' => null,
            'canonical_url' => '',
            'noindex' => false,
            'twitter_card' => 'summary_large_image',
        ];
    }
}
