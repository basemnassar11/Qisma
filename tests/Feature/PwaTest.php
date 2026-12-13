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

    foreach ($manifest['icons'] as $icon) {
        $path = public_path($icon['src']);
        expect($path)->toBeFile();

        [$expectedWidth, $expectedHeight] = array_map('intval', explode('x', $icon['sizes']));
        $imageInfo = getimagesize($path);
        expect($imageInfo)->not->toBeFalse();
        expect($imageInfo[0])->toBe($expectedWidth);
        expect($imageInfo[1])->toBe($expectedHeight);
        expect($imageInfo[2])->toBe(IMAGETYPE_PNG);
    }

    $appleTouchPath = public_path('apple-touch-icon.png');
    expect($appleTouchPath)->toBeFile();
    $appleTouchInfo = getimagesize($appleTouchPath);
    expect($appleTouchInfo)->not->toBeFalse();
    expect($appleTouchInfo[0])->toBe(180);
    expect($appleTouchInfo[1])->toBe(180);
    expect($appleTouchInfo[2])->toBe(IMAGETYPE_PNG);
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
