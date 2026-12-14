<?php

namespace App\Http\Controllers;

use App\Http\Requests\MonthFilterRequest;
use App\Http\Requests\SettlementRequest;
use App\Models\Member;
use App\Models\Settlement;
use App\Queries\NetBalances;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SettlementController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Settlement::class);

        // Same rule as the other month filters, but a malformed month falls back to the current one instead of erroring.
        $month = $request->string('month')->toString();
        if ($month === '' || validator(['month' => $month], ['month' => MonthFilterRequest::MONTH_RULES])->fails()) {
            $month = now()->format('Y-m');
        }

        $user = $request->user();
        $myId = $user->member?->id;

        $settlements = Settlement::with(['from:id,name', 'to:id,name'])
            ->inMonth($month)
            ->orderByDesc('settled_at')->orderByDesc('id')
            ->get();

        return Inertia::render('settlements/Index', [
            'month' => $month,
            'my_member_id' => $myId,
            'totals' => [
                'all' => (int) $settlements->sum('amount'),
                'paid' => $myId ? (int) $settlements->where('from_member_id', $myId)->sum('amount') : null,
                'received' => $myId ? (int) $settlements->where('to_member_id', $myId)->sum('amount') : null,
            ],
            'settlements' => $settlements->map(fn (Settlement $settlement) => [
                ...$settlement->toRow(),
                // Which side of this Settlement the viewer is on, if any.
                'mine' => match ($myId) {
                    null => null,
                    $settlement->from_member_id => 'paid',
                    $settlement->to_member_id => 'received',
                    default => null,
                },
                'can' => [
                    'update' => $user->can('update', $settlement),
                    'delete' => $user->can('delete', $settlement),
                ],
            ]),
        ]);
    }

    /** `from`, `to` and `amount` (piasters) prefill the form, e.g. from a Transfer Plan line. */
    public function create(Request $request): Response
    {
        Gate::authorize('create', Settlement::class);

        $memberId = fn (string $key): ?int => Member::whereKey($request->integer($key))->value('id');
        $amount = $request->integer('amount');

        return $this->form([
            'prefill' => [
                'from' => $memberId('from') ?? Member::where('user_id', $request->user()->id)->value('id'),
                'to' => $memberId('to'),
                'amount' => $amount > 0 ? $amount : null,
            ],
        ]);
    }

    public function store(SettlementRequest $request): RedirectResponse
    {
        Gate::authorize('create', Settlement::class);

        $settlement = Settlement::create([
            ...$request->settlementData(),
            'created_by_user_id' => $request->user()->id,
        ]);

        return $this->saved($settlement);
    }

    public function edit(Settlement $settlement): Response
    {
        Gate::authorize('update', $settlement);

        return $this->form([
            'settlement' => [
                'id' => $settlement->id,
                'from' => $settlement->from_member_id,
                'to' => $settlement->to_member_id,
                'amount' => $settlement->amount,
                'settled_at' => $settlement->settled_at->toDateString(),
                'note' => $settlement->note,
            ],
        ], $settlement->id);
    }

    public function update(SettlementRequest $request, Settlement $settlement): RedirectResponse
    {
        Gate::authorize('update', $settlement);

        $settlement->update($request->settlementData());

        return $this->saved($settlement);
    }

    public function destroy(Settlement $settlement): RedirectResponse
    {
        Gate::authorize('delete', $settlement);

        $settlement->delete();

        return to_route('settlements.index', ['month' => $settlement->settled_at->format('Y-m')]);
    }

    /**
     * @param  array<string, mixed>  $props
     */
    private function form(array $props, ?int $exceptSettlementId = null): Response
    {
        return Inertia::render('settlements/Form', [
            'members' => Member::orderBy('id')->get(['id', 'name', 'is_active']),
            // Net Balances (piasters) so the form can warn about an overpayment before saving.
            'balances' => NetBalances::all($exceptSettlementId),
            ...$props,
        ]);
    }

    /** Saved as-is; an overpayment (payer ends up a Creditor) is flagged, never blocked. */
    private function saved(Settlement $settlement): RedirectResponse
    {
        if (NetBalances::all()[$settlement->from_member_id] > 0) {
            Inertia::flash('toast', ['type' => 'warning', 'message' => __('settlements.overpaid')]);
        }

        return to_route('settlements.index', ['month' => $settlement->settled_at->format('Y-m')]);
    }
}
