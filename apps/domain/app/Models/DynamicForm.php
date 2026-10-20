<?php

namespace App\Models;

use Database\Factories\DynamicFormFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DynamicForm extends Model
{
    /** @use HasFactory<DynamicFormFactory> */
    use HasFactory;

    protected $guarded = [];

    protected $attributes = [
        'context' => 'external',
        'schema' => '[]',
        'status' => 'active',
    ];

    public function advertiserProfile(): BelongsTo
    {
        return $this->belongsTo(AdvertiserProfile::class);
    }

    public function publishedAd(): BelongsTo
    {
        return $this->belongsTo(PublishedAd::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(DynamicFormSubmission::class);
    }

    protected function casts(): array
    {
        return [
            'schema' => 'array',
        ];
    }
}
