<?php

namespace Tests\Unit;

use App\Grpc\DomainGateway;
use App\Grpc\MarketingWriteGateway;
use App\Grpc\PlatformApiGateway;
use PHPUnit\Framework\TestCase;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\Staff\StaffActor;

class MarketingWriteGatewayTest extends TestCase
{
    public function test_upsert_faq_calls_domain_then_invalidates(): void
    {
        $invalidated = false;
        $domain = new DomainGateway(domain: $this->domainClient());
        $platform = new PlatformApiGateway(transport: function (string $service, string $rpc, array $payload) use (&$invalidated): array {
            $invalidated = $service === 'CacheService' && $rpc === 'InvalidateMarketing';

            return ['removed' => 1];
        });

        $result = (new MarketingWriteGateway($domain, $platform))->upsertFaq(['question' => 'שאלה?', 'answer' => 'תשובה']);

        $this->assertSame('2', $result['id']);
        $this->assertTrue($invalidated);
    }

    public function test_delete_recommendation_invalidates(): void
    {
        $invalidated = false;
        $domain = new DomainGateway(domain: $this->domainClient());
        $platform = new PlatformApiGateway(transport: function (string $service, string $rpc, array $payload) use (&$invalidated): array {
            $invalidated = $service === 'CacheService' && $rpc === 'InvalidateMarketing';

            return ['removed' => 1];
        });

        (new MarketingWriteGateway($domain, $platform))->deleteRecommendation(['id' => '3']);

        $this->assertTrue($invalidated);
    }

    private function domainClient(): DomainClient
    {
        return new class('domain:9001') extends DomainClient
        {
            public function call(string $service, string $rpc, string $caller, array $payload, array|StaffActor|null $actor = null): array
            {
                return match ($rpc) {
                    'UpsertFaq' => ['id' => '2'],
                    'DeleteRecommendation' => ['deleted' => true],
                    'UpsertHomeSettings' => $payload,
                    default => [],
                };
            }
        };
    }
}
