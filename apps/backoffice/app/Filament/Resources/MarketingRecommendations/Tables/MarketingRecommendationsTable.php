<?php

namespace App\Filament\Resources\MarketingRecommendations\Tables;

use App\Filament\Resources\MarketingRecommendations\MarketingRecommendationsResource;
use App\Grpc\MarketingWriteGateway;
use App\Models\MarketingRecommendationRecord;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class MarketingRecommendationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('שם')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('title')
                    ->label('כותרת')
                    ->limit(40)
                    ->placeholder('—'),
                TextColumn::make('body')
                    ->label('תוכן')
                    ->limit(60),
                IconColumn::make('is_published')
                    ->label('מפורסם')
                    ->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_published')->label('מפורסם'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->action(function (Collection $records): void {
                            $writer = app(MarketingWriteGateway::class);
                            foreach ($records as $record) {
                                $id = (string) $record->getKey();
                                if ($id !== '') {
                                    $writer->deleteRecommendation(['id' => $id]);
                                }
                            }

                            Notification::make()->success()->title('נמחק')->send();
                        }),
                ]),
            ])
            ->recordUrl(fn (MarketingRecommendationRecord $record): string => MarketingRecommendationsResource::getUrl('edit', ['record' => $record->getKey()]));
    }
}
