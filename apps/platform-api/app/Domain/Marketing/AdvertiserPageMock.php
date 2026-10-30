<?php

namespace App\Domain\Marketing;

/**
 * Temporary advertiser-page blocks until domain owns each one.
 *
 * Couriers are keyed by id so offers, step-2 cards, and both profile
 * entry points always show the same photo and details for that id.
 * Image paths are Next public URLs under /images/marketing/.
 *
 * ponytail: mock city/vehicle search over this pool; upgrade to a domain
 * query over courier profiles by city and vehicle when that RPC exists.
 */
final class AdvertiserPageMock
{
    /**
     * @return array{
     *     how_it_works: array{steps: list<array<string, mixed>>},
     *     ad_preview: array{offers: list<array<string, mixed>>, closing: string},
     *     work_dashboard: array<string, mixed>,
     *     couriers: list<array<string, mixed>>,
     *     vehicle_types: list<array{id: string, label: string, icon_url: string}>,
     *     faq_highlights_fallback: list<array<string, mixed>>,
     *     faqs_fallback: list<array<string, mixed>>
     * }
     */
    public static function payload(): array
    {
        $couriers = self::couriers();

        return [
            'how_it_works' => self::howItWorks($couriers),
            'ad_preview' => self::adPreview($couriers),
            'work_dashboard' => self::workDashboard(),
            'couriers' => array_values($couriers),
            'vehicle_types' => self::vehicleTypes(),
            'faq_highlights_fallback' => self::faqHighlightsFallback(),
            'faqs_fallback' => self::faqsFallback(),
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function couriers(): array
    {
        $rows = [
            [
                'id' => 'adv-courier-uri',
                'name' => 'אורי מזרחי',
                'city' => 'תל אביב',
                'bio' => 'שלום! אני אורי, שליח עם ניסיון של כמה שנים בתחום. חשוב לי שכל משלוח יגיע בזמן, בצורה בטוחה ושלמה. עובד באזור תל אביב והמרכז, זמין גם למשלוחים דחופים.',
                // Figma 532:1383 / 586:* — distinct exported portraits per courier.
                'photo_url' => '/images/marketing/figma/courier-uri.jpg',
                'card_image_url' => '/images/marketing/figma/courier-uri.jpg',
                'profile_image_url' => '/images/marketing/figma/courier-uri.jpg',
                'vehicles' => ['private_car'],
                'vehicle_label' => 'רכב פרטי',
                'trips' => '147 משלוחים',
                'trips_count' => 147,
                'eta' => '17:00',
                'weight' => '20 ק״ג',
                'weight_label' => 'עד 20 ק״ג',
                'price' => '120',
                'rating' => '4.9',
                'rating_count' => 38,
                'extra_faces' => 35,
                'joined_label' => 'ותק במערכת',
                'joined_date' => 'הצטרפות: 12.03.2025',
                'work_area' => 'מרכז',
                'load_capacity' => 'עד 200 ק״ג',
                'hours' => [
                    ['key' => 'morning', 'label' => 'בוקר', 'range' => '06:00 - 12:00'],
                    ['key' => 'noon', 'label' => 'צהריים', 'range' => '12:00 - 18:00'],
                    ['key' => 'evening', 'label' => 'ערב', 'range' => '18:00 - 00:00'],
                ],
                'delivery_times' => [
                    ['key' => 'same_day', 'label' => 'היום', 'range' => 'תוך 4 שעות'],
                    ['key' => 'next_day', 'label' => 'מחר', 'range' => 'עד 18:00'],
                ],
                'shipment_types' => [
                    'משלוחים קלים \ קטנים',
                    'מסעדות ומזון מהיר',
                    'מוצרי צריכה ומזון',
                    'מוצרי טיפוח ופארם',
                ],
                'tenure_years' => 2,
                'face_urls' => [
                    '/images/marketing/how/face-reviewer-1.png',
                    '/images/marketing/how/face-reviewer-2.png',
                    '/images/marketing/how/face-reviewer-3.png',
                ],
            ],
            [
                'id' => 'adv-courier-yaakov',
                'name' => 'יעקוב כהן',
                'city' => 'תל אביב',
                'bio' => 'שלום! אני יעקב, שליח עם ניסיון של כמה שנים בתחום. חשוב לי שכל משלוח יגיע בזמן, בצורה בטוחה ושלמה. עובד באזור תל אביב והמרכז, זמין גם למשלוחים דחופים.',
                'photo_url' => '/images/marketing/figma/courier-yaakov.jpg',
                'card_image_url' => '/images/marketing/figma/courier-yaakov.jpg',
                'profile_image_url' => '/images/marketing/figma/courier-yaakov.jpg',
                'vehicles' => ['small_commercial'],
                'vehicle_label' => 'מסחרית עד 3.5 טון',
                'trips' => '147 משלוחים',
                'trips_count' => 147,
                'eta' => '20:00',
                'weight' => '10 ק״ג',
                'weight_label' => 'עד 10 ק״ג',
                'price' => '95',
                'rating' => '4.9',
                'rating_count' => 38,
                'extra_faces' => 35,
                'joined_label' => 'ותק במערכת',
                'joined_date' => 'הצטרפות: 15.10.2026',
                'work_area' => 'מרכז',
                'load_capacity' => 'עד 3.5 טון',
                'hours' => [
                    ['key' => 'morning', 'label' => 'בוקר', 'range' => '06:00 - 12:00'],
                    ['key' => 'noon', 'label' => 'צהריים', 'range' => '12:00 - 18:00'],
                    ['key' => 'evening', 'label' => 'ערב', 'range' => '18:00 - 00:00'],
                ],
                'delivery_times' => [
                    ['key' => 'same_day', 'label' => 'היום', 'range' => 'תוך 4 שעות'],
                    ['key' => 'next_day', 'label' => 'מחר', 'range' => 'עד 18:00'],
                ],
                'shipment_types' => [
                    'משלוחים קלים \ קטנים',
                    'מסעדות ומזון מהיר',
                    'מוצרי צריכה ומזון',
                    'מוצרי טיפוח ופארם',
                ],
                'tenure_years' => 3,
                'face_urls' => [
                    '/images/marketing/how/face-reviewer-1.png',
                    '/images/marketing/how/face-reviewer-2.png',
                    '/images/marketing/how/face-reviewer-3.png',
                ],
            ],
            [
                'id' => 'adv-courier-samar',
                'name' => 'סאמר חדד',
                'city' => 'חיפה',
                'bio' => 'שלום! אני סאמר, שליח עם ניסיון של כמה שנים בתחום. עובד באזור חיפה והצפון, זמין גם למשלוחים דחופים.',
                'photo_url' => '/images/marketing/figma/courier-samar.jpg',
                'card_image_url' => '/images/marketing/figma/courier-samar.jpg',
                'profile_image_url' => '/images/marketing/figma/courier-samar.jpg',
                'vehicles' => ['motorcycle'],
                'vehicle_label' => 'אופנוע',
                'trips' => '310 משלוחים',
                'trips_count' => 310,
                'eta' => '21:00',
                'weight' => '10 ק״ג',
                'weight_label' => 'עד 10 ק״ג',
                'price' => '60',
                'rating' => '4.9',
                'rating_count' => 52,
                'extra_faces' => 40,
                'joined_label' => 'ותק במערכת',
                'joined_date' => 'הצטרפות: 03.01.2024',
                'work_area' => 'צפון',
                'load_capacity' => 'עד 30 ק״ג',
                'hours' => [
                    ['key' => 'morning', 'label' => 'בוקר', 'range' => '06:00 - 12:00'],
                    ['key' => 'noon', 'label' => 'צהריים', 'range' => '12:00 - 18:00'],
                    ['key' => 'evening', 'label' => 'ערב', 'range' => '18:00 - 00:00'],
                ],
                'delivery_times' => [
                    ['key' => 'same_day', 'label' => 'היום', 'range' => 'תוך 3 שעות'],
                    ['key' => 'next_day', 'label' => 'מחר', 'range' => 'עד 16:00'],
                ],
                'shipment_types' => [
                    'משלוחים קלים \ קטנים',
                    'מסעדות ומזון מהיר',
                    'מוצרי טיפוח ופארם',
                ],
                'tenure_years' => 4,
                'face_urls' => [
                    '/images/marketing/how/face-reviewer-1.png',
                    '/images/marketing/how/face-reviewer-2.png',
                    '/images/marketing/how/face-reviewer-3.png',
                ],
            ],
            [
                'id' => 'adv-courier-dana',
                'name' => 'דנה לוי',
                'city' => 'ראשון לציון',
                'bio' => 'שלום! אני דנה, שליחה עם ניסיון של כמה שנים בתחום. עובדת באזור המרכז והשפלה, זמינה גם למשלוחים דחופים.',
                'photo_url' => '/images/marketing/figma/courier-dana.jpg',
                'card_image_url' => '/images/marketing/figma/courier-dana.jpg',
                'profile_image_url' => '/images/marketing/figma/courier-dana.jpg',
                'vehicles' => ['bicycle'],
                'vehicle_label' => 'אופניים',
                'trips' => '92 משלוחים',
                'trips_count' => 92,
                'eta' => '18:30',
                'weight' => '20 ק״ג',
                'weight_label' => 'עד 20 ק״ג',
                'price' => '55',
                'rating' => '4.8',
                'rating_count' => 24,
                'extra_faces' => 20,
                'joined_label' => 'ותק במערכת',
                'joined_date' => 'הצטרפות: 22.06.2025',
                'work_area' => 'שפלה',
                'load_capacity' => 'עד 25 ק״ג',
                'hours' => [
                    ['key' => 'morning', 'label' => 'בוקר', 'range' => '06:00 - 12:00'],
                    ['key' => 'noon', 'label' => 'צהריים', 'range' => '12:00 - 18:00'],
                    ['key' => 'evening', 'label' => 'ערב', 'range' => '18:00 - 00:00'],
                ],
                'delivery_times' => [
                    ['key' => 'same_day', 'label' => 'היום', 'range' => 'תוך 2 שעות'],
                    ['key' => 'next_day', 'label' => 'מחר', 'range' => 'עד 14:00'],
                ],
                'shipment_types' => [
                    'משלוחים קלים \ קטנים',
                    'מסעדות ומזון מהיר',
                    'מוצרי צריכה ומזון',
                ],
                'tenure_years' => 1,
                'face_urls' => [
                    '/images/marketing/how/face-reviewer-1.png',
                    '/images/marketing/how/face-reviewer-2.png',
                    '/images/marketing/how/face-reviewer-3.png',
                ],
            ],
            [
                'id' => 'adv-courier-noa',
                'name' => 'נועה ברק',
                'city' => 'ירושלים',
                'bio' => 'שלום! אני נועה, שליחה באזור ירושלים. זמינה למשלוחים קלים ובינוניים.',
                'photo_url' => '/images/marketing/figma/courier-samar.jpg',
                'card_image_url' => '/images/marketing/figma/courier-samar.jpg',
                'profile_image_url' => '/images/marketing/figma/courier-samar.jpg',
                'vehicles' => ['private_car'],
                'vehicle_label' => 'רכב פרטי',
                'trips' => '64 משלוחים',
                'trips_count' => 64,
                'eta' => '16:00',
                'weight' => '15 ק״ג',
                'weight_label' => 'עד 15 ק״ג',
                'price' => '85',
                'rating' => '4.7',
                'rating_count' => 18,
                'extra_faces' => 12,
                'joined_label' => 'ותק במערכת',
                'joined_date' => 'הצטרפות: 08.09.2025',
                'work_area' => 'ירושלים',
                'load_capacity' => 'עד 150 ק״ג',
                'hours' => [
                    ['key' => 'morning', 'label' => 'בוקר', 'range' => '06:00 - 12:00'],
                    ['key' => 'noon', 'label' => 'צהריים', 'range' => '12:00 - 18:00'],
                ],
                'delivery_times' => [
                    ['key' => 'same_day', 'label' => 'היום', 'range' => 'תוך 5 שעות'],
                ],
                'shipment_types' => [
                    'משלוחים קלים \ קטנים',
                    'מוצרי צריכה ומזון',
                ],
                'tenure_years' => 1,
                'face_urls' => [
                    '/images/marketing/how/face-reviewer-1.png',
                    '/images/marketing/how/face-reviewer-2.png',
                    '/images/marketing/how/face-reviewer-3.png',
                ],
            ],
            [
                'id' => 'adv-courier-amit',
                'name' => 'עמית שלו',
                'city' => 'תל אביב',
                'bio' => 'שלום! אני עמית, מוביל עם משאית באזור המרכז. מתמחה בהובלות כבדות.',
                'photo_url' => '/images/marketing/figma/courier-yaakov.jpg',
                'card_image_url' => '/images/marketing/figma/courier-yaakov.jpg',
                'profile_image_url' => '/images/marketing/figma/courier-yaakov.jpg',
                'vehicles' => ['truck_standard'],
                'vehicle_label' => 'משאית רגילה',
                'trips' => '210 משלוחים',
                'trips_count' => 210,
                'eta' => '19:00',
                'weight' => '500 ק״ג',
                'weight_label' => 'עד 500 ק״ג',
                'price' => '280',
                'rating' => '4.9',
                'rating_count' => 61,
                'extra_faces' => 48,
                'joined_label' => 'ותק במערכת',
                'joined_date' => 'הצטרפות: 01.02.2023',
                'work_area' => 'מרכז',
                'load_capacity' => 'עד 5 טון',
                'hours' => [
                    ['key' => 'morning', 'label' => 'בוקר', 'range' => '06:00 - 12:00'],
                    ['key' => 'noon', 'label' => 'צהריים', 'range' => '12:00 - 18:00'],
                ],
                'delivery_times' => [
                    ['key' => 'next_day', 'label' => 'מחר', 'range' => 'עד 12:00'],
                ],
                'shipment_types' => [
                    'הובלות',
                    'ריהוט',
                    'מוצרי צריכה ומזון',
                ],
                'tenure_years' => 5,
                'face_urls' => [
                    '/images/marketing/how/face-reviewer-1.png',
                    '/images/marketing/how/face-reviewer-2.png',
                    '/images/marketing/how/face-reviewer-3.png',
                ],
            ],
        ];

        $keyed = [];
        foreach ($rows as $row) {
            $keyed[(string) $row['id']] = $row;
        }

        return $keyed;
    }

    /**
     * @param  array<string, array<string, mixed>>  $couriers
     * @return array{steps: list<array<string, mixed>>}
     */
    private static function howItWorks(array $couriers): array
    {
        $offerCourierIds = [
            'adv-courier-uri',
            'adv-courier-yaakov',
            'adv-courier-samar',
            'adv-courier-dana',
        ];
        $chosenId = 'adv-courier-yaakov';
        $chosen = $couriers[$chosenId];

        return [
            'steps' => [
                [
                    'key' => 'register',
                    'title' => 'מפרסמים משלוח',
                    'body' => 'ממלאים פרטי משלוח, כתובת איסוף ויעד, ומפרסמים בלחיצה.',
                    'card_title' => 'מפרסמים משלוח',
                    'card_body' => 'ממלאים פרטי משלוח, כתובת איסוף ויעד, ומפרסמים בלחיצה.',
                    'cta_label' => 'פרסום משלוח',
                    'dialog_title' => 'איך אפשר לפרסם משלוח?',
                    'dialog_subtitle' => 'בחרו את סוג הפרסום שמתאים לכם',
                    // Figma 526:1867 — text-only option cards (no product images).
                    'options' => [
                        [
                            'label' => 'בודד',
                            'description' => 'משלוח בודד | הובלה בודדת | איסוף בודד',
                        ],
                        [
                            'label' => 'רשימת משלוחים',
                            'description' => 'רשימת משלוחים קלים | משאות כבדים - מערכת | רשימת איסופים',
                        ],
                        [
                            'label' => 'משרה',
                            'description' => 'מודעה למשרה קבועה | חלקית | פר משלוח | לפי שעה',
                        ],
                    ],
                ],
                [
                    'key' => 'offers',
                    'title' => 'מקבלים הצעות',
                    'body' => 'שליחים באזור שולחים הצעות עם מחיר, דירוג וזמן הגעה. אתם בוחרים את מי שמתאים לכם.',
                    'card_title' => 'מקבלים הצעות',
                    'card_body' => 'שליחים באזור שולחים הצעות עם מחיר, דירוג וזמן הגעה. אתם בוחרים את מי שמתאים לכם.',
                    'cta_label' => 'פרסום משלוח',
                    'dialog_title' => 'מקבלים הצעות',
                    'dialog_subtitle' => 'שליחים באזור שולחים הצעות',
                    'offer_courier_ids' => $offerCourierIds,
                ],
                [
                    'key' => 'earn',
                    'title' => 'בוחרים שליח ויוצאים לדרך',
                    'body' => 'משווים בין ההצעות, בוחרים את השליח שמתאים לכם — והמשלוח יוצא לדרך.',
                    'card_title' => 'בוחרים שליח ויוצאים לדרך',
                    'card_body' => 'משווים בין ההצעות, בוחרים את השליח שמתאים לכם — והמשלוח יוצא לדרך.',
                    'cta_label' => 'פרסום משלוח',
                    'chosen_courier_id' => $chosenId,
                    'profile' => [
                        'courier_id' => $chosenId,
                        'name' => $chosen['name'],
                        'bio' => $chosen['bio'],
                        'rating' => (float) $chosen['rating'],
                        'rating_count' => $chosen['rating_count'],
                        'extra_faces' => $chosen['extra_faces'],
                        'vehicle' => $chosen['vehicle_label'],
                        'joined_label' => $chosen['joined_label'],
                        'joined_date' => $chosen['joined_date'],
                        'photo_url' => $chosen['profile_image_url'],
                        'face_urls' => $chosen['face_urls'],
                    ],
                ],
            ],
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $couriers
     * @return array{offers: list<array<string, mixed>>, closing: string}
     */
    private static function adPreview(array $couriers): array
    {
        $order = [
            'adv-courier-uri',
            'adv-courier-yaakov',
            'adv-courier-samar',
            'adv-courier-dana',
        ];
        $offers = [];
        $lowestPrice = null;
        foreach ($order as $id) {
            $row = $couriers[$id];
            $price = (int) $row['price'];
            if ($lowestPrice === null || $price < $lowestPrice) {
                $lowestPrice = $price;
            }
            $offers[] = [
                'courier_id' => $id,
                'name' => $row['name'],
                'trips' => $row['trips'],
                'eta' => $row['eta'],
                'weight' => $row['weight_label'],
                'price' => (string) $row['price'],
                'rating' => $row['rating'],
                'photo_url' => $row['photo_url'],
                'lowest_price' => false,
                'courier_pending' => false,
            ];
        }
        foreach ($offers as &$offer) {
            $offer['lowest_price'] = (int) $offer['price'] === $lowestPrice;
        }
        unset($offer);
        // Figma shows one card without a chosen courier.
        $offers[1]['courier_pending'] = true;

        return [
            'offers' => $offers,
            'closing' => 'אתם בוחרים מחיר, דירוג וזמן — בלי עמלות תיווך.',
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
                    'note' => '+0.2 החודש',
                    'shekel' => false,
                ],
                [
                    'key' => 'published',
                    'label' => 'משלוחים שפורסמו',
                    'value' => '64',
                    'note' => '+8 החודש',
                    'shekel' => false,
                ],
                [
                    'key' => 'active',
                    'label' => 'משלוחים פעילים',
                    'value' => '5',
                    'note' => 'ממתינים להצעות',
                    'shekel' => false,
                ],
                [
                    'key' => 'price',
                    'label' => 'הוצאה החודש',
                    'value' => '2,180',
                    'note' => '-3% מהחודש הקודם',
                    'shekel' => true,
                ],
            ],
            'monthly_chart' => [
                'title' => 'הוצאה לפי חודש',
                'points' => [
                    ['month_key' => 'aug', 'value' => 42],
                    ['month_key' => 'jul', 'value' => 58],
                    ['month_key' => 'jun', 'value' => 35],
                    ['month_key' => 'mar', 'value' => 61],
                    ['month_key' => 'feb', 'value' => 28],
                    ['month_key' => 'dec', 'value' => 55],
                ],
            ],
            'available_job' => [
                'id' => '#204812',
                'from' => 'תל אביב',
                'to' => 'חולון',
                'deadline' => 'עד היום 18:00',
                'weight' => '8 ק״ג',
                'amount' => '95',
            ],
            'upcoming_jobs' => [
                [
                    'badge' => 'red',
                    'day' => 'היום',
                    'time' => '15:30',
                    'from' => 'תל אביב',
                    'to' => 'רמת גן',
                    'deadline' => 'היום עד 16:00',
                    'weight' => '6 ק״ג',
                    'price' => '₪120.00',
                ],
                [
                    'badge' => 'dark',
                    'day' => 'מחר',
                    'time' => '11:00',
                    'from' => 'חולון',
                    'to' => 'תל אביב',
                    'deadline' => 'עד מחר 14:00',
                    'weight' => '12 ק״ג',
                    'price' => '₪180.00',
                ],
                [
                    'badge' => 'gray',
                    'day' => '17.09',
                    'time' => '09:00',
                    'from' => 'ראשון לציון',
                    'to' => 'אשדוד',
                    'deadline' => 'עד 18.09 12:00',
                    'weight' => '20 ק״ג',
                    'price' => '₪240.00',
                ],
            ],
        ];
    }

    /**
     * @return list<array{id: string, label: string, icon_url: string}>
     */
    private static function vehicleTypes(): array
    {
        $labels = [
            'bicycle' => 'אופניים',
            'motorcycle' => 'אופנוע',
            'rickshaw' => 'ריקשה',
            'private_car' => 'רכב פרטי',
            'small_commercial' => 'מסחרי קטן',
            'small_commercial_cold' => 'מסחרי קטן עם קירור',
            'large_commercial' => 'מסחרי גדול',
            'large_commercial_cold' => 'מסחרי גדול עם קירור',
            'truck_standard' => 'משאית רגילה',
            'truck_double' => 'משאית כפולה',
            'truck_standard_cold' => 'משאית רגילה עם קירור',
            'truck_standard_ramp' => 'משאית רגילה עם רמפה',
            'truck_standard_cold_ramp' => 'משאית רגילה עם קירור ורמפה',
            'truck_double_cold_ramp' => 'משאית כפולה עם קירור ורמפה',
            'truck_double_ramp' => 'משאית כפולה עם רמפה',
            'truck_double_cold' => 'משאית כפולה עם קירור',
            'truck_crane_apartment' => 'משאית עם מנוף הובלת דירה',
            'truck_crane_cargo' => 'משאית עם מנוף הובלת מטענים',
        ];

        $types = [];
        foreach ($labels as $id => $label) {
            $types[] = [
                'id' => $id,
                'label' => $label,
                'icon_url' => self::vehicleIconUrl($id),
            ];
        }

        return $types;
    }

    private static function vehicleIconUrl(string $id): string
    {
        return match (true) {
            $id === 'bicycle' => '/images/marketing/ad-icon-bike.svg',
            $id === 'motorcycle', $id === 'rickshaw' => '/images/marketing/offer-vehicle.svg',
            str_starts_with($id, 'truck_') => '/images/marketing/offer-vehicle.svg',
            default => '/images/marketing/ad-icon-car.svg',
        };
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
                'answer' => 'רק שליחים שמגישים הצעה רואים את פרטי האיסוף והמסירה הנדרשים. פרטים נוספים נחשפים רק לאחר בחירת הצעה.',
                'image_url' => '/images/marketing/courier/faq-who-sees.png',
            ],
            [
                'id' => -3,
                'question' => 'מי אחראי מול הלקוח שלי?',
                'answer' => 'אתם נשארים בקשר עם הלקוח שלכם. SABO מחברת ביניכם לבין השליח ומרכזת את תהליך המשלוח במקום אחד.',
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
