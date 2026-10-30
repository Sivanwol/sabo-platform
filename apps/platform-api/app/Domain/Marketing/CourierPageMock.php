<?php

namespace App\Domain\Marketing;

/**
 * Temporary courier-page blocks until domain owns each one.
 *
 * Replace block-by-block once jobs, offers, profiles, and FAQ seeds ship.
 * Image paths are Next public URLs under /images/marketing/.
 */
final class CourierPageMock
{
    /**
     * @return array{
     *     how_it_works: array{steps: list<array<string, mixed>>},
     *     ad_preview: array{offers: list<array<string, string>>},
     *     work_dashboard: array<string, mixed>,
     *     deliveries_fallback: list<array<string, mixed>>,
     *     faq_highlights_fallback: list<array<string, mixed>>,
     *     faqs_fallback: list<array<string, mixed>>
     * }
     */
    public static function payload(): array
    {
        return [
            'how_it_works' => self::howItWorks(),
            'ad_preview' => self::adPreview(),
            'work_dashboard' => self::workDashboard(),
            'deliveries_fallback' => self::deliveriesFallback(),
            'faq_highlights_fallback' => self::faqHighlightsFallback(),
            'faqs_fallback' => self::faqsFallback(),
        ];
    }

    /**
     * @return array{steps: list<array<string, mixed>>}
     */
    private static function howItWorks(): array
    {
        return [
            'steps' => [
                [
                    'key' => 'register',
                    'title' => 'נרשמים כשליח',
                    'body' => 'נרשמים בחינם, משלימים פרופיל ומגדירים אזורי פעילות',
                    'card_title' => 'נרשמים כשליחים',
                    'card_body' => 'נרשמים בחינם, משלימים פרופיל ומגדירים אזורי פעילות, סוגי משלוחים ומחירים שמתאימים לכם.',
                    'cta_label' => 'הרשמה כשליח',
                    'options' => [
                        [
                            'label' => 'קבלן משלוחים',
                            'image_url' => '/images/marketing/how/option-contractor.png',
                        ],
                        [
                            'label' => 'חברת משלוחים',
                            'image_url' => '/images/marketing/how/option-company.png',
                        ],
                        [
                            'label' => 'שליח / נהג / מוביל פרטי',
                            'image_url' => '/images/marketing/how/option-private.png',
                        ],
                    ],
                ],
                [
                    'key' => 'offers',
                    'title' => 'שולחים הצעות מחיר',
                    'body' => 'מוצאים משלוחים מתאימים במערכת',
                    'card_title' => 'שולחים הצעות מחיר',
                    'card_body' => 'מוצאים משלוחים מתאימים במערכת ושולחים הצעות מחיר ישירות למפרסמים.',
                    'cta_label' => 'הרשמה כשליח',
                    'offer_label' => 'הצעה שלי',
                    'take_label' => 'לקיחת פרסום',
                    'send_offer_label' => 'שליחת ההצעה שלי',
                    // RTL grid fills right→left; order matches Figma 533:1972.
                    'ads' => [
                        [
                            'title' => 'איסוף בודד',
                            'pickup' => 'תל אביב',
                            'dropoff' => 'חולון',
                            'route_note' => null,
                            'price_ils' => 50,
                            'when_date' => 'היום',
                            'when_time' => '16:00',
                            'is_urgent' => true,
                            'package_count' => null,
                        ],
                        [
                            'title' => 'הובלה',
                            'pickup' => 'ראשון לציון',
                            'dropoff' => 'רחובות',
                            'route_note' => null,
                            'price_ils' => 120,
                            'when_date' => 'מחר',
                            'when_time' => '09:00',
                            'is_urgent' => false,
                            'package_count' => null,
                        ],
                        [
                            'title' => 'רשימת משלוחים',
                            'pickup' => null,
                            'dropoff' => null,
                            'route_note' => 'אזור המרכז | 12 חבילות',
                            'price_ils' => 320,
                            'when_date' => '12/10',
                            'when_time' => '09:00',
                            'is_urgent' => false,
                            'package_count' => 12,
                        ],
                        [
                            'title' => 'איסוף בודד',
                            'pickup' => 'תל אביב',
                            'dropoff' => 'חולון',
                            'route_note' => null,
                            'price_ils' => 90,
                            'when_date' => 'היום',
                            'when_time' => '18:00',
                            'is_urgent' => true,
                            'package_count' => null,
                        ],
                        [
                            'title' => 'הובלה',
                            'pickup' => null,
                            'dropoff' => null,
                            'route_note' => 'אזור המרכז | 12 חבילות',
                            'price_ils' => 220,
                            'when_date' => '16/09',
                            'when_time' => '09:00',
                            'is_urgent' => false,
                            'package_count' => 12,
                        ],
                        [
                            'title' => 'משלוח בודד',
                            'pickup' => 'תל אביב',
                            'dropoff' => 'חולון',
                            'route_note' => null,
                            'price_ils' => 50,
                            'when_date' => 'היום',
                            'when_time' => '12:00',
                            'is_urgent' => true,
                            'package_count' => null,
                        ],
                    ],
                ],
                [
                    'key' => 'earn',
                    'title' => 'מבצעים משלוח ומרוויחים',
                    'body' => 'לאחר אישור הצעה על ידי המפרסם',
                    'card_title' => 'מבצעים משלוח ומרוויחים',
                    'card_body' => 'לאחר אישור ההצעה על ידי המפרסם, מבצעים את המשלוח ומקבלים תשלום ישירות ממנו, ללא עמלות תיווך.',
                    'cta_label' => 'הרשמה כשליח',
                    'profile' => [
                        'name' => 'יעקוב כהן',
                        'bio' => 'שלום! אני יעקב, שליח עם ניסיון של כמה שנים בתחום. חשוב לי שכל משלוח יגיע בזמן, בצורה בטוחה ושלמה. עובד באזור תל אביב והמרכז, זמין גם למשלוחים דחופים.',
                        'rating' => 4.9,
                        'rating_count' => 38,
                        'extra_faces' => 35,
                        'vehicle' => 'מחסרית עד 3.5 טון',
                        'joined_label' => 'ותק במערכת',
                        'joined_date' => 'הצטרפות: 15.10.2026',
                        'photo_url' => '/images/marketing/figma/courier-yaakov.jpg',
                        'face_urls' => [
                            '/images/marketing/how/face-reviewer-1.png',
                            '/images/marketing/how/face-reviewer-2.png',
                            '/images/marketing/how/face-reviewer-3.png',
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array{offers: list<array<string, string>>}
     */
    private static function adPreview(): array
    {
        return [
            'offers' => [
                [
                    'name' => 'אורי מזרחי',
                    'trips' => '147 משלוחים',
                    'eta' => '17:00',
                    'weight' => '15 ק״ג',
                    'price' => '120',
                    'rating' => '4.9',
                ],
                [
                    'name' => 'יעקוב כהן',
                    'trips' => '147 משלוחים',
                    'eta' => '20:00',
                    'weight' => '15 ק״ג',
                    'price' => '95',
                    'rating' => '4.9',
                ],
                [
                    'name' => 'סאמר חדד',
                    'trips' => '310 משלוחים',
                    'eta' => '21:00',
                    'weight' => '15 ק״ג',
                    'price' => '60',
                    'rating' => '4.9',
                ],
                [
                    'name' => 'דנה לוי',
                    'trips' => '92 משלוחים',
                    'eta' => '18:30',
                    'weight' => '15 ק״ג',
                    'price' => '55',
                    'rating' => '4.8',
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function workDashboard(): array
    {
        return [
            'stats' => [
                [
                    'key' => 'rating',
                    'label' => 'דירוג ממוצע',
                    'value' => '4.8',
                    'note' => '+0.3 החודש',
                    'shekel' => false,
                ],
                [
                    'key' => 'published',
                    'label' => 'משלוחים ששולמו',
                    'value' => '138',
                    'note' => '+12 החודש',
                    'shekel' => false,
                ],
                [
                    'key' => 'active',
                    'label' => 'משלוחים פעילים',
                    'value' => '7',
                    'note' => 'בטיפול',
                    'shekel' => false,
                ],
                [
                    'key' => 'price',
                    'label' => 'הכנסה החודש',
                    'value' => '4,250',
                    'note' => '-5% מהחודש הקודם',
                    'shekel' => true,
                ],
            ],
            'monthly_chart' => [
                'title' => 'הכנסה לפי חודש',
                'points' => [
                    ['month_key' => 'aug', 'value' => 49],
                    ['month_key' => 'jul', 'value' => 70],
                    ['month_key' => 'jun', 'value' => 49],
                    ['month_key' => 'mar', 'value' => 70],
                    ['month_key' => 'feb', 'value' => 18],
                    ['month_key' => 'dec', 'value' => 70],
                ],
            ],
            'available_job' => [
                'id' => '#1231231',
                'from' => 'חיפה',
                'to' => 'תל אביב',
                'deadline' => 'עד היום 18:00',
                'weight' => '12 ק״ג',
                'amount' => '190',
            ],
            'upcoming_jobs' => [
                [
                    'badge' => 'red',
                    'day' => 'היום',
                    'time' => '15:30',
                    'from' => 'ירושלים',
                    'to' => 'תל אביב',
                    'deadline' => 'היום עד 16:00',
                    'weight' => '12 ק״ג',
                    'price' => '₪860.00',
                ],
                [
                    'badge' => 'dark',
                    'day' => 'מחר',
                    'time' => '19:00',
                    'from' => 'חיפה',
                    'to' => 'תל אביב',
                    'deadline' => 'עד מחר 20:00',
                    'weight' => '12 ק״ג',
                    'price' => '₪860.00',
                ],
                [
                    'badge' => 'gray',
                    'day' => '17.09',
                    'time' => '21:00',
                    'from' => 'אשדוד',
                    'to' => 'אילת',
                    'deadline' => 'עד 18.09 20:00',
                    'weight' => '2 ק״ג',
                    'price' => '₪1,860.00',
                ],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function deliveriesFallback(): array
    {
        return [
            [
                'id' => 'mock-1',
                'public_number' => 10482,
                'title' => 'משלוח בודד',
                'city' => 'חיפה',
                'pickup' => 'תל אביב',
                'destination' => 'חיפה',
                'compensation_amount_minor' => 14000,
                'compensation_currency' => 'ILS',
                'weight_kg' => 12,
                'deadline_label' => 'עד היום 18:00',
                'offers_label' => '4 הצעות התקבלו',
            ],
            [
                'id' => 'mock-2',
                'public_number' => 10482,
                'title' => 'משלוח בודד',
                'city' => 'ראשון לציון',
                'pickup' => 'ירושלים',
                'destination' => 'ראשון לציון',
                'compensation_amount_minor' => 14000,
                'compensation_currency' => 'ILS',
                'weight_kg' => 2,
                'deadline_label' => 'עד מחר 12:00',
                'offers_label' => '134 הצעות התקבלו',
            ],
            [
                'id' => 'mock-3',
                'public_number' => 10482,
                'title' => 'משלוח גדול',
                'city' => 'אשדוד',
                'pickup' => 'באר שבע',
                'destination' => 'אשדוד',
                'compensation_amount_minor' => 14000,
                'compensation_currency' => 'ILS',
                'weight_kg' => 12,
                'deadline_label' => 'יום א׳ בבוקר',
                'offers_label' => '4 הצעות התקבלו',
            ],
            [
                'id' => 'mock-4',
                'public_number' => 10482,
                'title' => 'משלוח בודד',
                'city' => 'חיפה',
                'pickup' => 'תל אביב',
                'destination' => 'חיפה',
                'compensation_amount_minor' => 14000,
                'compensation_currency' => 'ILS',
                'weight_kg' => 12,
                'deadline_label' => 'עד היום 18:00',
                'offers_label' => '4 הצעות התקבלו',
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function faqHighlightsFallback(): array
    {
        return [
            [
                'id' => -1,
                'question' => 'הפרטים שלי מוצגים פומבית?',
                'answer' => 'לא. הפרטים האישיים שלכם נשארים פרטיים ולא מוצגים באופן פומבי במערכת. רק המידע הנדרש לביצוע המשלוח נחשף בזמן ובמקום הרלוונטיים.',
                'image_url' => '/images/marketing/courier/faq-public.png',
            ],
            [
                'id' => -2,
                'question' => 'מי רואה את הפרטים שלי?',
                'answer' => 'רק משתמשים רלוונטיים לתהליך יכולים לראות את המידע הנדרש. פרטים נוספים נחשפים רק לאחר בחירת הצעה והתקדמות לביצוע המשלוח.',
                'image_url' => '/images/marketing/courier/faq-who-sees.png',
            ],
            [
                'id' => -3,
                'question' => 'מי אחראי מול הלקוח שלי?',
                'answer' => 'אתם נשארים בקשר עם הלקוח שלכם. SABO מחברת ביניכם לבין השליח או הנהג ומרכזת את תהליך המשלוח במקום אחד.',
                'image_url' => '/images/marketing/courier/faq-responsible.png',
            ],
            [
                'id' => -4,
                'question' => 'כמה זה עולה לי באמת?',
                'answer' => 'רואים את המחיר לפני שבוחרים. מקבלים הצעות, משווים ביניהן ובוחרים את זו שמתאימה לכם — בלי לנחש כמה המשלוח יעלה.',
                'image_url' => '/images/marketing/courier/faq-cost.png',
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function faqsFallback(): array
    {
        return [
            [
                'id' => -1,
                'question' => 'מה זה קרדיט ומתי בדיוק אני משלם עליו?',
                'answer' => 'קרדיט הוא יחידת החשיפה של הפרסום שלכם מול השליחים. הוא נגרע כשהפרסום מוצג לשליח.',
            ],
            [
                'id' => -2,
                'question' => 'כמה עולה לפרסם משלוח במערכת?',
                'answer' => 'פרסום בסיסי ניתן להתחיל ללא עלות. חבילות פרימיום זמינות לפי הצורך.',
            ],
            [
                'id' => -3,
                'question' => 'איך משלמים לשליח, ומי מנפיק חשבונית?',
                'answer' => 'התשלום לשליח מתבצע ישירות מולו. החשבונית מונפקת על ידי השליח או העסק שלו.',
            ],
            [
                'id' => -4,
                'question' => 'תוך כמה זמן מקבלים הצעות?',
                'answer' => 'ברוב המקרים מתקבלת הצעה ראשונה תוך דקות מהפרסום.',
            ],
            [
                'id' => -5,
                'question' => 'מה קורה אם השליח לא הגיע או שהמשלוח ניזוק?',
                'answer' => 'ניתן לדווח דרך האזור האישי. נלווה אתכם עד לסגירת הפנייה.',
            ],
            [
                'id' => -6,
                'question' => 'מה עושים אם לא קיבלתי אף הצעה?',
                'answer' => 'נסו להרחיב אזור או זמנים, או לפנות אלינו ונעזור להתאים את הפרסום.',
            ],
        ];
    }
}
