<?php

use App\Ledger\Ledger;

test('largest debtor pays largest creditor, repeated', function () {
    $plan = Ledger::transferPlan([1 => 20000, 2 => -5000, 3 => -15000]);

    expect($plan)->toBe([
        ['from' => 3, 'to' => 1, 'piasters' => 15000],
        ['from' => 2, 'to' => 1, 'piasters' => 5000],
    ]);
});

test('a debtor split across two creditors', function () {
    expect(Ledger::transferPlan([1 => 700, 2 => 300, 3 => -1000]))->toBe([
        ['from' => 3, 'to' => 1, 'piasters' => 700],
        ['from' => 3, 'to' => 2, 'piasters' => 300],
    ]);
});

test('ties on amount go to the lower member id', function () {
    expect(Ledger::transferPlan([9 => 100, 4 => 100, 7 => -100, 2 => -100]))->toBe([
        ['from' => 2, 'to' => 4, 'piasters' => 100],
        ['from' => 7, 'to' => 9, 'piasters' => 100],
    ]);
});

test('everyone settled, nobody, or a single participant needs no transfers', function () {
    expect(Ledger::transferPlan([1 => 0, 2 => 0, 3 => 0]))->toBe([]);
    expect(Ledger::transferPlan([]))->toBe([]);
    expect(Ledger::transferPlan([5 => 0]))->toBe([]);
});

test('balances that do not sum to zero are rejected', function () {
    expect(fn () => Ledger::transferPlan([1 => 100, 2 => -99]))->toThrow(InvalidArgumentException::class);
});

test('property: plan zeroes every balance, has at most n-1 transfers, and is deterministic', function () {
    mt_srand(20260102);

    for ($case = 0; $case < 3000; $case++) {
        $n = mt_rand(1, 12);
        $ids = [];
        while (count($ids) < $n) {
            $ids[mt_rand(1, 1000)] = true;
        }
        $ids = array_keys($ids);

        $balances = [];
        foreach ($ids as $id) {
            $balances[$id] = mt_rand(0, 3) === 0 ? 0 : mt_rand(-100_000, 100_000);
        }
        $balances[$ids[0]] -= array_sum($balances); // force a zero sum

        $plan = Ledger::transferPlan($balances);

        $after = $balances;
        foreach ($plan as $t) {
            expect($t['piasters'])->toBeGreaterThan(0);
            expect($t['from'])->not->toBe($t['to']);
            $after[$t['from']] += $t['piasters'];
            $after[$t['to']] -= $t['piasters'];
        }

        expect(array_filter($after))->toBe([]);
        expect(count($plan))->toBeLessThanOrEqual(max(0, $n - 1));
        expect(Ledger::transferPlan($balances))->toBe($plan);

        $reordered = [];
        $keys = array_keys($balances);
        shuffle($keys);
        foreach ($keys as $k) {
            $reordered[$k] = $balances[$k];
        }
        expect(Ledger::transferPlan($reordered))->toBe($plan);
    }
});
