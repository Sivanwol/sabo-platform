<?php

namespace Tests\Unit;

use App\Filament\Resources\MarketingFaqs\Pages\ListMarketingFaqs;
use App\Filament\Resources\MarketingRecommendations\Pages\ListMarketingRecommendations;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;

class ListMarketingFaqsTableQueryTest extends TestCase
{
    public function test_grpc_list_pages_do_not_expose_an_eloquent_table_query(): void
    {
        foreach ([ListMarketingFaqs::class, ListMarketingRecommendations::class] as $pageClass) {
            $page = (new ReflectionClass($pageClass))->newInstanceWithoutConstructor();
            $method = new ReflectionMethod($pageClass, 'getTableQuery');
            $this->assertNull($method->invoke($page));
        }
    }
}
