<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMemberRequest;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MemberController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('members/Index', [
            'members' => Member::orderBy('id')->get(['id', 'name', 'default_bps', 'is_active']),
            'can' => ['create' => $request->user()->can('create', Member::class)],
        ]);
    }

    /** New Members start at 0 bps; percentages are set through Split Rules. */
    public function store(StoreMemberRequest $request): RedirectResponse
    {
        Member::create($request->validated());

        return to_route('members.index');
    }
}
