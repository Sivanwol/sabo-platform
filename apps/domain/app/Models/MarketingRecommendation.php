<?php

namespace App\Models;

use Database\Factories\MarketingRecommendationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketingRecommendation extends Model
{
    /** @use HasFactory<MarketingRecommendationFactory> */
    use HasFactory;

    public const PUBLIC_LIMIT = 6;

    public const MAX_BODY_LENGTH = 280;

    protected $guarded = [];

    protected $attributes = [
        'is_published' => false,
    ];

    public function advertiserProfile(): BelongsTo
    {
        return $this->belongsTo(AdvertiserProfile::class);
    }

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }
}
