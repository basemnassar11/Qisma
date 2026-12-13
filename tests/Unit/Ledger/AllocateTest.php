<?php

use App\Ledger\Ledger;

test('1 piaster split three ways goes to the lowest member id on a tie', function () {
    expect(Ledger::allocate(1, [1 => 3334, 2 => 3333, 3 => 3333]))->toBe([1 => 1, 2 => 0, 3 => 0]);
    expect(Ledger::allocate(1, [1 => 3333, 2 => 3333, 3 => 3333]))->toBe([1 => 1, 2 => 0, 3 => 0]);
});

test('100.00 split 33.33/33.33/33.34 gives the extra piaster to the higher bps', function () {
    expect(Ledger::allocate(10000, [1 => 3333, 2 => 3333, 3 => 3334]))->toBe([1 => 3333, 2 => 3333, 3 => 3334]);
});

test('equal bps ties go to the lower member id', function () {
    expect(Ledger::allocate(100, [5 => 5000, 2 => 2500, 9 => 2500]))->toBe([5 => 50, 2 => 25, 9 => 25]);
    expect(Ledger::allocate(101, [9 => 5000, 4 => 5000]))->toBe([9 => 50, 4 => 51]);
});

test('a single participant gets everything', function () {
    expect(Ledger::allocate(12345, [7 => 10000]))->toBe([7 => 12345]);
    expect(Ledger::allocate(12345, [7 => 1]))->toBe([7 => 12345]);
});

test('zero total gives zero shares', function () {
    expect(Ledger::allocate(0, [1 => 6000, 2 => 4000]))->toBe([1 => 0, 2 => 0]);
});

test('weights need not sum to 10000 (subset rescaling)', function () {
    expect(Ledger::allocate(10000, [1 => 5000, 2 => 2500]))->toBe([1 => 6667, 2 => 3333]);
});

test('rejects empty weights, zero weight sum and negative input', function () {
    expect(fn () => Ledger::allocate(100, []))->toThrow(InvalidArgumentException::class);
    expect(fn () => Ledger::allocate(100, [1 => 0]))->toThrow(InvalidArgumentException::class);
    expect(fn () => Ledger::allocate(-1, [1 => 10000]))->toThrow(InvalidArgumentException::class);
    expect(fn () => Ledger::allocate(100, [1 => -1, 2 => 10001]))->toThrow(InvalidArgumentException::class);
});

test('property: shares sum to total, stay within 1 piaster of exact, and are deterministic', function () {
    mt_srand(20260101);

    for ($case = 0; $case < 3000; $case++) {
        $n = mt_rand(1, 12);
        $weights = [];
        for ($i = 0; $i < $n; $i++) {
            $weights[mt_rand(1, 1000)] = mt_rand(0, 10000);
        }
        if (array_sum($weights) === 0) {
            $weights[array_key_first($weights)] = 1;
        }
        $total = mt_rand(0, 1) ? mt_rand(0, 1_000_000_000) : mt_rand(0, 50);

        $shares = Ledger::allocate($total, $weights);

        expect(array_sum($shares))->toBe($total);
        expect(array_keys($shares))->toBe(array_keys($weights));
        $sum = array_sum($weights);
        foreach ($shares as $id => $share) {
            // |share - total*w/sum| < 1  <=>  |share*sum - total*w| < sum, all integer
            expect(abs($share * $sum - $total * $weights[$id]))->toBeLessThan($sum);
        }

        $shuffled = $weights;
        $keys = array_keys($shuffled);
        shuffle($keys);
        $reordered = [];
        foreach ($keys as $k) {
            $reordered[$k] = $weights[$k];
        }
        expect(Ledger::allocate($total, $weights))->toBe($shares);
        expect(Ledger::allocate($total, $reordered))->toEqual($shares);
    }
});
