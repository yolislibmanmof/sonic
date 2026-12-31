/**
 * SONIC GUIDE — BATCH 14 (additif, tanpa dependensi baru)
 * Tur panduan interaktif: spotlight fitur inti SONIC untuk pengunjung baru.
 * Kontrak: window.SONIC_CFG.guide {on,auto}; localStorage sonicGuide.v1;
 * perintah palette via window.SONIC_CMD_EXT; API window.SONIC_GUIDE.start()/reset().
 * Hormati prefers-reduced-motion; Esc tutup; panah kiri/kanan navigasi.
 */
(function () {
    'use strict';
    if (window.__sonicGuide) return; window.__sonicGuide = true;
    var CFG = window.SONIC_CFG || {}, G = CFG.guide || {};
    if (G.on === false) return;
    var IS_ID = /^id/i.test(String(CFG.lang || document.documentElement.lang || 'id'));
    var KEY = 'sonicGuide.v1';
    var REDUCE = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    function $(s, c) { return (c || document).querySelector(s); }
    function lsGet() { try { return JSON.parse(localStorage.getItem(KEY) || 'null'); } catch (e) { return null; } }
    function lsSet(v) { try { localStorage.setItem(KEY, JSON.stringify(v)); } catch (e) {} }
    function toast(m) { if (window.toastr) toastr.success(m); }

    var L = IS_ID ? {
        skip: 'Lewati', next: 'Lanjut', prev: 'Kembali', done: 'Selesai',
        step: 'Langkah', of: 'dari', fin: 'Tur selesai — selamat menjelajah! ⚡',
        title: 'Tur Panduan SONIC'
    } : {
        skip: 'Skip', next: 'Next', prev: 'Back', done: 'Finish',
        step: 'Step', of: 'of', fin: 'Tour complete — happy exploring! ⚡',
        title: 'SONIC Feature Tour'
    };

    /* Langkah: hanya yang elemennya ADA & terlihat yang dipakai (aman di semua halaman). */
    var STEPS = [
        { sel: '#sonicSearchForm', icon: 'fa-bolt',
          t: IS_ID ? 'Pencarian Kilat' : 'Lightning Search',
          d: IS_ID ? 'Ketik judul, pengarang, atau subjek — saran instan dengan sampul muncul saat Anda mengetik. Tekan Enter untuk hasil penuh.'
                 : 'Type a title, author, or subject — instant suggestions with covers appear as you type. Press Enter for full results.' },
        { sel: '#sonicVoiceBtn', icon: 'fa-microphone',
          t: IS_ID ? 'Pencarian Suara' : 'Voice Search',
          d: IS_ID ? 'Klik mikrofon dan ucapkan kata kunci. Butuh HTTPS/localhost dan izin mikrofon.'
                 : 'Click the microphone and speak your keywords. Requires HTTPS/localhost and microphone permission.' },
        { sel: '#sonicNavbar', icon: 'fa-keyboard',
          t: 'Command Palette (Ctrl+K)',
          d: IS_ID ? 'Tekan Ctrl+K (Cmd+K di Mac) dari mana saja: cari koleksi + perintah cepat (tema, statistik, jam layanan, tur ini).'
                 : 'Press Ctrl+K (Cmd+K on Mac) anywhere: search the catalog + quick commands (theme, stats, service hours, this tour).' },
        { sel: '#sonicThemeBtn', icon: 'fa-adjust',
          t: IS_ID ? 'Tema & Ukuran Font' : 'Theme & Font Size',
          d: IS_ID ? 'Ganti mode auto/gelap/terang dan atur ukuran huruf A− / A / A+ agar nyaman dibaca. Pilihan tersimpan di perangkat ini.'
                 : 'Switch auto/dark/light mode and adjust font size A− / A / A+ for comfortable reading. Preferences are saved on this device.' },
        { sel: '#sonicDewey', icon: 'fa-sitemap',
          t: 'Dewey Explorer',
          d: IS_ID ? 'Jelajahi 10 kelas ilmu Dewey dengan jumlah koleksi nyata per kelas — cara cepat menemukan ranah yang Anda minati.'
                 : 'Browse the 10 Dewey knowledge classes with real collection counts — a fast way to find your field of interest.' },
        { sel: '#sonicHours', icon: 'fa-clock',
          t: IS_ID ? 'Jam Layanan Live' : 'Live Service Hours',
          d: IS_ID ? 'Status BUKA/TUTUP perpustakaan real-time, hitung mundur jam tutup, jadwal seminggu, dan tanggal libur.'
                 : 'Real-time OPEN/CLOSED status, closing countdown, weekly schedule, and holidays.' },
        { sel: '#sonicSchelfDock', icon: 'fa-bookmark',
          t: IS_ID ? 'Rak Saya (Scholar)' : 'My Shelf (Scholar)',
          d: IS_ID ? 'Simpan buku ke rak pribadi tanpa login, tulis catatan, bandingkan hingga 3 buku, lalu ekspor daftar pustaka RIS/BibTeX/CSV.'
                 : 'Save books to a personal shelf without login, add notes, compare up to 3 books, then export RIS/BibTeX/CSV references.' },
        { sel: '#sonicAskFab', icon: 'fa-headset',
          t: IS_ID ? 'Tanya Pustakawan' : 'Ask a Librarian',
          d: IS_ID ? 'Butuh bantuan referensi? Klik tombol ini untuk menghubungi pustakawan via WhatsApp atau email.'
                 : 'Need reference help? Click this button to reach a librarian via WhatsApp or email.' }
    ];

    var ring = null, card = null, steps = [], idx = 0, active = false, lastFocus = null, trackTimer = null;

    function visible(el) {
        if (!el) return false;
        var r = el.getBoundingClientRect();
        if (r.width < 4 || r.height < 4) return false;
        var st = getComputedStyle(el);
        return st.visibility !== 'hidden' && st.display !== 'none';
    }
    function collect() {
        var out = [];
        for (var i = 0; i < STEPS.length; i++) {
            var el = $(STEPS[i].sel);
            if (visible(el)) out.push({ el: el, def: STEPS[i] });
        }
        return out;
    }
    function build() {
        ring = document.createElement('div');
        ring.className = 'sonic-guide-ring';
        ring.setAttribute('aria-hidden', 'true');
        card = document.createElement('div');
        card.className = 'sonic-guide-card';
        card.setAttribute('role', 'dialog');
        card.setAttribute('aria-modal', 'true');
        card.setAttribute('aria-label', L.title);
        card.tabIndex = -1;
        document.body.appendChild(ring);
        document.body.appendChild(card);
        card.addEventListener('click', function (e) {
            var b = e.target.closest ? e.target.closest('[data-sg]') : null;
            if (!b) return;
            var a = b.getAttribute('data-sg');
            if (a === 'next') next(); else if (a === 'prev') prev(); else if (a === 'skip') finish(false);
        });
        document.addEventListener('keydown', onKey, true);
        window.addEventListener('resize', place);
        window.addEventListener('scroll', place, true);
        trackTimer = setInterval(function () { if (active && !document.hidden) place(); }, 600);
    }
    function onKey(e) {
        if (!active) return;
        if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); finish(false); }
        else if (e.key === 'ArrowRight' || e.key === 'Enter') { e.preventDefault(); e.stopPropagation(); next(); }
        else if (e.key === 'ArrowLeft') { e.preventDefault(); e.stopPropagation(); prev(); }
        else if (e.key === 'Tab') { e.preventDefault(); card.focus(); }
    }
    function place() {
        if (!active || !steps[idx]) return;
        var el = steps[idx].el, r = el.getBoundingClientRect(), pad = 8;
        ring.style.top = (r.top - pad) + 'px';
        ring.style.left = (r.left - pad) + 'px';
        ring.style.width = (r.width + pad * 2) + 'px';
        ring.style.height = (r.height + pad * 2) + 'px';
        var cw = Math.min(340, window.innerWidth - 24), ch = card.offsetHeight || 190;
        var top = r.bottom + 14, left = Math.min(Math.max(12, r.left), window.innerWidth - cw - 12);
        if (window.innerWidth < 640) {
            card.style.left = '12px'; card.style.right = '12px'; card.style.width = 'auto';
            card.style.top = 'auto'; card.style.bottom = '12px';
        } else {
            if (top + ch > window.innerHeight - 12) top = Math.max(12, r.top - ch - 14);
            card.style.left = left + 'px'; card.style.right = 'auto'; card.style.width = cw + 'px';
            card.style.top = top + 'px'; card.style.bottom = 'auto';
        }
    }
    function render() {
        var s = steps[idx], last = idx === steps.length - 1;
        var dots = '';
        for (var i = 0; i < steps.length; i++) dots += '<span class="sg-dot' + (i === idx ? ' on' : '') + '"></span>';
        card.innerHTML =
            '<div class="sg-head"><span class="sg-term"><i></i><i></i><i></i></span><span class="sg-title"><i class="fas ' + s.def.icon + '" aria-hidden="true"></i> ' + esc(s.def.t) + '</span><span class="sg-step">' + L.step + ' ' + (idx + 1) + '/' + steps.length + '</span></div>' +
            '<div class="sg-body">' + esc(s.def.d) + '</div>' +
            '<div class="sg-foot"><span class="sg-dots" aria-hidden="true">' + dots + '</span>' +
            '<button type="button" class="sg-skip" data-sg="skip">' + L.skip + '</button>' +
            (idx > 0 ? '<button type="button" class="sg-btn ghost" data-sg="prev"><i class="fas fa-chevron-left"></i> ' + L.prev + '</button>' : '') +
            '<button type="button" class="sg-btn" data-sg="next">' + (last ? L.done + ' <i class="fas fa-check"></i>' : L.next + ' <i class="fas fa-chevron-right"></i>') + '</button></div>';
        var el = s.el;
        try { el.scrollIntoView({ behavior: REDUCE ? 'auto' : 'smooth', block: 'center', inline: 'nearest' }); } catch (e) { el.scrollIntoView(); }
        setTimeout(place, REDUCE ? 30 : 320);
        place();
        card.focus();
    }
    function next() { if (idx < steps.length - 1) { idx++; render(); } else finish(true); }
    function prev() { if (idx > 0) { idx--; render(); } }
    function finish(completed) {
        active = false;
        lsSet({ done: 1, ts: Date.now(), v: 1, completed: !!completed });
        document.removeEventListener('keydown', onKey, true);
        window.removeEventListener('resize', place);
        window.removeEventListener('scroll', place, true);
        if (trackTimer) { clearInterval(trackTimer); trackTimer = null; }
        if (ring && ring.parentNode) ring.parentNode.removeChild(ring);
        if (card && card.parentNode) card.parentNode.removeChild(card);
        ring = card = null;
        if (lastFocus && lastFocus.focus) { try { lastFocus.focus(); } catch (e) {} }
        if (completed) toast(L.fin);
    }
    function start() {
        if (active) return;
        steps = collect();
        if (!steps.length) return;
        idx = 0; active = true; lastFocus = document.activeElement;
        build(); render();
    }
    function isHome() {
        var q = new URLSearchParams(location.search);
        return !q.get('p') && !q.get('search') && !q.has('stats');
    }
    function auto() {
        if (G.auto === false || !isHome()) return;
        var st = lsGet();
        if (st && st.done) return;
        var tries = 0;
        var wait = setInterval(function () {
            tries++;
            var boot = document.getElementById('sonicBoot');
            if (boot && tries < 20) return;
            clearInterval(wait);
            if (document.hidden) return;
            setTimeout(function () { if (!active) start(); }, 1200);
        }, 300);
    }
    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
    window.SONIC_CMD_EXT = window.SONIC_CMD_EXT || [];
    window.SONIC_CMD_EXT.push({ kind: 'cmd', icon: 'fa-route', label: IS_ID ? 'Tur Panduan Fitur' : 'Feature Tour', run: start });
    document.addEventListener('sonic:guide:start', start);
    window.SONIC_GUIDE = { start: start, reset: function () { try { localStorage.removeItem(KEY); } catch (e) {} } };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', auto); else auto();
    if (window.SONIC_DEBUG) console.log('%c⌘ SONIC Guide: ACTIVE', 'color:#2c83a0;font-weight:700;');
})();