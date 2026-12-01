/*
 * Minimal service worker — installability + simple offline fallback.
 *
 * Only /offline.html is cached for navigation fallback when the network is
 * unavailable. No dashboard, API, asset, or workstation data is cached.
 */
const OFFLINE_CACHE = 'olh-offline-v1';
const OFFLINE_URL = '/offline.html';

self.addEventListener('install', function (event) {
    event.waitUntil(
        caches.open(OFFLINE_CACHE).then(function (cache) {
            return cache.add(new Request(OFFLINE_URL, { cache: 'reload' }));
        }).then(function () {
            return self.skipWaiting();
        })
    );
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys().then(function (keys) {
            return Promise.all(keys.map(function (key) {
                if (key !== OFFLINE_CACHE) {
                    return caches.delete(key);
                }
            }));
        }).then(function () {
            return self.clients.claim();
        })
    );
});

self.addEventListener('fetch', function (event) {
    var request = event.request;

    if (request.method !== 'GET') {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(function () {
                return caches.match(OFFLINE_URL).then(function (cached) {
                    return cached || Response.error();
                });
            })
        );
        return;
    }

    event.respondWith(
        fetch(request).catch(function () {
            return Response.error();
        })
    );
});
