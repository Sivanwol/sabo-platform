<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditLedgerEntry extends Model
{
    protected $guarded = [];

    protected $attributes = [
        'metadata' => '{}',
    ];

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(CreditWallet::class, 'credit_wallet_id');
    }

    public function advertiserProfile(): BelongsTo
    {
        return $this->belongsTo(AdvertiserProfile::class);
    }

    public function publishedAd(): BelongsTo
    {
        return $this->belongsTo(PublishedAd::class);
    }

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'metadata' => 'array',
        ];
    }
}
