<?php

namespace App\Filament\Pages\Marketplace;

use App\Enums\AdTypeKind;
use App\Filament\DomainTablePage;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;

class AdTypes extends DomainTablePage
{
    protected static ?int $navigationSort = 40;

    protected static function resource(): string
    {
        return 'ad_types';
    }

    protected static function labelKey(): string
    {
        return 'ad_type';
    }

    protected static function group(): string
    {
        return 'marketplace';
    }

    protected static function columns(): array
    {
        return [
            TextColumn::make('name')->label(__('admin.fields.name'))->sortable(),
            TextColumn::make('slug')->label(__('admin.fields.slug')),
            TextColumn::make('kind')->label(__('admin.fields.ad_type'))->badge()
                ->formatStateUsing(fn (?string $state): string => AdTypeKind::tryFrom((string) $state)?->label() ?? (string) $state),
            IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean()->sortable(),
            IconColumn::make('is_public')->label(__('admin.fields.is_public'))->boolean(),
            TextColumn::make('sort_order')->label(__('admin.fields.sort_order'))->numeric()->sortable(),
        ];
    }

    protected static function filters(): array
    {
        return [SelectFilter::make('kind')->label(__('admin.fields.ad_type'))->options(AdTypeKind::options())];
    }

    protected static function fields(): array
    {
        return [
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
            TextInput::make('slug')->label(__('admin.fields.slug'))->required()->maxLength(255),
            Select::make('kind')->label(__('admin.fields.ad_type'))->options(AdTypeKind::options())->required(),
            TextInput::make('sort_order')->label(__('admin.fields.sort_order'))->numeric()->default(0),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
            Toggle::make('is_public')->label(__('admin.fields.is_public'))->default(true),
        ];
    }
}
