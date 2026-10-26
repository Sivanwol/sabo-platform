<?php

namespace App\Filament\Pages\Marketplace;

use App\Filament\DomainTablePage;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;

class Cities extends DomainTablePage
{
    protected static ?int $navigationSort = 20;

    protected static function resource(): string
    {
        return 'cities';
    }

    protected static function labelKey(): string
    {
        return 'city';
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
            TextColumn::make('status')->label(__('admin.fields.status'))->badge()->sortable()
                ->formatStateUsing(fn (?string $state): string => __("admin.states.{$state}")),
        ];
    }

    protected static function filters(): array
    {
        return [SelectFilter::make('status')->label(__('admin.fields.status'))->options(static::statuses())];
    }

    /**
     * @return array<string, string>
     */
    protected static function statuses(): array
    {
        return ['active' => __('admin.states.active'), 'inactive' => __('admin.states.inactive')];
    }

    protected static function fields(): array
    {
        return [
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
            TextInput::make('slug')->label(__('admin.fields.slug'))->maxLength(255),
            Select::make('status')->label(__('admin.fields.status'))->options(static::statuses())->default('active')->required(),
        ];
    }
}
