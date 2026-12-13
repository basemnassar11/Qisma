<?php

namespace App\Policies;

use App\Models\User;

class ActivityLogPolicy
{
    /** Only admins read the audit log. */
    public function viewAny(User $user): bool
    {
        return $user->is_admin;
    }
}
