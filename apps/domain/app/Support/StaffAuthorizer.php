<?php

namespace App\Support;

use App\Models\User;
use Sabo\Contracts\Exceptions\Forbidden;
use Sabo\Contracts\Exceptions\PermissionDenied;
use Sabo\Contracts\Staff\StaffActor;
use Sabo\Contracts\Staff\StaffRoleHierarchy;
use Spatie\Activitylog\Facades\Activity;

/**
 * Domain-side staff checks. Mutating handlers call this; UI hiding is not enough.
 */
final class StaffAuthorizer
{
    public function __construct(
        private readonly StaffRoleHierarchy $hierarchy = new StaffRoleHierarchy,
    ) {}

    /**
     * Require a staff actor with at least operator rank.
     */
    public function requireStaff(StaffActor $actor): User
    {
        if (! $this->hierarchy->isStaff($actor->roles)) {
            throw new PermissionDenied;
        }

        $user = User::query()->find($actor->userId);
        if (! $user instanceof User) {
            throw new PermissionDenied;
        }

        return $user;
    }

    /**
     * Require admin+ who may mutate the target (not self, not equal/higher rank).
     */
    public function requireCanMutate(StaffActor $actor, User $target): User
    {
        $staff = $this->requireStaff($actor);
        $targetRoles = $target->getRoleNames()->map(fn ($n) => (string) $n)->all();

        if (! $this->hierarchy->canMutate($actor->roles, $targetRoles, $staff->is($target))) {
            throw new Forbidden;
        }

        return $staff;
    }

    /**
     * Require admin+ for ad mutations.
     */
    public function requireCanMutateAds(StaffActor $actor): User
    {
        $staff = $this->requireStaff($actor);
        if (! $this->hierarchy->canMutateAds($actor->roles)) {
            throw new Forbidden;
        }

        return $staff;
    }

    /**
     * Require admin+ who may assign the given role.
     */
    public function requireCanAssignRole(StaffActor $actor, string $role): User
    {
        $staff = $this->requireStaff($actor);
        if (! $this->hierarchy->canAssignRole($actor->roles, $role)) {
            throw new Forbidden;
        }

        return $staff;
    }

    /**
     * Write a Spatie activity row with the actor as causer.
     *
     * @param  array<string, mixed>  $properties
     */
    public function log(User $actor, string $description, ?object $subject = null, array $properties = []): void
    {
        $log = activity()->causedBy($actor)->withProperties($properties);
        if ($subject !== null) {
            $log->performedOn($subject);
        }
        $log->log($description);
    }
}
