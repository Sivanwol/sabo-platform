<?php

namespace Database\Seeders;

use App\Enums\AdTypeKind;
use App\Enums\VehicleType;
use App\Models\AdType;
use App\Models\AdvertiserProfile;
use App\Models\Category;
use App\Models\City;
use App\Models\PublishedAd;
use App\Models\PublishedAdDestinationLocation;
use App\Models\PublishedAdPickupLocation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DemoPublishedAdSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        PublishedAd::query()->delete();

        $advertiserProfiles = $this->advertiserProfiles();
        $categories = Category::query()->get()->keyBy('slug');
        $cities = City::query()->get()->keyBy('name');
        $now = now();

        foreach ($this->ads() as $index => $adData) {
            $city = $cities->get($adData['city']) ?? $cities->first();
            $category = $categories->get($adData['category']) ?? $categories->get('other') ?? $categories->first();
            $advertiserProfile = $advertiserProfiles[$index % $advertiserProfiles->count()];
            $pickup = $adData['pickup'];
            $destinations = $adData['destinations'];

            $ad = PublishedAd::query()->updateOrCreate(
                ['public_number' => 300000 + $index + 1],
                [
                    'advertiser_profile_id' => $advertiserProfile->id,
                    'city_id' => $city?->id,
                    'category_id' => $category?->id,
                    'title' => $adData['title'],
                    'body' => $adData['body'],
                    'pickup_address' => $pickup['address_line'],
                    'destination_address' => $destinations[0]['address_line'],
                    'pickup_items' => $adData['items'],
                    'destinations' => collect($destinations)
                        ->map(fn (array $destination): array => [
                            'recipient_name' => $destination['recipient_name'],
                            'address' => $destination['address_line'],
                            'notes' => $destination['notes'],
                        ])
                        ->all(),
                    'total_pickup_weight_kg' => $adData['weight_kg'],
                    'is_fragile' => $adData['fragile'],
                    'delivery_count' => max(1, count($destinations)),
                    'allowed_vehicle_types' => $adData['vehicles'],
                    'custom_applicant_questions' => [
                        [
                            'key' => 'availability',
                            'label' => 'מתי אפשר להתחיל?',
                            'required' => true,
                        ],
                    ],
                    'payment_required' => true,
                    'payment_status' => 'not_required',
                    'is_internal' => false,
                    'weight' => $index < 6 ? 3 : ($index < 16 ? 2 : 1),
                    'status' => 'active',
                    'compensation_mode' => $adData['compensation_mode'],
                    'compensation_amount_minor' => $adData['amount_minor'],
                    'compensation_currency' => 'ILS',
                    'estimated_hours' => $adData['estimated_hours'],
                    'estimated_days' => $adData['estimated_days'],
                    'estimated_dropoffs' => count($destinations),
                    'starts_at' => $now->copy()->subHours(2),
                    'ends_at' => $now->copy()->addDays($adData['expires_in_days']),
                    'updated_at' => $now->copy()->subMinutes($index * 7),
                ],
            );

            $ad->pickupLocations()->delete();
            $ad->destinationLocations()->delete();

            PublishedAdPickupLocation::query()->create([
                'published_ad_id' => $ad->id,
                'sort_order' => 1,
                'contact_name' => $pickup['contact_name'],
                'city' => $pickup['city'],
                'street' => $pickup['street'],
                'address_line' => $pickup['address_line'],
                'window_start_time' => $adData['pickup_window'][0],
                'window_end_time' => $adData['pickup_window'][1],
                'notes' => $pickup['notes'],
            ]);

            foreach ($destinations as $destinationIndex => $destination) {
                PublishedAdDestinationLocation::query()->create([
                    'published_ad_id' => $ad->id,
                    'sort_order' => $destinationIndex + 1,
                    'recipient_name' => $destination['recipient_name'],
                    'city' => $destination['city'],
                    'street' => $destination['street'],
                    'address_line' => $destination['address_line'],
                    'window_start_time' => $adData['destination_windows'][$destinationIndex][0],
                    'window_end_time' => $adData['destination_windows'][$destinationIndex][1],
                    'notes' => $destination['notes'],
                ]);
            }
        }

        $this->seedMarketplaceKindSamples($advertiserProfiles, $cities);
    }

    /**
     * @param  Collection<int, AdvertiserProfile>  $advertiserProfiles
     * @param  Collection<string, City>  $cities
     */
    private function seedMarketplaceKindSamples(Collection $advertiserProfiles, Collection $cities): void
    {
        $profile = $advertiserProfiles->first();
        $city = $cities->first();

        if ($profile === null || $city === null) {
            return;
        }

        foreach (AdTypeKind::cases() as $kind) {
            // ponytail: firstOrCreate so re-seed doesn't trip ad_types_slug_unique
            $adType = AdType::query()->firstOrCreate(
                ['slug' => 'demo-'.$kind->value],
                [
                    'name' => $kind->label(),
                    'kind' => $kind,
                    'is_active' => true,
                    'is_public' => true,
                    'sort_order' => 50,
                ],
            );

            PublishedAd::factory()->create([
                'advertiser_profile_id' => $profile->id,
                'ad_type_id' => $adType->id,
                'city_id' => $city->id,
                'title' => 'דמו · '.$kind->label(),
                'status' => 'active',
                'starts_at' => now()->subHour(),
                'ends_at' => now()->addDays(3),
            ]);
        }
    }

    /**
     * @return Collection<int, AdvertiserProfile>
     */
    private function advertiserProfiles(): Collection
    {
        $profiles = AdvertiserProfile::query()->orderBy('id')->get();

        if ($profiles->isNotEmpty()) {
            return $profiles->values();
        }

        return AdvertiserProfile::factory()->count(3)->create()->values();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function ads(): array
    {
        $routes = [
            ['תל אביב', 'דרך מנחם בגין 132', 'רמת גן', 'רחוב ביאליק 12'],
            ['תל אביב - יפו', 'שדרות ירושלים 45', 'בת ים', 'רחוב בלפור 61'],
            ['רמת גן', 'רחוב זבוטינסקי 20', 'גבעתיים', 'רחוב כצנלסון 18'],
            ['פתח תקווה', 'רחוב הסיבים 18', 'בני ברק', 'רחוב רבי עקיבא 88'],
            ['ראשון לציון', 'רחוב רוטשילד 31', 'חולון', 'שדרות קוגל 44'],
            ['הרצליה', 'רחוב משכית 27', 'רעננה', 'רחוב אחוזה 112'],
            ['כפר סבא', 'רחוב ויצמן 50', 'נתניה', 'שדרות בנימין 21'],
            ['ירושלים', 'רחוב יפו 97', 'ירושלים', 'עמק רפאים 36'],
            ['חיפה', 'שדרות מוריה 58', 'חיפה', 'דרך העצמאות 84'],
            ['תל אביב', 'רחוב הארבעה 21', 'הרצליה', 'רחוב בן גוריון 9'],
        ];

        $scenarios = [
            ['מסעדות', 'restaurants', 'משלוח מגשי אירוח למשרד', 'איסוף מגשי אירוח מוכנים והגעה בזמן לפני ישיבת צוות.', [['name' => 'מגשי אירוח', 'quantity' => '6', 'weight_kg' => '12']], 12, false, [VehicleType::PrivateCar->value, VehicleType::SmallCommercial->value]],
            ['אלקטרוניקה', 'electronics', 'איסוף ציוד מחשוב עדין', 'מחשבים ומסכים ארוזים. נדרש טיפול עדין ואישור מסירה.', [['name' => 'מסכי מחשב', 'quantity' => '3', 'weight_kg' => '18']], 18, true, [VehicleType::PrivateCar->value, VehicleType::SmallCommercial->value]],
            ['מזון מהיר', 'fast-food', 'קו חלוקה מהיר לצהריים', 'איסוף שקיות אוכל חמות וחלוקה לשני יעדים קרובים.', [['name' => 'שקיות אוכל', 'quantity' => '14', 'weight_kg' => '9']], 9, false, [VehicleType::BicycleScooter->value, VehicleType::Motorcycle->value, VehicleType::PrivateCar->value]],
            ['אחר', 'other', 'מסירת מסמכים דחופה', 'מעטפות חתומות למסירה ידנית. מתאים לשליח קל ומהיר.', [['name' => 'מעטפות', 'quantity' => '8', 'weight_kg' => '1']], 1, false, [VehicleType::BicycleScooter->value, VehicleType::Motorcycle->value]],
            ['מסעדות', 'restaurants', 'איסוף מארזי קייטרינג ערב', 'מארזים סגורים למסירה לבניין משרדים עם שומר בכניסה.', [['name' => 'מארזי קייטרינג', 'quantity' => '10', 'weight_kg' => '20']], 20, false, [VehicleType::PrivateCar->value, VehicleType::SmallCommercial->value]],
            ['אלקטרוניקה', 'electronics', 'הובלת מדפסות קטנות', 'ציוד משרדי חדש באריזות מקוריות. נדרש רכב סגור.', [['name' => 'מדפסות', 'quantity' => '4', 'weight_kg' => '28']], 28, true, [VehicleType::SmallCommercial->value]],
            ['אחר', 'other', 'איסוף פרחים ומתנות', 'משלוח רגיש של זרים ומתנות לעובדים. אין להניח בשמש.', [['name' => 'זרים ומתנות', 'quantity' => '12', 'weight_kg' => '6']], 6, true, [VehicleType::PrivateCar->value]],
            ['מזון מהיר', 'fast-food', 'תגבור שליחויות ערב', 'כמה משלוחים קלים מאותה נקודת איסוף לאזור סמוך.', [['name' => 'מנות ארוזות', 'quantity' => '18', 'weight_kg' => '11']], 11, false, [VehicleType::BicycleScooter->value, VehicleType::Motorcycle->value]],
        ];

        $ads = [];

        for ($index = 0; $index < 40; $index++) {
            $route = $routes[$index % count($routes)];
            $scenario = $scenarios[$index % count($scenarios)];
            $hasSecondDestination = $index % 4 === 0;
            $pickupStartHour = 8 + ($index % 5);
            $destinationStartHour = $pickupStartHour + 2;
            $amountMinor = 9000 + (($index % 8) * 1500);
            $compensationMode = ['fixed', 'per_dropoff', 'hourly'][$index % 3];

            $destinations = [
                [
                    'recipient_name' => 'דלפק קבלה',
                    'city' => $route[2],
                    'street' => $route[3],
                    'address_line' => "{$route[3]}, {$route[2]}",
                    'notes' => $index % 2 === 0 ? 'נא להתקשר לפני הגעה' : 'מסירה לשומר בכניסה',
                ],
            ];

            if ($hasSecondDestination) {
                $secondCity = $routes[($index + 3) % count($routes)][2];
                $secondStreet = $routes[($index + 3) % count($routes)][3];
                $destinations[] = [
                    'recipient_name' => 'איש קשר נוסף',
                    'city' => $secondCity,
                    'street' => $secondStreet,
                    'address_line' => "{$secondStreet}, {$secondCity}",
                    'notes' => 'יעד נוסף באותו סבב',
                ];
            }

            $ads[] = [
                'city' => $route[0] === 'תל אביב' ? 'תל אביב - יפו' : $route[0],
                'category' => $scenario[1],
                'title' => $scenario[2].' #'.($index + 1),
                'body' => $scenario[3].' האיסוף והמסירה מוגדרים לפי חלונות זמן ברורים.',
                'items' => $scenario[4],
                'weight_kg' => $scenario[5],
                'fragile' => $scenario[6],
                'vehicles' => $scenario[7],
                'compensation_mode' => $compensationMode,
                'amount_minor' => $amountMinor,
                'estimated_hours' => $compensationMode === 'hourly' ? 2 + ($index % 3) : null,
                'estimated_days' => $index % 11 === 0 ? 2 : null,
                'expires_in_days' => 2 + ($index % 9),
                'pickup_window' => [$this->hour($pickupStartHour), $this->hour($pickupStartHour + 1)],
                'destination_windows' => collect($destinations)
                    ->map(fn (array $destination, int $destinationIndex): array => [
                        $this->hour($destinationStartHour + $destinationIndex),
                        $this->hour($destinationStartHour + $destinationIndex + 1),
                    ])
                    ->all(),
                'pickup' => [
                    'contact_name' => $scenario[0].' - תפעול',
                    'city' => $route[0],
                    'street' => $route[1],
                    'address_line' => "{$route[1]}, {$route[0]}",
                    'notes' => 'החבילות מוכנות ליד הקופה',
                ],
                'destinations' => $destinations,
            ];
        }

        return $ads;
    }

    private function hour(int $hour): string
    {
        return Carbon::createFromTime($hour)->format('H:i');
    }
}
