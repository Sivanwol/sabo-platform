<?php

namespace App\Grpc;

use Sabo\Contracts\DomainClient;
use Sabo\Contracts\GrpcClient;

/**
 * Staff data reads. Rows come from the domain over gRPC, never from Eloquent.
 */
final class DomainGateway
{
    public function __construct(
        private readonly GrpcClient $client = new GrpcClient,
        private readonly ?DomainClient $domain = null,
    ) {}

    /**
     * Staff login check. Password is verified on the domain only.
     *
     * @return array{user_id: string, name: string, email: string, roles: list<string>}
     */
    public function authenticateStaff(string $email, string $password): array
    {
        $result = $this->client->call(
            'IdentityService',
            'AuthenticateStaff',
            'BACKOFFICE',
            fn (): array => $this->domain()->call('IdentityService', 'AuthenticateStaff', 'BACKOFFICE', [
                'email' => $email,
                'password' => $password,
            ]),
        );

        return [
            'user_id' => (string) ($result['user_id'] ?? ''),
            'name' => (string) ($result['name'] ?? ''),
            'email' => (string) ($result['email'] ?? $email),
            'roles' => array_values(array_map('strval', $result['roles'] ?? [])),
        ];
    }

    /**
     * SEO page keys the editor can open.
     *
     * @return list<array{key: string, title: string}>
     */
    public function seoPages(): array
    {
        $keys = ['home', 'landing.esek', 'landing.shaliach'];
        $rows = [];
        foreach ($keys as $key) {
            $row = $this->client->call('SeoService', 'GetPage', 'BACKOFFICE', fn (): array => $this->domain()->call('SeoService', 'GetPage', 'BACKOFFICE', ['key' => $key]));
            $rows[] = ['key' => (string) ($row['key'] ?? $key), 'title' => (string) ($row['title'] ?? '')];
        }

        return $rows;
    }

    /**
     * Rows for one staff resource.
     *
     * @return list<array{id: string, name: string}>
     */
    public function listResource(string $name): array
    {
        $rpc = match (true) {
            str_contains($name, 'Cities') => 'ListCities',
            str_contains($name, 'PublishedAds') => 'ListPublishedAds',
            default => 'ListUsers',
        };
        $result = $this->client->call('CatalogService', $rpc, 'BACKOFFICE', fn (): array => $this->domain()->call('CatalogService', $rpc, 'BACKOFFICE', []));

        return $result['items'] ?? [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<array<string, mixed>>
     */
    public function listFaqs(array $payload = []): array
    {
        $result = $this->marketingCall('ListFaqs', $payload);

        return $result['items'] ?? [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findFaq(string $id): ?array
    {
        foreach ($this->listFaqs() as $row) {
            if ((string) ($row['id'] ?? '') === $id) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function upsertFaq(array $payload): array
    {
        return $this->marketingCall('UpsertFaq', $payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function deleteFaq(array $payload): array
    {
        return $this->marketingCall('DeleteFaq', $payload);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listRecommendations(): array
    {
        $result = $this->marketingCall('ListRecommendations', []);

        return $result['items'] ?? [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findRecommendation(string $id): ?array
    {
        foreach ($this->listRecommendations() as $row) {
            if ((string) ($row['id'] ?? '') === $id) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function upsertRecommendation(array $payload): array
    {
        return $this->marketingCall('UpsertRecommendation', $payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function deleteRecommendation(array $payload): array
    {
        return $this->marketingCall('DeleteRecommendation', $payload);
    }

    /**
     * @return array<string, mixed>
     */
    public function getHomeSettings(): array
    {
        return $this->marketingCall('GetHomeSettings', []);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function upsertHomeSettings(array $payload): array
    {
        return $this->marketingCall('UpsertHomeSettings', $payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function marketingCall(string $rpc, array $payload): array
    {
        return $this->client->call(
            'MarketingService',
            $rpc,
            'BACKOFFICE',
            fn (): array => $this->domain()->call('MarketingService', $rpc, 'BACKOFFICE', $payload),
        );
    }

    /**
     * The shared domain client. Built lazily so tests can pass a fake.
     */
    private function domain(): DomainClient
    {
        return $this->domain ?? new DomainClient((string) (getenv('DOMAIN_GRPC_ADDR') ?: 'domain:9001'));
    }
}
