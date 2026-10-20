<?php

namespace App\Models;

use App\Enums\AdTypeKind;
use Database\Factories\PublishedAdFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class PublishedAd extends Model
{
    /** @use HasFactory<PublishedAdFactory> */
    use HasFactory, HasUuids, LogsActivity;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $attributes = [
        'delivery_count' => 1,
        'live_days' => 1,
        'compensation_mode' => 'fixed',
        'compensation_amount_minor' => 15000,
        'compensation_currency' => 'ILS',
        'pickup_items' => '[]',
        'destinations' => '[]',
        'required_vehicle_addons' => '[]',
        'courier_payment_methods' => '[]',
        'pricing_snapshot' => '{}',
        'custom_applicant_questions' => '[]',
        'is_fragile' => false,
        'payment_required' => true,
        'payment_status' => 'not_required',
        'is_internal' => false,
        'weight' => 1,
        'status' => 'draft',
    ];

    protected static function booted(): void
    {
        static::creating(function (PublishedAd $publishedAd): void {
            $publishedAd->public_number ??= static::generatePublicNumber();
        });
    }

    public function advertiserProfile(): BelongsTo
    {
        return $this->belongsTo(AdvertiserProfile::class);
    }

    public function adType(): BelongsTo
    {
        return $this->belongsTo(AdType::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_admin_user_id');
    }

    public function pickupLocations(): HasMany
    {
        return $this->hasMany(PublishedAdPickupLocation::class)->orderBy('sort_order');
    }

    public function destinationLocations(): HasMany
    {
        return $this->hasMany(PublishedAdDestinationLocation::class)->orderBy('sort_order');
    }

    public function applicantLeads(): HasMany
    {
        return $this->hasMany(ApplicantLead::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(PublishedAdInvitation::class);
    }

    public function fulfillmentExports(): HasMany
    {
        return $this->hasMany(FulfillmentExport::class);
    }

    public function cargoItems(): HasMany
    {
        return $this->hasMany(PublishedAdCargoItem::class);
    }

    public function cityAllocations(): HasMany
    {
        return $this->hasMany(PublishedAdCityAllocation::class)->orderBy('sort_order');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(AdAssignment::class);
    }

    public function returnCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'return_city_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(PublishedAdEvent::class);
    }

    public function kind(): AdTypeKind
    {
        return $this->adType?->kind ?? AdTypeKind::SingleDelivery;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty();
    }

    /**
     * @return Attribute<string, never>
     */
    protected function supportCode(): Attribute
    {
        return Attribute::get(function (): string {
            $advertiserPublicNumber = $this->advertiserProfile?->user?->public_number;
            $advertiserCode = $advertiserPublicNumber !== null
                ? (string) $advertiserPublicNumber
                : str_pad((string) $this->advertiser_profile_id, 6, '0', STR_PAD_LEFT);

            return $advertiserCode.'-'.$this->public_number;
        });
    }

    private static function generatePublicNumber(): int
    {
        do {
            $publicNumber = random_int(100000000, 999999999);
        } while (static::query()->where('public_number', $publicNumber)->exists());

        return $publicNumber;
    }

    protected function casts(): array
    {
        return [
            'allowed_vehicle_types' => 'array',
            'required_vehicle_addons' => 'array',
            'pickup_items' => 'array',
            'destinations' => 'array',
            'courier_payment_methods' => 'array',
            'pricing_snapshot' => 'array',
            'total_pickup_weight_kg' => 'decimal:2',
            'estimated_hours' => 'decimal:2',
            'is_fragile' => 'boolean',
            'custom_applicant_questions' => 'array',
            'payment_required' => 'boolean',
            'is_internal' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'fulfilled_at' => 'datetime',
            'suspended_at' => 'datetime',
            'work_starts_at' => 'datetime',
            'work_ends_at' => 'datetime',
            'return_deadline_at' => 'datetime',
            'pickup_deadline_at' => 'datetime',
            'delivery_deadline_at' => 'datetime',
            'price_includes_vat' => 'boolean',
            'applications_close_at' => 'datetime',
            'scheduled_publish_at' => 'datetime',
            'extension_warned_at' => 'datetime',
            'extensions_count' => 'integer',
            'applicant_window_extensions' => 'integer',
            'applicant_pool_purchase_count' => 'integer',
            'avg_daily_deliveries' => 'integer',
            'advertiser_payment_minor' => 'integer',
            'applicant_pool_size' => 'integer',
            'purchased_applicant_slots' => 'integer',
            'revealed_applicant_count' => 'integer',
        ];
    }
}
