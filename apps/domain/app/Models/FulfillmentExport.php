<?php

namespace App\Models;

use Database\Factories\FulfillmentExportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FulfillmentExport extends Model
{
    /** @use HasFactory<FulfillmentExportFactory> */
    use HasFactory;

    protected $guarded = [];

    protected $attributes = [
        'disk' => 'local',
        'recipients' => '[]',
        'status' => 'pending',
        'mail_payload' => '{}',
        'download_audit' => '[]',
    ];

    public function publishedAd(): BelongsTo
    {
        return $this->belongsTo(PublishedAd::class);
    }

    public function advertiserProfile(): BelongsTo
    {
        return $this->belongsTo(AdvertiserProfile::class);
    }

    protected function casts(): array
    {
        return [
            'recipients' => 'array',
            'mail_payload' => 'array',
            'download_audit' => 'array',
            'generated_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }
}
