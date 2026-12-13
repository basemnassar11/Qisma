<?php

namespace App\Queries;

use App\Ledger\Ledger;
use App\Models\Bill;
use App\Models\BillShare;
use App\Models\Member;
use App\Models\Settlement;
use Illuminate\Support\Carbon;

/**
 * The single props array behind every Period report output (page, PNG card, text summary, print statement).
 * Activity is the Period's own; balances are all-time as of the Period's last day.
 */
final class MonthlyReport
{
    /**
     * @param  string  $month  "Y-m"
     * @return array{
     *     month: string,
     *     totals: array{bills: int, settled: int, unsettled: int},
     *     members: array<int, array{id: int, name: string, is_active: bool, default_bps: int, paid: int, share: int, balance: int}>,
     *     transfers: list<array{from: int, to: int, piasters: int}>,
     *     bills: array<int, array{id: int, title: string, category: string, amount: int, bill_date: string, payer: string}>,
     *     settlements: array<int, array{id: int, from: string, to: string, amount: int, settled_at: string, note: string|null}>
     * }
     */
    public static function for(string $month): array
    {
        $start = Carbon::createFromFormat('!Y-m', $month);
        $end = $start->copy()->endOfMonth()->toDateString();

        $bills = Bill::with(['payer:id,name', 'shares'])->inMonth($month)->orderBy('bill_date')->orderBy('id')->get();
        $settlements = Settlement::with(['from:id,name', 'to:id,name'])
            ->whereBetween('settled_at', [$start->toDateString(), $end])
            ->orderBy('settled_at')->orderBy('id')->get();

        $paid = $bills->groupBy('paid_by_member_id')->map->sum('amount');
        $shares = $bills->flatMap->shares->groupBy('member_id')->map(fn ($rows) => $rows->sum(fn (BillShare $share) => $share->amount));
        $closing = NetBalances::all(asOf: $end);

        return [
            'month' => $month,
            'totals' => [
                'bills' => (int) $bills->sum('amount'),
                'settled' => (int) $settlements->sum('amount'),
                'unsettled' => array_sum(array_filter($closing, fn (int $balance) => $balance > 0)),
            ],
            // Active Members always show; inactive ones only with activity or a balance in the Period.
            'members' => Member::orderBy('id')->get()
                ->map(fn (Member $member) => [
                    'id' => $member->id,
                    'name' => $member->name,
                    'is_active' => $member->is_active,
                    'default_bps' => $member->default_bps,
                    'paid' => (int) ($paid[$member->id] ?? 0),
                    'share' => (int) ($shares[$member->id] ?? 0),
                    'balance' => $closing[$member->id],
                ])
                ->filter(fn (array $row) => $row['is_active'] || $row['paid'] || $row['share'] || $row['balance'])
                ->values()->all(),
            'transfers' => Ledger::transferPlan($closing),
            'bills' => $bills->map(fn (Bill $bill) => [
                'id' => $bill->id,
                'title' => $bill->title,
                'category' => $bill->category->value,
                'amount' => $bill->amount,
                'bill_date' => $bill->bill_date->toDateString(),
                'payer' => $bill->payer->name,
            ])->values()->all(),
            'settlements' => $settlements->map(fn (Settlement $settlement) => [
                'id' => $settlement->id,
                'from' => $settlement->from->name,
                'to' => $settlement->to->name,
                'amount' => $settlement->amount,
                'settled_at' => $settlement->settled_at->toDateString(),
                'note' => $settlement->note,
            ])->values()->all(),
        ];
    }
}
