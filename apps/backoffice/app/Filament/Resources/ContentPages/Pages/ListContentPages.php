<?php

namespace App\Filament\Resources\ContentPages\Pages;

use App\Filament\Resources\ContentPages\ContentPagesResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Table;

class ListContentPages extends ListRecords
{
    protected static string $resource = ContentPagesResource::class;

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
}
