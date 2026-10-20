<?php

namespace App\Models;

use Database\Factories\VehicleDuplicateReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleDuplicateReport extends Model
{
    /** @use HasFactory<VehicleDuplicateReportFactory> */
    use HasFactory;

    protected $guarded = [];

    protected $attributes = [
        'metadata' => '{}',
        'status' => 'open',
    ];

    public function attemptingUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attempting_user_id');
    }

    public function existingUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'existing_user_id');
    }

    public function existingCourierVehicle(): BelongsTo
    {
        return $this->belongsTo(CourierVehicle::class, 'existing_courier_vehicle_id');
    }

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }
}
