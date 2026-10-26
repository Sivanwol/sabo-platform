<?php

namespace App\Filament\Resources\CreditPackages;

use App\Filament\DomainResource;
use App\Filament\Resources\CreditPackages\Pages\ManageCreditPackages;
use App\Support\DomainRecords;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CreditPackagesResource extends DomainResource
{
    protected static string $domain = 'credit_packages';

    protected static string $labelKey = 'credit_package';

    protected static string $groupKey = 'payments';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
            TextInput::make('credits')->label(__('admin.fields.credits'))->numeric()->integer()->minValue(1)->required(),
            TextInput::make('amount_minor')->label(__('admin.fields.amount_minor'))->numeric()->integer()->minValue(0),
            TextInput::make('currency')->label(__('admin.fields.currency'))->default('ILS')->length(3)->required(),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
            TextInput::make('sort_order')->label(__('admin.fields.sort_order'))->numeric()->integer()->minValue(0)->default(0)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->records(DomainRecords::source(static::$domain))
            ->searchable()
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->sortable(),
                TextColumn::make('credits')->label(__('admin.fields.credits'))->numeric()->sortable(),
                TextColumn::make('amount_minor')->label(__('admin.fields.amount_minor'))->numeric()->sortable(),
                TextColumn::make('currency')->label(__('admin.fields.currency'))->badge(),
                IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
            ])
            ->filters([TernaryFilter::make('is_active')->label(__('admin.fields.is_active'))])
            ->recordActions(static::rowActions());
    }

    public static function getPages(): array
    {
        return ['index' => ManageCreditPackages::route('/')];
    }
}
