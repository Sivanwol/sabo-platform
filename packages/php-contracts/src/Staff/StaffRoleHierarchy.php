<?php

namespace Sabo\Contracts\Staff;

/**
 * Single staff role rule source. Ranks and mutate/assign checks only — no Eloquent.
 */
final class StaffRoleHierarchy
{
    /**
     * @var array<string, int>
     */
    public const ROLE_RANKS = [
        'super_admin' => 50,
        'admin' => 40,
        'operator' => 30,
        'advertiser_user' => 10,
        'delivery_user' => 10,
    ];

    /**
     * Highest-ranked known role in the list, or null.
     *
     * @param  list<string>  $roles
     */
    public function primaryRole(array $roles): ?string
    {
        $best = null;
        $bestRank = -1;
        foreach ($roles as $role) {
            if (! array_key_exists($role, self::ROLE_RANKS)) {
                continue;
            }
            $rank = self::ROLE_RANKS[$role];
            if ($rank > $bestRank) {
                $best = $role;
                $bestRank = $rank;
            }
        }

        return $best;
    }

    /**
     * @param  list<string>  $roles
     */
    public function rank(array $roles): int
    {
        $role = $this->primaryRole($roles);

        return $role === null ? 0 : self::ROLE_RANKS[$role];
    }

    /**
     * @param  list<string>  $actorRoles
     */
    public function canCreateUsers(array $actorRoles): bool
    {
        return $this->rank($actorRoles) >= self::ROLE_RANKS['admin'];
    }

    /**
     * @param  list<string>  $actorRoles
     * @param  list<string>  $targetRoles
     */
    public function canMutate(array $actorRoles, array $targetRoles, bool $isSelf): bool
    {
        if ($isSelf) {
            return false;
        }

        if ($this->rank($actorRoles) < self::ROLE_RANKS['admin']) {
            return false;
        }

        return $this->rank($actorRoles) > $this->rank($targetRoles);
    }

    /**
     * @param  list<string>  $actorRoles
     */
    public function canViewStaffContext(array $actorRoles): bool
    {
        return $this->rank($actorRoles) >= self::ROLE_RANKS['operator'];
    }

    /**
     * @param  list<string>  $actorRoles
     */
    public function canMutateAds(array $actorRoles): bool
    {
        return $this->rank($actorRoles) >= self::ROLE_RANKS['admin'];
    }

    /**
     * @param  list<string>  $actorRoles
     */
    public function canAssignRole(array $actorRoles, string $role): bool
    {
        if (! array_key_exists($role, self::ROLE_RANKS) || $role === 'super_admin') {
            return false;
        }

        return $this->rank($actorRoles) > self::ROLE_RANKS[$role]
            && $this->rank($actorRoles) >= self::ROLE_RANKS['admin'];
    }

    /**
     * Roles the actor may assign (no labels — callers translate).
     *
     * @param  list<string>  $actorRoles
     * @return list<string>
     */
    public function assignableRoles(array $actorRoles): array
    {
        if (! $this->canCreateUsers($actorRoles)) {
            return [];
        }

        $actorRank = $this->rank($actorRoles);
        $out = [];
        foreach (self::ROLE_RANKS as $role => $rank) {
            if ($role === 'super_admin' || $rank >= $actorRank) {
                continue;
            }
            $out[] = $role;
        }

        return $out;
    }

    /**
     * Whether the role list is a staff role (super_admin / admin / operator).
     *
     * @param  list<string>  $roles
     */
    public function isStaff(array $roles): bool
    {
        return $this->rank($roles) >= self::ROLE_RANKS['operator'];
    }
}
