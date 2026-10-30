<?php

namespace App\Support;

use App\Enums\BillingPeriod;
use App\Models\ApplicationSetting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class MarketingHomeSettings
{
    public const KEY = 'marketing.home';

    public const CAROUSEL_INTERVALS = [15, 20, 40];

    public const PROMO_PERIODS = ['monthly', 'yearly', 'both'];

    /**
     * Copy shown above the package cards when the back office has not set its own.
     *
     * @var array{heading: string, subheading: string, vat_note: string, monthly_label: string, yearly_label: string, default_period: string}
     */
    public const PACKAGES_SECTION_DEFAULTS = [
        'heading' => 'כמה זה עולה?',
        'subheading' => 'הכל גלוי מראש',
        'vat_note' => 'המחיר אינו כולל מע״מ',
        'monthly_label' => 'חודשי',
        'yearly_label' => 'שנתי',
        'default_period' => 'monthly',
    ];

    /**
     * @var array{enabled: bool, title: string, subtitle: string, period: string}
     */
    public const PROMO_DEFAULTS = [
        'enabled' => false,
        'title' => '',
        'subtitle' => '',
        'period' => 'yearly',
    ];

    /**
     * Figma 463:1680 customer plans. Used when settings are empty or still hold the
     * legacy single-card placeholder (עסק בסיסי / ₪990 / התחל עכשיו).
     *
     * @return list<array<string, mixed>>
     */
    public static function figmaCustomerPackages(): array
    {
        return [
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
        ];
    }

    /**
     * True when packages are empty or still the pre-Figma 1-card seed.
     *
     * @param  list<array<string, mixed>>|mixed  $packages
     */
    public static function needsFigmaCustomerPackages(mixed $packages): bool
    {
        if (! is_array($packages) || $packages === []) {
            return true;
        }

        if (count($packages) !== 1 || ! is_array($packages[0] ?? null)) {
            return false;
        }

        $only = $packages[0];
        $title = trim((string) ($only['title'] ?? ''));
        $subtitle = trim((string) ($only['subtitle'] ?? ''));
        $cta = trim((string) ($only['cta_label'] ?? ''));
        $monthly = is_array($only['pricing']['monthly'] ?? null) ? $only['pricing']['monthly'] : [];
        $price = $monthly['price_ils'] ?? $only['price_ils'] ?? null;

        return $title === 'עסק בסיסי'
            && (
                $subtitle === 'לעסקים'
                || $cta === 'התחל עכשיו'
                || (is_numeric($price) && (int) $price === 990)
            );
    }

    /**
     * @return array{
     *     contact_email: string|null,
     *     contact_phone: string|null,
     *     carousel_interval_seconds: int,
     *     courier_packages: list<array<string, mixed>>,
     *     customer_packages: list<array<string, mixed>>,
     *     packages_section: array{heading: string, subheading: string, vat_note: string, monthly_label: string, yearly_label: string, default_period: string},
     *     package_recommendation: array{label: string, min_ils: int|null, max_ils: int|null, disclaimer: string},
     *     promo: array{enabled: bool, title: string, subtitle: string, period: string}
     * }
     */
    public function values(): array
    {
        $stored = $this->storedValues();
        $customerPackages = $stored['customer_packages'] ?? [];
        if (self::needsFigmaCustomerPackages($customerPackages)) {
            $customerPackages = self::figmaCustomerPackages();
        }

        return [
            'contact_email' => $this->nullableString($stored['contact_email'] ?? null),
            'contact_phone' => $this->nullableString($stored['contact_phone'] ?? null),
            'carousel_interval_seconds' => $this->carouselInterval($stored['carousel_interval_seconds'] ?? 20),
            'courier_packages' => $this->packages($stored['courier_packages'] ?? []),
            'customer_packages' => $this->packages($customerPackages),
            'packages_section' => $this->packagesSection($stored['packages_section'] ?? []),
            'package_recommendation' => $this->recommendation($stored['package_recommendation'] ?? []),
            'promo' => $this->promo($stored['promo'] ?? []),
        ];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function save(array $values, mixed $updatedBy = null): ApplicationSetting
    {
        $interval = (int) ($values['carousel_interval_seconds'] ?? 20);

        if (! in_array($interval, self::CAROUSEL_INTERVALS, true)) {
            throw ValidationException::withMessages([
                'carousel_interval_seconds' => __('admin.messages.marketing_carousel_interval_invalid'),
            ]);
        }

        $setting = ApplicationSetting::query()->firstOrNew(['key' => self::KEY]);
        $current = is_array($setting->value) ? $setting->value : [];
        // Contact moved to PlatformSettings / general settings; keep legacy keys for the bridge.
        $setting->value = [
            'contact_email' => array_key_exists('contact_email', $values)
                ? $this->nullableString($values['contact_email'] ?? null)
                : $this->nullableString($current['contact_email'] ?? null),
            'contact_phone' => array_key_exists('contact_phone', $values)
                ? $this->nullableString($values['contact_phone'] ?? null)
                : $this->nullableString($current['contact_phone'] ?? null),
            'carousel_interval_seconds' => $interval,
            'courier_packages' => $this->packages($values['courier_packages'] ?? []),
            'customer_packages' => $this->packages($values['customer_packages'] ?? []),
            'packages_section' => $this->packagesSection($values['packages_section'] ?? []),
            'package_recommendation' => $this->recommendation($values['package_recommendation'] ?? []),
            'promo' => $this->promo($values['promo'] ?? []),
        ];
        $setting->updated_by_user_id = $updatedBy?->id;
        $setting->save();

        return $setting;
    }

    /**
     * @return array<string, mixed>
     */
    private function storedValues(): array
    {
        if (! Schema::hasTable((new ApplicationSetting)->getTable())) {
            return [];
        }

        return ApplicationSetting::query()->where('key', self::KEY)->first()?->value ?? [];
    }

    private function nullableString(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed === '' ? null : $trimmed;
    }

    private function carouselInterval(mixed $value): int
    {
        $interval = (int) $value;

        return in_array($interval, self::CAROUSEL_INTERVALS, true) ? $interval : 20;
    }

    /**
     * @return array{heading: string, subheading: string, vat_note: string, monthly_label: string, yearly_label: string, default_period: string}
     */
    private function packagesSection(mixed $section): array
    {
        $data = is_array($section) ? $section : [];
        $normalized = [];

        foreach (self::PACKAGES_SECTION_DEFAULTS as $key => $default) {
            $value = trim((string) ($data[$key] ?? ''));
            $normalized[$key] = $value === '' ? $default : $value;
        }

        if (! in_array($normalized['default_period'], BillingPeriod::values(), true)) {
            $normalized['default_period'] = BillingPeriod::Monthly->value;
        }

        return $normalized;
    }

    /**
     * @return array{enabled: bool, title: string, subtitle: string, period: string}
     */
    private function promo(mixed $promo): array
    {
        $data = is_array($promo) ? $promo : [];
        $period = trim((string) ($data['period'] ?? self::PROMO_DEFAULTS['period']));

        if (! in_array($period, self::PROMO_PERIODS, true)) {
            $period = self::PROMO_DEFAULTS['period'];
        }

        return [
            'enabled' => (bool) ($data['enabled'] ?? false),
            'title' => trim((string) ($data['title'] ?? '')),
            'subtitle' => trim((string) ($data['subtitle'] ?? '')),
            'period' => $period,
        ];
    }

    /**
     * Each package carries its own monthly and yearly price block. Packages saved before
     * billing periods existed keep their flat price fields, which read back as monthly.
     *
     * @return list<array<string, mixed>>
     */
    private function packages(mixed $packages): array
    {
        if (! is_array($packages)) {
            return [];
        }

        $normalized = [];

        foreach (array_values($packages) as $package) {
            if (! is_array($package)) {
                continue;
            }

            $title = trim((string) ($package['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $features = collect($package['features'] ?? [])
                ->map(function (mixed $feature): string {
                    if (is_array($feature)) {
                        return trim((string) ($feature['feature'] ?? $feature['text'] ?? $feature['value'] ?? reset($feature) ?: ''));
                    }

                    return trim((string) $feature);
                })
                ->filter()
                ->values()
                ->all();

            $normalized[] = [
                'title' => $title,
                'subtitle' => trim((string) ($package['subtitle'] ?? '')),
                'featured' => (bool) ($package['featured'] ?? false),
                'badge_label' => trim((string) ($package['badge_label'] ?? '')),
                'features' => $features,
                'cta_label' => trim((string) ($package['cta_label'] ?? '')),
                'details_label' => trim((string) ($package['details_label'] ?? '')),
                'details_url' => trim((string) ($package['details_url'] ?? '')),
                'pricing' => $this->pricing($package),
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>  $package
     * @return array{monthly: array{price_ils: int|null, period_label: string, price_note: string, discount_percent: int|null}, yearly: array{price_ils: int|null, period_label: string, price_note: string, discount_percent: int|null}}
     */
    private function pricing(array $package): array
    {
        $pricing = is_array($package['pricing'] ?? null) ? $package['pricing'] : [];

        if (! array_key_exists(BillingPeriod::Monthly->value, $pricing)) {
            $pricing[BillingPeriod::Monthly->value] = [
                'price_ils' => $package['price_ils'] ?? null,
                'period_label' => $package['period_label'] ?? '',
                'price_note' => $package['price_note'] ?? '',
                'discount_percent' => $package['discount_percent'] ?? null,
            ];
        }

        return [
            BillingPeriod::Monthly->value => $this->priceBlock($pricing[BillingPeriod::Monthly->value] ?? [], BillingPeriod::Monthly),
            BillingPeriod::Yearly->value => $this->priceBlock($pricing[BillingPeriod::Yearly->value] ?? [], BillingPeriod::Yearly),
        ];
    }

    /**
     * @return array{price_ils: int|null, period_label: string, price_note: string, discount_percent: int|null}
     */
    private function priceBlock(mixed $block, BillingPeriod $period): array
    {
        $data = is_array($block) ? $block : [];
        $price = $data['price_ils'] ?? null;
        $priceIls = is_numeric($price) ? (int) $price : null;
        $periodLabel = trim((string) ($data['period_label'] ?? ''));
        $discount = $data['discount_percent'] ?? null;
        $discountPercent = is_numeric($discount) ? max(0, min(100, (int) $discount)) : null;

        if ($discountPercent === 0) {
            $discountPercent = null;
        }

        return [
            'price_ils' => $priceIls,
            'period_label' => $periodLabel === '' && $priceIls !== null ? $period->defaultPeriodLabel() : $periodLabel,
            'price_note' => trim((string) ($data['price_note'] ?? '')),
            'discount_percent' => $discountPercent,
        ];
    }

    /**
     * @return array{label: string, min_ils: int|null, max_ils: int|null, disclaimer: string}
     */
    private function recommendation(mixed $recommendation): array
    {
        $data = is_array($recommendation) ? $recommendation : [];
        $min = $data['min_ils'] ?? null;
        $max = $data['max_ils'] ?? null;

        return [
            'label' => trim((string) ($data['label'] ?? '')),
            'min_ils' => is_numeric($min) ? (int) $min : null,
            'max_ils' => is_numeric($max) ? (int) $max : null,
            'disclaimer' => trim((string) ($data['disclaimer'] ?? '')),
        ];
    }
}
