<?php

namespace App\Models;

use Database\Factories\StoredFileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'path',
    'original_name',
    'mime',
    'size',
    'visibility',
    'audiences',
    'owner_id',
    'public_url_expires_at',
])]
class StoredFile extends Model
{
    /** @use HasFactory<StoredFileFactory> */
    use HasFactory;

    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'audiences' => 'array',
            'size' => 'integer',
            'public_url_expires_at' => 'datetime',
        ];
    }

    /**
     * Users explicitly allowed to view a private file.
     *
     * @return BelongsToMany<User, $this>
     */
    public function allowedUsers(): BelongsToMany
    {
        return $this->belongsToMany(config('files.user_model', User::class), 'stored_file_user', 'stored_file_id', 'user_id');
    }
}
