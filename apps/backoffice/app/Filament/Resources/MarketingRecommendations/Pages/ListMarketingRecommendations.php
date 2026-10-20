<?php

namespace App\Filament\Resources\MarketingRecommendations\Pages;

use App\Filament\Resources\MarketingRecommendations\MarketingRecommendationsResource;
use App\Grpc\DomainGateway;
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

    public function table(Table $table): Table
    {
        return parent::table($table)
            ->records(fn (): array => collect(app(DomainGateway::class)->listRecommendations())
                ->keyBy('id')
                ->all())
            ->resolveSelectedRecordsUsing(fn (array $keys): Collection => collect(
                Arr::only(
                    collect(app(DomainGateway::class)->listRecommendations())->keyBy('id')->all(),
                    $keys,
                ),
            ));
    }
}
