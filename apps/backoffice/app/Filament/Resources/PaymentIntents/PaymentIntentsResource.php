<?php

namespace App\Filament\Resources\PaymentIntents;

use App\Filament\DomainResource;
use App\Filament\Resources\PaymentIntents\Pages\ManagePaymentIntents;
use App\Grpc\PaymentsWriteGateway;
use App\Models\DomainRecord;
use App\Support\DomainRecords;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PaymentIntentsResource extends DomainResource
{
    protected static string $domain = 'payment_intents';

    protected static string $labelKey = 'payment_intent';

    protected static string $groupKey = 'payments';

    protected static bool $writable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?int $navigationSort = 70;

    public static function table(Table $table): Table
    {
        return $table
            ->records(DomainRecords::source(static::$domain))
            ->searchable()
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('advertiser_name')->label(__('admin.resources.advertiser_profile.singular')),
                TextColumn::make('provider')->label(__('admin.fields.provider')),
                TextColumn::make('local_reference')->label(__('admin.fields.local_reference'))->copyable(),
                TextColumn::make('cardcom_low_profile_code')->label(__('admin.fields.provider_low_profile_code'))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('amount_minor')->label(__('admin.fields.amount_minor'))->numeric()->sortable(),
                TextColumn::make('currency')->label(__('admin.fields.currency')),
                TextColumn::make('vat_rate')->label(__('admin.fields.vat_rate'))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge()->sortable()
                    ->formatStateUsing(fn (?string $state): string => static::stateLabel($state))
                    ->color(fn (?string $state): string => match ($state) {
                        'paid' => 'success',
                        'failed', 'cancelled', 'refunded' => 'danger',
                        'partial_refund' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('paid_at')->label(__('admin.fields.paid_at'))->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('admin.fields.status'))->options(array_combine(
                    $statuses = ['pending', 'paid', 'failed', 'cancelled', 'refunded', 'partial_refund'],
                    array_map(static::stateLabel(...), $statuses),
                )),
            ])
            ->recordActions([
                Action::make('open_payment_link')
                    ->label(__('admin.actions.open_payment_link'))
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->visible(fn (DomainRecord $record): bool => (bool) $record->has_payment_link)
                    ->action(function (DomainRecord $record, Action $action): void {
                        $url = static::guard($action, fn (): string => app(PaymentsWriteGateway::class)->paymentLink((string) $record->getKey()));

                        Notification::make()
                            ->success()
                            ->title(__('admin.fields.payment_url'))
                            ->persistent()
                            ->actions([Action::make('open')->label(__('admin.actions.open_payment_link'))->url($url, shouldOpenInNewTab: true)])
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePaymentIntents::route('/')];
    }
}
