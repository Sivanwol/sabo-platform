<?php

namespace App\Models;

use Database\Factories\CreditCouponFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CreditCoupon extends Model
{
    /** @use HasFactory<CreditCouponFactory> */
    use HasFactory;

    protected $guarded = [];

    protected $attributes = [
        'is_active' => true,
        'max_redemptions_per_advertiser' => 1,
        'metadata' => '{}',
    ];

    public function redemptions(): HasMany
    {
        return $this->hasMany(CreditCouponRedemption::class);
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(CreditCouponRecipient::class);
    }

    public static function randomCode(): string
    {
        do {
            $code = 'CREDIT-'.Str::upper(Str::random(10));
        } while (static::query()->where('code', $code)->exists());

        return $code;
    }

    public static function normalizeCode(string $code): string
    {
        return Str::of($code)
            ->upper()
            ->replaceMatches('/[^A-Z0-9_-]+/', '')
            ->toString();
    }

    public function isRedeemableNow(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->starts_at !== null && $this->starts_at->isFuture()) {
            return false;
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }

        if ($this->max_redemptions !== null && $this->redemptions()->count() >= $this->max_redemptions) {
            return false;
        }

        return true;
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'metadata' => 'array',
        ];
    }
}
