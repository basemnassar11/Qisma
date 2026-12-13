<?php

test('the app shell links the manifest and registers the service worker', function () {
    $this->get(route('login'))
        ->assertOk()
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
        'display' => 'standalone',
    ]);
    expect(collect($manifest['icons'])->pluck('sizes')->all())->toContain('192x192', '512x512');
    expect(collect($manifest['icons'])->pluck('purpose')->all())->toContain('maskable');

    foreach ($manifest['icons'] as $icon) {
        expect(public_path($icon['src']))->toBeFile();
    }
    expect(public_path('apple-touch-icon.png'))->toBeFile();
});

test('the service worker and offline page ship with the app', function () {
    expect(public_path('offline.html'))->toBeFile();

    $sw = file_get_contents(public_path('sw.js'));
    expect($sw)
        ->toContain("'/offline.html'")
        ->toContain("request.method !== 'GET'")
        ->toContain("has('X-Inertia')");
});
