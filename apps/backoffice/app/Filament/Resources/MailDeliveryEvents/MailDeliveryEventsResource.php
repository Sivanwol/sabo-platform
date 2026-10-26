<?php

namespace App\Filament\Resources\MailDeliveryEvents;

use App\Filament\DomainResource;
use App\Filament\Resources\MailDeliveryEvents\Pages\ManageMailDeliveryEvents;
use App\Support\DomainRecords;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Outbound mail log. Read-only.
 */
class MailDeliveryEventsResource extends DomainResource
{
    protected static string $domain = 'mail_delivery_events';

    protected static string $labelKey = 'mail_delivery_event';

    protected static string $groupKey = 'system';

    protected static bool $writable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?int $navigationSort = 4;

    public static function table(Table $table): Table
    {
        return $table
            ->records(DomainRecords::source(static::$domain))
            ->columns([
                TextColumn::make('template_key')->label(__('admin.fields.template_key'))->badge()->sortable(),
                TextColumn::make('recipient')->label(__('admin.fields.recipient')),
                TextColumn::make('mailer')->label(__('admin.fields.mailer'))->badge()->toggleable(),
                TextColumn::make('status')
                    ->label(__('admin.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => static::stateLabel($state))
                    ->color(fn (string $state): string => match ($state) {
                        'sent' => 'success',
                        'failed' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('error_message')->label(__('admin.fields.error_message'))->limit(60)->placeholder('-')->toggleable(),
                TextColumn::make('created_at')->label(__('admin.fields.created_at'))->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label(__('admin.fields.status'))
                    ->options(['queued' => __('admin.states.queued'), 'sent' => __('admin.states.sent'), 'failed' => __('admin.states.failed')]),
            ])
            ->searchable();
    }

    public static function getPages(): array
    {
        return ['index' => ManageMailDeliveryEvents::route('/')];
    }
}
