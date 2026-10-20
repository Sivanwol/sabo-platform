<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Default SEO rows for marketing pages (develop / first deploy).
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        foreach ([
            ['key' => 'home', 'title' => 'Sabo', 'description' => 'משלוחים חכמים לעסקים ושליחים'],
            ['key' => 'landing.shaliach', 'title' => 'Sabo לשליחים', 'description' => 'הצטרף כשליח לפלטפורמת Sabo'],
        ] as $row) {
            DB::table('seo_pages')->updateOrInsert(
                ['key' => $row['key']],
                [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'version' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
        }
    }

    public function down(): void
    {
        DB::table('seo_pages')->whereIn('key', ['home', 'landing.shaliach'])->delete();
    }
};
