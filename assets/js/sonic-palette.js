/**
 * SONIC COMMAND PALETTE 2.0 — BATCH 9 (additif, tanpa dependensi)
 * Ctrl/Cmd+K → pencarian LIVE rich (sampul+pengarang+tahun via api/suggest.php)
 * + perintah cepat (beranda, statistik, member, tema, RSS, suara).
 * Upgrade palette lama: node #sonicPalette lama dilepas; perilaku Enter→cari tetap ada di sini.
 */
(function () {
    'use strict';
    var CFG = window.SONIC_CFG || {};
    var IS_ID = /^id/i.test(String(CFG.lang || document.documentElement.lang || 'en'));
    function base() {
        if (CFG.base) return CFG.base;
        var l = document.querySelector('link[href*="sonic-base.css"]');
        return l ? l.href.replace(/assets\/css\/sonic-base\.css.*$/, '') : 'template/sonic/';
    }
    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
    function mark(label, q) {
        var i = label.toLowerCase().indexOf(q.toLowerCase());
        if (i < 0 || !q) return esc(label);
        return esc(label.slice(0, i)) + '<mark>' + esc(label.slice(i, i + q.length)) + '</mark>' + esc(label.slice(i + q.length));
    }
    var L = IS_ID
        ? { ph: 'Ketik judul / pengarang / subjek…', all: 'Lihat semua hasil untuk', cmd: 'Perintah Cepat', hint: '↑↓ pilih · Enter buka · Esc tutup', none: 'Tidak ada saran — Enter untuk mencari penuh', home: 'Beranda', stats: 'Statistik Perpustakaan', member: 'Area Anggota', news: 'Berita', help: 'Bantuan', theme: 'Ganti Tema (auto/gelap/terang)', rss: 'RSS Koleksi Baru', voice: 'Pencarian Suara', title: 'Judul', author: 'Pengarang', subject: 'Subjek' }
        : { ph: 'Type a title / author / subject…', all: 'See all results for', cmd: 'Quick Commands', hint: '↑↓ select · Enter open · Esc close', none: 'No suggestions — press Enter to search', home: 'Home', stats: 'Library Statistics', member: 'Member Area', news: 'News', help: 'Help', theme: 'Cycle Theme (auto/dark/light)', rss: 'New Collections RSS', voice: 'Voice Search', title: 'Title', author: 'Author', subject: 'Subject' };

    var pal, input, list, items = [], sel = 0, ctrl = null, timer = null, built = false;

    function commands() {
        var c = [
            { kind: 'cmd', icon: 'fa-home', label: L.home, run: function () { location.href = 'index.php'; } },
            { kind: 'cmd', icon: 'fa-user-astronaut', label: L.member, run: function () { location.href = 'index.php?p=member'; } },
            { kind: 'cmd', icon: 'fa-newspaper', label: L.news, run: function () { location.href = 'index.php?p=news'; } },
            { kind: 'cmd', icon: 'fa-question-circle', label: L.help, run: function () { location.href = 'index.php?p=help'; } },
            { kind: 'cmd', icon: 'fa-adjust', label: L.theme, run: function () { var b = document.getElementById('sonicThemeBtn'); if (b) b.click(); } },
            { kind: 'cmd', icon: 'fa-rss', label: L.rss, run: function () { window.open(base() + 'api/feed.php', '_blank', 'noopener'); } },
            { kind: 'cmd', icon: 'fa-microphone', label: L.voice, run: function () { var i = document.getElementById('sonic-keywords'), v = document.getElementById('sonicVoiceBtn'); if (i) { i.scrollIntoView({ behavior: 'smooth', block: 'center' }); i.focus(); } if (v && !v.hidden) v.click(); } }
        ];
        if (!(CFG.platform && CFG.platform.stats === false)) c.splice(1, 0, { kind: 'cmd', icon: 'fa-chart-line', label: L.stats, run: function () { location.href = 'index.php?stats=1'; } });
        return c.concat(Array.isArray(window.SONIC_CMD_EXT) ? window.SONIC_CMD_EXT : []);
    }

    function build() {
        if (built) return; built = true;
        var old = document.getElementById('sonicPalette');
        if (old && old.parentNode) old.parentNode.removeChild(old); // lepas palette lama (handler lamanya jadi no-op)
        pal = document.createElement('div');
        pal.className = 'sonic-palette sonic-pal2'; pal.id = 'sonicPalette2';
        pal.innerHTML = '<div class="sonic-pal2-box" role="dialog" aria-modal="true" aria-label="Command Palette">' +
            '<div class="sonic-pal2-head"><i class="fas fa-bolt"></i><input type="text" id="sonicPal2Input" autocomplete="off" spellcheck="false" placeholder="' + esc(L.ph) + '" role="combobox" aria-expanded="false" aria-controls="sonicPal2List"><kbd>ESC</kbd></div>' +
            '<div class="sonic-pal2-list" id="sonicPal2List" role="listbox"></div>' +
            '<div class="sonic-pal2-foot"><span><i class="fas fa-bolt"></i> SONIC</span><span>' + esc(L.hint) + '</span></div></div>';
        document.body.appendChild(pal);
        input = pal.querySelector('#sonicPal2Input'); list = pal.querySelector('#sonicPal2List');
        pal.addEventListener('click', function (e) { if (e.target === pal) close(); });
        input.addEventListener('input', function () {
            clearTimeout(timer);
            var q = input.value.trim();
            if (q.length < 2) { items = commands(); sel = 0; render(''); return; }
            timer = setTimeout(function () { fetchSuggest(q); }, 200);
        });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault(); if (!items.length) return;
                sel = e.key === 'ArrowDown' ? (sel + 1) % items.length : (sel - 1 + items.length) % items.length;
                render(input.value.trim());
                var s = list.querySelector('.sel'); if (s) s.scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (items.length) activate(items[sel]);
                else if (input.value.trim()) location.href = 'index.php?keywords=' + encodeURIComponent(input.value.trim()) + '&search=search';
            } else if (e.key === 'Escape') { close(); }
        });
    }

    function fetchSuggest(q) {
        if (ctrl) ctrl.abort();
        ctrl = new AbortController();
        fetch(base() + 'api/suggest.php?q=' + encodeURIComponent(q), { signal: ctrl.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (input.value.trim() !== q) return;
                items = (Array.isArray(data) ? data : []).map(function (it) {
                    return { kind: it.t, id: it.id, v: it.v, cover: it.cover, author: it.author, year: it.year };
                });
                items.push({ kind: 'all', q: q });
                sel = 0; render(q);
            })
            .catch(function () {});
    }

    function render(q) {
        list.innerHTML = '';
        if (!items.length) { list.innerHTML = '<div class="sonic-pal2-empty">' + esc(L.none) + '</div>'; return; }
        var lastKind = '';
        items.forEach(function (it, i) {
            if (it.kind === 'cmd' && lastKind !== 'cmd') {
                var sep = document.createElement('div'); sep.className = 'sonic-pal2-sep'; sep.textContent = L.cmd; list.appendChild(sep);
            }
            lastKind = it.kind;
            var el = document.createElement('div');
            el.className = 'sonic-pal2-item' + (i === sel ? ' sel' : '');
            el.setAttribute('role', 'option'); el.setAttribute('aria-selected', i === sel ? 'true' : 'false');
            var html = '';
            if (it.kind === 'cmd') html = '<span class="ic"><i class="fas ' + it.icon + '"></i></span><span class="tx"><b>' + esc(it.label) + '</b></span><span class="tp">cmd</span>';
            else if (it.kind === 'all') html = '<span class="ic"><i class="fas fa-bolt"></i></span><span class="tx"><b>' + esc(L.all) + ' &ldquo;' + esc(it.q) + '&rdquo;</b></span>';
            else if (it.kind === 'title' && it.id) {
                var meta = [it.author || '', it.year || ''].filter(Boolean).join(' · ');
                html = (it.cover ? '<img src="' + esc(it.cover) + '" alt="" loading="lazy" onerror="this.style.visibility=\'hidden\'">' : '<span class="ic"><i class="fas fa-book"></i></span>') +
                    '<span class="tx"><b>' + mark(it.v, q) + '</b>' + (meta ? '<small>' + esc(meta) + '</small>' : '') + '</span><span class="tp">' + L.title + '</span>';
            } else {
                var ic = it.kind === 'author' ? 'fa-user-edit' : 'fa-tags';
                html = '<span class="ic"><i class="fas ' + ic + '"></i></span><span class="tx"><b>' + mark(it.v, q) + '</b></span><span class="tp">' + (L[it.kind] || '') + '</span>';
            }
            el.innerHTML = html;
            el.addEventListener('mousedown', function (e) { e.preventDefault(); activate(it); });
            el.addEventListener('mousemove', function () { if (sel !== i) { sel = i; render(q); } });
            list.appendChild(el);
        });
        input.setAttribute('aria-expanded', 'true');
    }

    function activate(it) {
        close();
        if (it.kind === 'cmd') { it.run(); return; }
        if (it.kind === 'all') { location.href = 'index.php?keywords=' + encodeURIComponent(it.q) + '&search=search'; return; }
        if (it.kind === 'title' && it.id) { location.href = 'index.php?p=show_detail&id=' + encodeURIComponent(it.id); return; }
        var key = it.kind === 'author' ? 'author' : (it.kind === 'subject' ? 'subject' : 'keywords');
        location.href = 'index.php?' + key + '=' + encodeURIComponent(it.v) + '&search=search';
    }

    function open() {
        build();
        var old = document.getElementById('sonicPalette'); if (old && old.parentNode) old.parentNode.removeChild(old);
        pal.classList.add('active');
        input.value = ''; items = commands(); sel = 0; render('');
        setTimeout(function () { input.focus(); }, 30);
    }
    function close() { if (pal) pal.classList.remove('active'); if (ctrl) { try { ctrl.abort(); } catch (e) {} } }

    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && String(e.key).toLowerCase() === 'k') { e.preventDefault(); (pal && pal.classList.contains('active')) ? close() : open(); }
    });
    if (window.SONIC_DEBUG) console.log('%c⌘ SONIC Command Palette 2.0: ACTIVE', 'color:#2c83a0;font-weight:700;');
})();