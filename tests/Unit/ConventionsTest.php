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

test('left-to-right elements hold only dates, percentages, ids and inputs', function () {
    // An allow-list, not a money() ban: money() isolates its own number, and a dir="ltr" wrapper flips
    // Arabic back to "د.أ 100.00" even when the amount arrives through a variable. Extend the list for
    // a new kind of LTR figure; never add money to it.
    $allowed = '/^\s*(?:(?:percent|when|pretty|t)\(|[\w.?]+(?:_date|_at|_id)\s*$)/';
    $hits = [];

    foreach (appFrontendFiles()->name('*.vue') as $file) {
        preg_match_all('/<([\w-]+)\b[^>]*\bdir="ltr"[^>]*>(.*?)<\/\1\s*>/s', $file->getContents(), $elements);
        foreach ($elements[2] as $inner) {
            preg_match_all('/\{\{(.*?)\}\}/s', $inner, $mustaches);
            foreach ($mustaches[1] as $expr) {
                if (str_contains($expr, 'money(') || ! preg_match($allowed, $expr)) {
                    $hits[] = $file->getRelativePathname().': {{'.trim($expr).'}}';
                }
            }
        }
    }

    expect($hits)->toBe([]);
});

test('lang files keep bidi isolates escaped', function (string $file) {
    // Raw U+2066–U+2069 are invisible in diffs; re-serialising a lang file with a script unescapes them.
    expect(preg_match('/[\x{2066}-\x{2069}]/u', file_get_contents(repoPath($file))))->toBe(0);
})->with(['lang/ar.json', 'lang/en.json', 'lang/account/ar.json', 'lang/account/en.json']);

test('frontend source keeps bidi isolates escaped', function () {
    // Same reason as the lang files: write \u2066 / \u2069, never the raw invisible character.
    $raw = [];

    foreach (appFrontendFiles() as $file) {
        if (preg_match('/[\x{2066}-\x{2069}]/u', $file->getContents())) {
            $raw[] = $file->getRelativePathname();
        }
    }

    expect($raw)->toBe([]);
});

test('repo paths named in agent docs exist', function (string $doc) {
    preg_match_all('#`((?:app|resources|tests|lang|scripts|docs|database|routes|config)/[^`\s:()]+)#', file_get_contents(repoPath($doc)), $matches);

    $missing = array_values(array_filter(array_unique($matches[1]), fn (string $ref) => ! glob(repoPath(rtrim($ref, '/.')), GLOB_BRACE)));

    expect($missing)->toBe([]);
})->with(['CLAUDE.md', 'CODING_STANDARDS.md', 'docs/agents/architecture.md', 'docs/agents/domain.md', 'docs/agents/issue-tracker.md']);
