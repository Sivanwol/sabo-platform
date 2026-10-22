<?php

namespace App\Filament\Resources\MarketingRecommendations\Pages;

use App\Filament\Resources\MarketingRecommendations\MarketingRecommendationsResource;
use App\Grpc\DomainGateway;
use App\Models\MarketingRecommendationRecord;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Table;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class ListMarketingRecommendations extends ListRecords
{
    protected static string $resource = MarketingRecommendationsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    /**
     * Clear ListRecords' typed Builder query closure so filter-form boot
     * does not call getTableQuery() when this page uses records().
     */
    protected function makeTable(): Table
    {
        return parent::makeTable()->query(null);
    }

    public function table(Table $table): Table
    {
        return parent::table($table)
            ->records(fn (): array => $this->recommendationRecords())
            ->resolveSelectedRecordsUsing(fn (array $keys): Collection => collect(
                Arr::only($this->recommendationRecords(), $keys),
            ));
    }

    /**
     * @return array<string, MarketingRecommendationRecord>
     */
    private function recommendationRecords(): array
    {
        return collect(app(DomainGateway::class)->listRecommendations())
            ->mapWithKeys(fn (array $row): array => [
                (string) $row['id'] => MarketingRecommendationRecord::fromRow($row),
            ])
            ->all();
    }
}
