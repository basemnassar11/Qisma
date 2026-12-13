<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/** Grant or revoke admin rights on a Member's User. */
class MemberAdminController extends Controller
{
    public function update(Request $request, Member $member): RedirectResponse
    {
        Gate::authorize('manageAccess', Member::class);

        $isAdmin = $request->validate(['is_admin' => ['required', 'boolean']])['is_admin'];
        abort_if($member->user === null, 422);

        $revokedLast = DB::transaction(function () use ($member, $isAdmin) {
            if (! $isAdmin && $member->user->is_admin && User::where('is_admin', true)->lockForUpdate()->count() <= 1) {
                return true;
            }

            $member->user->forceFill(['is_admin' => $isAdmin])->save();

            return false;
        });

        if ($revokedLast) {
            Inertia::flash('toast', ['type' => 'warning', 'message' => __('members.last_admin')]);
        }

        return to_route('members.index');
    }
}
