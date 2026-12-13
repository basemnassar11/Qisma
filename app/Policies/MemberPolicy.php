<?php

namespace App\Policies;

use App\Models\User;

class MemberPolicy
{
    /** Everyone signed in can see the family's Members and their percentages. */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /** Only admins manage Members. */
    public function create(User $user): bool
    {
        return $user->is_admin;
    }
}
