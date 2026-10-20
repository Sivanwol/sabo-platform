<?php

namespace Database\Seeders;

use App\Models\SeoPage;
use Illuminate\Database\Seeder;

/**
 * Default marketing SEO rows for develop / first deploy.
 */
class SeoPagesSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['key' => 'home', 'title' => 'Sabo', 'description' => 'משלוחים חכמים לעסקים ושליחים'],
            ['key' => 'landing.shaliach', 'title' => 'Sabo לשליחים', 'description' => 'הצטרף כשליח לפלטפורמת Sabo'],
        ] as $row) {
            SeoPage::query()->updateOrCreate(
                ['key' => $row['key']],
                [
                    'title' => $row['title'],
                    'description' => $row['description'],
                ],
            );
        }
    }
}
