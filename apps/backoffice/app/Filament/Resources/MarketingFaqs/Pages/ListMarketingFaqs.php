<?php

namespace App\Filament\Resources\MarketingFaqs\Pages;

use App\Filament\Resources\MarketingFaqs\MarketingFaqsResource;
use App\Grpc\DomainGateway;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Table;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class ListMarketingFaqs extends ListRecords
{
    protected static string $resource = MarketingFaqsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function table(Table $table): Table
    {
        return parent::table($table)
            ->records(fn (): array => collect(app(DomainGateway::class)->listFaqs())
                ->keyBy('id')
                ->all())
            ->resolveSelectedRecordsUsing(fn (array $keys): Collection => collect(
                Arr::only(
                    collect(app(DomainGateway::class)->listFaqs())->keyBy('id')->all(),
                    $keys,
                ),
            ));
    }
}
