<?php

namespace App\Policies;

use App\Models\Bill;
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

    public function create(User $user): bool
    {
        return true;
    }

    /** The creator or an admin may change or remove a Bill. */
    public function update(User $user, Bill $bill): bool
    {
        return $user->is_admin || $bill->created_by_user_id === $user->id;
    }

    public function delete(User $user, Bill $bill): bool
    {
        return $this->update($user, $bill);
    }
}
