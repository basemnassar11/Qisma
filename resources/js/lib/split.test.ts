import { expect, test } from 'vite-plus/test';
import frozenCases from '../../../tests/fixtures/frozen-cases.json';
import formatCases from '../../../tests/fixtures/format-cases.json';
import cases from '../../../tests/fixtures/ledger-cases.json';
import { formatHundredths } from './hundredths';
import { allocate, splitBps, splitRuleErrors, type SplitMode } from './split';

// Same fixture as tests/Unit/Ledger/LedgerCasesTest.php: both copies of allocate must agree.
// Pairs, not objects: a Map keeps member order where JSON object keys would not.
const pairs = (list: number[][]) =>
    new Map(list.map(([id, value]) => [id, value]));

test.each(cases.allocate)('allocate: $name', ({ total, weights, shares }) => {
    const got = allocate(total, pairs(weights));
    expect([...got]).toEqual([...pairs(shares)]);
});

// A case with an expected error must come back as that error, as the server would throw it.
test.each(cases.split)('splitBps: $name', (c) => {
    const bps = splitBps(
        c.mode as SplitMode,
        c.members,
        c.participants,
        pairs(c.custom),
    );

    if ('error' in c) {
        expect(bps).toEqual(c.error);

        return;
    }

    expect(bps).toBeInstanceOf(Map);
    expect([...(bps as Map<number, number>)]).toEqual([...pairs(c.bps)]);
    expect([...allocate(c.amount, bps as Map<number, number>)]).toEqual([
        ...pairs(c.shares),
    ]);
});

// Editing a Bill: the frozen bps win while the Split Mode and participants are unchanged.
test.each(frozenCases)('splitBps (frozen): $name', (c) => {
    const frozen = {
        mode: c.frozen.mode as SplitMode,
        bps: pairs(c.frozen.bps),
    };
    const bps = splitBps(
        c.mode as SplitMode,
        c.members,
        c.participants,
        pairs(c.custom),
        frozen,
    );

    expect(bps).toBeInstanceOf(Map);
    expect([...(bps as Map<number, number>)]).toEqual([...pairs(c.bps)]);
    expect([...allocate(c.amount, bps as Map<number, number>)]).toEqual([
        ...pairs(c.shares),
    ]);
});

test.each(cases.splitRules)('splitRuleErrors: $name', ({ members, errors }) => {
    expect(splitRuleErrors(members)).toEqual(errors);
});

// The server's Hundredths::toDecimal runs the same cases: both formatters must give identical strings.
test.each(formatCases)(
    'formatHundredths: $name',
    ({ value, grouped, text }) => {
        expect(formatHundredths(value, { group: grouped })).toBe(text);
    },
);
