<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Default SEO row for the advertiser landing page.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('seo_pages')->updateOrInsert(
            ['key' => 'landing.esek'],
            [
                'title' => 'Sabo לעסקים ומפרסמים',
                'description' => 'כל פתרונות השילוח וההובלה במקום אחד — פרסמו משלוח וקבלו הצעות משליחים באזורכם.',
                'keywords' => 'שילוח, הובלה, מפרסם, משלוחים, SABO',
                'robots' => 'index,follow',
                'og_title' => 'Sabo לעסקים ומפרסמים',
                'og_description' => 'פרסמו משלוח וקבלו הצעות משליחים — בלי עמלות תיווך.',
                'twitter_card' => 'summary_large_image',
                'version' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        );
    }

    public function down(): void
    {
        DB::table('seo_pages')->where('key', 'landing.esek')->delete();
    }
};
