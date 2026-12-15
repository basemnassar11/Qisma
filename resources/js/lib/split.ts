import { formatHundredths } from './hundredths';

/** 100% in basis points; mirrors App\Ledger\Ledger::FULL_BPS. */
export const FULL_BPS = 10000;

/** Largest-remainder split by weight; mirrors App\Ledger\Ledger::allocate so the preview equals what is saved. */
export function allocate(
    total: number,
    weights: Map<number, number>,
): Map<number, number> {
    const sum = [...weights.values()].reduce((a, b) => a + b, 0);
    const shares = new Map<number, number>();
    const remainders = new Map<number, number>();
    for (const [id, weight] of weights) {
        shares.set(id, Math.floor((total * weight) / sum));
        remainders.set(id, (total * weight) % sum);
    }

    const leftover = total - [...shares.values()].reduce((a, b) => a + b, 0);
    const ranked = [...weights.keys()].sort(
        (a, b) =>
            remainders.get(b)! - remainders.get(a)! ||
            weights.get(b)! - weights.get(a)! ||
            a - b,
    );
    for (const id of ranked.slice(0, leftover)) {
        shares.set(id, shares.get(id)! + 1);
    }

    return shares;
}

export const SPLIT_MODES = ['default', 'subset', 'custom'] as const;
export type SplitMode = (typeof SPLIT_MODES)[number];

/** One Member's Split Rule: the default percentage and whether they are active. */
export type MemberSplitRule = {
    id: number;
    default_bps: number;
    is_active: boolean;
};

/** Why a split cannot be saved: the form field to blame and the translation key; mirrors App\Ledger\SplitException. */
export type SplitError = { field: string; key: string };

/** A Member on 0% has no weight, so Subset cannot include them; the same rule splitBps enforces. */
export const canJoinSubset = (member: MemberSplitRule) =>
    member.default_bps > 0;

/** An edited Bill's stored Split Mode and bps (Default or Subset); mirrors the `frozen` input of Ledger::splitBps. */
export type FrozenSplit = { mode: SplitMode; bps: Map<number, number> };

/**
 * Each participant's bps in id order; mirrors App\Ledger\Ledger::splitBps, but returns a SplitError where the server throws.
 * `participants` are the Subset/Custom Member ids; `customBps` is memberId -> bps typed for Custom.
 * `frozen` is an edited Bill's stored split: kept while the mode and participants are unchanged.
 */
export function splitBps(
    mode: SplitMode,
    members: MemberSplitRule[],
    participants: number[],
    customBps: Map<number, number>,
    frozen: FrozenSplit | null = null,
): Map<number, number> | SplitError {
    // Editing keeps the frozen bps while the Split Mode and the participants are unchanged (Default has none to choose).
    if (frozen && mode !== 'custom' && frozen.mode === mode) {
        const kept = [...frozen.bps].sort((a, b) => a[0] - b[0]);
        const ids = [...participants].sort((a, b) => a - b);
        if (
            mode === 'default' ||
            (ids.length === kept.length &&
                kept.every(([id], i) => id === ids[i]))
        ) {
            return new Map(kept);
        }
    }

    if (mode === 'default') {
        const weights = new Map(
            members
                .filter((m) => m.is_active && m.default_bps > 0)
                .sort((a, b) => a.id - b.id)
                .map((m) => [m.id, m.default_bps]),
        );
        if (weights.size === 0) {
            return { field: 'amount', key: 'bills.error.no_split' };
        }

        return weights;
    }

    const ids = [...participants].sort((a, b) => a - b);

    if (mode === 'subset') {
        const weights = new Map(
            ids.map((id) => [
                id,
                members.find((m) => m.id === id)?.default_bps ?? 0, // an unknown Member has no weight
            ]),
        );
        if (weights.size === 0 || [...weights.values()].includes(0)) {
            return { field: 'participants', key: 'bills.error.subset_weight' };
        }

        return allocate(FULL_BPS, weights);
    }

    const weights = new Map(ids.map((id) => [id, customBps.get(id) ?? 0])); // a Member without a typed percentage has none
    if (
        weights.size === 0 ||
        [...weights.values()].includes(0) ||
        [...weights.values()].reduce((a, b) => a + b, 0) !== FULL_BPS
    ) {
        return { field: 'percentages', key: 'bills.error.custom_total' };
    }

    return weights;
}

/** A Split Rules problem: the form field to blame, the translation key and its replacements; mirrors Ledger::splitRuleErrors. */
export type SplitRuleError = {
    field: string;
    key: string;
    replace: Record<string, string>;
};

/** The active Members' total in bps (what the Split Rules page shows against 100%). */
export const activeTotal = (members: MemberSplitRule[]) =>
    members.reduce((sum, m) => (m.is_active ? sum + m.default_bps : sum), 0);

/** Mirrors App\Ledger\Ledger::splitRuleErrors: inactive Members carry 0%, active Members total FULL_BPS. */
export function splitRuleErrors(members: MemberSplitRule[]): SplitRuleError[] {
    const errors: SplitRuleError[] = members.flatMap((m, i) =>
        !m.is_active && m.default_bps !== 0
            ? [
                  {
                      field: `members.${i}.default_bps`,
                      key: 'splitRules.error.redistribute',
                      replace: {},
                  },
              ]
            : [],
    );
    const total = activeTotal(members);
    if (total !== FULL_BPS) {
        errors.push({
            field: 'members',
            key: 'splitRules.error.total',
            replace: { total: formatHundredths(total) },
        });
    }

    return errors;
}
