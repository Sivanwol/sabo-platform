<?php

namespace App\Support;

use App\Models\StaffUser;
use Illuminate\Support\Facades\Auth;
use Sabo\Contracts\Staff\StaffRoleHierarchy;

/**
 * What the logged-in staff member may change. The domain enforces the same rule; this only hides controls.
 */
final class StaffAbilities
{
    /**
     * Admin and super admin write; operators read.
     */
    public static function canWrite(): bool
    {
        $user = Auth::user();

        return $user instanceof StaffUser
            && (new StaffRoleHierarchy)->rank($user->roles) >= StaffRoleHierarchy::ROLE_RANKS['admin'];
    }

    public static function canWriteContent(): bool
    {
        return self::canWrite();
    }

    /**
     * Admin and above, on a strictly lower role, never on self or another super admin.
     *
     * @param  list<string>  $targetRoles
     */
    public static function canModerate(string $targetId, array $targetRoles): bool
    {
        $user = Auth::user();

        return $user instanceof StaffUser
            && (new StaffRoleHierarchy)->canMutate($user->roles, $targetRoles, $user->id === $targetId);
    }

    /**
     * Roles the logged-in staff member may assign, as value => Hebrew label.
     *
     * @return array<string, string>
     */
    public static function assignableRoles(): array
    {
        $user = Auth::user();
        if (! $user instanceof StaffUser) {
            return [];
        }

        return collect((new StaffRoleHierarchy)->assignableRoles($user->roles))
            ->mapWithKeys(fn (string $role): array => [$role => __("admin.role_labels.{$role}")])
            ->all();
    }
}
