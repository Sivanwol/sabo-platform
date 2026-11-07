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
            ['key' => 'home', 'title' => 'Sabo', 'description' => 'משלוחים חכמים לעסקים ושליחים', 'keywords' => 'sabo,משלוחים'],
            ['key' => 'landing.shaliach', 'title' => 'Sabo לשליחים', 'description' => 'הצטרף כשליח לפלטפורמת Sabo', 'keywords' => 'sabo,משלוחים,שליחים'],
            [
                'key' => 'landing.esek',
                'title' => 'Sabo לעסקים ומפרסמים',
                'description' => 'כל פתרונות השילוח וההובלה במקום אחד — פרסמו משלוח וקבלו הצעות משליחים באזורכם.',
                'keywords' => 'sabo,משלוחים,עסקים',
            ],
            ['key' => 'register.esek', 'title' => 'הרשמת לקוח', 'description' => 'Sabo — הרשמת לקוח', 'keywords' => 'sabo,משלוחים'],
            ['key' => 'register.shaliach', 'title' => 'הרשמת שליח', 'description' => 'Sabo — הרשמת שליח', 'keywords' => 'sabo,משלוחים'],
            ['key' => 'login', 'title' => 'התחברות', 'description' => 'Sabo — התחברות', 'keywords' => 'sabo,משלוחים,התחברות'],
            ['key' => 'terms', 'title' => 'תנאי שימוש', 'description' => 'Sabo — תנאי שימוש', 'keywords' => 'sabo,משלוחים'],
            ['key' => 'privacy', 'title' => 'מדיניות פרטיות', 'description' => 'Sabo — מדיניות פרטיות', 'keywords' => 'sabo,משלוחים'],
            ['key' => 'cookies', 'title' => 'מדיניות עוגיות', 'description' => 'Sabo — מדיניות עוגיות', 'keywords' => 'sabo,משלוחים'],
            ['key' => 'accessibility', 'title' => 'הצהרת נגישות', 'description' => 'Sabo — הצהרת נגישות', 'keywords' => 'sabo,משלוחים,נגישות'],
        ] as $row) {
            SeoPage::query()->updateOrCreate(
                ['key' => $row['key']],
                [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'keywords' => $row['keywords'],
                ],
            );
        }
    }
}
