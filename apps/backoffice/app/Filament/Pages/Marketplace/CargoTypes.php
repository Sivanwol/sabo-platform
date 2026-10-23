<?php

namespace App\Filament\Pages\Marketplace;

use App\Filament\DomainTablePage;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;

class CargoTypes extends DomainTablePage
{
    protected static ?int $navigationSort = 50;

    protected static function resource(): string
    {
        return 'cargo_types';
    }

    protected static function labelKey(): string
    {
        return 'cargo_type';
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
            IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean()->sortable(),
            TextColumn::make('sort_order')->label(__('admin.fields.sort_order'))->numeric()->sortable(),
        ];
    }

    protected static function fields(): array
    {
        return [
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
            TextInput::make('slug')->label(__('admin.fields.slug'))->required()->maxLength(255),
            TextInput::make('sort_order')->label(__('admin.fields.sort_order'))->numeric()->default(0),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
        ];
    }
}
