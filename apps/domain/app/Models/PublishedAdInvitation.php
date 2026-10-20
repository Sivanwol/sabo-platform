<?php

namespace App\Models;

use Database\Factories\PublishedAdInvitationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublishedAdInvitation extends Model
{
    /** @use HasFactory<PublishedAdInvitationFactory> */
    use HasFactory;

    protected $guarded = [];

    protected $attributes = [
        'status' => 'pending',
    ];

    public function publishedAd(): BelongsTo
    {
        return $this->belongsTo(PublishedAd::class);
    }

    public function advertiserProfile(): BelongsTo
    {
        return $this->belongsTo(AdvertiserProfile::class);
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'courier_user_id');
    }

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by_user_id');
    }

    public function appliedLead(): BelongsTo
    {
        return $this->belongsTo(ApplicantLead::class, 'applied_applicant_lead_id');
    }

    protected function casts(): array
    {
        return [
            'applied_at' => 'datetime',
        ];
    }
}
