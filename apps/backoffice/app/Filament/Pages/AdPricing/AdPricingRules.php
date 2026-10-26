<?php

namespace App\Filament\Pages\AdPricing;

use App\Filament\DomainTablePage;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;

class AdPricingRules extends DomainTablePage
{
    protected static ?int $navigationSort = 20;

    /** Vehicle slug to Hebrew name, as the domain stores them. */
    public const VEHICLES = [
        'bicycle_scooter' => 'אופניים -קורקינט',
        'motorcycle' => 'אופנוע',
        'private_car' => 'רכב פרטי',
        'small_commercial' => 'מסחרי קטן',
        'large_commercial' => 'מסחרי גדול',
    ];

    protected static function resource(): string
    {
        return 'ad_pricing_rules';
    }

    protected static function labelKey(): string
    {
        return 'ad_pricing_rule';
    }

    protected static function group(): string
    {
        return 'ad_pricing';
    }

    protected static function components(): array
    {
        return [
            'vehicle' => __('admin.states.pricing_components.vehicle'),
            'ad_type' => __('admin.states.pricing_components.ad_type'),
            'cargo_type' => __('admin.fields.cargo_type'),
            'live_days' => __('admin.states.pricing_components.live_days'),
            'location' => __('admin.states.pricing_components.location'),
        ];
    }

    protected static function columns(): array
    {
        return [
            TextColumn::make('label')->label(__('admin.fields.label'))->sortable(),
            TextColumn::make('key')->label(__('admin.fields.key'))->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('component')->label(__('admin.fields.component'))->badge()
                ->formatStateUsing(fn (?string $state): string => static::components()[$state] ?? (string) $state),
            TextColumn::make('vehicle_type')->label(__('admin.fields.vehicle_type'))
                ->formatStateUsing(fn (?string $state): string => self::VEHICLES[$state] ?? (string) $state),
            TextColumn::make('credits')->label(__('admin.fields.credits'))->numeric()->sortable(),
            IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
        ];
    }

    protected static function filters(): array
    {
        return [SelectFilter::make('component')->label(__('admin.fields.component'))->options(static::components())];
    }

    protected static function fields(): array
    {
        return [
            TextInput::make('key')->label(__('admin.fields.key'))->required()->maxLength(255),
            TextInput::make('label')->label(__('admin.fields.label'))->required()->maxLength(255),
            Select::make('component')->label(__('admin.fields.component'))->options(static::components())->required(),
            Select::make('vehicle_type')->label(__('admin.fields.vehicle_type'))->options(self::VEHICLES),
            Select::make('ad_type_id')->label(__('admin.fields.ad_type'))->options(fn (): array => static::options('ad_types')),
            Select::make('cargo_type_id')->label(__('admin.fields.cargo_type'))->options(fn (): array => static::options('cargo_types')),
            TextInput::make('credits')->label(__('admin.fields.credits'))->numeric()->minValue(0)->required(),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
        ];
    }
}
