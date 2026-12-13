<?php

namespace App\Http\Controllers;

use App\Http\Requests\SettlementRequest;
use App\Models\Member;
use App\Models\Settlement;
use App\Queries\NetBalances;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SettlementController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Settlement::class);

        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('month')) === 1
            ? $request->query('month')
            : now()->format('Y-m');
        $start = Carbon::createFromFormat('Y-m-d', "$month-01")->startOfDay();

        $user = $request->user();

        return Inertia::render('settlements/Index', [
            'month' => $month,
            'settlements' => Settlement::with(['from:id,name', 'to:id,name'])
                ->whereBetween('settled_at', [$start->toDateString(), $start->endOfMonth()->toDateString()])
                ->orderByDesc('settled_at')->orderByDesc('id')
                ->get()
                ->map(fn (Settlement $settlement) => [
                    'id' => $settlement->id,
                    'from' => $settlement->from->name,
                    'to' => $settlement->to->name,
                    'amount' => $settlement->amount,
                    'settled_at' => $settlement->settled_at->toDateString(),
                    'note' => $settlement->note,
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
