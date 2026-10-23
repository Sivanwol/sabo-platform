<?php

namespace App\Filament;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Tables\Table;

/**
 * Index page with create/edit modals for a DomainResource.
 */
abstract class ManageDomainRecords extends ManageRecords
{
    protected function getHeaderActions(): array
    {
        /** @var class-string<DomainResource> $resource */
        $resource = static::getResource();

        return [
            CreateAction::make()
                ->visible(fn (): bool => $resource::canCreate())
                ->using(fn (array $data, Action $action) => $resource::store($action, $data)),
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
