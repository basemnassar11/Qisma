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
