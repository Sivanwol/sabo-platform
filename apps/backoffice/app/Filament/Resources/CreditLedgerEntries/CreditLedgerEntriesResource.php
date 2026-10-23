<?php

namespace App\Filament\Resources\CreditLedgerEntries;

use App\Filament\DomainResource;
use App\Filament\Resources\CreditLedgerEntries\Pages\ManageCreditLedgerEntries;
use App\Support\DomainRecords;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CreditLedgerEntriesResource extends DomainResource
{
    protected static string $domain = 'credit_ledger_entries';

    protected static string $labelKey = 'credit_ledger_entry';

    protected static string $groupKey = 'payments';

    protected static bool $writable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static ?int $navigationSort = 50;

    public static function table(Table $table): Table
    {
        return $table
            ->records(DomainRecords::source(static::$domain))
            ->searchable()
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label(__('admin.fields.created_at'))->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('advertiser_name')->label(__('admin.fields.advertiser_profile')),
                TextColumn::make('advertiser_email')->label(__('admin.fields.email'))->toggleable(),
                TextColumn::make('type')->label(__('admin.fields.type'))->badge()->sortable()->formatStateUsing(fn (?string $state): string => __("admin.states.credit_ledger_types.{$state}")),
                TextColumn::make('credits_delta')->label(__('admin.fields.credits_delta'))->numeric()->sortable(),
                TextColumn::make('balance_after')->label(__('admin.fields.balance_after'))->numeric()->sortable(),
                TextColumn::make('coupon_code')->label(__('admin.fields.coupon_code'))->toggleable(),
                TextColumn::make('description')->label(__('admin.fields.description'))->limit(40)->toggleable(),
            ])
            ->filters([
                SelectFilter::make('type')->label(__('admin.fields.type'))->options(__('admin.states.credit_ledger_types')),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCreditLedgerEntries::route('/')];
    }
}
