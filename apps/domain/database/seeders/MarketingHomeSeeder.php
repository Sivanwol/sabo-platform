<?php

namespace Database\Seeders;

use App\Enums\FaqPlacement;
use App\Models\MarketingFaq;
use App\Support\MarketingHomeSettings;
use Illuminate\Database\Seeder;

class MarketingHomeSeeder extends Seeder
{
    public function run(): void
    {
        $settings = app(MarketingHomeSettings::class);
        $current = $settings->values();
        $settings->save([
            'contact_email' => $current['contact_email'] ?? 'hello@example.com',
            'contact_phone' => $current['contact_phone'] ?? '03-1234567',
            'carousel_interval_seconds' => $current['carousel_interval_seconds'],
            'courier_packages' => $current['courier_packages'] !== [] ? $current['courier_packages'] : [
                [
                    'title' => 'שליח מתחיל',
                    'subtitle' => 'לשליחים ומובילים שרוצים להתחיל לקבל עבודות ולהרוויח דרך SABO.',
                    'cta_label' => 'הרשמה בחינם',
                    'features' => [],
                    'pricing' => [
                        'monthly' => [
                            'price_ils' => null,
                            'period_label' => 'חינם',
                            'price_note' => 'ללא דמי מנוי',
                            'discount_percent' => null,
                        ],
                        'yearly' => [
                            'price_ils' => null,
                            'period_label' => 'חינם',
                            'price_note' => 'ללא דמי מנוי',
                            'discount_percent' => null,
                        ],
                    ],
                ],
                [
                    'title' => 'שליח מקצועי',
                    'subtitle' => 'לשליחים, מובילים וחברות שילוח שרוצים להגדיל את כמות העבודות וליצור שיתופי פעולה קבועים.',
                    'featured' => true,
                    'badge_label' => 'הכי מקיף',
                    'cta_label' => 'שדרוג המנוי',
                    'features' => [],
                    'pricing' => [
                        'monthly' => [
                            'price_ils' => 250,
                            'period_label' => 'בחודש',
                            'price_note' => '',
                            'discount_percent' => 40,
                        ],
                        'yearly' => [
                            'price_ils' => 1500,
                            'period_label' => 'בשנה',
                            'price_note' => '',
                            'discount_percent' => null,
                        ],
                    ],
                ],
            ],
            'customer_packages' => $current['customer_packages'] !== [] ? $current['customer_packages'] : [
                [
                    'title' => 'עסק בסיסי',
                    'subtitle' => 'לעסקים',
                    'cta_label' => 'התחל עכשיו',
                    'features' => ['פרסום משלוחים'],
                    'pricing' => [
                        'monthly' => ['price_ils' => 99, 'period_label' => 'בחודש', 'price_note' => ''],
                        'yearly' => ['price_ils' => 990, 'period_label' => 'בשנה', 'price_note' => ''],
                    ],
                ],
            ],
            'packages_section' => MarketingHomeSettings::PACKAGES_SECTION_DEFAULTS,
            'package_recommendation' => $current['package_recommendation']['label'] !== ''
                ? $current['package_recommendation']
                : [
                    'label' => 'מומלץ לרוב המשלוחים בעיר',
                    'min_ils' => 40,
                    'max_ils' => 90,
                    'disclaimer' => 'האומדן אינו התחייבות למחיר סופי.',
                ],
            'promo' => $current['promo']['title'] !== ''
                ? $current['promo']
                : [
                    'enabled' => true,
                    'title' => 'מבצע השקה למצטרפים חדשים!',
                    'subtitle' => 'לזמן מוגבל, עד לתאריך 10/10/2026 – מצטרפים ל־SABO ונהנים ממחירים מיוחדים!',
                    'period' => 'both',
                ],
        ]);

        $this->upsertFaq(FaqPlacement::Home, 'איך SABO עובד?', 'מפרסמים משלוח, שליחים מגישים הצעה.');
        $this->upsertFaq(FaqPlacement::CourierQuestions, 'כמה עולה להירשם?', 'ההרשמה בחינם.');
        $this->upsertFaq(FaqPlacement::CourierHighlights, 'עבודות לידך', 'רואים משלוחים באזור שלך.');
    }

    private function upsertFaq(FaqPlacement $placement, string $question, string $answer): void
    {
        MarketingFaq::query()->updateOrCreate(
            ['placement' => $placement->value, 'question' => $question],
            [
                'answer' => $answer,
                'is_published' => true,
                'sort_order' => 0,
            ],
        );
    }
}
