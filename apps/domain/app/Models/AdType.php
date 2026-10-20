<?php

namespace App\Models;

use App\Enums\AdTypeKind;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdType extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $attributes = [
        'is_active' => true,
        'is_public' => true,
        'sort_order' => 0,
    ];

    public function publishedAds(): HasMany
    {
        return $this->hasMany(PublishedAd::class);
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_public' => 'boolean',
            'kind' => AdTypeKind::class,
        ];
    }
}
