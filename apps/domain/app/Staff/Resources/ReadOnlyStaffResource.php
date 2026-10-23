<?php

namespace App\Staff\Resources;

use App\Models\User;
use App\Support\StaffAuthorizer;
use Illuminate\Database\Eloquent\Model;
use Sabo\Contracts\Exceptions\Forbidden;
use Sabo\Contracts\Staff\StaffActor;

/**
 * A table staff may list and read but never write through Save or Delete.
 * Changes happen in the owning flow (publishing, onboarding, fulfillment).
 */
abstract class ReadOnlyStaffResource extends StaffResource
{
    public function authorizeMutation(StaffAuthorizer $staff, StaffActor $actor, ?Model $row): User
    {
        throw new Forbidden;
    }
}
