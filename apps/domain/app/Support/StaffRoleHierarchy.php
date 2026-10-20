<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;

class StaffRoleHierarchy
{
    /**
     * @var array<string, int>
     */
    private const ROLE_RANKS = [
        'super_admin' => 50,
        'admin' => 40,
        'operator' => 30,
        'advertiser_user' => 10,
        'delivery_user' => 10,
    ];

    /**
     * @return array<string, string>
     */
    public function assignableRoleOptions(?User $actor): array
    {
        if (! $actor instanceof User || ! $this->canCreateUsers($actor)) {
            return [];
        }

        $actorRank = $this->rank($actor);

        return collect(self::ROLE_RANKS)
            ->reject(fn (int $rank, string $role): bool => $role === 'super_admin' || $rank >= $actorRank)
            ->mapWithKeys(fn (int $rank, string $role): array => [$role => __("admin.role_labels.{$role}")])
            ->all();
    }

    public function canCreateUsers(?User $actor): bool
    {
        return $actor instanceof User && $this->rank($actor) >= self::ROLE_RANKS['admin'];
    }

    public function canMutate(?User $actor, ?User $target): bool
    {
        if (! $actor instanceof User || ! $target instanceof User) {
            return false;
        }

        if ($actor->is($target)) {
            return false;
        }

        if ($this->rank($actor) < self::ROLE_RANKS['admin']) {
            return false;
        }

        return $this->rank($actor) > $this->rank($target);
    }

    public function canViewStaffContext(?User $actor): bool
    {
        return $actor instanceof User && $this->rank($actor) >= self::ROLE_RANKS['operator'];
    }

    public function canMutateAds(?User $actor): bool
    {
        return $actor instanceof User && $this->rank($actor) >= self::ROLE_RANKS['admin'];
    }

    public function canAssignRole(?User $actor, string $role): bool
    {
        if (! array_key_exists($role, self::ROLE_RANKS)) {
            return false;
        }

        if ($role === 'super_admin') {
            return false;
        }

        if (! $actor instanceof User) {
            return false;
        }

        return $this->rank($actor) > self::ROLE_RANKS[$role]
            && $this->rank($actor) >= self::ROLE_RANKS['admin'];
    }

    public function primaryRole(?User $user): ?string
    {
        if (! $user instanceof User) {
            return null;
        }

        return collect(array_keys(self::ROLE_RANKS))
            ->first(fn (string $role): bool => $user->hasRole($role));
    }

    public function rank(?User $user): int
    {
        $role = $this->primaryRole($user);

        return $role === null ? 0 : self::ROLE_RANKS[$role];
    }

    /**
     * @return Collection<int, string>
     */
    public function rolesFor(User $user): Collection
    {
        return $user->roles()
            ->pluck('name')
            ->filter(fn (string $role): bool => array_key_exists($role, self::ROLE_RANKS))
            ->values();
    }
}
