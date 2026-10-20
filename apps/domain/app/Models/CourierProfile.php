<?php

namespace App\Models;

use Database\Factories\CourierProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class CourierProfile extends Model
{
    /** @use HasFactory<CourierProfileFactory> */
    use HasFactory, LogsActivity;

    protected $guarded = [];

    protected $attributes = [
        'vehicle_accessories' => '[]',
        'equipment' => '[]',
        'license_types' => '[]',
        'payment_methods' => '[]',
        'board_preferences' => '{}',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function cities(): BelongsToMany
    {
        return $this->belongsToMany(City::class, 'courier_profile_city')->withTimestamps();
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(CourierVehicle::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty();
    }

    protected function casts(): array
    {
        return [
            'vehicle_accessories' => 'array',
            'equipment' => 'array',
            'license_types' => 'array',
            'payment_methods' => 'array',
            'board_preferences' => 'array',
            'birth_date' => 'date',
            'vehicle_test_valid' => 'boolean',
            'insurance_valid' => 'boolean',
        ];
    }
}
