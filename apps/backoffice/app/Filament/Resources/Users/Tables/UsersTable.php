<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\DomainResource;
use App\Filament\Resources\Users\UsersResource;
use App\Grpc\StaffWriteGateway;
use App\Grpc\SystemWriteGateway;
use App\Models\DomainRecord;
use App\Support\DomainRecords;
use App\Support\StaffAbilities;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->records(DomainRecords::source('users'))
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->sortable(),
                TextColumn::make('email')->label(__('admin.fields.email'))->sortable(),
                TextColumn::make('phone')->label(__('admin.fields.phone')),
                TextColumn::make('roles')
                    ->label(__('admin.fields.roles'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): ?string => filled($state) ? __("admin.role_labels.{$state}") : null),
                TextColumn::make('user_type')
                    ->label(__('admin.fields.user_type'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): ?string => filled($state) ? __("admin.states.user_types.{$state}") : null),
                TextColumn::make('status')
                    ->label(__('admin.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => DomainResource::stateLabel($state))
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'suspended' => 'warning',
                        'banned' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                IconColumn::make('onboarding_completed_at')
                    ->label(__('admin.fields.onboarding_completed'))
                    ->state(fn (DomainRecord $record): bool => filled($record->onboarding_completed_at))
                    ->boolean(),
                TextColumn::make('created_at')->label(__('admin.fields.registered_at'))->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('suspended_at')->label(__('admin.fields.suspended_at'))->dateTime('d/m/Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('banned_at')->label(__('admin.fields.banned_at'))->dateTime('d/m/Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('email_verified_at')->label(__('admin.fields.email_verified_at'))->dateTime('d/m/Y H:i')->sortable()->toggleable(),
                TextColumn::make('must_change_password')
                    ->label(__('admin.fields.must_change_password'))
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? __('admin.states.yes') : __('admin.states.no'))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('role')
                    ->label(__('admin.fields.roles'))
                    ->options(fn (): array => collect(['super_admin', 'admin', 'operator', 'advertiser_user', 'delivery_user'])
                        ->mapWithKeys(fn (string $role): array => [$role => __("admin.role_labels.{$role}")])
                        ->all()),
                SelectFilter::make('user_type')
                    ->label(__('admin.fields.user_type'))
                    ->options([
                        'shaliach' => __('admin.states.user_types.shaliach'),
                        'business' => __('admin.states.user_types.business'),
                        'private_person' => __('admin.states.user_types.private_person'),
                    ]),
                SelectFilter::make('account_type')
                    ->label(__('admin.fields.account_type'))
                    ->options(['advertiser' => __('admin.states.advertiser'), 'delivery' => __('admin.states.delivery')]),
                SelectFilter::make('status')
                    ->label(__('admin.fields.status'))
                    ->options(collect(['pending', 'active', 'suspended', 'banned'])->mapWithKeys(fn (string $status): array => [$status => __("admin.states.{$status}")])->all()),
            ])
            ->searchable()
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn (DomainRecord $record): bool => self::canAct($record))
                    ->schema([
                        TextInput::make('first_name')->label(__('admin.fields.first_name'))->required()->maxLength(255),
                        TextInput::make('last_name')->label(__('admin.fields.last_name'))->required()->maxLength(255),
                        TextInput::make('phone')->label(__('admin.fields.phone'))->tel()->maxLength(40),
                        Select::make('role')->label(__('admin.fields.roles'))->options(fn (): array => StaffAbilities::assignableRoles())->required(),
                    ])
                    ->mutateRecordDataUsing(fn (array $data): array => [...$data, 'role' => ((array) ($data['roles'] ?? []))[0] ?? null])
                    ->successNotificationTitle(__('admin.messages.user_saved'))
                    ->action(fn (DomainRecord $record, array $data, Action $action) => self::saveUser($action, $record, $data)),
                Action::make('impersonate')
                    ->label(__('admin.actions.impersonate'))
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->requiresConfirmation()
                    ->modalHeading(__('admin.messages.impersonation_heading'))
                    ->modalDescription(__('admin.messages.impersonation_description'))
                    ->visible(fn (DomainRecord $record): bool => self::canAct($record))
                    ->successNotificationTitle(fn (DomainRecord $record): string => __('admin.messages.impersonation_started', ['name' => (string) $record->name]))
                    ->action(fn (DomainRecord $record, Action $action, $livewire) => self::impersonate($action, $record, $livewire)),
                Action::make('send_password_reset')
                    ->label(__('admin.actions.send_password_reset'))
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->requiresConfirmation()
                    ->modalHeading(__('admin.messages.password_reset_heading'))
                    ->modalDescription(__('admin.messages.password_reset_description'))
                    ->visible(fn (DomainRecord $record): bool => self::canAct($record))
                    ->successNotificationTitle(__('admin.messages.password_reset_sent'))
                    ->action(fn (DomainRecord $record, Action $action) => self::moderate($action, $record, 'SendPasswordReset')),
                Action::make('suspend_user')
                    ->label(__('admin.actions.suspend_user'))
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->schema([
                        self::reasonCategory(),
                        DateTimePicker::make('suspended_until')->label(__('admin.fields.suspended_until')),
                        Textarea::make('reason')->label(__('admin.fields.reason'))->required()->maxLength(1000),
                    ])
                    ->visible(fn (DomainRecord $record): bool => self::canAct($record) && ! self::isSuspended($record))
                    ->successNotificationTitle(__('admin.messages.user_suspended'))
                    ->action(fn (DomainRecord $record, array $data, Action $action) => self::moderate($action, $record, 'Suspend', [
                        'reason_category' => (string) $data['reason_category'],
                        'reason' => (string) $data['reason'],
                        'suspended_until' => filled($data['suspended_until'] ?? null) ? (string) $data['suspended_until'] : '',
                    ])),
                Action::make('release_user')
                    ->label(__('admin.actions.release_user'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->schema([Textarea::make('reason')->label(__('admin.fields.reason'))->maxLength(1000)])
                    ->visible(fn (DomainRecord $record): bool => self::canAct($record) && self::isSuspended($record))
                    ->successNotificationTitle(__('admin.messages.user_released'))
                    ->action(fn (DomainRecord $record, array $data, Action $action) => self::moderate($action, $record, 'Release', ['reason' => (string) ($data['reason'] ?? '')])),
                Action::make('ban_user')
                    ->label(__('admin.actions.ban_user'))
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(__('admin.messages.ban_user_heading'))
                    ->modalDescription(__('admin.messages.ban_user_description'))
                    ->schema([
                        Select::make('ban_targets')
                            ->label(__('admin.fields.ban_targets'))
                            ->options(['email' => __('admin.states.ban_email'), 'phone' => __('admin.states.ban_phone'), 'both' => __('admin.states.ban_both')])
                            ->default('both')
                            ->required(),
                        self::reasonCategory(),
                        Textarea::make('reason')->label(__('admin.fields.reason'))->required()->maxLength(1000),
                    ])
                    ->visible(fn (DomainRecord $record): bool => self::canAct($record) && $record->status !== 'banned')
                    ->successNotificationTitle(__('admin.messages.user_banned'))
                    ->action(fn (DomainRecord $record, array $data, Action $action) => self::moderate($action, $record, 'Ban', [
                        'ban_targets' => (string) $data['ban_targets'],
                        'reason_category' => (string) $data['reason_category'],
                        'reason' => (string) $data['reason'],
                    ])),
            ]);
    }

    /**
     * The domain enforces the same rule; this only hides the buttons.
     */
    public static function canAct(DomainRecord $record): bool
    {
        return UsersResource::canEdit($record);
    }

    private static function isSuspended(DomainRecord $record): bool
    {
        return $record->status === 'suspended' || filled($record->suspended_at);
    }

    private static function reasonCategory(): Select
    {
        return Select::make('reason_category')
            ->label(__('admin.fields.reason_category'))
            ->options(collect(['behavior', 'ads', 'security', 'other'])->mapWithKeys(fn (string $reason): array => [$reason => __("admin.states.reason_{$reason}")])->all())
            ->required();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function moderate(Action $action, DomainRecord $record, string $rpc, array $payload = []): void
    {
        UsersResource::guard($action, fn () => app(SystemWriteGateway::class)->moderate($rpc, (string) $record->getKey(), $payload));
        $action->success();
    }

    private static function impersonate(Action $action, DomainRecord $record, mixed $livewire): void
    {
        $result = UsersResource::guard(
            $action,
            fn (): array => app(SystemWriteGateway::class)->moderate('StartImpersonation', (string) $record->getKey()),
        );
        if (! is_array($result)) {
            return;
        }

        $token = (string) ($result['impersonation_token'] ?? '');
        if ($token === '') {
            $action->halt();

            return;
        }

        $url = rtrim((string) config('services.platform.url'), '/').'/dashboard?impersonate_token='.rawurlencode($token);
        $livewire->js('window.open('.json_encode($url).', "_blank")');
        $action->success();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function saveUser(Action $action, DomainRecord $record, array $data): void
    {
        $id = (string) $record->getKey();

        UsersResource::guard($action, function () use ($record, $data, $id): void {
            app(StaffWriteGateway::class)->save('users', [
                'first_name' => (string) $data['first_name'],
                'last_name' => (string) $data['last_name'],
                'name' => trim($data['first_name'].' '.$data['last_name']),
                'phone' => filled($data['phone'] ?? null) ? (string) $data['phone'] : null,
            ], $id);

            if (filled($data['role'] ?? null) && $data['role'] !== (((array) $record->roles)[0] ?? null)) {
                app(SystemWriteGateway::class)->moderate('SetRole', $id, ['role' => (string) $data['role']]);
            }
        });
        $action->success();
    }
}
