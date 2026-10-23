<?php

namespace App\Filament\Pages\Marketplace;

use App\Filament\DomainTablePage;
use App\Filament\Pages\AdPricing\AdPricingRules;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;

class CourierProfiles extends DomainTablePage
{
    protected static ?int $navigationSort = 70;

    protected static function resource(): string
    {
        return 'courier_profiles';
    }

    protected static function labelKey(): string
    {
        return 'courier_profile';
    }

    protected static function group(): string
    {
        return 'marketplace';
    }

    protected static function columns(): array
    {
        return [
            TextColumn::make('user_name')->label(__('admin.fields.name')),
            TextColumn::make('city_name')->label(__('admin.fields.city')),
            TextColumn::make('vehicle_type')->label(__('admin.fields.vehicle_type'))->sortable()
                ->formatStateUsing(fn (?string $state): string => AdPricingRules::VEHICLES[$state] ?? (string) $state),
            TextColumn::make('vehicle_identifier')->label(__('admin.fields.vehicle_identifier')),
            IconColumn::make('vehicle_test_valid')->label(__('admin.fields.vehicle_test_valid'))->boolean(),
            IconColumn::make('insurance_valid')->label(__('admin.fields.insurance_valid'))->boolean(),
        ];
    }
}
