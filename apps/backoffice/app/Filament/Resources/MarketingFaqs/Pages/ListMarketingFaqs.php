<?php

namespace App\Filament\Resources\MarketingFaqs\Pages;

use App\Filament\Resources\MarketingFaqs\MarketingFaqsResource;
use App\Grpc\DomainGateway;
use App\Models\MarketingFaqRecord;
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
