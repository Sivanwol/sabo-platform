<?php

namespace App\Models;

use App\Enums\ContentPageRevisionKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentPageRevision extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'kind' => ContentPageRevisionKind::class,
            'content' => 'array',
            'seo' => 'array',
            'number' => 'integer',
            'restored_from_number' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ContentPage, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(ContentPage::class, 'content_page_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
