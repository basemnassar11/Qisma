<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMemberRequest;
use App\Models\Member;
use App\Queries\NetBalances;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class MemberController extends Controller
{
    public function index(Request $request): Response
    {
        $balances = NetBalances::all();

        return Inertia::render('members/Index', [
            // Answers "who is in the family and how are they set up?": every Member shows, active or not, with no visibility filter.
            'members' => Member::with(['user:id,is_admin', 'pendingInvitation:id,member_id,expires_at'])
                ->orderBy('id')->get()
                ->map(fn (Member $member) => [
                    'id' => $member->id,
                    'name' => $member->name,
                    'default_bps' => $member->default_bps,
                    'is_active' => $member->is_active,
                    'balance' => $balances[$member->id] ?? 0,
                    'has_user' => $member->user_id !== null,
                    'is_admin' => (bool) $member->user?->is_admin,
                    'invitation_expires_at' => $member->pendingInvitation?->expires_at->toIso8601String(),
                ]),
            'can' => [
                'manageAccess' => $request->user()->can('manageAccess', Member::class),
                'delete' => $request->user()->can('delete', new Member),
                'create' => $request->user()->can('create', Member::class),
                'updateSplitRules' => $request->user()->can('updateSplitRules', Member::class),
            ],
        ]);
    }

    /** New Members start at 0 bps; percentages are set through Split Rules. */
    public function store(StoreMemberRequest $request): RedirectResponse
    {
        Member::create($request->validated());

        return to_route('members.index');
    }

    /** Members with any ledger history stay, since the Ledger still refers to them; deactivate instead. */
    public function destroy(Member $member): RedirectResponse
    {
        Gate::authorize('delete', $member);

        if ($member->hasLedgerHistory()) {
            Inertia::flash('toast', ['type' => 'warning', 'message' => __('members.has_history')]);
        } else {
            $member->delete();
        }

        return to_route('members.index');
    }
}
