<?php

namespace App\Filament\Resources\Activities;

use App\Filament\DomainResource;
use App\Filament\Resources\Activities\Pages\ManageActivities;
use App\Support\DomainRecords;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Audit trail of staff changes. Read-only; the domain writes every row.
 */
class ActivitiesResource extends DomainResource
{
    protected static string $domain = 'activities';

    protected static string $labelKey = 'activity';

    protected static string $groupKey = 'system';

    protected static bool $writable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 3;

    public static function table(Table $table): Table
    {
        return $table
            ->records(DomainRecords::source(static::$domain))
            ->columns([
                TextColumn::make('log_name')->label(__('admin.fields.log_name'))->sortable(),
                TextColumn::make('description')->label(__('admin.fields.activity_description'))->limit(60),
                TextColumn::make('subject_type')->label(__('admin.fields.subject_type')),
                TextColumn::make('subject_id')->label(__('admin.fields.subject_id'))->toggleable(),
                TextColumn::make('event')->label(__('admin.fields.event'))->badge()->formatStateUsing(fn (?string $state): string => static::stateLabel($state))->sortable(),
                TextColumn::make('causer_type')->label(__('admin.fields.causer_type'))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('causer_id')->label(__('admin.fields.causer_id'))->toggleable(),
                TextColumn::make('created_at')->label(__('admin.fields.created_at'))->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('event')
                    ->label(__('admin.fields.event'))
                    ->options(['created' => __('admin.states.created'), 'updated' => __('admin.states.updated'), 'deleted' => __('admin.states.deleted')]),
            ])
            ->searchable();
    }

    public static function getPages(): array
    {
        return ['index' => ManageActivities::route('/')];
    }
}
