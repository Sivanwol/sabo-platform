<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * In-memory recommendation row for Filament. Persistence lives on the domain.
 *
 * @property string $id
 * @property string $advertiser_profile_id
 * @property string $body
 * @property bool $is_published
 * @property string|null $name
 * @property string|null $type
 * @property string|null $title
 */
final class MarketingRecommendationRecord extends Model
{
    protected $guarded = [];

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /**
     * @param  array<string, mixed>  $row
     */
    public static function fromRow(array $row): self
    {
        $record = new self;
        $record->exists = filled($row['id'] ?? null);
        $record->setRawAttributes([
            'id' => (string) ($row['id'] ?? ''),
            'advertiser_profile_id' => (string) ($row['advertiser_profile_id'] ?? ''),
            'body' => (string) ($row['body'] ?? ''),
            'is_published' => (bool) ($row['is_published'] ?? false),
            'name' => (string) ($row['name'] ?? ''),
            'type' => (string) ($row['type'] ?? ''),
            'title' => (string) ($row['title'] ?? ''),
        ]);

        return $record;
    }

    public function getTable(): string
    {
        return 'marketing_recommendations';
    }
}
