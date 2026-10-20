<?php

namespace App\Models;

use Database\Factories\ApplicantLeadFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicantLead extends Model
{
    /** @use HasFactory<ApplicantLeadFactory> */
    use HasFactory;

    protected $guarded = [];

    protected $attributes = [
        'phone_verified' => false,
        'custom_answers' => '{}',
        'match_status' => 'pending',
        'payment_match_status' => 'pending',
        'status' => 'pending',
    ];

    public function publishedAd(): BelongsTo
    {
        return $this->belongsTo(PublishedAd::class);
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(PublishedAdInvitation::class, 'published_ad_invitation_id');
    }

    protected function casts(): array
    {
        return [
            'phone_verified' => 'boolean',
            'custom_answers' => 'array',
            'revealed_at' => 'datetime',
        ];
    }
}
