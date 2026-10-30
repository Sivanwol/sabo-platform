<?php

namespace App\Domain\Marketing;

use App\Domain\Files\FileStorage;
use Throwable;

/**
 * Turns domain marketing payloads into the flat JSON shape Next expects.
 */
final class MarketingPayloadPresenter
{
    public function __construct(private readonly FileStorage $files) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function present(array $payload): array
    {
        $shared = is_array($payload['shared'] ?? null) ? $payload['shared'] : $payload;

        $faqs = array_map(fn (array $faq): array => $this->presentFaq($faq), array_values(array_filter(
            (array) ($payload['faqs'] ?? []),
            'is_array',
        )));
        $highlights = array_map(fn (array $faq): array => $this->presentFaq($faq), array_values(array_filter(
            (array) ($payload['faq_highlights'] ?? []),
            'is_array',
        )));

        $flat = [
            'contact' => [
                'email' => $this->nullableString($shared['contact_email'] ?? null),
                'phone' => $this->nullableString($shared['contact_phone'] ?? null),
                'whatsapp' => $this->nullableString($shared['contact_whatsapp'] ?? $shared['contact_phone'] ?? null),
            ],
            'carousel_interval_seconds' => (int) ($shared['carousel_interval_seconds'] ?? 20),
            'packages' => [
                'courier' => $this->presentPackages((array) ($shared['courier_packages'] ?? [])),
                'customer' => $this->presentPackages((array) ($shared['customer_packages'] ?? [])),
                'section' => $this->presentSection((array) ($shared['packages_section'] ?? [])),
                'recommendation' => $this->presentRecommendationStrip((array) ($shared['package_recommendation'] ?? [])),
            ],
            'promo' => $this->presentPromo((array) ($shared['promo'] ?? [])),
            'faqs' => $faqs,
            'recommendations' => array_map(
                fn (array $row): array => $this->presentPublicRecommendation($row),
                array_values(array_filter((array) ($shared['recommendations'] ?? []), 'is_array')),
            ),
            'cities' => array_map(fn (array $city): array => [
                'id' => (int) ($city['id'] ?? 0),
                'name' => (string) ($city['name'] ?? ''),
                'lat' => $this->nullableFloat($city['lat'] ?? null),
                'lng' => $this->nullableFloat($city['lng'] ?? null),
            ], array_values(array_filter((array) ($shared['cities'] ?? []), 'is_array'))),
            'deliveries' => $this->presentDeliveries((array) ($shared['deliveries'] ?? [])),
            'couriers' => array_map(
                fn (array $row): array => $this->presentCourier($row),
                array_values(array_filter((array) ($shared['couriers'] ?? []), 'is_array')),
            ),
            'filters' => [
                'city_id' => filled($shared['filter_city_id'] ?? null) ? (int) $shared['filter_city_id'] : null,
                'q' => $this->nullableString($shared['filter_q'] ?? null),
            ],
        ];

        if ($highlights !== []) {
            $flat['faq_highlights'] = $highlights;
        }

        return $flat;
    }

