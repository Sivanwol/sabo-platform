<?php

namespace App\Models;

use Database\Factories\DynamicFormSubmissionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DynamicFormSubmission extends Model
{
    /** @use HasFactory<DynamicFormSubmissionFactory> */
    use HasFactory;

    protected $guarded = [];

    protected $attributes = [
        'answers' => '{}',
        'meta' => '{}',
        'status' => 'submitted',
    ];

    public function dynamicForm(): BelongsTo
    {
        return $this->belongsTo(DynamicForm::class);
    }

    public function applicantLead(): BelongsTo
    {
        return $this->belongsTo(ApplicantLead::class);
    }

    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'meta' => 'array',
        ];
    }
}
