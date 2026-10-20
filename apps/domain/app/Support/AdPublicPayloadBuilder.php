<?php

namespace App\Support;

use App\Enums\AdTypeKind;
use App\Enums\VehicleType;
use App\Models\AdvertiserProfile;
use App\Models\PublishedAd;
use App\Models\PublishedAdDestinationLocation;
use App\Models\PublishedAdPickupLocation;
use Illuminate\Support\Str;

class AdPublicPayloadBuilder
{
    /**
     * @return array<string, mixed>
     */
    public function build(PublishedAd $ad): array
    {
        $cityNames = array_values(array_filter([(string) $ad->city?->name]));
        $kind = $ad->kind();

        return [
            'id' => $ad->id,
            'kind' => $kind->value,
            'kind_label' => $kind->label(),
            'support_code' => $ad->support_code,
            'display_name' => $ad->advertiserProfile?->display_name ?? __('platform.board.unknown_advertiser'),
            'title' => $ad->title,
            'description' => str($ad->body)->squish()->limit(180)->toString(),
            'pickup_locations' => $this->pickupLocationPayload($ad, $cityNames),
            'destination_locations' => $this->destinationLocationPayload($ad, $cityNames),
            'pickup' => $this->pickupLocationPayload($ad, $cityNames)[0]['address_line'] ?? __('platform.board.flexible_city'),
            'destination' => $this->publicDestinationLabel($ad, $cityNames),
            'destination_addresses' => $this->destinationAddresses($ad, $cityNames),
            'category' => $this->categoryPayload($ad),
            'category_label' => $this->categoryPayload($ad)['name'],
            'payment_summary' => $this->paymentSummary($ad),
            'compensation' => $this->compensationPayload($ad),
            'has_multiple_destinations' => $this->hasMultipleDestinations($ad, $cityNames),
            'full_message' => $this->fullMessage($ad, $cityNames),
            'application_count' => $ad->application_count ?? $ad->applicantLeads()->whereIn('status', ['pending', 'accepted'])->count(),
            'expires_label' => $ad->ends_at?->diffForHumans() ?? __('platform.board.no_expiry'),
            'closes_within_hour' => $ad->ends_at !== null && $ad->ends_at->isBetween(now(), now()->addHour()),
            'vehicle_types' => $ad->allowed_vehicle_types ?: VehicleType::currentIntegrationValues(),
            'required_vehicle_addons' => $ad->required_vehicle_addons ?? [],
            'promoted' => $ad->weight > 1 || $ad->is_internal,
            'city_names' => $cityNames,
            'apply_url' => route('ads.apply', $ad),
            'public_url' => route('ads.show', [
                'publicCode' => $ad->support_code,
                'slug' => Str::slug($ad->title) ?: 'ad',
            ]),
            'business_profile_url' => $this->businessProfileUrl($ad),
            'business_url' => $this->businessUrl($ad),
            'staff_actions' => null,
            'staff_context' => null,
            'source' => 'database',
            ...$this->kindSpecificPayload($ad, $kind),
            'pickup_items' => $kind->requiresCargo() ? $this->pickupItems($ad) : [],
            'total_pickup_weight_kg' => $kind->requiresCargo() ? $ad->total_pickup_weight_kg : null,
            'is_fragile' => $kind->requiresCargo() ? $ad->is_fragile : false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function kindSpecificPayload(PublishedAd $ad, AdTypeKind $kind): array
    {
        $payload = [];

        if ($kind->usesCityAllocations()) {
            $payload['city_allocations'] = $ad->cityAllocations
                ->map(fn ($allocation): array => [
                    'city' => $allocation->city?->name,
                    'quantity' => $allocation->quantity,
                    'price_minor' => $allocation->price_minor,
                    'kind' => $allocation->kind,
                ])
                ->values()
                ->all();
        }

        if ($kind === AdTypeKind::PickupList) {
            $payload['return_city'] = $ad->returnCity?->name;
            $payload['return_address_line'] = $ad->return_address_line;
            $payload['pickup_deadline_at'] = $ad->pickup_deadline_at?->toDateTimeString();
            $payload['return_deadline_at'] = $ad->return_deadline_at?->toDateTimeString();
        }

        if ($kind->isCourierHire()) {
            $payload['estimated_hours'] = $ad->estimated_hours;
            $payload['work_starts_at'] = $ad->work_starts_at?->toDateTimeString();
            $payload['work_ends_at'] = $ad->work_ends_at?->toDateTimeString();
            $payload['price_includes_vat'] = (bool) $ad->price_includes_vat;
            $payload['delivery_deadline_at'] = $ad->delivery_deadline_at?->toDateTimeString();
        }

        return $payload;
    }

    private function businessUrl(PublishedAd $ad): ?string
    {
        $profile = $ad->advertiserProfile;

        return $profile?->website_url ?: $profile?->facebook_url ?: $profile?->tiktok_url;
    }

    private function businessProfileUrl(PublishedAd $ad): ?string
    {
        $profile = $ad->advertiserProfile;

        if (! $profile instanceof AdvertiserProfile) {
            return null;
        }

        return route('businesses.show', [
            'publicNumber' => $profile->public_number,
            'slug' => Str::slug($profile->display_name ?? '') ?: 'business',
        ]);
    }

    private function paymentSummary(PublishedAd $ad): string
    {
        $amount = $this->formatMoney((int) $ad->compensation_amount_minor, $ad->compensation_currency);

        return match ($ad->compensation_mode) {
            'hourly' => $ad->estimated_days === null
                ? __('platform.board.payment_hourly', [
                    'amount' => $amount,
                    'hours' => $ad->estimated_hours === null ? __('platform.board.not_specified') : (float) $ad->estimated_hours,
                ])
                : __('platform.board.payment_hourly_with_days', [
                    'amount' => $amount,
                    'hours' => $ad->estimated_hours === null ? __('platform.board.not_specified') : (float) $ad->estimated_hours,
                    'days' => $ad->estimated_days,
                ]),
            'per_dropoff' => $ad->estimated_days === null
                ? __('platform.board.payment_per_dropoff', [
                    'amount' => $amount,
                    'dropoffs' => $ad->estimated_dropoffs ?? max(1, count($this->destinationAddresses($ad, []))),
                ])
                : __('platform.board.payment_per_dropoff_with_days', [
                    'amount' => $amount,
                    'dropoffs' => $ad->estimated_dropoffs ?? max(1, count($this->destinationAddresses($ad, []))),
                    'days' => $ad->estimated_days,
                ]),
            default => __('platform.board.payment_fixed', ['amount' => $amount]),
        };
    }

    /**
     * @return array{name: string, slug: string, icon_key: string, color_key: string}
     */
    private function categoryPayload(PublishedAd $ad): array
    {
        $category = $ad->category ?? $ad->advertiserProfile?->category;

        return [
            'name' => $category?->name ?? __('platform.board.category_other'),
            'slug' => $category?->slug ?? 'other',
            'icon_key' => $category?->icon_key ?? 'store',
            'color_key' => $category?->color_key ?? 'slate',
        ];
    }

    /**
     * @return array{mode: string, amount_minor: int, currency: string, summary: string, estimated_hours: float|null, estimated_days: int|null, estimated_dropoffs: int|null}
     */
    private function compensationPayload(PublishedAd $ad): array
    {
        return [
            'mode' => $ad->compensation_mode,
            'amount_minor' => (int) $ad->compensation_amount_minor,
            'currency' => $ad->compensation_currency,
            'summary' => $this->paymentSummary($ad),
            'estimated_hours' => $ad->estimated_hours === null ? null : (float) $ad->estimated_hours,
            'estimated_days' => $ad->estimated_days,
            'estimated_dropoffs' => $ad->estimated_dropoffs,
        ];
    }

    private function formatMoney(int $amountMinor, string $currency): string
    {
        $amount = number_format($amountMinor / 100, 0);

        return match ($currency) {
            'ILS' => '₪'.$amount,
            default => $amount.' '.$currency,
        };
    }

    /**
     * @param  array<int, string>  $cityNames
     */
    private function publicDestinationLabel(PublishedAd $ad, array $cityNames): string
    {
        if ($this->hasMultipleDestinations($ad, $cityNames)) {
            return __('platform.copy.ad_multiple_destinations');
        }

        return $this->destinationAddresses($ad, $cityNames)[0] ?? __('platform.board.flexible_destination');
    }

    /**
     * @param  array<int, string>  $cityNames
     * @return array<int, string>
     */
    private function destinationAddresses(PublishedAd $ad, array $cityNames): array
    {
        $normalizedDestinations = $ad->destinationLocations
            ->map(fn (PublishedAdDestinationLocation $location): string => $location->address_line)
            ->filter()
            ->values()
            ->all();

        if ($normalizedDestinations !== []) {
            return $normalizedDestinations;
        }

        $destinations = collect($ad->destinations ?? [])
            ->filter(fn (mixed $destination): bool => is_array($destination))
            ->map(fn (array $destination): ?string => filled($destination['address'] ?? null) ? (string) $destination['address'] : null)
            ->filter()
            ->values()
            ->all();

        if ($destinations !== []) {
            return $destinations;
        }

        if (filled($ad->destination_address)) {
            return [$ad->destination_address];
        }

        return array_values(array_slice($cityNames, 1));
    }

    /**
     * @param  array<int, string>  $cityNames
     * @return array<int, array<string, mixed>>
     */
    private function pickupLocationPayload(PublishedAd $ad, array $cityNames): array
    {
        $locations = $ad->pickupLocations
            ->map(fn (PublishedAdPickupLocation $location): array => [
                'contact_name' => $location->contact_name,
                'city' => $location->city,
                'street' => $location->street,
                'address_line' => $location->address_line,
                'window_start_time' => $this->displayTime($location->window_start_time),
                'window_end_time' => $this->displayTime($location->window_end_time),
                'notes' => $location->notes,
            ])
            ->values()
            ->all();

        if ($locations !== []) {
            return $locations;
        }

        $address = filled($ad->pickup_address) ? $ad->pickup_address : ($cityNames[0] ?? __('platform.board.flexible_city'));

        return [[
            'contact_name' => null,
            'city' => $this->cityFromAddress($address),
            'street' => $this->streetFromAddress($address),
            'address_line' => $address,
            'window_start_time' => null,
            'window_end_time' => null,
            'notes' => null,
        ]];
    }

    /**
     * @param  array<int, string>  $cityNames
     * @return array<int, array<string, mixed>>
     */
    private function destinationLocationPayload(PublishedAd $ad, array $cityNames): array
    {
        $locations = $ad->destinationLocations
            ->map(fn (PublishedAdDestinationLocation $location): array => [
                'recipient_name' => $location->recipient_name,
                'city' => $location->city,
                'street' => $location->street,
                'address_line' => $location->address_line,
                'window_start_time' => $this->displayTime($location->window_start_time),
                'window_end_time' => $this->displayTime($location->window_end_time),
                'notes' => $location->notes,
            ])
            ->values()
            ->all();

        if ($locations !== []) {
            return $locations;
        }

        return collect($this->destinationAddresses($ad, $cityNames))
            ->map(fn (string $address): array => [
                'recipient_name' => null,
                'city' => $this->cityFromAddress($address),
                'street' => $this->streetFromAddress($address),
                'address_line' => $address,
                'window_start_time' => null,
                'window_end_time' => null,
                'notes' => null,
            ])
            ->values()
            ->all();
    }

    private function cityFromAddress(string $address): string
    {
        $parts = array_map('trim', explode(',', $address));

        return end($parts) ?: $address;
    }

    private function streetFromAddress(string $address): ?string
    {
        $parts = array_map('trim', explode(',', $address));

        return $parts[0] ?? null;
    }

    private function displayTime(mixed $time): ?string
    {
        if ($time === null || $time === '') {
            return null;
        }

        $value = (string) $time;

        if (substr_count($value, ':') >= 2) {
            return Str::of($value)
                ->beforeLast(':')
                ->toString();
        }

        return $value;
    }

    /**
     * @return array<int, string>
     */
    public function cargoItemLabels(PublishedAd $ad): array
    {
        return $this->pickupItems($ad);
    }

    /**
     * @return array<int, string>
     */
    private function pickupItems(PublishedAd $ad): array
    {
        if (! $ad->relationLoaded('cargoItems')) {
            $ad->loadMissing('cargoItems.cargoType');
        }

        if ($ad->cargoItems->isNotEmpty()) {
            return $ad->cargoItems
                ->map(function ($item): string {
                    $label = $item->name ?: $item->cargoType?->name ?: 'מטען';

                    return $item->quantity > 1 ? "{$label} ({$item->quantity})" : $label;
                })
                ->values()
                ->all();
        }

        return collect($ad->pickup_items ?? [])
            ->filter(fn (mixed $item): bool => is_array($item))
            ->map(function (array $item): ?string {
                $name = filled($item['name'] ?? null) ? (string) $item['name'] : null;

                if ($name === null) {
                    return null;
                }

                $parts = [$name];

                if (filled($item['quantity'] ?? null)) {
                    $parts[] = (string) $item['quantity'];
                }

                if (filled($item['weight_kg'] ?? null)) {
                    $parts[] = ((string) $item['weight_kg']).' ק״ג';
                }

                return implode(', ', $parts);
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $cityNames
     */
    private function hasMultipleDestinations(PublishedAd $ad, array $cityNames): bool
    {
        return count($this->destinationAddresses($ad, $cityNames)) > 1;
    }

    /**
     * @param  array<int, string>  $cityNames
     */
    private function fullMessage(PublishedAd $ad, array $cityNames): string
    {
        $lines = [
            $ad->title,
            Str::of($ad->body)->squish()->toString(),
            $ad->is_fragile ? __('platform.copy.ad_fragile') : null,
        ];

        return collect($lines)
            ->filter()
            ->implode("\n");
    }
}
