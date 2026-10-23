<?php

namespace Tests\Unit;

use App\Grpc\DomainGateway;
use App\Grpc\PlatformApiGateway;
use App\Grpc\StaffWriteGateway;
use App\Models\DomainRecord;
use App\Support\DomainRecords;
use PHPUnit\Framework\TestCase;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\Staff\StaffActor;

class StaffWriteGatewayTest extends TestCase
{
    /** @var list<array{string, string, array<string, mixed>}> */
    private array $domainCalls = [];

    /** @var list<array<string, mixed>> */
    private array $platformCalls = [];

    public function test_save_and_delete_call_domain_then_invalidate_tags(): void
    {
        $writer = $this->writer();

        $saved = $writer->save('cities', ['name' => 'Haifa'], '7');
        $deleted = $writer->delete('cities', '7');

        $this->assertSame('Haifa', $saved['name']);
        $this->assertSame(['deleted' => true], $deleted);
        $this->assertSame(['Save', 'Delete'], array_column($this->domainCalls, 1));
        $this->assertSame('StaffResourceService', $this->domainCalls[0][0]);
        $this->assertSame('7', $this->domainCalls[0][2]['id']);
        $this->assertSame([['InvalidateTags', ['tags' => ['cities']]], ['InvalidateTags', ['tags' => ['cities']]]], $this->platformCalls);
    }

    public function test_resources_without_tags_do_not_invalidate(): void
    {
        $this->writer()->save('users', ['phone' => '050']);

        $this->assertSame([], $this->platformCalls);
    }

    public function test_domain_records_paginate_into_domain_record_models(): void
    {
        $page = DomainRecords::paginate(new DomainGateway(domain: $this->domainClient()), 'cities', 2, 10, 'ha', 'name', 'desc', ['status' => ['value' => 'active'], 'empty' => ['value' => '']]);

        $this->assertSame(31, $page->total());
        $this->assertSame(2, $page->currentPage());
        $this->assertSame(4, $page->lastPage());
        $record = $page->items()[0];
        $this->assertInstanceOf(DomainRecord::class, $record);
        $this->assertSame('7', $record->getKey());
        $this->assertSame('Haifa', $record->name);
        $this->assertSame('cities', $record->getTable());
        $this->assertSame(
            ['resource' => 'cities', 'page' => 2, 'records_per_page' => 10, 'search' => 'ha', 'sort_column' => 'name', 'sort_direction' => 'desc', 'filters' => ['status' => 'active']],
            json_decode((string) json_encode($this->domainCalls[0][2]), true),
        );
    }

    private function writer(): StaffWriteGateway
    {
        $platform = new PlatformApiGateway(transport: function (string $service, string $rpc, array $payload): array {
            $this->platformCalls[] = [$rpc, $payload];

            return ['removed' => 1];
        });

        return new StaffWriteGateway(new DomainGateway(domain: $this->domainClient()), $platform);
    }

    private function domainClient(): DomainClient
    {
        return new class('domain:9001', $this) extends DomainClient
        {
            public function __construct(string $address, private readonly StaffWriteGatewayTest $test)
            {
                parent::__construct($address);
            }

            public function call(string $service, string $rpc, string $caller, array $payload, array|StaffActor|null $actor = null): array
            {
                $this->test->recordDomain($service, $rpc, $payload);

                return match ($rpc) {
                    'List' => ['data' => [['id' => '7', 'name' => 'Haifa']], 'total' => 31, 'per_page' => 10, 'current_page' => 2, 'last_page' => 4],
                    'Save' => ['data' => ['id' => '7', 'name' => 'Haifa']],
                    'Delete' => ['deleted' => true],
                    default => [],
                };
            }
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function recordDomain(string $service, string $rpc, array $payload): void
    {
        $this->domainCalls[] = [$service, $rpc, $payload];
    }
}
