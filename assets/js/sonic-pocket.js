/**
 * SONIC SAKU — BATCH 15 (Pocket Offline, additif).
 * Simpan halaman detail + sampul ke Cache API ('sonic-pocket-v1') agar bisa dibuka
 * saat luring (SW v4 menyajikannya). Rail beranda dari localStorage sonicPocket.v1.
 * Bukan duplikat: PWA lama = kulit aplikasi; viewed-rail = riwayat; Saku = koleksi luring pilihan.
 */
(function () {
    'use strict';
    if (window.__sonicPocket) return; window.__sonicPocket = true;
    var CFG = window.SONIC_CFG || {}, P = CFG.pocket || {};
    if (P.on === false) return;
    var MAX = Math.max(4, Math.min(60, parseInt(P.max, 10) || 24));
    var CACHE = 'sonic-pocket-v1';
    var KEY = 'sonicPocket.v1';
    var IS_ID = /^id/i.test(String(CFG.lang || document.documentElement.lang || 'id'));
    var HAS_CACHE = 'caches' in window;
    var L = IS_ID ? {
        save: 'Simpan Luring', saved: 'Tersimpan Luring', saving: 'Menyimpan…',
        removed: 'Dihapus dari Saku', added: 'Masuk Saku — bisa dibuka saat luring',
        fail: 'Gagal menyimpan (penyimpanan penuh?)', nocache: 'Browser ini tidak mendukung cache luring',
        title: 'Saku Luring', sub: 'Koleksi pilihan yang tersimpan di perangkat ini — terbuka tanpa internet',
        clear: 'Kosongkan Saku', open: 'Buka', remove: 'Hapus', empty: 'Saku masih kosong.',
        cmd: 'Saku Luring', cmdClear: 'Kosongkan Saku Luring', off: 'LURING'
    } : {
        save: 'Save Offline', saved: 'Saved Offline', saving: 'Saving…',
        removed: 'Removed from Pocket', added: 'Added to Pocket — available offline',
        fail: 'Save failed (storage full?)', nocache: 'This browser lacks offline cache support',
        title: 'Offline Pocket', sub: 'Picked titles stored on this device — open without internet',
        clear: 'Empty Pocket', open: 'Open', remove: 'Remove', empty: 'Pocket is empty.',
        cmd: 'Offline Pocket', cmdClear: 'Empty Offline Pocket', off: 'OFFLINE'
    };
    function $(s, c) { return (c || document).querySelector(s); }
    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
    function toast(m, t) { if (window.toastr) toastr[t || 'success'](m); }
    function load() { try { var v = JSON.parse(localStorage.getItem(KEY) || 'null'); return (v && Array.isArray(v.items)) ? v.items : []; } catch (e) { return []; } }
    function store(items) { try { localStorage.setItem(KEY, JSON.stringify({ v: 1, items: items })); } catch (e) {} }
    function isDetail() { var q = new URLSearchParams(location.search); return q.get('p') === 'show_detail' && !!q.get('id'); }
    function isHome() { var q = new URLSearchParams(location.search); return !q.get('p') && !q.get('search') && !q.has('stats'); }
    function meta() {
        var el = $('#sonicCiteData'); if (!el) return null;
        try {
            var d = JSON.parse(el.textContent || '{}');
            var img = $('#sonicBook3D img') || $('img[src*="createthumb"]') || $('img[src*="thumb.php"]');
            return {
                id: parseInt(d.id, 10) || 0,
                title: String(d.title || document.title || ''),
                author: Array.isArray(d.authors) ? d.authors.join(', ') : '',
                year: String(d.year || ''),
                cover: img ? img.currentSrc || img.src : '',
                url: location.href.split('#')[0]
            };
        } catch (e) { return null; }
    }
    function has(id) { return load().some(function (x) { return x.id === id; }); }

    function putToCache(m) {
        if (!HAS_CACHE) return Promise.reject(new Error('nocache'));
        return caches.open(CACHE).then(function (c) {
            return fetch(m.url, { credentials: 'same-origin' }).then(function (res) {
                if (!res || !res.ok) throw new Error('fetch');
                return c.put(m.url, res.clone());
            }).then(function () {
                if (!m.cover || m.cover.indexOf(location.origin) !== 0) return;
                return fetch(m.cover).then(function (r) { if (r && r.ok) return c.put(m.cover, r.clone()); }).catch(function () {});
            });
        });
    }
    function dropFromCache(m) {
        if (!HAS_CACHE) return Promise.resolve();
        return caches.open(CACHE).then(function (c) {
            return c.delete(m.url).then(function () { if (m.cover) return c.delete(m.cover); });
        }).catch(function () {});
    }
    function trim(items) {
        while (items.length > MAX) {
            var old = items.shift();
            dropFromCache(old);
        }
        return items;
    }

    /* ---- Tombol di halaman detail (disisipkan рядом tombol QR yang sudah ada) ---- */
    function detailButton() {
        if (!isDetail()) return;
        var m = meta(); if (!m || !m.id) return;
        var anchor = $('#sonicQrBtn');
        var host = anchor && anchor.parentNode;
        var btn = document.createElement('button');
        btn.type = 'button'; btn.className = 'spk-btn'; btn.id = 'sonicPocketBtn';
        btn.setAttribute('aria-pressed', has(m.id) ? 'true' : 'false');
        function paint(state) {
            var on = state === 'saved';
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');
            btn.disabled = state === 'saving';
            btn.innerHTML = state === 'saving'
                ? '<i class="fas fa-circle-notch fa-spin" aria-hidden="true"></i> ' + L.saving
                : (on ? '<i class="fas fa-check" aria-hidden="true"></i> ' + L.saved
                      : '<i class="fas fa-cloud-download-alt" aria-hidden="true"></i> ' + L.save);
        }
        paint(has(m.id) ? 'saved' : 'idle');
        btn.addEventListener('click', function () {
            var items = load();
            if (has(m.id)) {
                store(items.filter(function (x) { return x.id !== m.id; }));
                dropFromCache(m);
                paint('idle'); toast(L.removed, 'info'); renderRail();
                return;
            }
            if (!HAS_CACHE) { toast(L.nocache, 'warning'); return; }
            paint('saving');
            putToCache(m).then(function () {
                var it = load();
                it.push({ id: m.id, title: m.title, author: m.author, year: m.year, cover: m.cover, url: m.url, ts: Date.now() });
                store(trim(it));
                paint('saved'); toast(L.added); renderRail();
            }).catch(function () {
                paint('idle'); toast(L.fail, 'error');
            });
        });
        if (host) host.insertBefore(btn, anchor.nextSibling);
        else {
            var bar = document.createElement('div'); bar.className = 'spk-bar';
            bar.appendChild(btn);
            var main = $('#sonicMain') || document.body;
            main.insertBefore(bar, main.firstChild);
        }
    }

    /* ---- Rail beranda (pola viewed-rail, data berbeda: pilihan luring) ---- */
    function renderRail() {
        if (!isHome()) return;
        var home = $('#slims-home'); if (!home) return;
        var items = load();
        var sec = $('#sonicPocketSection');
        if (!items.length) { if (sec) sec.parentNode.removeChild(sec); return; }
        if (!sec) {
            sec = document.createElement('section');
            sec.className = 'sonic-section'; sec.id = 'sonicPocketSection';
            var viewed = $('#sonicViewedSection');
            if (viewed && viewed.parentNode === home) home.insertBefore(sec, viewed);
            else home.appendChild(sec);
        }
        var cards = items.slice().reverse().map(function (x) {
            return '<div class="sonic-book spk-card">' +
                '<button type="button" class="spk-remove" data-spk="' + x.id + '" title="' + esc(L.remove) + '" aria-label="' + esc(L.remove) + '"><i class="fas fa-times" aria-hidden="true"></i></button>' +
                '<span class="spk-off"><i class="fas fa-wifi" aria-hidden="true"></i> ' + L.off + '</span>' +
                '<a href="' + esc(x.url) + '" style="display:block;text-decoration:none;color:inherit">' +
                '<div class="sonic-book-cover"><img loading="lazy" src="' + esc(x.cover || 'images/default/image.png') + '" alt="' + esc(x.title) + '" onerror="this.src=\'images/default/image.png\'"></div>' +
                '<h4 class="sonic-book-title">' + esc(x.title) + '</h4>' +
                '<p class="sonic-book-author"><i class="fas fa-cloud-download-alt" aria-hidden="true"></i> ' + esc(x.author || x.year || L.open) + '</p>' +
                '</a></div>';
        }).join('');
        sec.innerHTML =
            '<div class="spk-head"><h3 class="sonic-section-title"><i class="fas fa-cloud-download-alt" style="color:var(--sonic-neon);margin-right:.5rem" aria-hidden="true"></i>' + esc(L.title) + '</h3>' +
            '<span class="spk-count">' + items.length + '/' + MAX + '</span></div>' +
            '<p class="sonic-section-sub">' + esc(L.sub) +
            ' <button type="button" class="sonic-mini-btn" id="sonicPocketClear" style="margin-left:.6rem"><i class="fas fa-trash-alt" aria-hidden="true"></i> ' + esc(L.clear) + '</button></p>' +
            '<div class="sonic-biblio-grid">' + cards + '</div>';
        $('#sonicPocketClear').addEventListener('click', function () {
            load().forEach(dropFromCache);
            store([]); renderRail(); toast(L.removed, 'info');
        });
        Array.prototype.forEach.call(sec.querySelectorAll('.spk-remove'), function (b) {
            b.addEventListener('click', function (e) {
                e.preventDefault();
                var id = parseInt(b.getAttribute('data-spk'), 10);
                var it = load(), gone = it.filter(function (x) { return x.id === id; })[0];
                store(it.filter(function (x) { return x.id !== id; }));
                if (gone) dropFromCache(gone);
                renderRail(); toast(L.removed, 'info');
            });
        });
    }

    /* ---- Status daring/luring → chip LURING di rail ---- */
    function net() {
        document.documentElement.classList.toggle('spk-offline', !navigator.onLine);
    }
    window.addEventListener('online', net); window.addEventListener('offline', net); net();

    /* ---- Perintah palette (hook Batch 14) ---- */
    window.SONIC_CMD_EXT = window.SONIC_CMD_EXT || [];
    window.SONIC_CMD_EXT.push({
        kind: 'cmd', icon: 'fa-cloud-download-alt',
        label: L.cmd + ' (' + load().length + ')',
        run: function () {
            if (isHome()) { renderRail(); var t = $('#sonicPocketSection'); if (t) t.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
            else location.href = 'index.php#sonicPocketSection';
        }
    });
    window.SONIC_CMD_EXT.push({ kind: 'cmd', icon: 'fa-trash-alt', label: L.cmdClear, run: function () { load().forEach(dropFromCache); store([]); renderRail(); toast(L.removed, 'info'); } });

    window.SONIC_POCKET = { list: load, count: function () { return load().length; } };
    function init() { detailButton(); renderRail(); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
    if (window.SONIC_DEBUG) console.log('%c⌘ SONIC Pocket: ACTIVE', 'color:#2c83a0;font-weight:700;');
})();