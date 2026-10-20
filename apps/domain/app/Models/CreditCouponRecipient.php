<?php

namespace App\Models;

use Database\Factories\CreditCouponRecipientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class CreditCouponRecipient extends Model
{
    /** @use HasFactory<CreditCouponRecipientFactory> */
    use HasFactory;

    protected $guarded = [];

    protected $attributes = [
        'metadata' => '{}',
    ];

    protected static function booted(): void
    {
        static::saving(function (CreditCouponRecipient $recipient): void {
            $recipient->normalized_email = self::normalizeEmail($recipient->email);
            $recipient->normalized_phone = self::normalizePhone($recipient->phone);
        });
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(CreditCoupon::class, 'credit_coupon_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function redemption(): BelongsTo
    {
        return $this->belongsTo(CreditCouponRedemption::class, 'credit_coupon_redemption_id');
    }

    public static function normalizeEmail(?string $email): ?string
    {
        $normalized = Str::of($email ?? '')->lower()->trim()->toString();

        return $normalized === '' ? null : $normalized;
    }

    public static function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone ?? '');

        return $digits === '' ? null : $digits;
    }

    protected function casts(): array
    {
        return [
            'credits' => 'integer',
            'redeemed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }
}
