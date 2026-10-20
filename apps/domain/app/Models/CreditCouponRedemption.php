<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditCouponRedemption extends Model
{
    protected $guarded = [];

    protected $attributes = [
        'metadata' => '{}',
    ];

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(CreditCoupon::class, 'credit_coupon_id');
    }

    public function advertiserProfile(): BelongsTo
    {
        return $this->belongsTo(AdvertiserProfile::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(CreditWallet::class, 'credit_wallet_id');
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(CreditLot::class, 'credit_lot_id');
    }

    public function ledgerEntry(): BelongsTo
    {
        return $this->belongsTo(CreditLedgerEntry::class, 'credit_ledger_entry_id');
    }

    protected function casts(): array
    {
        return [
            'redeemed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }
}
