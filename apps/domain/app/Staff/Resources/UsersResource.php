<?php

namespace App\Staff\Resources;

use App\Models\User;
use App\Support\StaffAuthorizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Sabo\Contracts\Staff\StaffActor;

final class UsersResource extends StaffResource
{
    protected string $model = User::class;

    protected array $searchable = ['name', 'email', 'phone', 'public_number'];

    protected array $sortable = ['name', 'email', 'status', 'user_type', 'created_at', 'updated_at', 'suspended_at', 'banned_at', 'email_verified_at', 'onboarding_completed_at'];

    protected array $filterable = ['status', 'account_type', 'user_type', 'role'];

    protected array $visible = [
        'id', 'name', 'first_name', 'last_name', 'email', 'phone', 'public_number', 'account_type', 'user_type',
        'unlimited_access', 'status',
        'created_at', 'updated_at', 'suspended_at', 'suspended_until', 'banned_at', 'ban_targets', 'moderation_reason',
        'email_verified_at', 'must_change_password', 'password_changed_at', 'onboarding_completed_at',
    ];

    // Roles, passwords and moderation have their own flows.
    protected array $writable = ['first_name', 'last_name', 'name', 'phone'];

    public function query(): Builder
    {
        return User::query()->withoutGdprDeleted()->with('roles');
    }

    public function applyFilter(Builder $query, string $column, mixed $value): void
    {
        if ($column === 'role') {
            $query->whereHas('roles', fn (Builder $roles): Builder => $roles->where('name', $value));

            return;
        }

        parent::applyFilter($query, $column, $value);
    }

    public function present(Model $row): array
    {
        $out = parent::present($row);
        if ($row instanceof User) {
            $out['roles'] = $row->roles->pluck('name')->values()->all();
        }

        return $out;
    }

    public function authorizeMutation(StaffAuthorizer $staff, StaffActor $actor, ?Model $row): User
    {
        return $row instanceof User ? $staff->requireCanMutate($actor, $row) : parent::authorizeMutation($staff, $actor, null);
    }
}
