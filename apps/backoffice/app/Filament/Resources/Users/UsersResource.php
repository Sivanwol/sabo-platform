<?php

namespace App\Filament\Resources\Users;

use App\Filament\DomainResource;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\DomainRecord;
use App\Support\StaffAbilities;
use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Staff users. Rows come from the domain (StaffResourceService `users`), never Eloquent.
 * Moderation and role changes are separate domain RPCs; see UsersTable.
 */
class UsersResource extends DomainResource
{
    protected static string $domain = 'users';

    protected static string $labelKey = 'user';

    protected static string $groupKey = 'system';

    // Create is not ported; edit, moderation and role change go through their own domain RPCs.
    protected static bool $writable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 1;

    public static function canEdit($record): bool
    {
        return $record instanceof DomainRecord && StaffAbilities::canModerate((string) $record->getKey(), (array) $record->roles);
    }

    public static function infolist(Schema $schema): Schema
    {
        $date = fn (string $name): TextEntry => TextEntry::make($name)->label(__("admin.fields.{$name}"))->dateTime('d/m/Y H:i')->placeholder('-');

        return $schema->components([
            TextEntry::make('name')->label(__('admin.fields.name')),
            TextEntry::make('email')->label(__('admin.fields.email')),
            TextEntry::make('phone')->label(__('admin.fields.phone'))->placeholder('-'),
            TextEntry::make('public_number')->label(__('admin.fields.public_code'))->placeholder('-'),
            TextEntry::make('roles')->label(__('admin.fields.roles'))->badge()->formatStateUsing(fn (string $state): string => __("admin.role_labels.{$state}")),
            TextEntry::make('status')->label(__('admin.fields.status'))->badge()->formatStateUsing(fn (string $state): string => __("admin.states.{$state}")),
            $date('suspended_at'),
            $date('suspended_until'),
            $date('banned_at'),
            TextEntry::make('moderation_reason')->label(__('admin.fields.moderation_reason'))->placeholder('-')->columnSpanFull(),
            $date('email_verified_at'),
            $date('password_changed_at'),
            $date('created_at'),
            $date('updated_at'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    public static function getPages(): array
    {
        return ['index' => ManageUsers::route('/')];
    }
}
