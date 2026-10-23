<?php

namespace App\Filament\Resources\CreditCouponRecipients;

use App\Filament\DomainResource;
use App\Filament\Resources\CreditCouponRecipients\Pages\ManageCreditCouponRecipients;
use App\Filament\Resources\CreditCoupons\CreditCouponsResource;
use App\Support\DomainRecords;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CreditCouponRecipientsResource extends DomainResource
{
    protected static string $domain = 'credit_coupon_recipients';

    protected static string $labelKey = 'credit_coupon_recipient';

    protected static string $groupKey = 'payments';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 30;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('credit_coupon_id')->label(__('admin.resources.credit_coupon.singular'))->options(fn (): array => CreditCouponsResource::options())->searchable()->required(),
            TextInput::make('email')->label(__('admin.fields.email'))->email()->maxLength(255),
            TextInput::make('phone')->label(__('admin.fields.phone'))->maxLength(50),
            TextInput::make('credits')->label(__('admin.fields.credits'))->helperText(__('admin.helpers.credit_coupon_recipient_credits'))->numeric()->integer()->minValue(1)->maxValue(10000),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->records(DomainRecords::source(static::$domain))
            ->searchable()
            ->columns([
                TextColumn::make('coupon_code')->label(__('admin.fields.code')),
                TextColumn::make('email')->label(__('admin.fields.email'))->sortable(),
                TextColumn::make('phone')->label(__('admin.fields.phone')),
                TextColumn::make('credits')->label(__('admin.fields.credits'))->placeholder(__('admin.values.default'))->numeric()->sortable(),
                TextColumn::make('redeemed_at')->label(__('admin.fields.redeemed_at'))->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('credit_coupon_id')->label(__('admin.resources.credit_coupon.singular'))->options(fn (): array => CreditCouponsResource::options())->searchable(),
            ])
            ->recordActions(static::rowActions());
    }

    public static function getPages(): array
    {
        return ['index' => ManageCreditCouponRecipients::route('/')];
    }
}
