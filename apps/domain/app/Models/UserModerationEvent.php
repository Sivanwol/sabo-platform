<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'target_user_id',
    'actor_user_id',
    'action',
    'status_from',
    'status_to',
    'reason_category',
    'reason',
    'ban_targets',
    'target_email',
    'target_phone',
    'target_account_type',
    'target_roles',
    'metadata',
])]
class UserModerationEvent extends Model
{
    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function actorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ban_targets' => 'array',
            'target_roles' => 'array',
            'metadata' => 'array',
        ];
    }
}
