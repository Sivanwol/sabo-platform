<?php

namespace App\Filament\Resources\MarketingRecommendations\Pages;

use App\Filament\Resources\MarketingRecommendations\MarketingRecommendationsResource;
use App\Grpc\DomainGateway;
use App\Models\MarketingRecommendationRecord;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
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
     * Filament still wires a query() closure on list pages; returning null
     * keeps mount from calling getEloquentQuery() when records() is used.
     */
    protected function getTableQuery(): Builder|Relation|null
    {
        return null;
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
