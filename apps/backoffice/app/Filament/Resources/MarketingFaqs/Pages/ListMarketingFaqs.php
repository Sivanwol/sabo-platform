<?php

namespace App\Filament\Resources\MarketingFaqs\Pages;

use App\Filament\Resources\MarketingFaqs\MarketingFaqsResource;
use App\Grpc\DomainGateway;
use App\Models\MarketingFaqRecord;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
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
            ->records(fn (): array => $this->faqRecords())
            ->resolveSelectedRecordsUsing(fn (array $keys): Collection => collect(
                Arr::only($this->faqRecords(), $keys),
            ));
    }

    /**
     * @return array<string, MarketingFaqRecord>
     */
    private function faqRecords(): array
    {
        return collect(app(DomainGateway::class)->listFaqs())
            ->mapWithKeys(fn (array $row): array => [
                (string) $row['id'] => MarketingFaqRecord::fromRow($row),
            ])
            ->all();
    }
}
