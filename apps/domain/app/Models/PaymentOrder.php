<?php

namespace App\Models;

use Database\Factories\PaymentOrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentOrder extends Model
{
    /** @use HasFactory<PaymentOrderFactory> */
    use HasFactory;

    protected $guarded = [];

    protected $attributes = [
        'provider' => 'cardcom',
        'amount_minor' => 0,
        'currency' => 'ILS',
        'status' => 'unmatched',
        'raw_payload' => '{}',
    ];

    public function paymentIntent(): BelongsTo
    {
        return $this->belongsTo(PaymentIntent::class);
    }

    public function advertiserProfile(): BelongsTo
    {
        return $this->belongsTo(AdvertiserProfile::class);
    }

    public function publishedAd(): BelongsTo
    {
        return $this->belongsTo(PublishedAd::class);
    }

    public function refundRequests(): HasMany
    {
        return $this->hasMany(RefundRequest::class);
    }

    protected function casts(): array
    {
        return [
            'raw_payload' => 'array',
            'ordered_at' => 'datetime',
        ];
    }
}
