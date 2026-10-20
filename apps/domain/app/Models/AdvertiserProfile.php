<?php

namespace App\Models;

use App\Support\AdvertiserDescriptionHtml;
use App\Support\AdvertiserProfileLinks;
use Database\Factories\AdvertiserProfileFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class AdvertiserProfile extends Model
{
    /** @use HasFactory<AdvertiserProfileFactory> */
    use HasFactory, LogsActivity;

    protected $guarded = [];

    protected $attributes = [
        'advertiser_type' => 'private_person',
        'product_types' => '[]',
        'default_courier_payment_methods' => '[]',
        'operating_days' => '[]',
        'operating_schedule' => '{"sunday":{"enabled":false,"all_day":false,"slots":[]},"monday":{"enabled":false,"all_day":false,"slots":[]},"tuesday":{"enabled":false,"all_day":false,"slots":[]},"wednesday":{"enabled":false,"all_day":false,"slots":[]},"thursday":{"enabled":false,"all_day":false,"slots":[]},"friday":{"enabled":false,"all_day":false,"slots":[]},"saturday":{"enabled":false,"all_day":false,"slots":[]}}',
        'packaging_types' => '[]',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(CreditWallet::class);
    }

    public function publishedAds(): HasMany
    {
        return $this->hasMany(PublishedAd::class);
    }

    public function paymentIntents(): HasMany
    {
        return $this->hasMany(PaymentIntent::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty();
    }

    /**
     * @return Attribute<string, never>
     */
    protected function publicCode(): Attribute
    {
        return Attribute::get(fn (): string => (string) $this->user?->public_number);
    }

    /**
     * Delegate the advertiser's public number to the owning user.
     *
     * @return Attribute<?string, never>
     */
    protected function publicNumber(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->user?->public_number);
    }

    /**
     * @return Attribute<?string, ?string>
     */
    protected function description(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => AdvertiserDescriptionHtml::sanitize($value));
    }

    /**
     * @return Attribute<?string, ?string>
     */
    protected function websiteUrl(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => AdvertiserProfileLinks::normalize($value));
    }

    /**
     * @return Attribute<?string, ?string>
     */
    protected function facebookUrl(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => AdvertiserProfileLinks::normalize($value));
    }

    /**
     * @return Attribute<?string, ?string>
     */
    protected function tiktokUrl(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => AdvertiserProfileLinks::normalize($value));
    }

    protected function casts(): array
    {
        return [
            'product_types' => 'array',
            'default_courier_payment_methods' => 'array',
            'operating_days' => 'array',
            'operating_schedule' => 'array',
            'packaging_types' => 'array',
            'operating_hours_start' => 'datetime:H:i',
            'operating_hours_end' => 'datetime:H:i',
        ];
    }
}
