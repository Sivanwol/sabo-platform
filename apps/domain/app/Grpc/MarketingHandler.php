<?php

namespace App\Grpc;

use App\Enums\AdvertiserType;
use App\Enums\BillingPeriod;
use App\Enums\FaqPlacement;
use App\Enums\VehicleType;
use App\Models\AdvertiserProfile;
use App\Models\City;
use App\Models\CourierProfile;
use App\Models\CourierVehicle;
use App\Models\MarketingFaq;
use App\Models\MarketingRecommendation;
use App\Models\PublishedAd;
use App\Models\User;
use App\Support\CurrentStaffActor;
use App\Support\MarketingHomeSettings;
use App\Support\PlatformSettings;
use App\Support\StaffAuthorizer;
use Illuminate\Database\Eloquent\Builder;
use Sabo\Contracts\Exceptions\NotFound;
use Sabo\Contracts\Exceptions\ValidationFailed;
use Sabo\Contracts\ProcessLog;

/**
 * Marketing payloads for platform-api and staff CRUD for the back office.
 */
final class MarketingHandler
{
    public const SAMPLE_LIMIT = 10;

    public function __construct(
        private readonly MarketingHomeSettings $settings = new MarketingHomeSettings,
        private readonly ProcessLog $log = new ProcessLog,
        private readonly StaffAuthorizer $staff = new StaffAuthorizer,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function getHomePayload(array $payload): array
    {
        $this->log->begin('marketing.home', []);
        $result = [
            'shared' => $this->shared($payload),
            'faqs' => $this->faqs(FaqPlacement::Home),
        ];
        $this->log->end('marketing.home', 'ok');

        return $result;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function getCourierPayload(array $payload): array
    {
        $this->log->begin('marketing.courier', []);
        $result = [
            'shared' => $this->shared($payload),
            'faqs' => $this->faqs(FaqPlacement::CourierQuestions),
            'faq_highlights' => $this->faqs(FaqPlacement::CourierHighlights),
        ];
        $this->log->end('marketing.courier', 'ok');

        return $result;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function getAdvertiserPayload(array $payload): array
    {
        $this->log->begin('marketing.advertiser', []);
        $result = [
            'shared' => $this->shared($payload),
            'faqs' => $this->faqs(FaqPlacement::AdvertiserQuestions),
            'faq_highlights' => $this->faqs(FaqPlacement::AdvertiserHighlights),
        ];
        $this->log->end('marketing.advertiser', 'ok');

        return $result;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function listDeliveries(array $payload): array
    {
        return $this->deliveries(
            $this->cityId($payload['city_id'] ?? null),
            $this->search($payload['q'] ?? null),
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{items: list<array<string, mixed>>}
     */
    public function listFaqs(array $payload): array
    {
        $query = MarketingFaq::query()->orderBy('sort_order')->orderBy('id');
        $placement = FaqPlacement::tryFrom((string) ($payload['placement'] ?? ''));
        if ($placement !== null) {
            $query->where('placement', $placement->value);
        }

        return [
            'items' => $query->get()->map(fn (MarketingFaq $faq): array => $this->presentFaq($faq))->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function upsertFaq(array $payload): array
    {
        $actor = $this->staff->requireCanMutateAds(CurrentStaffActor::require());
        $placement = FaqPlacement::tryFrom((string) ($payload['placement'] ?? '')) ?? FaqPlacement::Home;
        $question = trim((string) ($payload['question'] ?? ''));
        $answer = trim((string) ($payload['answer'] ?? ''));
        $errors = [];
        if ($question === '') {
            $errors[] = ['code' => 'required', 'message' => 'question is required', 'field' => 'question'];
        }
        if ($answer === '') {
            $errors[] = ['code' => 'required', 'message' => 'answer is required', 'field' => 'answer'];
        }
        if ($errors !== []) {
            throw new ValidationFailed(errors: $errors);
        }

        $id = filled($payload['id'] ?? null) ? (int) $payload['id'] : null;
        $faq = $id ? MarketingFaq::query()->find($id) : new MarketingFaq;
        if ($id !== null && $faq === null) {
            throw new NotFound;
        }

        $isPublished = (bool) ($payload['is_published'] ?? false);
        if ($isPublished && MarketingFaq::publishedCount($placement, $faq?->id) >= $placement->maxPublished()) {
            throw new ValidationFailed(errors: [[
                'code' => 'max',
                'message' => 'published limit reached for placement',
                'field' => 'is_published',
            ]]);
        }

        $faq->fill([
            'placement' => $placement->value,
            'question' => mb_substr($question, 0, MarketingFaq::MAX_QUESTION_LENGTH),
            'answer' => mb_substr($answer, 0, MarketingFaq::MAX_ANSWER_LENGTH),
            'is_published' => $isPublished,
            'sort_order' => (int) ($payload['sort_order'] ?? 0),
            'image_file_id' => filled($payload['image_file_id'] ?? null) ? (string) $payload['image_file_id'] : null,
        ]);
        $faq->save();
        $this->staff->log($actor, 'marketing.faq.upserted', $faq, ['id' => $faq->id]);

        return $this->presentFaq($faq->fresh() ?? $faq);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{deleted: bool}
     */
    public function deleteFaq(array $payload): array
    {
        $actor = $this->staff->requireCanMutateAds(CurrentStaffActor::require());
        $faq = MarketingFaq::query()->find((int) ($payload['id'] ?? 0));
        if ($faq === null) {
            return ['deleted' => false];
        }
        $this->staff->log($actor, 'marketing.faq.deleted', $faq, ['id' => $faq->id]);
        $faq->delete();

        return ['deleted' => true];
    }

    /**
     * @return array<string, mixed>
     */
    public function getHomeSettings(): array
    {
        return $this->presentSettings($this->settings->values());
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function upsertHomeSettings(array $payload): array
    {
        $actor = $this->staff->requireCanMutateAds(CurrentStaffActor::require());
        $this->settings->save($payload);
        $this->staff->log($actor, 'marketing.home_settings.upserted');

        return $this->presentSettings($this->settings->values());
    }

    /**
     * @return array{items: list<array<string, mixed>>}
     */
    public function listRecommendations(): array
    {
        $items = MarketingRecommendation::query()
            ->with(['advertiserProfile.user', 'advertiserProfile.category'])
            ->latest('id')
            ->get()
            ->map(fn (MarketingRecommendation $row): array => $this->presentRecommendation($row, staff: true))
            ->filter()
            ->values()
            ->all();

        return ['items' => $items];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function upsertRecommendation(array $payload): array
    {
        $actor = $this->staff->requireCanMutateAds(CurrentStaffActor::require());
        $body = trim((string) ($payload['body'] ?? ''));
        $profileId = (int) ($payload['advertiser_profile_id'] ?? 0);
        if ($body === '' || $profileId < 1) {
            throw new ValidationFailed(errors: [[
                'code' => 'required',
                'message' => 'body and advertiser_profile_id are required',
                'field' => 'body',
            ]]);
        }

        $id = filled($payload['id'] ?? null) ? (int) $payload['id'] : null;
        $row = $id ? MarketingRecommendation::query()->find($id) : new MarketingRecommendation;
        if ($id !== null && $row === null) {
            throw new NotFound;
        }

        $row->fill([
            'advertiser_profile_id' => $profileId,
            'body' => mb_substr($body, 0, MarketingRecommendation::MAX_BODY_LENGTH),
            'is_published' => (bool) ($payload['is_published'] ?? false),
        ]);
        $row->save();
        $row->load(['advertiserProfile.user', 'advertiserProfile.category']);
        $this->staff->log($actor, 'marketing.recommendation.upserted', $row, ['id' => $row->id]);

        return $this->presentRecommendation($row, staff: true) ?? ['id' => (string) $row->id];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{deleted: bool}
     */
    public function deleteRecommendation(array $payload): array
    {
        $actor = $this->staff->requireCanMutateAds(CurrentStaffActor::require());
        $row = MarketingRecommendation::query()->find((int) ($payload['id'] ?? 0));
        if ($row === null) {
            return ['deleted' => false];
        }
        $this->staff->log($actor, 'marketing.recommendation.deleted', $row, ['id' => $row->id]);
        $row->delete();

        return ['deleted' => true];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function shared(array $payload): array
    {
        $cityId = $this->cityId($payload['city_id'] ?? null);
        $search = $this->search($payload['q'] ?? null);
        $settings = $this->settings->values();
        $contact = app(PlatformSettings::class)->contact();

        return [
            'contact_email' => (string) ($contact['email'] ?? ''),
            'contact_phone' => (string) ($contact['phone'] ?? ''),
            'contact_whatsapp' => (string) ($contact['whatsapp'] ?? ''),
            'carousel_interval_seconds' => (int) $settings['carousel_interval_seconds'],
            'courier_packages' => $this->presentPackages($settings['courier_packages']),
            'customer_packages' => $this->presentPackages($settings['customer_packages']),
            'packages_section' => $this->presentPackagesSection($settings['packages_section']),
            'package_recommendation' => $settings['package_recommendation'],
            'promo' => $settings['promo'] ?? MarketingHomeSettings::PROMO_DEFAULTS,
            'recommendations' => $this->publicRecommendations(),
            'cities' => $this->allCities(),
            'deliveries' => $this->deliveries($cityId, $search),
            'couriers' => $this->couriers(),
            'filter_city_id' => $cityId !== null ? (string) $cityId : '',
            'filter_q' => $search ?? '',
        ];
    }

    /**
     * @return list<array{id: string, name: string, lat: float|null, lng: float|null}>
     */
    private function allCities(): array
    {
        return City::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'latitude', 'longitude'])
            ->map(fn (City $city): array => [
                'id' => (string) $city->id,
                'name' => $city->name,
                'lat' => $city->latitude !== null ? (float) $city->latitude : null,
                'lng' => $city->longitude !== null ? (float) $city->longitude : null,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function faqs(FaqPlacement $placement): array
    {
        return MarketingFaq::query()
            ->publishedFor($placement)
            ->get()
            ->map(fn (MarketingFaq $faq): array => $this->presentFaq($faq))
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function publicRecommendations(): array
    {
        $query = MarketingRecommendation::query()
            ->with(['advertiserProfile.user', 'advertiserProfile.category'])
            ->where('is_published', true)
            ->whereHas('advertiserProfile', function (Builder $builder): void {
                $builder->where('advertiser_type', AdvertiserType::Business->value);
            });

        $count = (clone $query)->count();
        $rows = $count > MarketingRecommendation::PUBLIC_LIMIT
            ? $query->inRandomOrder()->limit(MarketingRecommendation::PUBLIC_LIMIT)->get()
            : $query->latest('id')->limit(MarketingRecommendation::PUBLIC_LIMIT)->get();

        return $rows
            ->unique('advertiser_profile_id')
            ->take(MarketingRecommendation::PUBLIC_LIMIT)
            ->map(fn (MarketingRecommendation $row): ?array => $this->presentRecommendation($row, staff: false))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array{active_count: int, cities: list<array{id: string, name: string}>, locations: list<string>, items: list<array<string, mixed>>}
     */
    private function deliveries(?int $cityId, ?string $search): array
    {
        $base = PublishedAd::query()
            ->with(['city', 'advertiserProfile.city'])
            ->where('status', 'active');

        if ($cityId !== null) {
            $base->where('city_id', $cityId);
        }

        if (filled($search)) {
            $term = '%'.trim($search).'%';
            $base->where(function (Builder $query) use ($term): void {
                $query->where('title', 'like', $term)
                    ->orWhere('body', 'like', $term)
                    ->orWhere('pickup_address', 'like', $term)
                    ->orWhere('destination_address', 'like', $term);
            });
        }

        $activeCount = (clone $base)->count();
        $items = (clone $base)
            ->inRandomOrder()
            ->limit(self::SAMPLE_LIMIT)
            ->get()
            ->map(fn (PublishedAd $ad): array => [
                'id' => (string) $ad->id,
                'public_number' => (string) $ad->public_number,
                'title' => (string) $ad->title,
                'city' => (string) ($ad->city?->name ?? ''),
                'pickup' => (string) ($ad->pickup_address ?? ''),
                'destination' => (string) ($ad->destination_address ?? ''),
                'compensation_amount_minor' => (int) $ad->compensation_amount_minor,
                'compensation_currency' => (string) $ad->compensation_currency,
                'weight_kg' => (float) ($ad->total_pickup_weight_kg ?? $ad->weight ?? 0),
            ])
            ->values()
            ->all();

        $locations = collect($items)
            ->map(fn (array $item): string => $item['city'])
            ->filter()
            ->unique()
            ->values()
            ->all();

        $cities = City::query()
            ->where('status', 'active')
            ->whereHas('publishedAds', fn (Builder $query): Builder => $query->where('status', 'active'))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (City $city): array => [
                'id' => (string) $city->id,
                'name' => $city->name,
            ])
            ->values()
            ->all();

        return [
            'active_count' => $activeCount,
            'cities' => $cities,
            'locations' => $locations,
            'items' => $items,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function couriers(): array
    {
        return User::query()
            ->with(['courierProfile.city', 'courierProfile.vehicles'])
            ->where('status', 'active')
            ->whereHas('roles', fn (Builder $query): Builder => $query->whereIn('name', ['delivery_user', 'courier']))
            ->whereHas('courierProfile')
            ->inRandomOrder()
            ->limit(self::SAMPLE_LIMIT)
            ->get()
            ->map(function (User $user): array {
                $profile = $user->courierProfile;
                $vehicles = $profile?->vehicles ?? collect();

                return [
                    'id' => (string) $user->id,
                    'name' => (string) $user->name,
                    'city' => $profile instanceof CourierProfile ? (string) ($profile->city?->name ?? '') : '',
                    'bio' => str($profile?->bio ?? '')->squish()->limit(120)->toString(),
                    'profile_image_file_id' => '',
                    'vehicles' => $vehicles
                        ->map(fn (CourierVehicle $vehicle): string => VehicleType::tryFrom((string) $vehicle->vehicle_type)?->label() ?? (string) $vehicle->vehicle_type)
                        ->unique()
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function presentFaq(MarketingFaq $faq): array
    {
        return [
            'id' => (string) $faq->id,
            'placement' => $faq->placement instanceof FaqPlacement ? $faq->placement->value : (string) $faq->placement,
            'question' => (string) $faq->question,
            'answer' => (string) $faq->answer,
            'is_published' => (bool) $faq->is_published,
            'sort_order' => (int) $faq->sort_order,
            'image_file_id' => (string) ($faq->image_file_id ?? ''),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function presentRecommendation(MarketingRecommendation $recommendation, bool $staff): ?array
    {
        $profile = $recommendation->advertiserProfile;
        if (! $profile instanceof AdvertiserProfile) {
            return $staff ? [
                'id' => (string) $recommendation->id,
                'advertiser_profile_id' => (string) $recommendation->advertiser_profile_id,
                'body' => (string) $recommendation->body,
                'is_published' => (bool) $recommendation->is_published,
                'name' => '',
                'type' => '',
                'title' => '',
                'logo_file_id' => '',
            ] : null;
        }

        return [
            'id' => (string) $recommendation->id,
            'advertiser_profile_id' => (string) $recommendation->advertiser_profile_id,
            'body' => (string) $recommendation->body,
            'is_published' => (bool) $recommendation->is_published,
            'name' => $profile->display_name ?: ($profile->user?->name ?? ''),
            'type' => AdvertiserType::Business->label(),
            'title' => $profile->category?->name ?: ($profile->user?->name ?? ''),
            'logo_file_id' => '',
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
            $pricing = is_array($package['pricing'] ?? null) ? $package['pricing'] : [];
            $monthly = is_array($pricing['monthly'] ?? null) ? $pricing['monthly'] : [];
            $out[] = [
                'title' => (string) ($package['title'] ?? ''),
                'subtitle' => (string) ($package['subtitle'] ?? ''),
                'price_ils' => (int) ($monthly['price_ils'] ?? $package['price_ils'] ?? 0),
                'period' => BillingPeriod::Monthly->value,
                'period_label' => (string) ($monthly['period_label'] ?? $package['period_label'] ?? ''),
                'price_note' => (string) ($monthly['price_note'] ?? $package['price_note'] ?? ''),
                'features' => array_values(array_map('strval', $package['features'] ?? [])),
                'cta_label' => (string) ($package['cta_label'] ?? ''),
                'details_label' => (string) ($package['details_label'] ?? ''),
                'details_url' => (string) ($package['details_url'] ?? ''),
                'featured' => (bool) ($package['featured'] ?? false),
                'badge_label' => (string) ($package['badge_label'] ?? ''),
                'pricing' => $pricing,
            ];
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $section
     * @return array<string, mixed>
     */
    private function presentPackagesSection(array $section): array
    {
        return [
            'heading' => (string) ($section['heading'] ?? ''),
            'subheading' => (string) ($section['subheading'] ?? ''),
            'vat_note' => (string) ($section['vat_note'] ?? ''),
            'monthly_label' => (string) ($section['monthly_label'] ?? ''),
            'yearly_label' => (string) ($section['yearly_label'] ?? ''),
            'default_period' => (string) ($section['default_period'] ?? BillingPeriod::Monthly->value),
        ];
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private function presentSettings(array $settings): array
    {
        return [
            'carousel_interval_seconds' => (int) $settings['carousel_interval_seconds'],
            'courier_packages' => $this->presentPackages($settings['courier_packages']),
            'customer_packages' => $this->presentPackages($settings['customer_packages']),
            'packages_section' => $this->presentPackagesSection($settings['packages_section']),
            'package_recommendation' => $settings['package_recommendation'],
            'promo' => $settings['promo'] ?? MarketingHomeSettings::PROMO_DEFAULTS,
        ];
    }

    private function cityId(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function search(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed === '' ? null : $trimmed;
    }
}
