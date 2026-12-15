<?php

use App\Enums\SplitMode;
use App\Ledger\Hundredths;
use App\Ledger\Ledger;
use App\Ledger\SplitException;

/** The Vitest suite (resources/js/lib/split.test.ts) runs the same fixture against the frontend mirror. */
$cases = json_decode(file_get_contents(__DIR__.'/../../fixtures/ledger-cases.json'), true, flags: JSON_THROW_ON_ERROR);

// Pairs, not objects: JSON object keys lose member order in JavaScript.
$pairs = fn (array $pairs): array => array_column($pairs, 1, 0);

foreach ($cases['allocate'] as $case) {
    test('allocate: '.$case['name'], function () use ($case, $pairs) {
        expect(Ledger::allocate($case['total'], $pairs($case['weights'])))->toBe($pairs($case['shares']));
    });
}

foreach ($cases['split'] as $case) {
    test('splitBps: '.$case['name'], function () use ($case, $pairs) {
        $members = array_column($case['members'], null, 'id');

        try {
            $bps = Ledger::splitBps(SplitMode::from($case['mode']), $members, $case['participants'], $pairs($case['custom']));
        } catch (SplitException $e) {
            expect(['field' => $e->field, 'key' => $e->key])->toBe($case['error'] ?? null);

            return;
        }

        expect($case)->not->toHaveKey('error')
            ->and($bps)->toBe($pairs($case['bps']))
            ->and(Ledger::allocate($case['amount'], $bps))->toBe($pairs($case['shares']));
    });
}

// Editing a Bill: the frozen bps win while the Split Mode and participants are unchanged (separate file to stay under the commit size limit).
$frozenCases = json_decode(file_get_contents(__DIR__.'/../../fixtures/frozen-cases.json'), true, flags: JSON_THROW_ON_ERROR);

foreach ($frozenCases as $case) {
    test('splitBps: '.$case['name'], function () use ($case, $pairs) {
        $members = array_column($case['members'], null, 'id');
        $frozen = ['mode' => SplitMode::from($case['frozen']['mode']), 'bps' => $pairs($case['frozen']['bps'])];

        $bps = Ledger::splitBps(SplitMode::from($case['mode']), $members, $case['participants'], $pairs($case['custom']), $frozen);

        expect($bps)->toBe($pairs($case['bps']))
            ->and(Ledger::allocate($case['amount'], $bps))->toBe($pairs($case['shares']));
    });
}

foreach ($cases['splitRules'] as $case) {
    test('splitRuleErrors: '.$case['name'], function () use ($case) {
        expect(Ledger::splitRuleErrors($case['members']))->toBe($case['errors']);
    });
}

$formatCases = json_decode(file_get_contents(__DIR__.'/../../fixtures/format-cases.json'), true, flags: JSON_THROW_ON_ERROR);

foreach ($formatCases as $case) {
    test('toDecimal: '.$case['name'], function () use ($case) {
        expect(Hundredths::toDecimal($case['value'], $case['grouped']))->toBe($case['text']);
    });
}
