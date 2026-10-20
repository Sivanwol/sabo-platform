<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsDeliveryEvent extends Model
{
    protected $fillable = [
        'purpose',
        'provider',
        'recipient',
        'status',
        'provider_message_id',
        'error_code',
        'error_message',
        'context',
        'sent_at',
        'failed_at',
    ];

    protected $attributes = [
        'context' => '{}',
        'status' => 'sending',
    ];

    protected function casts(): array
    {
        return [
            'context' => 'array',
            'sent_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }
}
