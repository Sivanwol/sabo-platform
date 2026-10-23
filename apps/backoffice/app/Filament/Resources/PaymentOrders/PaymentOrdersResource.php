<?php

namespace App\Filament\Resources\PaymentOrders;

use App\Filament\DomainResource;
use App\Filament\Resources\PaymentOrders\Pages\ManagePaymentOrders;
use App\Support\DomainRecords;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PaymentOrdersResource extends DomainResource
{
    protected static string $domain = 'payment_orders';

    protected static string $labelKey = 'payment_order';

    protected static string $groupKey = 'payments';

    protected static bool $writable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static ?int $navigationSort = 60;

    public static function table(Table $table): Table
    {
        return $table
            ->records(DomainRecords::source(static::$domain))
            ->searchable()
            ->defaultSort('ordered_at', 'desc')
            ->columns([
                TextColumn::make('payment_intent_id')->label(__('admin.fields.payment_intent')),
                TextColumn::make('advertiser_name')->label(__('admin.resources.advertiser_profile.singular')),
                TextColumn::make('provider')->label(__('admin.fields.provider')),
                TextColumn::make('transaction_id')->label(__('admin.fields.transaction_id'))->copyable(),
                TextColumn::make('document_number')->label(__('admin.fields.document_number')),
                TextColumn::make('return_value')->label(__('admin.fields.return_value'))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('amount_minor')->label(__('admin.fields.amount_minor'))->numeric()->sortable(),
                TextColumn::make('currency')->label(__('admin.fields.currency')),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge()->sortable()->formatStateUsing(fn (?string $state): string => static::stateLabel($state)),
                TextColumn::make('ordered_at')->label(__('admin.fields.ordered_at'))->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('admin.fields.status'))->options(array_combine(
                    $statuses = ['matched', 'unmatched', 'paid', 'cancelled', 'refunded', 'partial_refund'],
                    array_map(static::stateLabel(...), $statuses),
                )),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePaymentOrders::route('/')];
    }
}
