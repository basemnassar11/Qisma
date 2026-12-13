<?php

namespace App\Queries;

use App\Ledger\Ledger;
use App\Models\Member;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** SUM queries that feed the Ledger. Soft-deleted Bills and Settlements never count. */
final class NetBalances
{
    /**
     * All-time Net Balance for every Member (inactive ones included), keyed by member id.
     *
     * @param  int|null  $exceptSettlementId  leave one Settlement out (used when editing it)
     * @param  string|null  $asOf  "Y-m-d": count only Bills and Settlements dated on or before it
     * @return array<int, int>
     */
    public static function all(?int $exceptSettlementId = null, ?string $asOf = null): array
    {
        $settlements = fn (): Builder => DB::table('settlements')
            ->whereNull('deleted_at')
            ->when($exceptSettlementId, fn (Builder $query) => $query->where('id', '!=', $exceptSettlementId))
            ->when($asOf, fn (Builder $query) => $query->where('settled_at', '<=', $asOf));
        $bills = fn (): Builder => DB::table('bills')
            ->whereNull('deleted_at')
            ->when($asOf, fn (Builder $query) => $query->where('bill_date', '<=', $asOf));

        $rows = [];
        foreach (self::sums($bills(), 'paid_by_member_id', 'sum(amount) as total') as $id => $total) {
            $rows[] = ['member_id' => $id, 'paid' => $total];
        }
        foreach (self::sums($settlements(), 'from_member_id', 'sum(amount) as total') as $id => $total) {
            $rows[] = ['member_id' => $id, 'sent' => $total];
        }
        foreach (self::sums($settlements(), 'to_member_id', 'sum(amount) as total') as $id => $total) {
            $rows[] = ['member_id' => $id, 'received' => $total];
        }
        $shares = DB::table('bill_shares')
            ->join('bills', 'bills.id', '=', 'bill_shares.bill_id')
            ->whereNull('bills.deleted_at')
            ->when($asOf, fn (Builder $query) => $query->where('bills.bill_date', '<=', $asOf));
        foreach (self::sums($shares, 'bill_shares.member_id', 'sum(bill_shares.amount) as total') as $id => $total) {
            $rows[] = ['member_id' => $id, 'owed' => $total];
        }

        $balances = Ledger::balances($rows);

        return Member::orderBy('id')->pluck('id')
            ->mapWithKeys(fn (int $id) => [$id => $balances[$id] ?? 0])
            ->all();
    }

    /**
     * @param  literal-string  $sum  e.g. 'sum(amount) as total'
     * @return array<int, int> member id => total
     */
    private static function sums(Builder $query, string $memberColumn, string $sum): array
    {
        return $query
            ->select($memberColumn)
            ->selectRaw($sum)
            ->groupBy($memberColumn)
            ->pluck('total', $memberColumn)
            ->map(fn ($total) => (int) $total)
            ->all();
    }
}
