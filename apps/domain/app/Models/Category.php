<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    public static function iconOptions(): array
    {
        return [
            'store' => __('admin.category_icons.store'),
            'utensils' => __('admin.category_icons.utensils'),
            'sandwich' => __('admin.category_icons.sandwich'),
            'coffee' => __('admin.category_icons.coffee'),
            'cpu' => __('admin.category_icons.cpu'),
            'package' => __('admin.category_icons.package'),
            'shirt' => __('admin.category_icons.shirt'),
            'pill' => __('admin.category_icons.pill'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function colorOptions(): array
    {
        return [
            'emerald' => __('admin.category_colors.emerald'),
            'blue' => __('admin.category_colors.blue'),
            'amber' => __('admin.category_colors.amber'),
            'rose' => __('admin.category_colors.rose'),
            'violet' => __('admin.category_colors.violet'),
            'slate' => __('admin.category_colors.slate'),
        ];
    }

    public function advertiserProfiles(): HasMany
    {
        return $this->hasMany(AdvertiserProfile::class);
    }

    public function publishedAds(): HasMany
    {
        return $this->hasMany(PublishedAd::class);
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
