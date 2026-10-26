<?php

namespace Tests\Unit;

use App\Grpc\DomainGateway;
use PHPUnit\Framework\TestCase;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\Staff\StaffActor;

class MarketingGatewayTest extends TestCase
{
    public function test_list_faqs_comes_from_domain(): void
    {
        $domain = new class('domain:9001') extends DomainClient
        {
            /** @var list<string> */
            public array $rpcs = [];

            public function call(string $service, string $rpc, string $caller, array $payload, array|StaffActor|null $actor = null): array
            {
                $this->rpcs[] = "{$service}.{$rpc}.{$caller}";

                return ['items' => [['id' => '1', 'question' => 'Q', 'placement' => 'home']]];
            }
        };

        $rows = (new DomainGateway(domain: $domain))->listFaqs();
        $this->assertSame('Q', $rows[0]['question']);
        $this->assertContains('MarketingService.ListFaqs.BACKOFFICE', $domain->rpcs);
    }

    public function test_upsert_home_settings_round_trips(): void
    {
        $domain = new class('domain:9001') extends DomainClient
        {
            public function call(string $service, string $rpc, string $caller, array $payload, array|StaffActor|null $actor = null): array
            {
                return array_merge($payload, ['contact_email' => (string) ($payload['contact_email'] ?? '')]);
            }
        };

        $saved = (new DomainGateway(domain: $domain))->upsertHomeSettings([
            'contact_email' => 'a@b.c',
            'contact_phone' => '',
            'carousel_interval_seconds' => 20,
        ]);
        $this->assertSame('a@b.c', $saved['contact_email']);
    }
}
