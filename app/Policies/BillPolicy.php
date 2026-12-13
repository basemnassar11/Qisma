<?php

namespace App\Policies;

use App\Models\User;

class BillPolicy
{
    /** Everyone signed in can browse and open Bills. */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user): bool
    {
        return true;
    }

    /** Anyone signed in can record a Bill; editing and deleting arrive with the edit ticket. */
    public function create(User $user): bool
    {
        return true;
    }
}
