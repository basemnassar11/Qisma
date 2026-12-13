// Hand-written service worker. Caches only the content-hashed build assets (JS, CSS, fonts)
// and the offline page. Never caches HTML, Inertia JSON, receipts or any non-GET request.
// The page registers /sw.js?v=<build hash>, so every deploy installs a fresh worker with a fresh
// cache name; activate then drops the old cache (stale hashed assets and the old offline page).
const CACHE =
    'qisma-' + (new URL(self.location).searchParams.get('v') || 'dev');
const OFFLINE = '/offline.html';

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(CACHE)
            .then((c) => c.add(OFFLINE))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter((k) => k !== CACHE)
                        .map((k) => caches.delete(k)),
                ),
            )
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    // Inertia visits and anything else that is not a page load or a build asset: leave to the network.
    if (request.headers.has('X-Inertia')) return;

    if (request.mode === 'navigate') {
        // Network-first; the cached offline page is only a fallback, pages themselves are never stored.
        event.respondWith(fetch(request).catch(() => caches.match(OFFLINE)));
        return;
    }

    if (url.pathname.startsWith('/build/assets/')) {
        // Filenames carry a content hash, so cache-first is safe and a new deploy simply misses the cache.
        event.respondWith(
            caches.match(request).then(
                (hit) =>
                    hit ||
                    fetch(request).then((res) => {
                        if (res.ok) {
                            const copy = res.clone();
                            caches
                                .open(CACHE)
                                .then((c) => c.put(request, copy));
                        }
                        return res;
                    }),
            ),
        );
    }
});
