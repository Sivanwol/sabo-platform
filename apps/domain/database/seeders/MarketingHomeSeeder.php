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
            'customer_packages' => $current['customer_packages'] !== [] ? $current['customer_packages'] : [
                [
                    'title' => 'עסק מתקדם',
                    'subtitle' => 'בעלי עסקים, חברות שילוח, קבלני משלוחים וכל מי שזקוק לשירותי שילוח באופן קבוע.',
                    'featured' => true,
                    'badge_label' => 'הכי מקיף',
                    'cta_label' => 'לרכישת מנוי',
                    'details_label' => 'לפירוט המלא',
                    'details_url' => '/esek#prices',
                    'features' => [
                        'סוגי פרסום נוספים במערכת.',
                        'יותר חיבורים לעבודה קבועה עם שליחים ומובילים.',
                        'עד 100 משלוחים בכל פרסום.',
                        'קרדיט חינם לפרסום במערכת, המתחדש מדי חודש.',
                        'פרסום חינם מול שליחים נבחרים.',
                        'גישה לסטטיסטיקות, נתוני פעילות וניטור ביצועים.',
                    ],
                    'pricing' => [
                        'monthly' => [
                            'price_ils' => 349,
                            'period_label' => 'בחודש',
                            'price_note' => '',
                            'discount_percent' => null,
                        ],
                        'yearly' => [
                            'price_ils' => 3490,
                            'period_label' => 'בשנה',
                            'price_note' => '',
                            'discount_percent' => null,
                        ],
                    ],
                ],
                [
                    'title' => 'עסק בסיסי',
                    'subtitle' => 'למפרסם מזדמן ולאדם פרטי',
                    'cta_label' => 'הצטרפות',
                    'features' => [
                        'אפשרות לחיבור לעבודה משותפת וקבועה עם שליחים ומובילים, כולל קבלת נתוני המשלוח והפרטים הרלוונטיים.',
                        'עד 3 משלוחים בכל פרסום.',
                        'בנוסף, תקבלו קרדיט התחלתי בעת ההרשמה וקרדיט חודשי חינם לפרסום במערכת.',
                    ],
                    'pricing' => [
                        'monthly' => [
                            'price_ils' => null,
                            'period_label' => 'ללא דמי מנוי',
                            'price_note' => 'תשלום בקרדיטים · 3 ₪ לקרדיט',
                            'discount_percent' => null,
                        ],
                        'yearly' => [
                            'price_ils' => null,
                            'period_label' => 'ללא דמי מנוי',
                            'price_note' => 'תשלום בקרדיטים · 3 ₪ לקרדיט',
                            'discount_percent' => null,
                        ],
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
