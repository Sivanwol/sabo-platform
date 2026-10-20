<?php

namespace App\Models;

use Database\Factories\PublishedAdCityAllocationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublishedAdCityAllocation extends Model
{
    /** @use HasFactory<PublishedAdCityAllocationFactory> */
    use HasFactory;

    protected $guarded = [];

    protected $attributes = [
        'kind' => 'deliver',
        'quantity' => 1,
        'price_minor' => 0,
        'sort_order' => 0,
    ];

    public function publishedAd(): BelongsTo
    {
        return $this->belongsTo(PublishedAd::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }
}
