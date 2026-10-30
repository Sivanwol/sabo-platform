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
                    'features' => [
                        'הרשמה ויצירת פרופיל שליח בחינם.',
                        'צפייה בהצעות משלוח במערכת.',
                        'שליחת עד 7 הצעות מחיר ביום במערכת.',
                        'אפשרות לעבודה על פרסום אחד ביום.',
                        'חיבור קבוע עם מפרסם אחד דרך SABO.',
                        'ניהול קשרי עבודה מול מפרסמים.',
                        'קבלת תשלום ישירות מהמפרסם, ללא עמלות תיווך.',
                    ],
                    'pricing' => [
                        'monthly' => [
                            'price_ils' => null,
                            'period_label' => 'ללא דמי מנוי',
                            'price_note' => '',
                            'discount_percent' => null,
                        ],
                        'yearly' => [
                            'price_ils' => null,
                            'period_label' => 'ללא דמי מנוי',
                            'price_note' => '',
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
                    'details_label' => 'לפירוט המלא',
                    'details_url' => '/shaliach#prices',
                    'features' => [
                        'כל האפשרויות במסלול הבסיסי, עם מכסות מורחבות.',
                        'שליחת עד 50 הצעות מחיר ביום במערכת',
                        'אפשרות לעבודה על עד 7 פרסומים ביום דרך SABO.',
                        'חיבורים קבועים עם עד 7 עסקים דרך SABO.',
                        'קבלת עד 25 משלוחים ביום מחיבורים קבועים.',
                        'גישה לסטטיסטיקות, נתוני פעילות ומעקב אחר תשלומים.',
                        'קבלת תשלום ישירות מהמפרסם, ללא עמלות תיווך.',
                    ],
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
            'customer_packages' => MarketingHomeSettings::needsFigmaCustomerPackages($current['customer_packages'])
                ? MarketingHomeSettings::figmaCustomerPackages()
                : $current['customer_packages'],
            'packages_section' => MarketingHomeSettings::PACKAGES_SECTION_DEFAULTS,
            'package_recommendation' => $current['package_recommendation']['label'] !== ''
                ? $current['package_recommendation']
                : [
                    'label' => 'מומלץ לרוב המשלוחים בעיר',
                    'min_ils' => 40,
                    'max_ils' => 90,
                    'disclaimer' => 'האומדן אינו התחייבות למחיר סופי.',
                ],
            // Figma 463:1680 does not show the launch promo unless backoffice enables it.
            'promo' => $current['promo']['title'] !== ''
                ? $current['promo']
                : MarketingHomeSettings::PROMO_DEFAULTS,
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
