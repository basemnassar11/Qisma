<?php

namespace App\Policies;

use App\Models\Settlement;
use App\Models\User;

class SettlementPolicy
{
    /** Everyone signed in can see and record Settlements. */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    /** The creator or an admin may change a Settlement. */
    public function update(User $user, Settlement $settlement): bool
    {
        return $user->is_admin || $settlement->created_by_user_id === $user->id;
    }

    public function delete(User $user, Settlement $settlement): bool
    {
        return $this->update($user, $settlement);
    }
}
