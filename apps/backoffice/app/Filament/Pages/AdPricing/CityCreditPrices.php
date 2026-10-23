<?php

namespace App\Filament\Pages\AdPricing;

use App\Filament\DomainTablePage;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;

class CityCreditPrices extends DomainTablePage
{
    protected static ?int $navigationSort = 30;

    protected static function resource(): string
    {
        return 'city_credit_prices';
    }

    protected static function labelKey(): string
    {
        return 'city_credit_price';
    }

    protected static function group(): string
    {
        return 'ad_pricing';
    }

    protected static function columns(): array
    {
        return [
            TextColumn::make('city_name')->label(__('admin.fields.city')),
            TextColumn::make('pickup_credits')->label(__('admin.fields.pickup_credits'))->numeric()->sortable(),
            TextColumn::make('dropoff_credits')->label(__('admin.fields.dropoff_credits'))->numeric()->sortable(),
        ];
    }

    protected static function fields(): array
    {
        return [
            Select::make('city_id')->label(__('admin.fields.city'))->options(fn (): array => static::options('cities'))->searchable()->required(),
            TextInput::make('pickup_credits')->label(__('admin.fields.pickup_credits'))->numeric()->minValue(0),
            TextInput::make('dropoff_credits')->label(__('admin.fields.dropoff_credits'))->numeric()->minValue(0),
        ];
    }
}
