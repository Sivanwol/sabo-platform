<?php

namespace App\Grpc;

/**
 * Staff resource mutations plus platform-api cache invalidation after each write.
 */
final class StaffWriteGateway
{
    /**
     * Cache tags to purge per resource. Resources not listed purge nothing.
     *
     * @var array<string, list<string>>
     */
    private const TAGS = [
        'cities' => ['cities'],
        'categories' => ['ads'],
        'ad_types' => ['ads'],
        'cargo_types' => ['ads'],
        'vehicle_addons' => ['ads'],
        'ad_pricing_rules' => ['ads'],
        'city_credit_prices' => ['ads'],
    ];

    public function __construct(
        private readonly DomainGateway $domain,
        private readonly PlatformApiGateway $platformApi,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function save(string $resource, array $data, string $id = ''): array
    {
        $result = $this->domain->staffResource('Save', ['resource' => $resource, 'id' => $id, 'data' => (object) $data]);
        $this->invalidate($resource);

        return $result['data'] ?? [];
    }

    /**
     * @return array{deleted: bool}
     */
    public function delete(string $resource, string $id): array
    {
        $result = $this->domain->staffResource('Delete', ['resource' => $resource, 'id' => $id]);
        $this->invalidate($resource);

        return ['deleted' => (bool) ($result['deleted'] ?? false)];
    }

    private function invalidate(string $resource): void
    {
        if (isset(self::TAGS[$resource])) {
            $this->platformApi->invalidateTags(self::TAGS[$resource]);
        }
    }
}
