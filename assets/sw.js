/* SONIC PWA service worker v3 (B9) — scope root OPAC via sw.php.
 *  Navigasi network-first + fallback offline; aset statis stale-while-revalidate;
 *  precache per-file (tahan mode modular). Tidak menyentuh /admin/, /api/, sonic_ajax. */
var VERSION = 'sonic-pwa-v4';
var ROOT = self.location.pathname.replace(/(?:assets\/sw\.js|sw\.php)$/, '');
var ASSETS = ROOT + 'assets/';
var OFFLINE = ASSETS + 'offline.html';
var PRECACHE = [ASSETS + 'css/sonic.bundle.css', ASSETS + 'js/sonic.bundle.js', ASSETS + 'images/logo-big.png', OFFLINE];
var MAX_ENTRIES = 80;
self.addEventListener('install', function (e) {
  e.waitUntil(caches.open(VERSION).then(function (c) {
    return Promise.all(PRECACHE.map(function (u) { return c.add(new Request(u, { cache: 'reload' })).catch(function () {}); }));
  }).then(function () { return self.skipWaiting(); }));
});
self.addEventListener('activate', function (e) {
  e.waitUntil(caches.keys().then(function (keys) {
    return Promise.all(keys.filter(function (k) { return k !== VERSION && k !== 'sonic-pocket-v1'; }).map(function (k) { return caches.delete(k); }));
  }).then(function () { return self.clients.claim(); }));
});
function trim(cache) {
  cache.keys().then(function (keys) {
    if (keys.length <= MAX_ENTRIES) return;
    keys.slice(0, keys.length - MAX_ENTRIES).forEach(function (k) { cache.delete(k); });
  });
}
self.addEventListener('fetch', function (e) {
  var req = e.request;
  if (req.method !== 'GET') return;
  var url = new URL(req.url);
  if (url.origin !== location.origin) return;
  var path = url.pathname;
  if (/\/admin\//.test(path) || /\/api\//.test(path) || url.search.indexOf('sonic_ajax') !== -1) return;
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(function () {
      return caches.match(req).then(function (hit) {
        if (hit) return hit;
        return caches.open('sonic-pocket-v1').then(function (c) { return c.match(req); })
          .then(function (p) { return p || caches.match(OFFLINE); });
      });
    }));
    return;
  }
  if (/\.(css|js|png|jpg|jpeg|webp|svg|woff2?|ttf|ico)(\?|$)/i.test(path)) {
    e.respondWith(caches.open(VERSION).then(function (cache) {
      return cache.match(req).then(function (hit) {
        var net = fetch(req).then(function (res) {
          if (res && res.ok) { cache.put(req, res.clone()); trim(cache); }
          return res;
        }).catch(function () { return hit; });
        return hit || net;
      });
    }));
  }
});