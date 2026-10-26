<?php

namespace App\Filament\Pages\Marketplace;

use App\Filament\DomainTablePage;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;

class Categories extends DomainTablePage
{
    protected static ?int $navigationSort = 30;

    protected static function resource(): string
    {
        return 'categories';
    }

    protected static function labelKey(): string
    {
        return 'category';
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
            TextColumn::make('icon_key')->label(__('admin.fields.icon_key'))
                ->formatStateUsing(fn (?string $state): string => __("admin.category_icons.{$state}")),
            TextColumn::make('color_key')->label(__('admin.fields.color_key'))
                ->formatStateUsing(fn (?string $state): string => __("admin.category_colors.{$state}")),
            IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean()->sortable(),
            TextColumn::make('sort_order')->label(__('admin.fields.sort_order'))->numeric()->sortable(),
        ];
    }

    protected static function fields(): array
    {
        return [
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
            TextInput::make('slug')->label(__('admin.fields.slug'))->required()->maxLength(255),
            Select::make('icon_key')->label(__('admin.fields.icon_key'))->options(__('admin.category_icons'))->required(),
            Select::make('color_key')->label(__('admin.fields.color_key'))->options(__('admin.category_colors'))->default('slate')->required(),
            TextInput::make('sort_order')->label(__('admin.fields.sort_order'))->numeric()->default(0),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
        ];
    }
}
