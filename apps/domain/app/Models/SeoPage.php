<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * CMS SEO metadata. The only writer is the domain.
 */
class SeoPage extends Model
{
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'faq' => 'array',
        ];
    }
}
