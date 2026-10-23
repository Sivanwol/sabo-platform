<?php

namespace App\Filament\Resources\RefundRequests;

use App\Filament\DomainResource;
use App\Filament\Resources\RefundRequests\Pages\ManageRefundRequests;
use App\Support\DomainRecords;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RefundRequestsResource extends DomainResource
{
    protected static string $domain = 'refund_requests';

    protected static string $labelKey = 'refund_request';

    protected static string $groupKey = 'payments';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnLeft;

    protected static ?int $navigationSort = 80;

    /**
     * @return array<string, string>
     */
    private static function options(array $values): array
    {
        return array_combine($values, array_map(static::stateLabel(...), $values));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('payment_order_id')->label(__('admin.fields.payment_order'))->numeric()->integer(),
            TextInput::make('payment_intent_id')->label(__('admin.fields.payment_intent'))->numeric()->integer(),
            Select::make('type')->label(__('admin.fields.refund_type'))->options(self::options(['cancel', 'refund']))->default('refund')->required(),
            TextInput::make('amount_minor')->label(__('admin.fields.amount_minor'))->numeric()->integer()->minValue(0)->default(0)->required(),
            TextInput::make('currency')->label(__('admin.fields.currency'))->default('ILS')->length(3)->required(),
            Textarea::make('reason')->label(__('admin.fields.reason'))->maxLength(2000)->columnSpanFull(),
            Select::make('status')->label(__('admin.fields.status'))->options(self::options(['pending', 'processed', 'failed']))->default('pending')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->records(DomainRecords::source(static::$domain))
            ->searchable()
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('payment_order_id')->label(__('admin.fields.payment_order')),
                TextColumn::make('payment_intent_id')->label(__('admin.fields.payment_intent')),
                TextColumn::make('type')->label(__('admin.fields.refund_type'))->sortable()->formatStateUsing(fn (?string $state): string => static::stateLabel($state)),
                TextColumn::make('amount_minor')->label(__('admin.fields.amount_minor'))->numeric()->sortable(),
                TextColumn::make('currency')->label(__('admin.fields.currency')),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge()->sortable()->formatStateUsing(fn (?string $state): string => static::stateLabel($state)),
                TextColumn::make('processed_at')->label(__('admin.fields.processed_at'))->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('admin.fields.status'))->options(self::options(['pending', 'processed', 'failed'])),
                SelectFilter::make('type')->label(__('admin.fields.refund_type'))->options(self::options(['cancel', 'refund'])),
            ])
            ->recordActions(static::rowActions());
    }

    public static function getPages(): array
    {
        return ['index' => ManageRefundRequests::route('/')];
    }
}