    /**
     * @param  array<string, mixed>  $faq
     * @return array<string, mixed>
     */
    private function presentFaq(array $faq): array
    {
        return [
            'id' => (int) ($faq['id'] ?? 0),
            'question' => (string) ($faq['question'] ?? ''),
            'answer' => (string) ($faq['answer'] ?? ''),
            'image_url' => $this->urlOrNull($faq['image_file_id'] ?? null),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $packages
     * @return list<array<string, mixed>>
     */
    private function presentPackages(array $packages): array
    {
        $out = [];
        foreach ($packages as $package) {
            if (! is_array($package)) {
                continue;
            }
            $pricing = is_array($package['pricing'] ?? null) ? $package['pricing'] : [
                'monthly' => [
                    'price_ils' => isset($package['price_ils']) ? (int) $package['price_ils'] : null,
                    'period_label' => (string) ($package['period_label'] ?? ''),
                    'price_note' => (string) ($package['price_note'] ?? ''),
                ],
                'yearly' => [
                    'price_ils' => null,
                    'period_label' => '',
                    'price_note' => '',
                ],
            ];
            $out[] = [
                'title' => (string) ($package['title'] ?? ''),
                'subtitle' => (string) ($package['subtitle'] ?? ''),
                'featured' => (bool) ($package['featured'] ?? false),
                'badge_label' => (string) ($package['badge_label'] ?? ''),
                'features' => array_values(array_map('strval', (array) ($package['features'] ?? []))),
                'cta_label' => (string) ($package['cta_label'] ?? ''),
                'details_label' => (string) ($package['details_label'] ?? ''),
                'details_url' => (string) ($package['details_url'] ?? ''),
                'pricing' => [
                    'monthly' => $this->priceBlock((array) ($pricing['monthly'] ?? [])),
                    'yearly' => $this->priceBlock((array) ($pricing['yearly'] ?? [])),
                ],
            ];
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $block
     * @return array{
     *     price_ils: int|null,
     *     period_label: string,
     *     price_note: string,
     *     discount_percent: int|null,
     *     final_price_ils: int|null,
     *     original_price_ils: int|null
     * }
     */
    private function priceBlock(array $block): array
    {
        $price = $block['price_ils'] ?? null;
        $original = is_numeric($price) ? (int) $price : null;
        $discountRaw = $block['discount_percent'] ?? null;
        $discount = is_numeric($discountRaw) ? max(0, min(100, (int) $discountRaw)) : null;

        if ($discount === 0) {
            $discount = null;
        }

        $final = $original;
        $struckOriginal = null;

        if ($original !== null && $discount !== null) {
            $final = (int) round($original * (100 - $discount) / 100);
            $struckOriginal = $original;
        }

        return [
            'price_ils' => $original,
            'period_label' => (string) ($block['period_label'] ?? ''),
            'price_note' => (string) ($block['price_note'] ?? ''),
            'discount_percent' => $discount,
            'final_price_ils' => $final,
            'original_price_ils' => $struckOriginal,
        ];
    }

    /**
     * @param  array<string, mixed>  $promo
     * @return array{enabled: bool, title: string, subtitle: string, period: string}
     */
    private function presentPromo(array $promo): array
    {
        $period = (string) ($promo['period'] ?? 'yearly');

        if (! in_array($period, ['monthly', 'yearly', 'both'], true)) {
            $period = 'yearly';
        }

        return [
            'enabled' => (bool) ($promo['enabled'] ?? false),
            'title' => (string) ($promo['title'] ?? ''),
            'subtitle' => (string) ($promo['subtitle'] ?? ''),
            'period' => $period,
        ];
    }

    /**
     * @param  array<string, mixed>  $section
     * @return array<string, mixed>
     */
    private function presentSection(array $section): array
    {
        return [
            'heading' => (string) ($section['heading'] ?? ''),
            'subheading' => (string) ($section['subheading'] ?? ''),
            'vat_note' => (string) ($section['vat_note'] ?? ''),
            'monthly_label' => (string) ($section['monthly_label'] ?? ''),
            'yearly_label' => (string) ($section['yearly_label'] ?? ''),
            'default_period' => (string) ($section['default_period'] ?? 'monthly'),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function presentRecommendationStrip(array $row): array
    {
        $min = $row['min_ils'] ?? null;
        $max = $row['max_ils'] ?? null;

        return [
            'label' => (string) ($row['label'] ?? ''),
            'min_ils' => is_numeric($min) ? (int) $min : null,
            'max_ils' => is_numeric($max) ? (int) $max : null,
            'disclaimer' => (string) ($row['disclaimer'] ?? ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function presentPublicRecommendation(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'body' => (string) ($row['body'] ?? ''),
            'name' => (string) ($row['name'] ?? ''),
            'type' => (string) ($row['type'] ?? ''),
            'title' => (string) ($row['title'] ?? ''),
            'logo_url' => $this->urlOrNull($row['logo_file_id'] ?? null) ?? ($row['logo_url'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $deliveries
     * @return array<string, mixed>
     */
    private function presentDeliveries(array $deliveries): array
    {
        return [
            'active_count' => (int) ($deliveries['active_count'] ?? 0),
            'cities' => array_map(fn (array $city): array => [
                'id' => (int) ($city['id'] ?? 0),
                'name' => (string) ($city['name'] ?? ''),
            ], array_values(array_filter((array) ($deliveries['cities'] ?? []), 'is_array'))),
            'locations' => array_values(array_map('strval', (array) ($deliveries['locations'] ?? []))),
            'items' => array_map(fn (array $item): array => [
                // UUID v7 ads start with digits; (int) collapses them to the same number.
                'id' => (string) ($item['id'] ?? ''),
                'public_number' => $item['public_number'] ?? '',
                'title' => (string) ($item['title'] ?? ''),
                'city' => $this->nullableString($item['city'] ?? null),
                'pickup' => $this->nullableString($item['pickup'] ?? null),
                'destination' => $this->nullableString($item['destination'] ?? null),
                'compensation_amount_minor' => (int) ($item['compensation_amount_minor'] ?? 0),
                'compensation_currency' => (string) ($item['compensation_currency'] ?? 'ILS'),
                'weight_kg' => $item['weight_kg'] ?? null,
            ], array_values(array_filter((array) ($deliveries['items'] ?? []), 'is_array'))),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function presentCourier(array $row): array
    {
        return [
            'id' => (string) ($row['id'] ?? ''),
            'name' => (string) ($row['name'] ?? ''),
            'city' => $this->nullableString($row['city'] ?? null),
            'bio' => (string) ($row['bio'] ?? ''),
            'profile_image_url' => $this->urlOrNull($row['profile_image_file_id'] ?? null) ?? ($row['profile_image_url'] ?? null),
            'vehicles' => array_values(array_map('strval', (array) ($row['vehicles'] ?? []))),
        ];
    }

    private function urlOrNull(mixed $id): ?string
    {
        $id = trim((string) ($id ?? ''));
        if ($id === '') {
            return null;
        }
        try {
            return $this->files->url($id);
        } catch (Throwable) {
            return null;
        }
    }

    private function nullableString(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed === '' ? null : $trimmed;
    }

    private function nullableFloat(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_numeric($value)) {
            return null;
        }

        return (float) $value;
    }
}
