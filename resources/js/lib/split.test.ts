import { expect, test } from 'vite-plus/test';
import cases from '../../../tests/fixtures/ledger-cases.json';
import { allocate, splitBps } from './split';

// Same fixture as tests/Unit/Ledger/LedgerCasesTest.php: both copies of allocate must agree.
// Pairs, not objects: a Map keeps member order where JSON object keys would not.
const pairs = (list: number[][]) =>
    new Map(list.map(([id, value]) => [id, value]));

test.each(cases.allocate)('allocate: $name', ({ total, weights, shares }) => {
    const got = allocate(total, pairs(weights));
    expect([...got]).toEqual([...pairs(shares)]);
});

// A case with an expected error must come back null, as the server would throw.
test.each(cases.split)('splitBps: $name', (c) => {
    const bps = splitBps(c.mode, c.members, c.participants, pairs(c.custom));

    if ('error' in c) {
        expect(bps).toBeNull();

        return;
    }

    expect([...bps!]).toEqual([...pairs(c.bps)]);
    expect([...allocate(c.amount, bps!)]).toEqual([...pairs(c.shares)]);
});
