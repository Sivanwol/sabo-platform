<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * In-memory FAQ row for Filament. Persistence lives on the domain.
 *
 * @property string $id
 * @property string $placement
 * @property string $question
 * @property string $answer
 * @property bool $is_published
 * @property int $sort_order
 * @property string|null $image_file_id
 */
final class MarketingFaqRecord extends Model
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
            'placement' => (string) ($row['placement'] ?? ''),
            'question' => (string) ($row['question'] ?? ''),
            'answer' => (string) ($row['answer'] ?? ''),
            'is_published' => (bool) ($row['is_published'] ?? false),
            'sort_order' => (int) ($row['sort_order'] ?? 0),
            'image_file_id' => filled($row['image_file_id'] ?? null) ? (string) $row['image_file_id'] : null,
        ]);

        return $record;
    }

    public function getTable(): string
    {
        return 'marketing_faqs';
    }
}
