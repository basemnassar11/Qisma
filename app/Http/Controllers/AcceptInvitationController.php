<?php

namespace App\Http\Controllers;

use App\Http\Requests\AcceptInvitationRequest;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Guest side: open an Invitation link and sign up as the invited Member. */
class AcceptInvitationController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $invitation = $this->pending($token);

        return Inertia::render('invitations/Accept', [
            'name' => $invitation->member->name,
            // The signed URL itself, so the POST carries the same signature.
            'action' => $request->fullUrl(),
        ]);
    }

    public function store(AcceptInvitationRequest $request, string $token): RedirectResponse
    {
        $user = DB::transaction(function () use ($request, $token) {
            $invitation = $this->pending($token, lock: true);

            $user = new User($request->safe()->only(['name', 'email', 'password']));
            $user->forceFill(['email_verified_at' => now(), 'locale' => app()->getLocale()])->save();

            $invitation->member->update(['user_id' => $user->id]);
            $invitation->forceFill(['accepted_at' => now()])->save();

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return to_route('dashboard');
    }

    /** An unknown, used or revoked Invitation, or one whose Member already has a User, is a 404. */
    private function pending(string $token, bool $lock = false): Invitation
    {
        $invitation = Invitation::pending()
            ->where('token_hash', Invitation::hash($token))
            ->with('member')
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first();

        abort_if($invitation === null || $invitation->member->user_id !== null, 404);

        return $invitation;
    }
}
