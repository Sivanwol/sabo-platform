<?php

namespace App\Models;

use Database\Factories\AdTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdTemplate extends Model
{
    /** @use HasFactory<AdTemplateFactory> */
    use HasFactory;

    protected $fillable = [
        'advertiser_profile_id',
        'name',
        'payload',
    ];

    public function advertiserProfile(): BelongsTo
    {
        return $this->belongsTo(AdvertiserProfile::class);
    }

    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }
}
