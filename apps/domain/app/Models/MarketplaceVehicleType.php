<?php

namespace App\Models;

use Database\Factories\MarketplaceVehicleTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MarketplaceVehicleType extends Model
{
    /** @use HasFactory<MarketplaceVehicleTypeFactory> */
    use HasFactory;

    protected $guarded = [];

    protected $attributes = [
        'accepted_license_types' => '[]',
        'is_active' => true,
        'is_advertiser_visible' => true,
    ];

    protected function casts(): array
    {
        return [
            'accepted_license_types' => 'array',
            'is_active' => 'boolean',
            'is_advertiser_visible' => 'boolean',
        ];
    }
}
