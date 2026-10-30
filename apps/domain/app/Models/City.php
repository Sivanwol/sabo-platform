<?php

namespace App\Models;

use Database\Factories\CityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class City extends Model
{
    /** @use HasFactory<CityFactory> */
    use HasFactory;

    protected $guarded = [];

    protected $attributes = [
        'status' => 'active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (City $city): void {
            if (blank($city->slug) && filled($city->name)) {
                $city->slug = Str::slug($city->name);
            }
        });
    }

    public function advertiserProfiles(): HasMany
    {
        return $this->hasMany(AdvertiserProfile::class);
    }

    public function publishedAds(): HasMany
    {
        return $this->hasMany(PublishedAd::class);
    }

    public function courierProfiles(): HasMany
    {
        return $this->hasMany(CourierProfile::class);
    }

    public function serviceCourierProfiles(): BelongsToMany
    {
        return $this->belongsToMany(CourierProfile::class, 'courier_profile_city')->withTimestamps();
    }

    public function creditPrices(): HasMany
    {
        return $this->hasMany(CityCreditPrice::class);
    }
}
