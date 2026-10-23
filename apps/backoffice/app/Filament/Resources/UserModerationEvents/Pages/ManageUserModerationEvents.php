<?php

namespace App\Filament\Resources\UserModerationEvents\Pages;

use App\Filament\ManageDomainRecords;
use App\Filament\Resources\UserModerationEvents\UserModerationEventsResource;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

class ManageUserModerationEvents extends ManageDomainRecords
{
    protected static string $resource = UserModerationEventsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_csv')
                ->label(__('admin.actions.download_csv'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->url(route('admin.user-moderation-events.export')),
        ];
    }
}
