<?php

namespace App\Models;

use Database\Factories\UserSecurityEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSecurityEvent extends Model
{
    /** @use HasFactory<UserSecurityEventFactory> */
    use HasFactory;

    protected $guarded = [];

    protected $attributes = [
        'metadata' => '{}',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'occurred_at' => 'datetime',
        ];
    }
}
