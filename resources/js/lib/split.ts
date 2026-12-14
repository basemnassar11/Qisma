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

export type SplitMemberRule = {
    id: number;
    default_bps: number;
    is_active: boolean;
};

/**
 * Each participant's bps in id order; mirrors App\Ledger\Ledger::splitBps, but returns null where the server throws.
 * `chosen` are the Subset/Custom Member ids; `customBps` is memberId -> bps typed for Custom.
 */
export function splitBps(
    mode: string,
    members: SplitMemberRule[],
    chosen: number[],
    customBps: Map<number, number>,
): Map<number, number> | null {
    const ids = [...chosen].sort((a, b) => a - b);
    const weights = new Map<number, number>();

    if (mode === 'default') {
        members
            .filter((m) => m.is_active && m.default_bps > 0)
            .sort((a, b) => a.id - b.id)
            .forEach((m) => weights.set(m.id, m.default_bps));
    } else if (mode === 'subset') {
        ids.forEach((id) =>
            weights.set(id, members.find((m) => m.id === id)?.default_bps ?? 0),
        );
    } else {
        ids.forEach((id) => weights.set(id, customBps.get(id) ?? 0));
    }

    const values = [...weights.values()];
    const sum = values.reduce((a, b) => a + b, 0);

    if (values.length === 0 || (mode !== 'default' && values.includes(0))) {
        return null;
    }
    if (mode === 'custom' && sum !== FULL_BPS) {
        return null;
    }

    return mode === 'subset' ? allocate(FULL_BPS, weights) : weights;
}
