<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublishedAdCargoItem extends Model
{
    protected $guarded = [];

    protected $attributes = [
        'quantity' => 1,
    ];

    public function publishedAd(): BelongsTo
    {
        return $this->belongsTo(PublishedAd::class);
    }

    public function cargoType(): BelongsTo
    {
        return $this->belongsTo(CargoType::class);
    }
}
