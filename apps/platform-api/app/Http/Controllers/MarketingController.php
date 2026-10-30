<?php

namespace App\Http\Controllers;

use App\Domain\Marketing\AdvertiserPageMock;
use App\Domain\Marketing\CourierPageMock;
use App\Domain\Marketing\MarketingPayloadPresenter;
use App\Support\RespondsWithEnvelope;
use BadMethodCallException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\ServiceCode;

class MarketingController extends Controller
{
    public function __construct(
        private readonly DomainClient $domain,
        private readonly MarketingPayloadPresenter $presenter,
    ) {}

    public function home(Request $request): JsonResponse
    {
        $cityId = (string) $request->query('city_id', '');
        $q = (string) $request->query('q', '');

        $data = $this->remember('marketing:home:'.$cityId.':'.$q, 300, function () use ($cityId, $q): array {
            $payload = $this->domain->call('MarketingService', 'GetHomePayload', 'PLATFORM_API', [
                'city_id' => $cityId,
                'q' => $q,
            ]);

            return $this->presenter->present($payload);
        });

        return RespondsWithEnvelope::json(ServiceCode::GuestMarketingHomeShow, $data);
    }

    public function couriers(Request $request): JsonResponse
    {
        $cityId = (string) $request->query('city_id', '');
        $q = (string) $request->query('q', '');

        $data = $this->remember('marketing:couriers:'.$cityId.':'.$q, 300, function () use ($cityId, $q): array {
            $payload = $this->domain->call('MarketingService', 'GetCourierPayload', 'PLATFORM_API', [
                'city_id' => $cityId,
                'q' => $q,
            ]);
            $presented = $this->presenter->present($payload);
            $mock = CourierPageMock::payload();

            return [
                ...$presented,
                'how_it_works' => $mock['how_it_works'],
                'ad_preview' => $mock['ad_preview'],
                'work_dashboard' => $mock['work_dashboard'],
                'deliveries' => $this->withDeliveryFallback(
                    (array) ($presented['deliveries'] ?? []),
                    $mock['deliveries_fallback'],
                ),
                'faq_highlights' => $this->withFaqFallback(
                    (array) ($presented['faq_highlights'] ?? []),
                    $mock['faq_highlights_fallback'],
                ),
                'faqs' => $this->withFaqFallback(
                    (array) ($presented['faqs'] ?? []),
                    $mock['faqs_fallback'],
                ),
            ];
        });

        return RespondsWithEnvelope::json(ServiceCode::GuestMarketingCourierShow, $data);
    }

    public function advertiser(Request $request): JsonResponse
    {
        $cityId = (string) $request->query('city_id', '');
        $q = (string) $request->query('q', '');

        $data = $this->remember('marketing:advertiser:'.$cityId.':'.$q, 300, function () use ($cityId, $q): array {
            $payload = $this->domain->call('MarketingService', 'GetAdvertiserPayload', 'PLATFORM_API', [
                'city_id' => $cityId,
                'q' => $q,
            ]);
            $presented = $this->presenter->present($payload);
            $mock = AdvertiserPageMock::payload();

            return [
                ...$presented,
                'how_it_works' => $mock['how_it_works'],
                'ad_preview' => $mock['ad_preview'],
                'work_dashboard' => $mock['work_dashboard'],
                'couriers_pool' => $mock['couriers'],
                'vehicle_types' => $mock['vehicle_types'],
                'faq_highlights' => $this->withFaqFallback(
                    (array) ($presented['faq_highlights'] ?? []),
                    $mock['faq_highlights_fallback'],
                ),
                'faqs' => $this->withFaqFallback(
                    (array) ($presented['faqs'] ?? []),
                    $mock['faqs_fallback'],
                ),
            ];
        });

        return RespondsWithEnvelope::json(ServiceCode::GuestMarketingAdvertiserShow, $data);
    }

    public function deliveries(Request $request): JsonResponse
    {
        $cityId = (string) $request->query('city_id', '');
        $q = (string) $request->query('q', '');

        $data = $this->remember('marketing:deliveries:'.$cityId.':'.$q, 60, function () use ($cityId, $q): array {
            return $this->domain->call('MarketingService', 'ListDeliveries', 'PLATFORM_API', [
                'city_id' => $cityId,
                'q' => $q,
            ]);
        });

        return RespondsWithEnvelope::json(ServiceCode::GuestMarketingDeliveriesList, $data);
    }

    /**
     * @param  array<string, mixed>  $deliveries
     * @param  list<array<string, mixed>>  $fallback
     * @return array<string, mixed>
     */
    private function withDeliveryFallback(array $deliveries, array $fallback): array
    {
        $items = array_values(array_filter((array) ($deliveries['items'] ?? []), 'is_array'));

        if ($items === []) {
            $deliveries['items'] = $fallback;
            $deliveries['active_count'] = max((int) ($deliveries['active_count'] ?? 0), count($fallback));
        }

        return $deliveries;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  list<array<string, mixed>>  $fallback
     * @return list<array<string, mixed>>
     */
    private function withFaqFallback(array $items, array $fallback): array
    {
        return $items !== [] ? array_values($items) : $fallback;
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function remember(string $key, int $ttl, callable $callback): mixed
    {
        try {
            return Cache::tags(['marketing'])->remember($key, $ttl, $callback);
        } catch (BadMethodCallException) {
            return Cache::remember($key, $ttl, $callback);
        }
    }
}
