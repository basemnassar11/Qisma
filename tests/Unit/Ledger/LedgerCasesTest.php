<?php

use App\Ledger\Ledger;

/** The Vitest suite (resources/js/lib/split.test.ts) runs the same fixture against the frontend mirror. */
$cases = json_decode(file_get_contents(__DIR__.'/../../fixtures/ledger-cases.json'), true, flags: JSON_THROW_ON_ERROR);

// Pairs, not objects: JSON object keys lose member order in JavaScript.
$pairs = fn (array $pairs): array => array_column($pairs, 1, 0);

foreach ($cases['allocate'] as $case) {
    test('allocate: '.$case['name'], function () use ($case, $pairs) {
        expect(Ledger::allocate($case['total'], $pairs($case['weights'])))->toBe($pairs($case['shares']));
    });
}
