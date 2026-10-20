<?php

namespace App\Models;

use Database\Factories\AdAssignmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdAssignment extends Model
{
    /** @use HasFactory<AdAssignmentFactory> */
    use HasFactory;

    protected $guarded = [];

    protected $attributes = [
        'status' => 'won',
    ];

    public function publishedAd(): BelongsTo
    {
        return $this->belongsTo(PublishedAd::class);
    }

    public function applicantLead(): BelongsTo
    {
        return $this->belongsTo(ApplicantLead::class);
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'courier_user_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(CourierReview::class);
    }

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }
}
