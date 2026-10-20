<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MailDeliveryEvent extends Model
{
    protected $fillable = [
        'template_key',
        'mailer',
        'recipient',
        'subject',
        'status',
        'provider_message_id',
        'context',
        'error_message',
    ];

    protected $attributes = [
        'context' => '{}',
        'status' => 'queued',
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
