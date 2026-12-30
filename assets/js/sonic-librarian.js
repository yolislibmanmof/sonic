/**
 * SONIC LIBRARIAN v2 — reveal bertahap, tilt ter-throttle, salin surel,
 * upgrade aman markup legacy (tanpa innerHTML data pengguna, tanpa console.log).
 */
(function () {
    'use strict';
    function ready(fn) {
        if (document.readyState !== 'loading') { fn(); }
        else { document.addEventListener('DOMContentLoaded', fn); }
    }
    ready(function () {
        var grid = document.getElementById('sonicLibrarianGrid');
        if (!grid) { return; }
        var cards = Array.prototype.slice.call(grid.querySelectorAll('.sl-card'));
        var legacy = cards.length === 0;
        if (legacy) { cards = Array.prototype.slice.call(grid.children); }
        if (!cards.length) { return; }

        var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
        var fine = window.matchMedia && matchMedia('(hover: hover) and (pointer: fine)').matches;

        /* Badge jumlah pustakawan */
        var header = document.querySelector('.sonic-librarian-header');
        if (header) {
            var badge = document.createElement('span');
            badge.className = 'sl-count';
            badge.textContent = String(cards.length);
            header.insertBefore(badge, header.querySelector('span') || null);
        }

        /* Reveal bertahap */
        if (!reduce && 'IntersectionObserver' in window) {
            grid.classList.add('sl-anim');
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (en) {
                    if (en.isIntersecting) { en.target.classList.add('sl-in'); io.unobserve(en.target); }
                });
            }, { threshold: 0.15 });
            cards.forEach(function (c) { io.observe(c); });
        }

        /* Tilt 3D halus, rAF-throttled, hanya pointer presisi */
        if (fine && !reduce) {
            cards.forEach(function (card) {
                var raf = 0;
                card.addEventListener('pointermove', function (ev) {
                    if (raf) { return; }
                    raf = requestAnimationFrame(function () {
                        raf = 0;
                        var r = card.getBoundingClientRect();
                        var x = (ev.clientX - r.left) / r.width - 0.5;
                        var y = (ev.clientY - r.top) / r.height - 0.5;
                        card.style.transform = 'perspective(900px) rotateY(' + (x * 5).toFixed(2) +
                            'deg) rotateX(' + (-y * 5).toFixed(2) + 'deg) translateY(-6px)';
                    });
                });
                card.addEventListener('pointerleave', function () {
                    if (raf) { cancelAnimationFrame(raf); raf = 0; }
                    card.style.transform = '';
                });
            });
        }

        /* Salin surel (clipboard + fallback), umpan balik toastr */
        grid.addEventListener('click', function (ev) {
            var t = ev.target;
            var btn = t && t.closest ? t.closest('.sl-copy') : null;
            if (!btn) { return; }
            var mail = btn.getAttribute('data-mail') || '';
            function done(ok) {
                var i = btn.querySelector('i');
                if (i) { i.className = ok ? 'fas fa-check' : 'fas fa-copy'; }
                btn.classList.toggle('sl-ok', ok);
                setTimeout(function () {
                    if (i) { i.className = 'fas fa-copy'; }
                    btn.classList.remove('sl-ok');
                }, 1600);
                if (window.toastr) { toastr[ok ? 'success' : 'error'](ok ? 'Surel disalin: ' + mail : 'Gagal menyalin surel'); }
            }
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(mail).then(function () { done(true); }, function () { done(false); });
            } else {
                var ta = document.createElement('textarea');
                ta.value = mail; ta.setAttribute('readonly', '');
                ta.style.position = 'fixed'; ta.style.opacity = '0';
                document.body.appendChild(ta); ta.select();
                var ok = false;
                try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
                document.body.removeChild(ta); done(ok);
            }
        });

        /* Upgrade markup legacy core: ikon label, mailto, tautan sosmed — DOM aman */
        if (legacy) {
            var icons = { nama: 'fa-user', name: 'fa-user', jabatan: 'fa-id-badge', position: 'fa-id-badge',
                surel: 'fa-envelope', 'e-mail': 'fa-envelope', email: 'fa-envelope',
                sosial: 'fa-share-alt', social: 'fa-share-alt' };
            cards.forEach(function (card) {
                Array.prototype.forEach.call(card.querySelectorAll('.span8 > .row-fluid'), function (row) {
                    var key = row.querySelector('.key');
                    var val = row.querySelector('.span7, .span9');
                    if (!key || !val) { return; }
                    var label = (key.textContent || '').toLowerCase();
                    var ic = 'fa-user';
                    Object.keys(icons).forEach(function (k) { if (label.indexOf(k) !== -1) { ic = icons[k]; } });
                    if (!key.querySelector('i')) {
                        var i = document.createElement('i');
                        i.className = 'fas ' + ic; i.setAttribute('aria-hidden', 'true');
                        key.insertBefore(i, key.firstChild);
                    }
                    if (ic === 'fa-envelope' && val.textContent.trim() && !val.querySelector('a')) {
                        var mail = val.textContent.trim();
                        var a = document.createElement('a');
                        a.href = 'mailto:' + mail; a.textContent = mail; a.className = 'sl-mail';
                        val.textContent = ''; val.appendChild(a);
                    }
                    if (ic === 'fa-share-alt') {
                        Array.prototype.forEach.call(val.querySelectorAll('li'), function (li) {
                            var txt = li.textContent || '';
                            var cut = txt.indexOf(':');
                            if (cut < 0) { return; }
                            var net = txt.slice(0, cut).trim();
                            var url = txt.slice(cut + 1).trim();
                            if (!/^https?:\/\//i.test(url)) { return; }
                            var a2 = document.createElement('a');
                            a2.href = url; a2.target = '_blank'; a2.rel = 'noopener noreferrer';
                            a2.setAttribute('aria-label', net); a2.title = net;
                            var i2 = document.createElement('i');
                            i2.className = 'fas fa-globe'; i2.setAttribute('aria-hidden', 'true');
                            a2.appendChild(i2);
                            a2.appendChild(document.createTextNode(' ' + net));
                            li.textContent = ''; li.appendChild(a2);
                        });
                    }
                });
            });
        }
    });
})();