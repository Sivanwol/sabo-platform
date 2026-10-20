<?php

namespace App\Models;

use App\Enums\FaqPlacement;
use Database\Factories\MarketingFaqFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MarketingFaq extends Model
{
    /** @use HasFactory<MarketingFaqFactory> */
    use HasFactory;

    public const MAX_QUESTION_LENGTH = 200;

    public const MAX_ANSWER_LENGTH = 1000;

    protected $guarded = [];

    protected $attributes = [
        'placement' => 'home',
        'is_published' => false,
        'sort_order' => 0,
    ];

    protected function casts(): array
    {
        return [
            'placement' => FaqPlacement::class,
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopePublishedFor(Builder $query, FaqPlacement $placement): Builder
    {
        return $query
            ->where('placement', $placement->value)
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit($placement->maxPublished());
    }

    public static function publishedCount(FaqPlacement $placement, ?int $exceptId = null): int
    {
        return static::query()
            ->where('placement', $placement->value)
            ->where('is_published', true)
            ->when($exceptId !== null, fn ($query) => $query->whereKeyNot($exceptId))
            ->count();
    }
}
