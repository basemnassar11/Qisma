<?php

namespace App\Http\Controllers;

use App\Ledger\Ledger;
use App\Models\Bill;
use App\Models\Member;
use App\Queries\NetBalances;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $balances = NetBalances::all();

        return Inertia::render('Dashboard', [
            'my_member_id' => $myId = $request->user()->member?->id,
            'my_balance' => $myId ? $balances[$myId] : null,
            // Answers "who owes or is owed right now?": active Members always show; inactive ones only while they still carry a balance.
            'members' => Member::orderBy('id')->get(['id', 'name', 'is_active'])
                ->filter(fn (Member $member) => $member->is_active || $balances[$member->id] !== 0)
                ->map(fn (Member $member) => [...$member->only('id', 'name', 'is_active'), 'balance' => $balances[$member->id]])
                ->values(),
            'transfers' => Ledger::transferPlan($balances),
            'recent_bills' => Bill::with('payer:id,name')
                ->orderByDesc('bill_date')->orderByDesc('id')
                ->limit(5)->get()
                ->map(fn (Bill $bill) => [
                    'id' => $bill->id,
                    'title' => $bill->title,
                    'amount' => $bill->amount,
                    'bill_date' => $bill->bill_date->toDateString(),
                    'payer' => $bill->payer->name,
                ]),
        ]);
    }
}
