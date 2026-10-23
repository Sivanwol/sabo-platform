<?php

namespace App\Filament\Pages\AdPricing;

use App\Filament\DomainTablePage;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;

class VehicleAddons extends DomainTablePage
{
    protected static ?int $navigationSort = 40;

    protected static function resource(): string
    {
        return 'vehicle_addons';
    }

    protected static function labelKey(): string
    {
        return 'vehicle_addon';
    }

    protected static function group(): string
    {
        return 'ad_pricing';
    }

    protected static function columns(): array
    {
        return [
            TextColumn::make('name')->label(__('admin.fields.name'))->sortable(),
            TextColumn::make('slug')->label(__('admin.fields.slug'))->sortable(),
            IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
            TextColumn::make('sort_order')->label(__('admin.fields.sort_order'))->numeric()->sortable(),
        ];
    }

    protected static function fields(): array
    {
        return [
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
            TextInput::make('slug')->label(__('admin.fields.slug'))->required()->maxLength(50),
            Textarea::make('description')->label(__('admin.fields.description')),
            TextInput::make('sort_order')->label(__('admin.fields.sort_order'))->numeric()->default(0),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
        ];
    }
}
