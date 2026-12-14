import { expect, test } from 'vite-plus/test';
import cases from '../../../tests/fixtures/ledger-cases.json';
import { allocate } from './split';

// Same fixture as tests/Unit/Ledger/LedgerCasesTest.php: both copies of allocate must agree.
// Pairs, not objects: a Map keeps member order where JSON object keys would not.
const pairs = (list: number[][]) =>
    new Map(list.map(([id, value]) => [id, value]));

test.each(cases.allocate)('allocate: $name', ({ total, weights, shares }) => {
    const got = allocate(total, pairs(weights));
    expect([...got]).toEqual([...pairs(shares)]);
});
