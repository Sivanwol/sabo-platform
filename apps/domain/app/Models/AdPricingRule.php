<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdPricingRule extends Model
{
    protected $guarded = [];

    protected $attributes = [
        'credits' => 0,
        'is_active' => true,
        'metadata' => '{}',
    ];

    public function adType(): BelongsTo
    {
        return $this->belongsTo(AdType::class);
    }

    public function cargoType(): BelongsTo
    {
        return $this->belongsTo(CargoType::class);
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'metadata' => 'array',
        ];
    }
}
