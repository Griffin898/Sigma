/* KnowledgeFeed Service Worker */
const CACHE = 'kf-v1';
const STATIC = [
    './',
    './style.css',
    './script.js',
    './manifest.json',
];

self.addEventListener('install', e => {
    e.waitUntil(caches.open(CACHE).then(c => c.addAll(STATIC)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', e => {
    e.waitUntil(
        caches.keys().then(keys =>
            Promise.all(keys.filter(k => k !== CACHE).map(k => caches.delete(k)))
        ).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', e => {
    const url = new URL(e.request.url);

    // Network-first for API requests
    if (url.pathname.includes('api.php') || url.pathname.includes('auth.php')) {
        e.respondWith(
            fetch(e.request).catch(() => new Response(JSON.stringify({ error: 'Brak połączenia' }), {
                headers: { 'Content-Type': 'application/json' }
            }))
        );
        return;
    }

    // Cache-first for static assets
    e.respondWith(
        caches.match(e.request).then(cached => {
            if (cached) return cached;
            return fetch(e.request).then(res => {
                if (res.ok) {
                    const clone = res.clone();
                    caches.open(CACHE).then(c => c.put(e.request, clone));
                }
                return res;
            }).catch(() => caches.match('./'));
        })
    );
});
