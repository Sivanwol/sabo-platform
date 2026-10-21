<?php

namespace App\Filament\Resources\MarketingFaqs\Tables;

use App\Enums\FaqPlacement;
use App\Filament\Resources\MarketingFaqs\MarketingFaqsResource;
use App\Grpc\MarketingWriteGateway;
use App\Models\MarketingFaqRecord;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class MarketingFaqsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('placement')
                    ->label('מיקום')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => FaqPlacement::tryFrom($state)?->label() ?? $state),
                TextColumn::make('question')
                    ->label('שאלה')
                    ->searchable()
                    ->limit(60),
                IconColumn::make('is_published')
                    ->label('מפורסם')
                    ->boolean(),
                TextColumn::make('sort_order')
                    ->label('סדר')
                    ->numeric()
                    ->sortable(),
            ])
            ->defaultSort('sort_order')
            ->filters([
                SelectFilter::make('placement')
                    ->label('מיקום')
                    ->options(FaqPlacement::options()),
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
                                    $writer->deleteFaq(['id' => $id]);
                                }
                            }

                            Notification::make()->success()->title('נמחק')->send();
                        }),
                ]),
            ])
            ->recordUrl(fn (MarketingFaqRecord $record): string => MarketingFaqsResource::getUrl('edit', ['record' => $record->getKey()]));
    }
}
