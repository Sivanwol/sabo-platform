<?php

namespace App\Filament\Resources\UserModerationEvents;

use App\Filament\DomainResource;
use App\Filament\Resources\UserModerationEvents\Pages\ManageUserModerationEvents;
use App\Support\DomainRecords;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Moderation log. Read-only; the domain writes the rows when staff moderate a user.
 */
class UserModerationEventsResource extends DomainResource
{
    protected static string $domain = 'user_moderation_events';

    protected static string $labelKey = 'user_moderation_event';

    protected static string $groupKey = 'system';

    protected static bool $writable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    protected static ?int $navigationSort = 2;

    public static function table(Table $table): Table
    {
        $actions = ['user_created', 'role_updated', 'password_reset_link_sent', 'impersonation_started', 'impersonation_stopped', 'impersonated_profile_updated', 'suspended', 'released', 'banned', 'blocked_staff_action'];
        $reasons = ['behavior', 'ads', 'security', 'other'];

        return $table
            ->records(DomainRecords::source(static::$domain))
            ->columns([
                TextColumn::make('action')
                    ->label(__('admin.fields.action'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => static::stateLabel($state !== null ? "action_{$state}" : null))
                    ->sortable(),
                TextColumn::make('target_email')->label(__('admin.fields.target_email')),
                TextColumn::make('target_phone')->label(__('admin.fields.target_phone'))->toggleable(),
                TextColumn::make('actor_email')->label(__('admin.fields.actor')),
                TextColumn::make('status_from')->label(__('admin.fields.status_from'))->badge()->formatStateUsing(fn (?string $state): string => static::stateLabel($state))->toggleable(),
                TextColumn::make('status_to')->label(__('admin.fields.status_to'))->badge()->formatStateUsing(fn (?string $state): string => static::stateLabel($state))->toggleable(),
                TextColumn::make('reason_category')->label(__('admin.fields.reason_category'))->badge()->formatStateUsing(fn (?string $state): string => static::stateLabel($state !== null ? "reason_{$state}" : null)),
                TextColumn::make('reason')->label(__('admin.fields.reason'))->limit(60)->tooltip(fn ($state): ?string => filled($state) ? (string) $state : null)->toggleable(),
                TextColumn::make('created_at')->label(__('admin.fields.created_at'))->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('action')
                    ->label(__('admin.fields.action'))
                    ->options(collect($actions)->mapWithKeys(fn (string $action): array => [$action => __("admin.states.action_{$action}")])->all()),
                SelectFilter::make('reason_category')
                    ->label(__('admin.fields.reason_category'))
                    ->options(collect($reasons)->mapWithKeys(fn (string $reason): array => [$reason => __("admin.states.reason_{$reason}")])->all()),
            ])
            ->searchable();
    }

    public static function getPages(): array
    {
        return ['index' => ManageUserModerationEvents::route('/')];
    }
}
