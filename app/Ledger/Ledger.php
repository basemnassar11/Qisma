<?php

namespace App\Ledger;

use App\Enums\SplitMode;
use InvalidArgumentException;

/**
 * Pure money maths for the family ledger. No database, no floats:
 * money is integer piasters, percentages are integer basis points.
 *
 * An edited Bill's stored Split Mode and bps (Default or Subset):
 *
 * @phpstan-type FrozenSplit array{mode: SplitMode, bps: array<int, int>}
 */
final class Ledger
{
    /** 100% in basis points. */
    public const FULL_BPS = 10000;

    /**
     * Largest-remainder split of $totalPiasters across weights (basis points).
     * Weights need not sum to FULL_BPS; shares are proportional to weight / sum(weights).
     * Leftover piasters go by descending fractional remainder, then higher bps, then lower member id.
     *
     * @param  array<int, int>  $bps  memberId => weight
     * @return array<int, int> memberId => piasters, in the same key order as $bps
     */
    public static function allocate(int $totalPiasters, array $bps): array
    {
        $sum = array_sum($bps);
        if ($totalPiasters < 0 || min($bps ?: [0]) < 0 || $sum <= 0) {
            throw new InvalidArgumentException('allocate needs a non-negative total and non-negative weights with a positive sum.');
        }

        $shares = [];
        $remainders = [];
        foreach ($bps as $id => $weight) {
            $shares[$id] = intdiv($totalPiasters * $weight, $sum);
            $remainders[$id] = ($totalPiasters * $weight) % $sum; // same denominator, so integers compare exactly
        }

        $ids = array_keys($bps);
        usort($ids, fn (int $a, int $b) => [$remainders[$b], $bps[$b], $a] <=> [$remainders[$a], $bps[$a], $b]);

        $leftover = $totalPiasters - array_sum($shares);
        foreach (array_slice($ids, 0, $leftover) as $id) {
            $shares[$id]++;
        }

        return $shares;
    }

    /**
     * Each participant's bps for a Bill (memberId => bps, id order), whose Shares are then allocate()d.
     * Default: active Members with bps above 0. Subset: the chosen Members' defaults rescaled to FULL_BPS
     * with largest-remainder, so the recorded bps reproduce the Shares. Custom: every value above 0, totalling FULL_BPS.
     * Editing keeps $frozen as it is, even for Members now inactive or on 0%, while the Split Mode and the participants
     * are unchanged (Default has none to choose); otherwise the rules above are read again.
     *
     * @param  array<int, array{default_bps: int, is_active: bool}>  $members  memberId => Member
     * @param  list<int>  $participants  chosen Member ids (Subset and Custom)
     * @param  array<int, int>  $customBps  memberId => bps typed for Custom
     * @param  FrozenSplit|null  $frozen
     * @return array<int, int>
     *
     * @throws SplitException when the split cannot be saved
     */
    public static function splitBps(SplitMode $mode, array $members, array $participants, array $customBps, ?array $frozen = null): array
    {
        if ($frozen !== null && $frozen['mode'] === $mode) {
            ksort($frozen['bps']);
            sort($participants);
            if ($mode === SplitMode::Default || $participants === array_keys($frozen['bps'])) {
                return $frozen['bps'];
            }
        }

        if ($mode === SplitMode::Default) {
            $weights = array_map(
                fn (array $m) => $m['default_bps'],
                array_filter($members, fn (array $m) => $m['is_active'] && $m['default_bps'] > 0),
            );
            ksort($weights);
            if ($weights === []) {
                throw new SplitException('amount', 'bills.error.no_split');
            }

            return $weights;
        }

        sort($participants);

        if ($mode === SplitMode::Subset) {
            $weights = [];
            foreach ($participants as $id) {
                $weights[$id] = $members[$id]['default_bps'] ?? 0; // an unknown Member has no weight
            }
            if ($weights === [] || in_array(0, $weights, true)) {
                throw new SplitException('participants', 'bills.error.subset_weight');
            }

            return self::allocate(self::FULL_BPS, $weights);
        }

        $weights = [];
        foreach ($participants as $id) {
            $weights[$id] = $customBps[$id] ?? 0; // a Member without a typed percentage has none
        }
        if ($weights === [] || in_array(0, $weights, true) || array_sum($weights) !== self::FULL_BPS) {
            throw new SplitException('percentages', 'bills.error.custom_total', ['total' => Hundredths::toDecimal(array_sum($weights))]);
        }

        return $weights;
    }

