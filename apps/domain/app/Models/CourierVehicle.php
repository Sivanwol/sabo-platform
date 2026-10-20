<?php

namespace App\Models;

use App\Support\VehiclePlateRegistry;
use Database\Factories\CourierVehicleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourierVehicle extends Model
{
    /** @use HasFactory<CourierVehicleFactory> */
    use HasFactory;

    protected $guarded = [];

    protected $attributes = [
        'vehicle_accessories' => '[]',
        'vehicle_addons' => '[]',
    ];

    protected static function booted(): void
    {
        static::saving(function (CourierVehicle $vehicle): void {
            $vehicle->normalized_vehicle_identifier = VehiclePlateRegistry::normalize($vehicle->vehicle_identifier);
        });
    }

    public function courierProfile(): BelongsTo
    {
        return $this->belongsTo(CourierProfile::class);
    }

    protected function casts(): array
    {
        return [
            'vehicle_accessories' => 'array',
            'vehicle_addons' => 'array',
            'vehicle_test_valid' => 'boolean',
            'insurance_valid' => 'boolean',
        ];
    }
}
