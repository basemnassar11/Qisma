<?php

namespace App\Policies;

use App\Models\Member;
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

    /** Only admins edit the Split Rules (default percentages and active flags). */
    public function updateSplitRules(User $user): bool
    {
        return $user->is_admin;
    }

    /** Only admins manage Invitations and admin rights. */
    public function manageAccess(User $user): bool
    {
        return $user->is_admin;
    }

    public function delete(User $user, Member $member): bool
    {
        return $user->is_admin;
    }
}
