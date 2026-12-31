/**
 * SONIC LUXE — BATCH 15 (additif, tanpa dependensi baru).
 * Kontrak: window.SONIC_CFG.luxe {on,motion}. Menambah kelas html.sl-on/.sl-motion/.sl-js.
 * Tidak menduplikasi: boot, partikel, walker, progress, totop, tema, font, counter — semua tetap mesin lama.
 */
(function () {
    'use strict';
    if (window.__sonicLuxe) return; window.__sonicLuxe = true;
    var CFG = window.SONIC_CFG || {}, X = CFG.luxe || {};
    if (X.on === false) return;
    var d = document.documentElement;
    var REDUCE = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    var FINE = window.matchMedia && matchMedia('(pointer: fine)').matches;
    var MOTION = X.motion !== false && !REDUCE;
    d.classList.add('sl-on');
    if (MOTION) d.classList.add('sl-motion');

    function $(s, c) { return (c || document).querySelector(s); }
    function $all(s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); }

    /* 1) Aurora latar — div khusus, z-index -1, tidak menyentuh pseudo body bawaan */
    function aurora() {
        if ($('.sl-aurora')) return;
        var a = document.createElement('div');
        a.className = 'sl-aurora'; a.setAttribute('aria-hidden', 'true');
        a.innerHTML = '<i></i><i></i><i></i>';
        document.body.insertBefore(a, document.body.firstChild);
    }

    /* 2) Sampul: skeleton sampai load + kilau emas sisipan (bukan ::after, anti-tabrakan) */
    function covers() {
        $all('.sonic-book-cover').forEach(function (cov) {
            if (cov.dataset.sl) return; cov.dataset.sl = '1';
            var img = $('img', cov);
            if (img && !img.complete) {
                cov.classList.add('sl-loading');
                var done = function () { cov.classList.remove('sl-loading'); };
                img.addEventListener('load', done, { once: true });
                img.addEventListener('error', done, { once: true });
            }
            if (MOTION && !$('.sl-sheen', cov)) {
                var sh = document.createElement('i');
                sh.className = 'sl-sheen'; sh.setAttribute('aria-hidden', 'true');
                cov.appendChild(sh);
            }
        });
    }

    /* 3) Tilt kartu buku (pointer halus saja; coverflow cf-* tidak tersentuh) */
    function tilt() {
        if (!MOTION || !FINE) return;
        $all('.sonic-book').forEach(function (card) {
            if (card.dataset.slTilt) return; card.dataset.slTilt = '1';
            card.addEventListener('pointermove', function (e) {
                var r = card.getBoundingClientRect();
                var px = (e.clientX - r.left) / r.width - .5;
                var py = (e.clientY - r.top) / r.height - .5;
                card.style.setProperty('--sl-ry', (px * 5).toFixed(2) + 'deg');
                card.style.setProperty('--sl-rx', (-py * 5).toFixed(2) + 'deg');
            });
            card.addEventListener('pointerleave', function () {
                card.style.setProperty('--sl-rx', '0deg');
                card.style.setProperty('--sl-ry', '0deg');
            });
        });
    }

    /* 4) Magnetik + riak pada tombol utama */
    function buttons() {
        var sel = '.sonic-search-btn,.sonic-search-go,.sonic-mini-btn,.sonic-action-btn,.sonic-contact-btn';
        $all(sel).forEach(function (b) {
            if (b.dataset.slBtn) return; b.dataset.slBtn = '1';
            if (MOTION && FINE) {
                b.classList.add('sl-magnet');
                b.addEventListener('pointermove', function (e) {
                    var r = b.getBoundingClientRect();
                    var dx = (e.clientX - r.left - r.width / 2) / r.width;
                    var dy = (e.clientY - r.top - r.height / 2) / r.height;
                    b.style.transform = 'translate(' + (dx * 4).toFixed(1) + 'px,' + (dy * 3).toFixed(1) + 'px)';
                });
                b.addEventListener('pointerleave', function () { b.style.transform = ''; });
            }
            b.addEventListener('click', function (e) {
                if (!MOTION) return;
                var r = b.getBoundingClientRect();
                var s = document.createElement('span');
                s.className = 'sl-ripple';
                var sz = Math.max(r.width, r.height);
                s.style.width = s.style.height = sz + 'px';
                s.style.left = (e.clientX - r.left - sz / 2) + 'px';
                s.style.top = (e.clientY - r.top - sz / 2) + 'px';
                var pos = getComputedStyle(b).position;
                if (pos === 'static') b.style.position = 'relative';
                var ov = b.style.overflow; b.style.overflow = 'hidden';
                b.appendChild(s);
                s.addEventListener('animationend', function () {
                    if (s.parentNode) s.parentNode.removeChild(s);
                    b.style.overflow = ov;
                }, { once: true });
            });
        });
    }

    /* 5) Reveal seksi — hanya yang TANPA animasi bawaan & di bawah lipatan (anti-flash, anti-dobel) */
    function reveal() {
        if (!MOTION || !('IntersectionObserver' in window)) return;
        var targets = $all('.sonic-section, .sonic-hours, #sonicDewey, #sonicInsights, #sonicForYou, #sonicCoverflow, #sonicConstellation, #sonicAgora, #sonicInterop, #sonicExhibit, #sonicResources, #sonicVtour, #sonicReadingYear, #sonicPocketSection').filter(function (el) {
            if (el.dataset.slRev) return false;
            var st = getComputedStyle(el);
            if (st.animationName !== 'none') return false;           /* sudah dianimasikan mesin lain → jangan dobel */
            if (el.getBoundingClientRect().top < window.innerHeight * .92) return false; /* di atas lipatan → tampil langsung */
            el.dataset.slRev = '1';
            return true;
        });
        if (!targets.length) return;
        d.classList.add('sl-js');
        targets.forEach(function (el) { el.classList.add('sl-reveal'); });
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en, i) {
                if (en.isIntersecting) {
                    en.target.style.transitionDelay = Math.min(i * 70, 350) + 'ms';
                    en.target.classList.add('sl-in');
                    io.unobserve(en.target);
                }
            });
        }, { rootMargin: '0px 0px -8% 0px', threshold: .08 });
        targets.forEach(function (el) { io.observe(el); });
        setTimeout(function () { targets.forEach(function (el) { el.classList.add('sl-in'); }); }, 4000); /* jaring pengaman */
    }

    /* 6) Bayang navbar saat menggulung */
    function navShadow() {
        var nav = $('#sonicNavbar'); if (!nav) return;
        var on = false;
        function tick() {
            var s = window.scrollY > 10;
            if (s !== on) { on = s; nav.classList.toggle('sl-scrolled', s); }
        }
        window.addEventListener('scroll', tick, { passive: true }); tick();
    }

    /* 7) Perintah palette (hook Batch 14) */
    window.SONIC_CMD_EXT = window.SONIC_CMD_EXT || [];
    var IS_ID = /^id/i.test(String(CFG.lang || d.lang || 'id'));
    window.SONIC_CMD_EXT.push({
        kind: 'cmd', icon: 'fa-gem',
        label: IS_ID ? 'Mode Mewah: Hidup/Mati' : 'Luxe Mode: Toggle',
        run: function () {
            var off = d.classList.toggle('sl-off');
            d.classList.toggle('sl-on', !off);
            try { localStorage.setItem('sonicLuxeOff', off ? '1' : '0'); } catch (e) {}
            if (window.toastr) toastr.info(off ? (IS_ID ? 'Mode mewah dimatikan' : 'Luxe off') : (IS_ID ? 'Mode mewah aktif' : 'Luxe on'));
        }
    });

    function init() {
        try { if (localStorage.getItem('sonicLuxeOff') === '1') { d.classList.add('sl-off'); d.classList.remove('sl-on'); } } catch (e) {}
        aurora(); covers(); tilt(); buttons(); reveal(); navShadow();
        /* rail yang dirender JS lain (viewed/pocket) ikut dipercantik */
        var mo = new MutationObserver(function () { covers(); tilt(); buttons(); });
        mo.observe(document.body, { childList: true, subtree: true });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
    if (window.SONIC_DEBUG) console.log('%c⌘ SONIC Luxe: ACTIVE', 'color:#d9b45b;font-weight:700;');
})();