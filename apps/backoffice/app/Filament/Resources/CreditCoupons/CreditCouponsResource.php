<?php

namespace App\Filament\Resources\CreditCoupons;

use App\Filament\DomainResource;
use App\Filament\Resources\CreditCoupons\Pages\ManageCreditCoupons;
use App\Grpc\DomainGateway;
use App\Support\DomainRecords;
use BackedEnum;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CreditCouponsResource extends DomainResource
{
    protected static string $domain = 'credit_coupons';

    protected static string $labelKey = 'credit_coupon';

    protected static string $groupKey = 'payments';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?int $navigationSort = 20;

    /**
     * Coupon id => code, for pickers on other screens.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $rows = app(DomainGateway::class)->staffResource('List', ['resource' => static::$domain, 'records_per_page' => 100, 'sort_column' => 'code'])['data'] ?? [];

        return array_column($rows, 'code', 'id');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label(__('admin.fields.code'))->helperText(__('admin.helpers.credit_coupon_code'))->maxLength(64),
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
            TextInput::make('credits')->label(__('admin.fields.credits'))->numeric()->integer()->minValue(1)->required(),
            TextInput::make('max_redemptions')->label(__('admin.fields.max_redemptions'))->helperText(__('admin.helpers.credit_coupon_max_redemptions'))->numeric()->integer()->minValue(1),
            TextInput::make('max_redemptions_per_advertiser')->label(__('admin.fields.max_redemptions_per_advertiser'))->numeric()->integer()->minValue(1)->default(1)->required(),
            DateTimePicker::make('starts_at')->label(__('admin.fields.starts_at')),
            DateTimePicker::make('expires_at')->label(__('admin.fields.expires_at')),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->records(DomainRecords::source(static::$domain))
            ->searchable()
            ->columns([
                TextColumn::make('code')->label(__('admin.fields.code'))->sortable()->copyable(),
                TextColumn::make('name')->label(__('admin.fields.name'))->sortable(),
                TextColumn::make('credits')->label(__('admin.fields.credits'))->numeric()->sortable(),
                TextColumn::make('redemptions_count')->label(__('admin.fields.redemptions'))->sortable(),
                TextColumn::make('recipients_count')->label(__('admin.fields.recipients'))->sortable(),
                TextColumn::make('max_redemptions')->label(__('admin.fields.max_redemptions'))->placeholder('∞'),
                TextColumn::make('expires_at')->label(__('admin.fields.expires_at'))->dateTime('d/m/Y H:i')->sortable(),
                IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
            ])
            ->filters([TernaryFilter::make('is_active')->label(__('admin.fields.is_active'))])
            ->recordActions(static::rowActions());
    }

    public static function getPages(): array
    {
        return ['index' => ManageCreditCoupons::route('/')];
    }
}
