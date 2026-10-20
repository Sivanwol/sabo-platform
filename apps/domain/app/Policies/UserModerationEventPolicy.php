<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserModerationEvent;

class UserModerationEventPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin', 'operator']);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, UserModerationEvent $userModerationEvent): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin', 'operator']);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, UserModerationEvent $userModerationEvent): bool
    {
        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, UserModerationEvent $userModerationEvent): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, UserModerationEvent $userModerationEvent): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, UserModerationEvent $userModerationEvent): bool
    {
        return false;
    }
}
