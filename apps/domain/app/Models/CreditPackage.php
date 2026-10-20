<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CreditPackage extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $attributes = [
        'currency' => 'ILS',
        'is_active' => true,
        'sort_order' => 0,
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public static function customTopUpMinimumCredits(): int
    {
        return ((int) static::query()->where('is_active', true)->max('credits')) + 1;
    }

    public static function customAmountIsAllowed(int $credits): bool
    {
        return $credits >= static::customTopUpMinimumCredits();
    }
}
