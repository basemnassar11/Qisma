<?php

test('the app shell links the manifest and registers the service worker', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('<link rel="icon" href="/favicon.ico" sizes="any">', false)
        ->assertSee('<link rel="icon" href="/favicon.svg" type="image/svg+xml">', false)
        ->assertSee('<link rel="manifest" href="/manifest.webmanifest">', false)
        ->assertSee("navigator.serviceWorker.register('/sw.js?v=".md5_file(public_path('build/manifest.json'))."')", false)
        ->assertSee('<link rel="apple-touch-icon" href="/apple-touch-icon.png">', false);
});

test('the manifest is valid and every icon it names exists', function () {
    $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

    expect($manifest)->toMatchArray([
        'name' => 'قِسمة',
        'short_name' => 'Qisma',
        'dir' => 'rtl',
        'lang' => 'ar',
        'theme_color' => '#0f766e',
        'display' => 'standalone',
    ]);
    expect(collect($manifest['icons'])->pluck('sizes')->all())->toContain('192x192', '512x512');
    expect(collect($manifest['icons'])->pluck('purpose')->all())->toContain('maskable');

    $assertPngDimensions = function (string $relativePath, int $expectedWidth, int $expectedHeight): void {
        $path = public_path($relativePath);
        expect($path)->toBeFile();

        $imageInfo = getimagesize($path);
        expect($imageInfo)->not->toBeFalse()
            ->and($imageInfo[0])->toBe($expectedWidth)
            ->and($imageInfo[1])->toBe($expectedHeight)
            ->and($imageInfo[2])->toBe(IMAGETYPE_PNG);
    };

    foreach ($manifest['icons'] as $icon) {
        [$expectedWidth, $expectedHeight] = array_map('intval', explode('x', $icon['sizes']));
        $assertPngDimensions($icon['src'], $expectedWidth, $expectedHeight);
    }

    $assertPngDimensions('apple-touch-icon.png', 180, 180);
});

test('the favicons and svg brand icons use the Qisma teal mark', function () {
    $icoPath = public_path('favicon.ico');
    expect($icoPath)->toBeFile();

    $header = unpack('vreserved/vtype/vcount', substr((string) file_get_contents($icoPath), 0, 6));
    expect($header)->toBeArray()
        ->and($header['reserved'])->toBe(0)
        ->and($header['type'])->toBe(1)
        ->and($header['count'])->toBeGreaterThanOrEqual(1);

    foreach (['favicon.svg', 'icons/icon.svg', 'icons/icon-maskable.svg'] as $svgRelativePath) {
        $svgPath = public_path($svgRelativePath);
        expect($svgPath)->toBeFile();

        $contents = (string) file_get_contents($svgPath);
        $xml = simplexml_load_string($contents);
        expect($xml)->not->toBeFalse();
        expect($contents)
            ->toContain('#0f766e')
            ->toContain('<path');
    }
});

test('the service worker and offline page ship with the app', function () {
    expect(public_path('offline.html'))->toBeFile();

    $sw = file_get_contents(public_path('sw.js'));
    expect($sw)
        ->toContain("'/offline.html'")
        ->toContain("request.method !== 'GET'")
        ->toContain("has('X-Inertia')");
});

test('local development does not register the service worker', function () {
    app()->detectEnvironment(fn () => 'local');

    $this->get(route('login'))->assertDontSee('navigator.serviceWorker.register', false);
});
