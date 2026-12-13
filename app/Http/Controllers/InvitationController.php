<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Inertia\Inertia;

/** Admin side: create (or regenerate) and revoke a Member's Invitation. */
class InvitationController extends Controller
{
    /**
     * Replaces any open Invitation. The link is flashed once; only its hash is stored,
     * so a lost link is regenerated, never recovered.
     */
    public function store(Request $request, Member $member): RedirectResponse
    {
        Gate::authorize('manageAccess', Member::class);

        if ($member->user_id !== null) {
            Inertia::flash('toast', ['type' => 'warning', 'message' => __('members.already_has_user')]);

            return to_route('members.index');
        }

        $token = Str::random(40);
        $expiresAt = now()->addDays(Invitation::VALID_DAYS);

        $member->invitations()->whereNull('accepted_at')->delete();
        $member->invitations()->create([
            'token_hash' => Invitation::hash($token),
            'expires_at' => $expiresAt,
            'created_by_user_id' => $request->user()->id,
        ]);

        Inertia::flash('invitation', [
            'member_id' => $member->id,
            'url' => URL::temporarySignedRoute('invitations.show', $expiresAt, ['token' => $token]),
        ]);

        return to_route('members.index');
    }

    public function destroy(Member $member): RedirectResponse
    {
        Gate::authorize('manageAccess', Member::class);

        $member->invitations()->whereNull('accepted_at')->delete();

        return to_route('members.index');
    }
}
