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
            [
                'key' => 'landing.esek',
                'title' => 'Sabo לעסקים ומפרסמים',
                'description' => 'כל פתרונות השילוח וההובלה במקום אחד — פרסמו משלוח וקבלו הצעות משליחים באזורכם.',
            ],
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
