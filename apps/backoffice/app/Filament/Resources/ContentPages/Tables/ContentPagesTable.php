<?php

namespace App\Filament\Resources\ContentPages\Tables;

use App\Filament\Resources\ContentPages\ContentPagesResource;
use App\Grpc\ContentWriteGateway;
use App\Grpc\DomainGateway;
use App\Models\ContentPageRecord;
use App\Support\ContentErrors;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Sabo\Contracts\PlatformException;

class ContentPagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->records(fn (int|string $page, int|string $recordsPerPage, ?string $search, ?string $sortColumn, ?string $sortDirection, ?array $filters): LengthAwarePaginator => self::page(
                app(DomainGateway::class),
                (int) $page,
                (int) $recordsPerPage,
                $search,
                $filters['status']['value'] ?? null,
            ))
            ->columns([
                TextColumn::make('title')->label(__('admin.fields.title')),
                TextColumn::make('slug')->label(__('admin.fields.slug'))->prefix('/'),
                TextColumn::make('status')
                    ->label(__('admin.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => __("admin.states.content_page_status.{$state}"))
                    ->color(fn (?string $state): string => match ($state) {
                        'published' => 'success',
                        'unpublished' => 'warning',
                        default => 'gray',
                    }),
                IconColumn::make('has_unpublished_changes')
                    ->label(__('admin.resources.content_page.unpublished_changes'))
                    ->boolean(),
                TextColumn::make('updated_at')->label('עודכן')->dateTime('d/m/Y H:i'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('admin.fields.status'))
                    ->options([
                        'draft' => __('admin.states.content_page_status.draft'),
                        'published' => __('admin.states.content_page_status.published'),
                        'unpublished' => __('admin.states.content_page_status.unpublished'),
                    ]),
            ])
            ->searchable()
            ->recordActions([
                EditAction::make(),
                Action::make('viewPublic')
                    ->label(__('admin.resources.content_page.view_public'))
                    ->visible(fn (ContentPageRecord $record): bool => $record->status === 'published')
                    ->url(fn (ContentPageRecord $record): string => ContentPagesResource::platformPublicUrl((string) $record->slug), shouldOpenInNewTab: true),
                Action::make('liveEdit')
                    ->label(__('admin.resources.content_page.live_edit'))
                    ->visible(fn (ContentPageRecord $record): bool => ContentPagesResource::canEdit($record))
                    ->action(fn (ContentPageRecord $record, $livewire) => $livewire->js('window.open('.json_encode(ContentPagesResource::platformDraftUrl((string) $record->getKey(), 'edit')).', "_blank")')),
                Action::make('unpublish')
                    ->label(__('admin.resources.content_page.unpublish'))
                    ->requiresConfirmation()
                    ->visible(fn (ContentPageRecord $record): bool => ContentPagesResource::canEdit($record) && $record->status === 'published')
                    ->action(fn (ContentPageRecord $record) => self::run(fn () => app(ContentWriteGateway::class)->unpublish((string) $record->getKey()))),
                DeleteAction::make()
                    ->visible(fn (ContentPageRecord $record): bool => ContentPagesResource::canDelete($record))
                    ->action(fn (ContentPageRecord $record) => self::run(fn () => app(ContentWriteGateway::class)->delete((string) $record->getKey()))),
            ]);
    }

    /**
     * One page of rows as ContentPageRecord models.
     *
     * @param  ?string  $status  Empty means all statuses.
     */
    public static function page(DomainGateway $gateway, int $page, int $perPage, ?string $search, ?string $status): LengthAwarePaginator
    {
        $result = $gateway->contentPages($page, $perPage, $search, $status);

        return new LengthAwarePaginator(
            array_map(fn (array $row): ContentPageRecord => ContentPageRecord::fromRow($row), $result['data']),
            $result['total'],
            $result['per_page'],
            $result['current_page'],
        );
    }

    private static function run(callable $write): void
    {
        try {
            $write();
        } catch (PlatformException $e) {
            Notification::make()->danger()->title(ContentErrors::message($e))->send();

            return;
        }

        Notification::make()->success()->title(__('admin.resources.content_page.saved'))->send();
    }
}
