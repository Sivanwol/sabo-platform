<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;
use Sabo\Contracts\Staff\StaffRoleHierarchy as SharedHierarchy;

/**
 * Eloquent adapter over the shared StaffRoleHierarchy rules.
 */
class StaffRoleHierarchy
{
    public function __construct(
        private readonly SharedHierarchy $shared = new SharedHierarchy,
    ) {}

    /**
     * @return array<string, string>
     */
    public function assignableRoleOptions(?User $actor): array
    {
        if (! $actor instanceof User || ! $this->canCreateUsers($actor)) {
            return [];
        }

        return collect($this->shared->assignableRoles($this->roleNames($actor)))
            ->mapWithKeys(fn (string $role): array => [$role => __("admin.role_labels.{$role}")])
            ->all();
    }

    public function canCreateUsers(?User $actor): bool
    {
        return $actor instanceof User && $this->shared->canCreateUsers($this->roleNames($actor));
    }

    public function canMutate(?User $actor, ?User $target): bool
    {
        if (! $actor instanceof User || ! $target instanceof User) {
            return false;
        }

        return $this->shared->canMutate(
            $this->roleNames($actor),
            $this->roleNames($target),
            $actor->is($target),
        );
    }

    public function canViewStaffContext(?User $actor): bool
    {
        return $actor instanceof User && $this->shared->canViewStaffContext($this->roleNames($actor));
    }

    public function canMutateAds(?User $actor): bool
    {
        return $actor instanceof User && $this->shared->canMutateAds($this->roleNames($actor));
    }

    public function canAssignRole(?User $actor, string $role): bool
    {
        return $actor instanceof User && $this->shared->canAssignRole($this->roleNames($actor), $role);
    }

    public function primaryRole(?User $user): ?string
    {
        return $user instanceof User ? $this->shared->primaryRole($this->roleNames($user)) : null;
    }

    public function rank(?User $user): int
    {
        return $user instanceof User ? $this->shared->rank($this->roleNames($user)) : 0;
    }

    /**
     * @return Collection<int, string>
     */
    public function rolesFor(User $user): Collection
    {
        return collect($this->roleNames($user))
            ->filter(fn (string $role): bool => array_key_exists($role, SharedHierarchy::ROLE_RANKS))
            ->values();
    }

    /**
     * @return list<string>
     */
    private function roleNames(User $user): array
    {
        return $user->getRoleNames()->map(fn ($name) => (string) $name)->values()->all();
    }
}
