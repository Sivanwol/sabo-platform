<?php

namespace Tests\Unit;

use App\Filament\Resources\MarketingFaqs\Pages\ListMarketingFaqs;
use App\Filament\Resources\MarketingRecommendations\Pages\ListMarketingRecommendations;
use Filament\Resources\Pages\ListRecords;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class ListMarketingFaqsTableQueryTest extends TestCase
{
    public function test_grpc_list_pages_clear_query_via_make_table_not_null_get_table_query(): void
    {
        foreach ([ListMarketingFaqs::class, ListMarketingRecommendations::class] as $pageClass) {
            $this->assertSame(
                ListRecords::class,
                (new ReflectionMethod($pageClass, 'getTableQuery'))->getDeclaringClass()->getName(),
                "{$pageClass} must not override getTableQuery (null return TypeErrors Filament makeTable).",
            );
            $this->assertSame(
                $pageClass,
                (new ReflectionMethod($pageClass, 'makeTable'))->getDeclaringClass()->getName(),
            );
        }
    }
}
