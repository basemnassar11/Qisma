<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSplitRulesRequest;
use App\Models\ActivityLog;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SplitRuleController extends Controller
{
    public function edit(): Response
    {
        Gate::authorize('updateSplitRules', Member::class);

        return Inertia::render('members/SplitRules', [
            'members' => Member::orderBy('id')->get(['id', 'name', 'default_bps', 'is_active']),
        ]);
    }

    /** Saves every Member's percentage and active flag together; the request has already enforced the 10000 bps rule. */
    public function update(UpdateSplitRulesRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $rules = fn () => Member::orderBy('id')->get(['id', 'name', 'default_bps', 'is_active'])->toArray();
            $before = $rules();

            foreach ($request->validated('members') as $row) {
                Member::whereKey($row['id'])->update([
                    'default_bps' => $row['default_bps'],
                    'is_active' => $row['is_active'],
                ]);
            }

            if (($after = $rules()) !== $before) {
                ActivityLog::record('SplitRules', null, 'updated', $before, $after);
            }
        });

        return to_route('split-rules.edit');
    }
}
