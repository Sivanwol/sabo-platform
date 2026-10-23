<?php

namespace App\Grpc;

/**
 * Marketing mutations plus platform-api cache invalidation after each write.
 */
final class MarketingWriteGateway
{
    public function __construct(
        private readonly DomainGateway $domain,
        private readonly PlatformApiGateway $platformApi,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function upsertFaq(array $payload): array
    {
        $result = $this->domain->upsertFaq($payload);
        $this->platformApi->invalidateMarketing();

        return $result;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function deleteFaq(array $payload): array
    {
        $result = $this->domain->deleteFaq($payload);
        $this->platformApi->invalidateMarketing();

        return $result;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function upsertRecommendation(array $payload): array
    {
        $result = $this->domain->upsertRecommendation($payload);
        $this->platformApi->invalidateMarketing();

        return $result;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function deleteRecommendation(array $payload): array
    {
        $result = $this->domain->deleteRecommendation($payload);
        $this->platformApi->invalidateMarketing();

        return $result;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function upsertSeoPage(array $payload): array
    {
        $result = $this->domain->upsertSeoPage($payload);
        $this->platformApi->invalidateTags(['seo']);

        return $result;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function upsertHomeSettings(array $payload): array
    {
        $result = $this->domain->upsertHomeSettings($payload);
        $this->platformApi->invalidateMarketing();

        return $result;
    }
}
