<?php

namespace App\Models;

use Database\Factories\CourierReviewFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourierReview extends Model
{
    /** @use HasFactory<CourierReviewFactory> */
    use HasFactory;

    protected $guarded = [];

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(AdAssignment::class, 'ad_assignment_id');
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'courier_user_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }
}
