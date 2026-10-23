<?php

namespace App\Filament\Resources\VehicleDuplicateReports;

use App\Filament\DomainResource;
use App\Filament\Resources\VehicleDuplicateReports\Pages\ManageVehicleDuplicateReports;
use App\Grpc\SystemWriteGateway;
use App\Models\DomainRecord;
use App\Support\DomainRecords;
use App\Support\StaffAbilities;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Courier plates that two users tried to register. Operators read; admins mark a report resolved.
 */
class VehicleDuplicateReportsResource extends DomainResource
{
    protected static string $domain = 'vehicle_duplicate_reports';

    protected static string $labelKey = 'vehicle_duplicate_report';

    protected static string $groupKey = 'system';

    protected static bool $writable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static ?int $navigationSort = 5;

    public static function table(Table $table): Table
    {
        return $table
            ->records(DomainRecords::source(static::$domain))
            ->columns([
                TextColumn::make('vehicle_identifier')->label(__('admin.fields.vehicle_identifier'))->sortable(),
                TextColumn::make('attempting_email')->label(__('admin.fields.attempting_user')),
                TextColumn::make('attempting_phone')->label(__('admin.fields.attempting_phone')),
                TextColumn::make('existing_email')->label(__('admin.fields.existing_user')),
                TextColumn::make('existing_phone')->label(__('admin.fields.existing_phone')),
                TextColumn::make('context')->label(__('admin.fields.context'))->badge()->sortable(),
                TextColumn::make('status')
                    ->label(__('admin.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => static::stateLabel($state !== null ? "status_{$state}" : null))
                    ->color(fn (string $state): string => $state === 'open' ? 'warning' : 'success')
                    ->sortable(),
                TextColumn::make('created_at')->label(__('admin.fields.created_at'))->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label(__('admin.fields.status'))
                    ->options(['open' => __('admin.states.status_open'), 'resolved' => __('admin.states.status_resolved')]),
            ])
            ->searchable()
            ->recordActions([
                Action::make('resolve')
                    ->label(__('admin.actions.resolve'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->requiresConfirmation()
                    ->successNotificationTitle(__('admin.messages.duplicate_resolved'))
                    ->visible(fn (DomainRecord $record): bool => StaffAbilities::canWrite() && $record->status === 'open')
                    ->action(function (DomainRecord $record, Action $action): void {
                        static::guard($action, fn () => app(SystemWriteGateway::class)->resolveVehicleDuplicate((string) $record->getKey()));
                        $action->success();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageVehicleDuplicateReports::route('/')];
    }
}
