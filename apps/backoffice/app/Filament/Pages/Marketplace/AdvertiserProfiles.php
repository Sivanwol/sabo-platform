<?php

namespace App\Filament\Pages\Marketplace;

use App\Filament\DomainTablePage;
use Filament\Tables\Columns\TextColumn;

class AdvertiserProfiles extends DomainTablePage
{
    protected static ?int $navigationSort = 60;

    protected static function resource(): string
    {
        return 'advertiser_profiles';
    }

    protected static function labelKey(): string
    {
        return 'advertiser_profile';
    }

    protected static function group(): string
    {
        return 'marketplace';
    }

    protected static function columns(): array
    {
        return [
            TextColumn::make('display_name')->label(__('admin.fields.display_name'))->sortable(),
            TextColumn::make('advertiser_type')->label(__('admin.fields.type'))->badge()
                ->formatStateUsing(fn (?string $state): string => __("admin.states.advertiser_types.{$state}")),
            TextColumn::make('city_name')->label(__('admin.fields.city')),
            TextColumn::make('street')->label(__('admin.fields.street')),
            TextColumn::make('created_at')->label(__('admin.fields.created_at'))->dateTime('d/m/Y H:i')->sortable(),
        ];
    }
}
