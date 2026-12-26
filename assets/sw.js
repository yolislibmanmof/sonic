/* SONIC PWA service worker (BATCH 10) — scope: assets/ (tidak menyentuh core). */
var VERSION = 'sonic-pwa-v1';
var PRECACHE = ['./css/sonic.bundle.css', './js/sonic.bundle.js', './images/logo-big.png', './offline.html'];
self.addEventListener('install', function (e) {
    e.waitUntil(caches.open(VERSION).then(function (c) { return c.addAll(PRECACHE).catch(function () {}); })
        .then(function () { return self.skipWaiting(); }));
});
self.addEventListener('activate', function (e) {
    e.waitUntil(caches.keys().then(function (keys) {
        return Promise.all(keys.filter(function (k) { return k !== VERSION; }).map(function (k) { return caches.delete(k); }));
    }).then(function () { return self.clients.claim(); }));
});
self.addEventListener('fetch', function (e) {
    var req = e.request;
    if (req.method !== 'GET') return;
    var url = new URL(req.url);
    if (url.origin !== location.origin) return;
    if (/\.(css|js|png|jpg|jpeg|webp|svg|woff2?|ttf|ico)(\?|$)/i.test(url.pathname)) {
        e.respondWith(caches.match(req).then(function (hit) {
            if (hit) return hit;
            return fetch(req).then(function (res) {
                if (res && res.ok) { var copy = res.clone(); caches.open(VERSION).then(function (c) { c.put(req, copy); }); }
                return res;
            }).catch(function () { return caches.match('./offline.html'); });
        }));
        return;
    }
    if (req.mode === 'navigate') {
        e.respondWith(fetch(req).catch(function () { return caches.match('./offline.html'); }));
    }
});