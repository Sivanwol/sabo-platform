<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\ManageDomainRecords;
use App\Filament\Resources\Users\UsersResource;
use App\Grpc\SystemWriteGateway;
use App\Models\DomainRecord;
use App\Support\StaffAbilities;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

class ManageUsers extends ManageDomainRecords
{
    protected static string $resource = UsersResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->visible(fn (): bool => StaffAbilities::canWrite() && StaffAbilities::assignableRoles() !== [])
                ->schema([
                    TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
                    TextInput::make('email')->label(__('admin.fields.email'))->email()->required()->maxLength(255),
                    Select::make('role')->label(__('admin.fields.roles'))->options(fn (): array => StaffAbilities::assignableRoles())->required(),
                ])
                ->successNotificationTitle(__('admin.messages.user_created'))
                ->using(function (array $data, Action $action): DomainRecord {
                    $row = UsersResource::guard(
                        $action,
                        fn (): array => app(SystemWriteGateway::class)->createUser([
                            'name' => (string) $data['name'],
                            'email' => (string) $data['email'],
                            'role' => (string) $data['role'],
                        ]),
                    );

                    return DomainRecord::fromRow([
                        'id' => (string) ($row['id'] ?? ''),
                        'name' => (string) $data['name'],
                        'email' => (string) $data['email'],
                        'status' => (string) ($row['status'] ?? 'pending'),
                        'roles' => [(string) $data['role']],
                    ], 'users');
                }),
        ];
    }
}
