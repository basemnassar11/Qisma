<?php

use Symfony\Component\Finder\Finder;

/**
 * Mechanical house rules, checked here so review doesn't have to.
 * Judgement-call rules live in CODING_STANDARDS.md.
 */
function repoPath(string $relative): string
{
    return dirname(__DIR__, 2).'/'.$relative;
}

function appFrontendFiles(): Finder
{
    return Finder::create()->files()->in(repoPath('resources/js'))
        ->name(['*.vue', '*.ts'])
        // Vendored shadcn-vue (side-aware left/right on purpose) and Wayfinder codegen.
        ->exclude(['components/ui', 'routes', 'actions', 'wayfinder']);
}

arch('money never goes through floats')
    ->expect('App')
    ->not->toUse(['number_format', 'floatval', 'round', 'floor', 'ceil']);

test('app frontend uses logical Tailwind direction utilities', function () {
    $physical = '/(?<![\w-])-?(?:(?:ml|mr|pl|pr|left|right|rounded-l|rounded-r|border-l|border-r)-[\w\[]|(?:border-l|border-r|rounded-l|rounded-r|text-left|text-right)(?![\w-]))/';
    $hits = [];

    foreach (appFrontendFiles() as $file) {
        foreach (file($file->getRealPath()) as $n => $line) {
            if (preg_match($physical, $line, $m)) {
                $hits[] = $file->getRelativePathname().':'.($n + 1)." `{$m[0]}`";
            }
        }
    }

    expect($hits)->toBe([], 'Use ms-/me-/ps-/pe-/start-/end-/text-start (RTL + LTR).');
});

test('every lang directory defines the same keys in Arabic and English', function (string $dir) {
    $keys = fn (string $locale) => array_keys(json_decode(file_get_contents(repoPath("lang/{$dir}{$locale}.json")), true));

    expect(array_values(array_diff($keys('ar'), $keys('en'))))->toBe([])
        ->and(array_values(array_diff($keys('en'), $keys('ar'))))->toBe([]);
})->with(['' => [''], 'account' => ['account/']]);

test('Arabic strings isolate every percentage left-to-right', function (string $file) {
    // DESIGN.md's LTR Figures Rule, inside translations: "100.00%" or ":total%" sits between
    // U+2066 and U+2069, or Arabic text around it reorders it to "%100.00".
    $unisolated = [];

    foreach (json_decode(file_get_contents(repoPath($file)), true) as $key => $line) {
        $outside = preg_replace('/\x{2066}[^\x{2069}]*\x{2069}/u', '', $line);
        if (preg_match('/(?::[a-z_]+|\d)%/u', $outside)) {
            $unisolated[] = $key;
        }
    }

    expect($unisolated)->toBe([]);
})->with(['lang/ar.json', 'lang/account/ar.json']);

test('every t() key used by the frontend exists', function () {
    $defined = array_merge(
        json_decode(file_get_contents(repoPath('lang/en.json')), true),
        json_decode(file_get_contents(repoPath('lang/account/en.json')), true),
    );
    $missing = [];

    foreach (appFrontendFiles() as $file) {
        preg_match_all("/\\bt\\('([a-z_][a-z0-9_.]+)'/", $file->getContents(), $m);
        foreach ($m[1] as $key) {
            if (! array_key_exists($key, $defined)) {
                $missing[] = $file->getRelativePathname().": {$key}";
            }
        }
    }

    expect($missing)->toBe([]);
});

test('every form request normalizes digits for each typed amount or percentage it validates', function () {
    // Arabic-keyboard digits must become ASCII before validation (the Settlement bug, #33).
    // Source-scan heuristic: each validated field is named inside a prepareForValidation that calls normalize.
    $unnormalized = [];

    foreach (Finder::create()->files()->in(repoPath('app/Http/Requests'))->name('*.php') as $file) {
        $source = $file->getContents();
        preg_match('/function prepareForValidation\(\)[^{]*\{(.*?)\n    \}/s', $source, $match);
        $body = $match[1] ?? '';

        foreach (['amount', 'percentages'] as $field) {
            $validated = preg_match("/'{$field}(?:\\.\\*)?'\\s*=>/", $source);

            if ($validated && ! (str_contains($body, 'Hundredths::normalize(') && str_contains($body, "'{$field}'"))) {
                $unnormalized[] = $file->getRelativePathname().": {$field}";
            }
        }
    }

    expect($unnormalized)->toBe([]);
});