    /**
     * Why Split Rules cannot be saved: every inactive Member must carry 0%, and the active Members must total FULL_BPS.
     * A list, not an exception, because both can hold at once. A field is the request input name, so
     * "members.{position in $members}.default_bps" blames a row and "members" blames the total.
     *
     * @param  list<array{id: int, default_bps: int, is_active: bool}>  $members
     * @return list<array{field: string, key: string, replace: array<string, string>}>
     */
    public static function splitRuleErrors(array $members): array
    {
        $errors = [];
        $total = 0;
        foreach ($members as $i => $member) {
            if ($member['is_active']) {
                $total += $member['default_bps'];
            } elseif ($member['default_bps'] !== 0) {
                $errors[] = ['field' => "members.$i.default_bps", 'key' => 'splitRules.error.redistribute', 'replace' => []];
            }
        }
        if ($total !== self::FULL_BPS) {
            $errors[] = ['field' => 'members', 'key' => 'splitRules.error.total', 'replace' => ['total' => Hundredths::toDecimal($total)]];
        }

        return $errors;
    }

    /**
     * Net Balance per member = paid + sent - owed - received.
     * Rows may repeat a member; absent fields count as zero.
     *
     * @param  list<array{member_id: int, paid?: int, owed?: int, sent?: int, received?: int}>  $rows
     * @return array<int, int> memberId => piasters (positive = Creditor, negative = Debtor)
     */
    public static function balances(array $rows): array
    {
        $balances = [];
        foreach ($rows as $row) {
            $id = $row['member_id'];
            $balances[$id] = ($balances[$id] ?? 0)
                + ($row['paid'] ?? 0) + ($row['sent'] ?? 0)
                - ($row['owed'] ?? 0) - ($row['received'] ?? 0);
        }

        return $balances;
    }

    /**
     * Greedy settlement: the largest Debtor pays the largest Creditor until all are zero.
     * Ties on amount go to the lower member id, so the plan is stable. At most n-1 transfers.
     *
     * @param  array<int, int>  $balances  memberId => Net Balance; must sum to zero
     * @return list<array{from: int, to: int, piasters: int}>
     */
    public static function transferPlan(array $balances): array
    {
        if (array_sum($balances) !== 0) {
            throw new InvalidArgumentException('transferPlan needs balances that sum to zero.');
        }

        $plan = [];
        while (true) {
            $debtor = self::extreme($balances, -1);
            $creditor = self::extreme($balances, 1);
            if ($debtor === null || $creditor === null) {
                return $plan;
            }

            $amount = min(-$balances[$debtor], $balances[$creditor]);
            $balances[$debtor] += $amount;
            $balances[$creditor] -= $amount;
            $plan[] = ['from' => $debtor, 'to' => $creditor, 'piasters' => $amount];
        }
    }

    /**
     * Member with the largest balance of the given sign (1 or -1), ties to the lower id; null if none.
     *
     * @param  array<int, int>  $balances
     */
    private static function extreme(array $balances, int $sign): ?int
    {
        $best = null;
        foreach ($balances as $id => $balance) {
            $size = $balance * $sign;
            if ($size <= 0) {
                continue;
            }
            if ($best === null || $size > $balances[$best] * $sign || ($size === $balances[$best] * $sign && $id < $best)) {
                $best = $id;
            }
        }

        return $best;
    }
}
