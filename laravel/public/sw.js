const SHELL_CACHE = 'learnvow-reader-shell-v1';
const CHAPTER_CACHE = 'learnvow-offline-chapters-v1';

const SHELL_ASSETS = [
    '/manifest.webmanifest',
    '/offline-library',
    '/fonts/noto-serif-bengali-bengali-400-normal.woff2',
    '/fonts/noto-serif-bengali-latin-400-normal.woff2',
    '/fonts/hind-siliguri-bengali-400-normal.woff2',
    '/fonts/hind-siliguri-latin-400-normal.woff2',
    '/fonts/noto-sans-bengali-bengali-400-normal.woff2',
    '/fonts/literata-latin-400-normal.woff2',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(SHELL_CACHE).then((cache) => cache.addAll(SHELL_ASSETS).catch(() => {}))
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(
                keys
                    .filter((key) => ![SHELL_CACHE, CHAPTER_CACHE].includes(key))
                    .map((key) => caches.delete(key))
            )
        )
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') {
        return;
    }

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    // Serve cached offline chapters when offline or from Cache Storage
    if (url.pathname.includes('/api/v1/books/') && url.pathname.includes('/chapters/')) {
        event.respondWith(
            fetch(req)
                .then((res) => res)
                .catch(async () => {
                    const cache = await caches.open(CHAPTER_CACHE);
                    const cached = await cache.match(req.url);
                    return cached || new Response(JSON.stringify({ message: 'Offline and chapter not downloaded.' }), {
                        status: 503,
                        headers: { 'Content-Type': 'application/json' },
                    });
                })
        );
        return;
    }

    // Cache-first for self-hosted fonts & built reader assets
    if (url.pathname.startsWith('/fonts/') || url.pathname.startsWith('/build/')) {
        event.respondWith(
            caches.match(req).then((cached) => {
                if (cached) {
                    return cached;
                }
                return fetch(req).then((response) => {
                    if (response.ok) {
                        const copy = response.clone();
                        caches.open(SHELL_CACHE).then((cache) => cache.put(req, copy));
                    }
                    return response;
                });
            })
        );
        return;
    }

    // Network-first with shell cache fallback for /reader/* pages
    if (url.pathname.startsWith('/reader/')) {
        event.respondWith(
            fetch(req)
                .then((response) => {
                    if (response.ok) {
                        const copy = response.clone();
                        caches.open(SHELL_CACHE).then((cache) => cache.put(req, copy));
                    }
                    return response;
                })
                .catch(() => caches.match(req))
        );
    }
});
