<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * One SEO row per public PageKey so staff edits and laravel/head have something to resolve.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        foreach ([
            ['key' => 'home', 'title' => 'Sabo', 'description' => 'משלוחים חכמים לעסקים ושליחים', 'keywords' => 'sabo,משלוחים'],
            ['key' => 'landing.esek', 'title' => 'Sabo לעסקים ומפרסמים', 'description' => 'כל פתרונות השילוח וההובלה במקום אחד — פרסמו משלוח וקבלו הצעות משליחים באזורכם.', 'keywords' => 'sabo,משלוחים,עסקים'],
            ['key' => 'landing.shaliach', 'title' => 'Sabo לשליחים', 'description' => 'הצטרף כשליח לפלטפורמת Sabo', 'keywords' => 'sabo,משלוחים,שליחים'],
            ['key' => 'register.esek', 'title' => 'הרשמת לקוח', 'description' => 'Sabo — הרשמת לקוח', 'keywords' => 'sabo,משלוחים'],
            ['key' => 'register.shaliach', 'title' => 'הרשמת שליח', 'description' => 'Sabo — הרשמת שליח', 'keywords' => 'sabo,משלוחים'],
            ['key' => 'login', 'title' => 'התחברות', 'description' => 'Sabo — התחברות', 'keywords' => 'sabo,משלוחים,התחברות'],
            ['key' => 'terms', 'title' => 'תנאי שימוש', 'description' => 'Sabo — תנאי שימוש', 'keywords' => 'sabo,משלוחים'],
            ['key' => 'privacy', 'title' => 'מדיניות פרטיות', 'description' => 'Sabo — מדיניות פרטיות', 'keywords' => 'sabo,משלוחים'],
            ['key' => 'cookies', 'title' => 'מדיניות עוגיות', 'description' => 'Sabo — מדיניות עוגיות', 'keywords' => 'sabo,משלוחים'],
            ['key' => 'accessibility', 'title' => 'הצהרת נגישות', 'description' => 'Sabo — הצהרת נגישות', 'keywords' => 'sabo,משלוחים,נגישות'],
        ] as $row) {
            $existing = DB::table('seo_pages')->where('key', $row['key'])->first();
            if ($existing !== null) {
                continue;
            }

            DB::table('seo_pages')->insert([
                'key' => $row['key'],
                'title' => $row['title'],
                'description' => $row['description'],
                'keywords' => $row['keywords'],
                'version' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('seo_pages')->whereIn('key', [
            'register.esek',
            'register.shaliach',
            'login',
            'terms',
            'privacy',
            'cookies',
            'accessibility',
        ])->delete();
    }
};
