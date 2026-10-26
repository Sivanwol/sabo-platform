<?php

namespace App\Filament\Pages\Marketplace;

use App\Filament\DomainTablePage;
use App\Grpc\MarketplaceWriteGateway;
use App\Models\DomainRecord;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Sabo\Contracts\PlatformException;

class FulfillmentExports extends DomainTablePage
{
    protected static ?int $navigationSort = 90;

    protected static function resource(): string
    {
        return 'fulfillment_exports';
    }

    protected static function labelKey(): string
    {
        return 'fulfillment_export';
    }

    protected static function group(): string
    {
        return 'marketplace';
    }

    protected static function columns(): array
    {
        return [
            TextColumn::make('filename')->label(__('admin.fields.file'))->sortable(),
            TextColumn::make('status')->label(__('admin.fields.status'))->badge()->sortable(),
            TextColumn::make('generated_at')->label(__('admin.fields.generated_at'))->dateTime('d/m/Y H:i')->sortable(),
            TextColumn::make('sent_at')->label(__('admin.fields.sent_at'))->dateTime('d/m/Y H:i')->sortable(),
        ];
    }

    protected function rowActions(): array
    {
        return [
            Action::make('download')
                ->label(__('admin.actions.download_csv'))
                ->action(function (DomainRecord $record): void {
                    try {
                        $url = app(MarketplaceWriteGateway::class)->exportDownloadUrl((string) $record->getKey());
                    } catch (PlatformException) {
                        Notification::make()->danger()->title('ההורדה נכשלה. נסו שוב.')->send();

                        return;
                    }
                    $this->js('window.open('.json_encode($url).', "_blank")');
                }),
        ];
    }
}
