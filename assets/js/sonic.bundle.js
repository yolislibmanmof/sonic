/* sonic-ab:{"sig":"2aafe689ff6cad4d4152ba05bf149ebe","t":1798728506,"n":22} */

;/* --- app_jquery.js --- */
/**
 * SONIC OPAC — jQuery Behaviors (FASE 1: kontrak inti SLiMS 9.8)
 * Bookmark & basket memakai endpoint resmi core; share URL detail; boot sekali/sesi; ESC.
 */
jQuery(function ($) {
    'use strict';

    function detailUrl(id) {
        return new URL('index.php?p=show_detail&id=' + encodeURIComponent(id), window.location.href).href;
    }
    function setBadge(count) {
        var $link = $('.sonic-navbar a[href*="sec=title_basket"]');
        var $b = $link.find('.sonic-badge-count');
        if (!$b.length) { $b = $('<span class="sonic-badge-count" id="count-basket"></span>').appendTo($link); }
        $b.text(count);
    }

    /* ===== 1. CITATION POPUP (colorbox) ===== */
    if ($.fn.colorbox) {
        $(document).on('click', '.openPopUp.citationLink', function (e) {
            e.preventDefault();
            $.colorbox({ iframe: true, href: $(this).attr('href'), width: '780px', height: '600px', maxWidth: '95%', className: 'sonic-colorbox' });
        });
    }

    /* ===== 2. BOOKMARK (core: INSERT IGNORE / delete_bookmark — toggle BENAR) ===== */
    $(document).on('click', '.bookMarkBook', function (e) {
        e.preventDefault();
        var $b = $(this), id = $b.data('id');
        var removing = $b.hasClass('active');
        var payload = { bookmark_id: id, callback: 'json' };
        if (removing) payload.delete_bookmark = true;
        $.post('index.php?p=member', payload)
            .done(function (res) {
                if (typeof res === 'string') {
                    try { res = JSON.parse(res); }
                    catch (err) { window.location = 'index.php?p=member&destination=' + encodeURIComponent(window.location.href); return; }
                }
                if (res && res.status) {
                    var on = !removing;
                    $('.bookMarkBook[data-id="' + id + '"]').toggleClass('active', on);
                    var $lbl = $('#label-' + id);
                    if ($lbl.length) $lbl.text(on ? ($b.data('label-on') || res.label || 'Bookmarked') : ($b.data('label-off') || 'Bookmark'));
                    if (window.toastr) toastr.success(res.message || (on ? 'Bookmark disimpan' : 'Bookmark dihapus'));
                } else if (window.toastr) { toastr.error((res && res.message) || 'Gagal menyimpan bookmark'); }
            })
            .fail(function () {
                window.location = 'index.php?p=member&destination=' + encodeURIComponent(window.location.href);
            });
    });

    /* ===== 3. ADD TO BASKET (core: POST biblio[] + callback=json) ===== */
    $(document).on('click', '.add-to-chart-button', function (e) {
        e.preventDefault();
        var id = $(this).data('biblio') || $(this).data('id');
        $.post('index.php?p=member', { biblio: [id], callback: 'json' })
            .done(function (data) {
                if (typeof data === 'string') {
                try { data = JSON.parse(data); }
                catch (err) { window.location = 'index.php?p=member&destination=' + encodeURIComponent(window.location.href); return; }
                }
                if (data && data.status) {
                    if (window.toastr) toastr.success(data.message || 'Ditambahkan ke basket');
                    if (typeof data.count !== 'undefined') setBadge(data.count);
                } else if (window.toastr) { toastr.error((data && data.message) || 'Gagal menambah ke basket'); }
            })
            .fail(function () {
                window.location = 'index.php?p=member&destination=' + encodeURIComponent(window.location.href);
            });
    });

    /* ===== 4. SHARE MODAL (URL detail per item, bukan URL halaman) ===== */
    $(document).on('click', '[data-target="#mediaSocialModal"]', function (e) {
        e.preventDefault();
        var id = $(this).data('id');
        var title = $(this).data('title') || document.title;
        var url = id ? detailUrl(id) : window.location.href;
        var enc = encodeURIComponent;
        $('#mediaSocialModalBody').html(
            '<div style="display:grid;gap:.6rem;">' +
            '<a class="sonic-mini-btn" target="_blank" rel="noopener" href="https://www.facebook.com/sharer/sharer.php?u=' + enc(url) + '"><i class="fab fa-facebook-square"></i> Facebook</a>' +
            '<a class="sonic-mini-btn" target="_blank" rel="noopener" href="https://twitter.com/intent/tweet?text=' + enc(title) + '&url=' + enc(url) + '"><i class="fab fa-twitter"></i> Twitter</a>' +
            '<a class="sonic-mini-btn" target="_blank" rel="noopener" href="https://wa.me/?text=' + enc(title + ' ' + url) + '"><i class="fab fa-whatsapp"></i> WhatsApp</a>' +
            '<a class="sonic-mini-btn" target="_blank" rel="noopener" href="https://t.me/share/url?url=' + enc(url) + '&text=' + enc(title) + '"><i class="fab fa-telegram"></i> Telegram</a>' +
            '<button type="button" class="sonic-mini-btn" id="sonicCopyLink"><i class="fas fa-link"></i> Copy Link</button>' +
            '</div>'
        );
        $('#mediaSocialModal').addClass('active');
        $('#sonicCopyLink').on('click', function () {
            var ta = document.createElement('textarea');
            ta.value = url; document.body.appendChild(ta); ta.select();
            document.execCommand('copy'); ta.remove();
            if (window.toastr) toastr.success('Link disalin');
        });
    });

    /* ===== 5. TOASTR ===== */
    if (window.toastr) {
        toastr.options = { closeButton: true, progressBar: true, positionClass: 'toast-top-right', timeOut: 3500, newestOnTop: true };
    }

    /* ===== 6. BACK-TO-TOP ===== */
    var $top = $('<button class="sonic-totop" title="Kembali ke atas"><i class="fas fa-rocket"></i></button>').appendTo('body');
    $(window).on('scroll', function () { $top.toggleClass('show', $(window).scrollTop() > 400); });
    $top.on('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });

    /* ===== 7. CTRL+K PALETTE ===== */
    var $pal = $(
        '<div class="sonic-palette" id="sonicPalette"><div class="sonic-palette-box"><i class="fas fa-search"></i>' +
        '<input type="text" id="sonicPaletteInput" placeholder="Ketik judul / penulis lalu Enter..." autocomplete="off"/><kbd>ESC</kbd></div></div>'
    ).appendTo('body');
    $(document).on('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && String(e.key).toLowerCase() === 'k') { e.preventDefault(); $pal.addClass('active'); $('#sonicPaletteInput').trigger('focus'); }
        if (e.key === 'Escape') {
            $pal.removeClass('active');
            $('.sonic-modal.active, .sonic-adv-modal.active').removeClass('active'); // ESC tutup modal
        }
    });
    $pal.on('click', function (e) { if (e.target === this) $pal.removeClass('active'); });
    $('#sonicPaletteInput').on('keydown', function (e) {
        if (e.key === 'Enter' && this.value.trim()) { window.location = 'index.php?keywords=' + encodeURIComponent(this.value.trim()) + '&search=search'; }
    });

    /* ===== 8. BOOT SCREEN — sekali per sesi ===== */
    function killBoot() { $('#sonicBoot').addClass('done'); setTimeout(function () { $('#sonicBoot').remove(); }, 700); }
    try {
        if (sessionStorage.getItem('sonicBooted')) { $('#sonicBoot').remove(); }
        else { sessionStorage.setItem('sonicBooted', '1'); $(window).on('load', killBoot); setTimeout(killBoot, 2500); }
    } catch (e) { $(window).on('load', killBoot); setTimeout(killBoot, 2500); }
});

;/* --- sonic.js --- */
/**
 * SONIC OPAC v2 — Hyperdrive Engine (FINAL + HYBRID SLIDER foto/video)
 */
document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ===== 1. NAVBAR: scroll state + progress bar + burger ===== */
    var navbar = document.getElementById('sonicNavbar');
    var progress = document.getElementById('sonicProgress');
    var burger = document.getElementById('sonicBurger');
    var nav = document.getElementById('sonicNav');

    function onScroll() {
        var h = document.documentElement;
        if (navbar) navbar.classList.toggle('scrolled', window.scrollY > 40);
        if (progress) {
            var max = h.scrollHeight - h.clientHeight;
            progress.style.width = (max > 0 ? (h.scrollTop / max) * 100 : 0) + '%';
        }
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    if (burger && nav) burger.addEventListener('click', function () { nav.classList.toggle('open'); });

    /* ===== 2. HERO HYBRID SLIDER (foto 6 dtk + video maks 30 dtk, slide TANPA BATAS) =====
     * - Foto: ganti tiap 6 detik (ritme lama dipertahankan).
     * - Video: diputar muted (autoplay aman), lanjut saat selesai ATAU di detik ke-30
     *   (mana yang lebih dulu). Video > 30 dtk otomatis dipotong di 30.
     * - Pause saat hover / tab hidden / hero keluar layar; hormati prefers-reduced-motion.
     * - Tombol suara (muncul bila ada slide video), badge VIDEO + durasi, swipe di mobile.
     * - Video korup/hilang → slide降级 jadi foto poster / latar, slider tidak macet.
     */
    var slides = document.querySelectorAll('.sonic-slide');
    if (slides.length > 0) {
        var dotsWrap = document.getElementById('sliderDots');
        var badge = document.getElementById('sliderBadge');
        var badgeTime = document.getElementById('sliderBadgeTime');
        var soundBtn = document.getElementById('sliderSound');
        var hero = document.getElementById('sonicSlider');
        var current = 0, last = 0, t = 0, dur = 6;
        var hover = false, inView = true, userPaused = false;
        var muted = true;
        try { var sv = localStorage.getItem('sonicSliderMuted'); if (sv !== null) muted = sv === '1'; } catch (e) {}

        /* BATCH 9: HEMAT KUOTA — poster dulu di save-data / 2g; video tidak diunduh. */
        var saver = hero && hero.getAttribute('data-saver') === '1';
        var conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection || null;
        function slowNet() {
            if (!saver || !conn) return false;
            var et = String(conn.effectiveType || '');
            return !!conn.saveData || et === 'slow-2g' || et === '2g';
        }
        if (conn && conn.addEventListener) conn.addEventListener('change', function () { dur = slideDur(current); sync(); syncBadge(); });

        var videos = [];
        slides.forEach(function (el) { videos.push(el.querySelector('video')); });

        // Pengaman lama: isi background dari data-bg bila ada; biarkan bila sudah inline.
        function ensureBg(el) {
            if (!el) return;
            var bg = el.getAttribute('data-bg');
            if (bg && !el.style.backgroundImage) el.style.backgroundImage = "url('" + bg + "')";
        }
        slides.forEach(function (el) { ensureBg(el); });

        function fmtTime(s) {
            s = Math.max(0, Math.round(s));
            return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
        }
        function slideDur(i) {
            var el = slides[i], v = videos[i];
            var cap = parseFloat(el.getAttribute('data-duration')) || 30;
            if (slowNet()) return 6; /* BATCH 9: mode poster = ritme foto 6 dtk */
            if (v && isFinite(v.duration) && v.duration > 0.2) return Math.min(v.duration, cap);
            return v ? cap : 6;
        }
        function running() {
            return !reduceMotion && !document.hidden && !hover && inView && !userPaused;
        }
        function saveMuted() {
            try { localStorage.setItem('sonicSliderMuted', muted ? '1' : '0'); } catch (e) {}
        }
        function playActive() {
            var v = videos[current];
            if (!v || slowNet()) return;
            if (v.preload !== 'auto') v.preload = 'auto';
            v.muted = muted;
            var p = v.play();
            if (p && p.catch) p.catch(function () {
                if (!v.muted) {
                    // Autoplay bersuara ditolak browser → ulangi tanpa suara.
                    v.muted = true; muted = true; saveMuted(); syncSound();
                    var p2 = v.play();
                    if (p2 && p2.catch) p2.catch(function () {});
                }
            });
        }
        function pauseActive() { var v = videos[current]; if (v) v.pause(); }
        function sync() { if (running()) playActive(); else pauseActive(); }

        function syncSound() {
            if (!soundBtn) return;
            var v = videos[current];
            soundBtn.disabled = !v || slowNet();
            soundBtn.setAttribute('aria-pressed', String(!muted));
            soundBtn.setAttribute('aria-label', v ? (muted ? 'Aktifkan suara video' : 'Matikan suara video') : 'Suara hanya untuk slide video');
            var ic = soundBtn.querySelector('i');
            if (ic) ic.className = (v && !muted) ? 'fas fa-volume-up' : 'fas fa-volume-mute';
            soundBtn.classList.toggle('on', !!v && !muted);
        }
        function syncBadge() {
            if (!badge) return;
            if (videos[current] && !slowNet()) {
                badge.hidden = false;
                if (badgeTime) badgeTime.textContent = fmtTime(slideDur(current));
            } else {
                badge.hidden = true;
            }
        }

        if (slides.length > 1 && dotsWrap) {
            slides.forEach(function (el, i) {
                var d = document.createElement('button');
                d.type = 'button';
                d.className = 'sonic-dot-btn' + (i === 0 ? ' active' : '') + (videos[i] ? ' is-video' : '');
                d.setAttribute('aria-label', 'Slide ' + (i + 1) + (videos[i] ? ' (video)' : ''));
                d.addEventListener('click', function () { go(i); });
                dotsWrap.appendChild(d);
            });
        }
        var dots = dotsWrap ? dotsWrap.querySelectorAll('.sonic-dot-btn') : [];

        function go(i) {
            if (slides.length < 2) {
                // Satu slide saja: video tetap diputar & di-loop, foto diam.
                t = 0; dur = slideDur(0);
                var v0 = videos[0];
                if (v0) { try { v0.currentTime = 0; } catch (e) {} }
                syncBadge(); syncSound(); sync();
                return;
            }
            var old = current;
            slides[old].classList.remove('active');
            if (dots[old]) dots[old].classList.remove('active');
            var ov = videos[old];
            if (ov) { ov.pause(); try { ov.currentTime = 0; } catch (e) {} }

            current = (i + slides.length) % slides.length;
            ensureBg(slides[current]);
            slides[current].classList.add('active');
            if (dots[current]) dots[current].classList.add('active');

            t = 0; dur = slideDur(current);
            var v = videos[current];
            if (v) { try { v.currentTime = 0; } catch (e) {} }
            var nv = videos[(current + 1) % slides.length];
            if (nv && !slowNet() && nv.preload !== 'auto') nv.preload = 'auto';

            syncBadge(); syncSound(); sync();
        }

        /* Jam utama: satu loop rAF (foto pakai timer, video pakai currentTime asli) */
        function tick(now) {
            requestAnimationFrame(tick);
            var dt = Math.min(0.1, (now - last) / 1000);
            last = now;
            if (!running()) return;
            var v = videos[current];
            if (v && !v.paused && v.__buf) { /* BATCH 9: buffering — jam ditahan, slide tidak melompat */ }
            else if (v && !v.paused && v.readyState >= 2 && isFinite(v.duration)) t = v.currentTime;
            else t += dt;
            if (t >= dur - 0.05) {
                if (slides.length > 1) { go(current + 1); }
                else if (v) { try { v.currentTime = 0; } catch (e) {} t = 0; playActive(); }
            }
        }

        /* Listener media: sekali per elemen, anti duplikat */
        videos.forEach(function (v, i) {
            if (!v) return;
            v.muted = true;
            v.addEventListener('waiting', function () { v.__buf = true; });
            v.addEventListener('playing', function () { v.__buf = false; });
            v.addEventListener('canplay', function () { v.__buf = false; });
            v.addEventListener('loadedmetadata', function () {
                if (i === current) { dur = slideDur(i); syncBadge(); }
            });
            v.addEventListener('ended', function () {
                if (i !== current || !running()) return;
                if (slides.length > 1) go(current + 1);
                else { try { v.currentTime = 0; } catch (e) {} t = 0; playActive(); }
            });
            v.addEventListener('error', function () {
                if (v.__failed) return;
                v.__failed = true;
                var el = slides[i];
                var poster = v.getAttribute('poster');
                videos[i] = null;
                if (v.parentNode) v.parentNode.removeChild(v);
                el.classList.remove('sonic-slide-video');
                el.classList.add('sonic-slide-failed');
                el.setAttribute('data-type', 'image');
                if (poster) el.style.backgroundImage = "url('" + poster + "')";
                if (dots[i]) dots[i].classList.remove('is-video');
                if (i === current) { dur = slideDur(i); t = 0; syncBadge(); syncSound(); }
            });
        });

        var prev = document.getElementById('sliderPrev');
        var next = document.getElementById('sliderNext');
        if (prev) prev.addEventListener('click', function () { go(current - 1); });
        if (next) next.addEventListener('click', function () { go(current + 1); });

        if (soundBtn) soundBtn.addEventListener('click', function () {
            muted = !muted; saveMuted();
            var v = videos[current];
            if (v) { v.muted = muted; if (!muted && v.paused && running()) playActive(); }
            syncSound();
        });

        if (hero) {
            hero.addEventListener('mouseenter', function () { hover = true; sync(); });
            hero.addEventListener('mouseleave', function () { hover = false; sync(); });
            // Swipe (sentuh & drag mouse) — navigasi di mobile yang panahnya disembunyikan CSS
            var px = 0, py = 0, pid = null;
            hero.addEventListener('pointerdown', function (e) {
                if (e.target.closest('a,button')) return;
                pid = e.pointerId; px = e.clientX; py = e.clientY;
            });
            hero.addEventListener('pointerup', function (e) {
                if (pid === null || e.pointerId !== pid) return;
                pid = null;
                var dx = e.clientX - px, dy = e.clientY - py;
                if (Math.abs(dx) > 48 && Math.abs(dx) > Math.abs(dy) * 1.4) go(current + (dx < 0 ? 1 : -1));
            });
            hero.addEventListener('pointercancel', function () { pid = null; });
        }

        document.addEventListener('visibilitychange', function () { last = performance.now(); sync(); });
        if ('IntersectionObserver' in window && hero) {
            new IntersectionObserver(function (en) {
                inView = en[0].isIntersecting;
                last = performance.now(); sync();
            }, { threshold: 0.15 }).observe(hero);
        }

        /* Start */
        dur = slideDur(0);
        syncBadge(); syncSound();
        var nv0 = videos[1 % slides.length];
        if (nv0 && !slowNet() && nv0.preload !== 'auto') nv0.preload = 'auto';
    last = performance.now();
    requestAnimationFrame(tick);
    sync();

    /* SONIC HOTFIX API — additif, perilaku lama tidak berubah */
    window.SONIC_SLIDER = {
        go: go,
        next: function () { go(current + 1); },
        prev: function () { go(current - 1); },
        pause: function () { userPaused = true; sync(); },
        resume: function () { userPaused = false; last = performance.now(); sync(); },
        get current() { return current; },
        get count() { return slides.length; },
        get time() { return t; },
        get duration() { return dur; },
        get paused() { return !running(); },
        get isVideo() { return !!videos[current]; }
    };
}

    /* ===== 3. SEARCH ENGINE: mode tags + recent searches ===== */
    var input = document.getElementById('sonic-keywords');
    var form = document.getElementById('sonicSearchForm');

    function escapeHtml(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

    function renderRecent() {
        var box = document.getElementById('sonicRecent');
        var list = document.getElementById('sonicRecentList');
        if (!box || !list) return;
        var rec = [];
        try { rec = JSON.parse(localStorage.getItem('sonicRecent') || '[]'); } catch (e) {}
        if (!rec.length) return;
        box.style.display = 'block';
        list.innerHTML = '';
        rec.forEach(function (r) {
            var a = document.createElement('a');
            a.className = 'sonic-tag';
            a.href = 'index.php?' + encodeURIComponent(r.mode) + '=' + encodeURIComponent(r.text) + '&search=search';
            a.innerHTML = '<i class="fas fa-history"></i>' + escapeHtml(r.text);
            list.appendChild(a);
        });
    }

    if (input && form) {
        var modeBtns = document.querySelectorAll('[data-search-mode]');
        modeBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                modeBtns.forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');
                input.name = btn.getAttribute('data-search-mode');
                if (input.value.trim() !== '') {
                    form.submit();          // LANGSUNG CARI!
                } else {
                    input.focus();
                }
            });
        });
        form.addEventListener('submit', function () {
            var v = input.value.trim();
            if (!v) return;
            var rec = [];
            try { rec = JSON.parse(localStorage.getItem('sonicRecent') || '[]'); } catch (e) {}
            rec = rec.filter(function (r) { return r.text !== v; });
            rec.unshift({ mode: input.name, text: v });
            localStorage.setItem('sonicRecent', JSON.stringify(rec.slice(0, 6)));
        });
        renderRecent();
    }

    /* ===== 4. ADVANCED SEARCH BUTTON ===== */
    var advBtn = document.getElementById('sonicAdvBtn');
    if (advBtn) advBtn.addEventListener('click', function () {
        var m = document.getElementById('adv-modal');
        if (m) m.classList.add('active');
    });

    /* ===== 5. TITLE SCRAMBLE-DECODE EFFECT (hormati reduced-motion) ===== */
    var title = document.getElementById('sonicTitle');
    if (title) {
        var finalText = title.getAttribute('data-text') || title.textContent;
        if (reduceMotion) {
            title.textContent = finalText;
        } else {
            var glyphs = '#01<>[]{}=+*^?/_—';
            var frame = 0;
            var iv = setInterval(function () {
                frame++;
                var revealed = Math.floor(frame / 2);
                var out = '';
                for (var i = 0; i < finalText.length; i++) {
                    if (i < revealed || finalText[i] === ' ') out += finalText[i];
                    else out += glyphs[Math.floor(Math.random() * glyphs.length)];
                }
                title.textContent = out;
                if (revealed >= finalText.length) { clearInterval(iv); title.textContent = finalText; }
            }, 40);
        }
    }

    /* ===== 6. SPOTLIGHT CARDS (rAF-throttled — halus, tanpa layout thrash) ===== */
    document.querySelectorAll('.sonic-book, .sonic-list-card').forEach(function (card) {
        var pending = false, mx = 0, my = 0;
        card.addEventListener('mousemove', function (e) {
            mx = e.clientX; my = e.clientY;
            if (pending) return;
            pending = true;
            requestAnimationFrame(function () {
                pending = false;
                var r = card.getBoundingClientRect();
                if (r.width > 0 && r.height > 0) {
                    card.style.setProperty('--mouse-x', ((mx - r.left) / r.width) * 100 + '%');
                    card.style.setProperty('--mouse-y', ((my - r.top) / r.height) * 100 + '%');
                }
            });
        }, { passive: true });
    });

    /* ===== 7. MODALS ===== */
    window.closeCitationModal = function () {
        document.querySelectorAll('.sonic-modal, .sonic-adv-modal').forEach(function (m) { m.classList.remove('active'); });
    };
    document.querySelectorAll('.sonic-modal, .sonic-adv-modal').forEach(function (modal) {
        modal.addEventListener('click', function (e) { if (e.target === modal) modal.classList.remove('active'); });
    });

    if (window.SONIC_DEBUG) console.log('%cSONIC OPAC v2', 'color:#2c83a0;font-size:28px;font-weight:900;text-shadow:0 0 20px #2c83a0;');
});

/* ===== SMART NAVBAR OVERFLOW (Priority+) — navbar selalu rapi satu baris ===== */
(function () {
    'use strict';
    var nav = document.getElementById('sonicNav');
    if (!nav) return;
    var moreLi = null, moreMenu = null;

    function buildMore() {
        if (moreLi) return;
        moreLi = document.createElement('li');
        moreLi.className = 'dropdown sonic-nav-more';
        moreLi.innerHTML = '<a class="nav-link dropdown-toggle" href="#" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Menu lainnya"><i class="fas fa-ellipsis-h"></i></a><div class="dropdown-menu dropdown-menu-right"></div>';
        moreMenu = moreLi.querySelector('.dropdown-menu');
        var prot = nav.querySelector('.sonic-nav-protected');
        if (prot) nav.insertBefore(moreLi, prot); else nav.appendChild(moreLi);
    }
    function menuItems() { return Array.prototype.slice.call(nav.querySelectorAll(':scope > li.sonic-nav-item')); }
    function restoreAll() {
        if (!moreMenu) return;
        var moved = Array.prototype.slice.call(moreMenu.querySelectorAll('li.sonic-nav-item'));
        moved.sort(function (a, b) { return (+a.dataset.idx) - (+b.dataset.idx); });
        moved.forEach(function (li) { nav.insertBefore(li, moreLi); });
        moreMenu.innerHTML = '';
    }
    function layout() {
        if (window.innerWidth <= 900) { if (moreLi) { restoreAll(); moreLi.style.display = 'none'; } return; }
        buildMore();
        moreLi.style.display = '';
        restoreAll();
        menuItems().forEach(function (li, i) { li.dataset.idx = i; });
        var guard = 0;
        while (nav.scrollWidth > nav.clientWidth + 1 && guard < 60) {
            var vis = menuItems().filter(function (li) { return li.parentNode === nav; });
            if (vis.length <= 1) break;
            moreMenu.appendChild(vis[vis.length - 1]);
            guard++;
        }
        moreLi.style.display = moreMenu.children.length ? '' : 'none';
    }
    var rt = null;
    window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(layout, 120); });
    window.addEventListener('load', layout);
    if (document.readyState === 'complete') layout();
    else document.addEventListener('DOMContentLoaded', layout);
})();

/* ===== 8. VOICE SEARCH (Web Speech API — graceful fallback, tanpa dependensi) ===== */
(function () {
    'use strict';
    function init() {
        var SR = window.SpeechRecognition || window.webkitSpeechRecognition;
        var btn = document.getElementById('sonicVoiceBtn');
        var input = document.getElementById('sonic-keywords');
        var form = document.getElementById('sonicSearchForm');
        var status = document.getElementById('sonicVoiceStatus');
        var text = document.getElementById('sonicVoiceText');
        var cancel = document.getElementById('sonicVoiceCancel');
        if (!SR || !btn || !input || !form || !status || !text || !cancel) return;

        btn.hidden = false;
        var wrap = btn.closest('.sonic-input-wrap');
        if (wrap) wrap.classList.add('sonic-voice-on');

        var isID = (window.SONIC_CFG && SONIC_CFG.lang === 'id');
        var L = isID ? {
            listen: 'Mendengarkan… sebut judul, penulis, atau subjek.',
            heard: 'Terdengar: ',
            searching: 'Mencari koleksi…',
            denied: 'Izin mikrofon ditolak. Aktifkan izin situs lalu coba lagi.',
            nospeech: 'Tidak ada suara terdeteksi. Coba lagi.',
            network: 'Layanan suara browser memerlukan koneksi. Silakan ketik manual.',
            mic: 'Mikrofon tidak ditemukan.',
            generic: 'Pencarian suara gagal. Silakan ketik manual.'
        } : {
            listen: 'Listening… say a title, author, or subject.',
            heard: 'Heard: ',
            searching: 'Searching collections…',
            denied: 'Microphone permission denied. Allow site access and retry.',
            nospeech: 'No speech detected. Try again.',
            network: 'Browser speech service needs a connection. Please type instead.',
            mic: 'No microphone found.',
            generic: 'Voice search failed. Please type instead.'
        };

        var rec = null, listening = false, submitting = false, submitTimer = null;

        function setStatus(msg, mode) {
            status.hidden = false;
            status.classList.toggle('listening', mode === 'listen');
            status.classList.toggle('err', mode === 'err');
            text.textContent = msg;
        }
        function toast(msg, type) {
            if (window.toastr) toastr[type || 'warning'](msg);
            else setStatus(msg, 'err');
        }
        function cleanup() {
            listening = false;
            btn.setAttribute('aria-pressed', 'false');
            status.classList.remove('listening');
            if (submitTimer) { clearTimeout(submitTimer); submitTimer = null; }
        }
        function stop() {
            if (rec) { try { rec.abort(); } catch (e) {} }
            cleanup();
            status.hidden = true;
        }
        function start() {
            if (listening) return;
            if (submitTimer) { clearTimeout(submitTimer); submitTimer = null; }
            if (rec) { try { rec.abort(); } catch (e) {} }
            rec = new SR();
            rec.lang = isID ? 'id-ID' : 'en-US';
            rec.interimResults = true;
            rec.maxAlternatives = 1;
            rec.continuous = false;

            rec.onstart = function () {
                listening = true;
                btn.setAttribute('aria-pressed', 'true');
                setStatus(L.listen, 'listen');
            };
            rec.onresult = function (e) {
                var interim = '', final = '';
                for (var i = e.resultIndex; i < e.results.length; i++) {
                    if (e.results[i].isFinal) final += e.results[i][0].transcript;
                    else interim += e.results[i][0].transcript;
                }
                if (final) {
                    input.value = final.trim();
                    setStatus(L.heard + '"' + input.value + '" — ' + L.searching, 'listen');
                    submitting = true;
                    cleanup();
                    submitTimer = setTimeout(function () {
                        if (form.requestSubmit) form.requestSubmit();
                        else form.submit();
                    }, 700);
                } else if (interim) {
                    setStatus('"' + interim.trim() + '"', 'listen');
                }
            };
            rec.onerror = function (e) {
                cleanup();
                if (e.error === 'aborted') { status.hidden = true; return; }
                var m = L.generic;
                if (e.error === 'not-allowed' || e.error === 'service-not-allowed') m = L.denied;
                else if (e.error === 'no-speech') m = L.nospeech;
                else if (e.error === 'network') m = L.network;
                else if (e.error === 'audio-capture') m = L.mic;
                toast(m, 'error');
                setStatus(m, 'err');
            };
            rec.onend = function () {
                if (!submitting) cleanup();
                submitting = false;
            };
            try { rec.start(); } catch (e) { toast(L.generic, 'error'); }
        }

        btn.addEventListener('click', function () { listening ? stop() : start(); });
        cancel.addEventListener('click', stop);
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && listening) stop(); });
        window.addEventListener('pagehide', function () { if (rec) { try { rec.abort(); } catch (e) {} } });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();

/* ===== 10. HOTFIX BASIS URL COVER (kompensasi rail "Terakhir Dilihat") =====
   Beberapa modul lama menyusun URL cover dengan prefix keliru
   ".../template/<tpl>/api/lib/minigalnano/...". Listener capture ini
   menulis ulang ke path core yang benar saat error 404, sekali per gambar.
   Aditif: tidak menghapus fitur rail; akar masalah tetap di sonic-premium.js. */
(function () {
    'use strict';
    document.addEventListener('error', function (e) {
        var img = e.target;
        if (!img || img.tagName !== 'IMG' || img.dataset.sonicImgFix) return;
        var src = img.getAttribute('src') || '';
        if (!/\/template\/[^/]+\/api\/lib\/minigalnano\//.test(src)) return;
        img.dataset.sonicImgFix = '1';
        img.src = src.replace(/\/template\/[^/]+\/api\/lib\/minigalnano\//, '/lib/minigalnano/');
    }, true);
})();

;/* --- sonic-marc.js --- */
/**
 * SONIC MARC VIEWER v3 (FINAL — BATCH 1) — ISO 2709 decoder BYTE-ACCURATE
 * Sumber: api/marc.php?id=X (application/marc, raw .mrc)
 * Patch: offset per-byte (UTF-8 aman), SONIC_CFG.base, cek HTTP status,
 *        abort request lama, ESC untuk menutup. Fitur lama utuh.
 */
(function () {
    'use strict';
    var RS = 0x1D, FS = 0x1E, SF = 0x1F;
    var TD = (typeof TextDecoder !== 'undefined') ? new TextDecoder('utf-8') : null;

    function esc(s) { var d = document.createElement('div'); d.textContent = (s == null ? '' : String(s)); return d.innerHTML; }
    function latin1(u8, a, b) { var s = ''; for (var i = a; i < b && i < u8.length; i++) s += String.fromCharCode(u8[i]); return s; }
    function utf8(u8) {
        if (TD) return TD.decode(u8);
        var s = ''; for (var i = 0; i < u8.length; i++) s += String.fromCharCode(u8[i]);
        try { return decodeURIComponent(escape(s)); } catch (e) { return s; }
    }

    /* Parse record ISO 2709 dari Uint8Array — directory & offset dihitung per BYTE,
       sehingga judul/subfield beraksen (multibyte UTF-8) tidak menggeser field. */
    function parseISO2709(bytes) {
        var lines = [];
        if (!bytes || bytes.length < 24) return lines;
        var base = parseInt(latin1(bytes, 12, 17), 10);      // leader[12..16] = base address
        if (isNaN(base) || base <= 24 || base > bytes.length) return lines;
        var n = Math.floor((base - 1 - 24) / 12);            // directory: 12 byte/entry
        for (var i = 0; i < n; i++) {
            var o = 24 + i * 12;
            var tag = latin1(bytes, o, o + 3);
            var len = parseInt(latin1(bytes, o + 3, o + 7), 10);
            var start = parseInt(latin1(bytes, o + 7, o + 12), 10);
            if (isNaN(len) || isNaN(start) || len <= 0) continue;
            var f = bytes.subarray(base + start, Math.min(base + start + len, bytes.length));
            if (f.length && f[f.length - 1] === FS) f = f.subarray(0, f.length - 1);
            if (tag.indexOf('00') === 0) {                   // control field (001/003/005/008)
                lines.push({ tag: tag, ind: '', subs: [{ code: '', value: utf8(f) }] });
                continue;
            }
            var ind = latin1(f, 0, 2).replace(/ /g, '#');    // 2 indicator
            var subs = [], marks = [];
            for (var j = 2; j < f.length; j++) if (f[j] === SF) marks.push(j);
            for (var k = 0; k < marks.length; k++) {
                var s0 = marks[k], e0 = (k + 1 < marks.length) ? marks[k + 1] : f.length;
                if (e0 - s0 < 2) continue;
                subs.push({ code: String.fromCharCode(f[s0 + 1]), value: utf8(f.subarray(s0 + 2, e0)) });
            }
            lines.push({ tag: tag, ind: ind, subs: subs });
        }
        return lines;
    }

    function renderLines(lines) {
        if (!lines.length) return '<p class="sonic-marc-empty">// MARC stream kosong / tidak ter-parse</p>';
        return '<div class="marc-stream">' + lines.map(function (L, i) {
            var body;
            if (L.ind === '') {
                body = '<span class="marc-rest">' + esc(L.subs[0].value) + '</span>';
            } else {
                body = '<span class="marc-ind">' + esc(L.ind) + '</span><span class="marc-rest">' +
                    L.subs.map(function (s) { return '<span class="marc-sf">$' + esc(s.code) + '</span> ' + esc(s.value); }).join(' ') +
                    '</span>';
            }
            return '<div class="marc-line"><span class="marc-idx">' + String(i).padStart(2, '0') + '</span>' +
                '<span class="marc-tag">' + esc(L.tag) + '</span>' + body + '</div>';
        }).join('') + '</div>';
    }

    var ctl = null;
    function openMarc(url) {
        var modal = document.getElementById('sonicMarcModal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'sonicMarcModal';
            modal.className = 'sonic-modal';
            modal.innerHTML =
                '<div class="sonic-terminal sonic-terminal-wide">' +
                '<div class="sonic-terminal-head"><span class="sonic-dot r"></span><span class="sonic-dot y"></span><span class="sonic-dot g"></span>' +
                '<span class="sonic-terminal-title">marc_decoder.exe — ISO 2709 stream</span>' +
                '<button type="button" class="sonic-terminal-close" data-close>&times;</button></div>' +
                '<div class="sonic-terminal-body"><div class="sonic-marc-toolbar"></div><div class="sonic-marc-out"></div></div>' +
                '</div>';
            document.body.appendChild(modal);
            modal.addEventListener('click', function (e) {
                if (e.target === modal || e.target.hasAttribute('data-close')) modal.classList.remove('active');
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') modal.classList.remove('active');
            });
        }
        modal.classList.add('active');
        var out = modal.querySelector('.sonic-marc-out');
        var bar = modal.querySelector('.sonic-marc-toolbar');
        out.innerHTML = '<span class="sonic-loading"></span> decoding ISO 2709 stream...';
        bar.innerHTML = '';

        if (ctl) { try { ctl.abort(); } catch (e) {} }
        ctl = (typeof AbortController !== 'undefined') ? new AbortController() : null;

        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: ctl ? ctl.signal : undefined })
            .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.arrayBuffer(); })
            .then(function (buf) {
                var bytes = new Uint8Array(buf);
                var p = 0; while (p < bytes.length && bytes[p] <= 0x20) p++;
                if (bytes[p] === 0x3C) { out.innerHTML = '<p class="sonic-marc-empty">// server mengembalikan HTML, bukan stream MARC</p>'; return; }
                var end = -1;
                for (var i = 0; i < bytes.length; i++) if (bytes[i] === RS) { end = i; break; }
                var rec = end > 0 ? bytes.subarray(0, end + 1) : bytes;
                var lines = parseISO2709(rec);
                bar.innerHTML = '<span class="sonic-mini-btn" style="pointer-events:none;"><i class="fas fa-list-ol"></i> ' + lines.length + ' fields</span>' +
                    '<a class="sonic-mini-btn" href="' + esc(url) + '" download><i class="fas fa-download"></i> Download .mrc</a>';
                out.innerHTML = renderLines(lines);
            })
            .catch(function (e) {
                if (e && e.name === 'AbortError') return;
                out.innerHTML = '<p class="sonic-marc-empty">// gagal memuat MARC stream' + (e && e.message ? ' (' + esc(e.message) + ')' : '') + '</p>';
            });
    }

    function findBase() {
        if (window.SONIC_CFG && window.SONIC_CFG.base) return window.SONIC_CFG.base;
        var link = document.querySelector('link[href*="sonic-base.css"]');
        return link ? link.href.replace(/assets\/css\/sonic-base\.css.*$/, '') : 'template/sonic/';
    }

    window.openMarcViewer = openMarc;
    document.addEventListener('click', function (e) {
        var t = e.target.closest ? e.target.closest('.sonic-marc-trigger') : null;
        if (!t) return;
        e.preventDefault();
        var href = t.getAttribute('href') || '';
        var m = href.match(/[?&]id=(\d+)/);
        var url = m ? (findBase() + 'api/marc.php?id=' + m[1]) : href;
        openMarc(url);
    });
})();

;/* --- sonic-facet.js --- */
/**
 * SONIC FACET — Fase 2 + BATCH 5: multi-select + sort + YEAR-RANGE SLIDER.
 * Satu kontrak `filter` JSON (core). Slider menulis filter.years="dari;sampai"
 * → DefaultEngine core: publish_year BETWEEN ? AND ? (kontrak terverifikasi v9.8.0).
 */
jQuery(function ($) {
    'use strict';
    var FIELDS = ['title', 'author', 'subject', 'isbn', 'callnumber', 'publishyear', 'years'];
    var MULTI = ['gmd', 'location', 'colltype'];

    function readState() {
        var p = new URLSearchParams(window.location.search);
        var f = {};
        try { f = JSON.parse(p.get('filter') || '{}') || {}; } catch (e) { f = {}; }
        var s = { keywords: p.get('keywords') || '', sort: f.sort || '', publishyear: f.publishyear || p.get('publishyear') || '' };
        FIELDS.forEach(function (k) { if (k !== 'publishyear') s[k] = f[k] || p.get(k) || ''; });
        MULTI.forEach(function (k) {
            var v = f[k];
            if (v == null) v = p.getAll(k + '[]').length ? p.getAll(k + '[]') : (p.get(k) ? [p.get(k)] : []);
            if (!Array.isArray(v)) v = [v];
            s[k] = v.filter(function (x) { return x !== '' && x !== '0'; }).map(String);
        });
        return s;
    }

    function buildUrl(s) {
        var filter = {};
        FIELDS.forEach(function (k) { if (s[k]) filter[k] = s[k]; });
        MULTI.forEach(function (k) { if (s[k] && s[k].length) filter[k] = s[k]; });
        if (s.sort) filter.sort = s.sort;
        var p = new URLSearchParams();
        p.set('search', 'search');
        if (s.keywords) p.set('keywords', s.keywords);
        if (Object.keys(filter).length) p.set('filter', JSON.stringify(filter));
        return 'index.php?' + p.toString();
    }

    /* ===== BATCH 5: year-range slider (ion.rangeSlider sudah dimuat di header) ===== */
    var $yr = $('#sonicYearRange');
    var yrMin = 0, yrMax = 0;
    function sliderYears() {
        if (!$yr.length) return '';
        var inst = $yr.data('ionRangeSlider');
        if (!inst) return '';
        var r = inst.result;
        return (r.from > yrMin || r.to < yrMax) ? (r.from + ';' + r.to) : '';
    }
    function initYearSlider(st) {
        if (!$yr.length) return;
        yrMin = parseInt($yr.attr('data-min'), 10) || 0;
        yrMax = parseInt($yr.attr('data-max'), 10) || 0;
        if (!(yrMax > yrMin) || !$.fn.ionRangeSlider) { $yr.closest('.sonic-facet-group').hide(); return; }
        var from = yrMin, to = yrMax;
        var m = /^(\d{1,4});(\d{1,4})$/.exec(st.years || '');
        if (m) {
            from = Math.max(yrMin, Math.min(yrMax, parseInt(m[1], 10)));
            to = Math.max(yrMin, Math.min(yrMax, parseInt(m[2], 10)));
            if (from > to) { from = yrMin; to = yrMax; }
        }
        $yr.ionRangeSlider({
            type: 'double', min: yrMin, max: yrMax, from: from, to: to,
            grid: true, grid_num: 4, hide_min_max: true,
            onFinish: function () { apply(); }
        });
    }

    function collect() {
        var s = readState();
        $('#sonicFacetForm input[type="checkbox"]').each(function () {
            var name = (this.name || '').replace('[]', '');
            if (MULTI.indexOf(name) < 0) return;
            s[name] = s[name] || [];
            if (this.checked) { if (s[name].indexOf(this.value) < 0) s[name].push(this.value); }
            else { s[name] = s[name].filter(function (x) { return x !== this.value; }, this); }
        });
        var py = $('#sonicFacetForm input[name="publishyear"]').val();
        s.publishyear = (py || '').trim();
        s.years = sliderYears();
        var sort = $('#sonicSort').val();
        s.sort = sort || '';
        return s;
    }

    function apply() { window.location.href = buildUrl(collect()); }

    // Sinkronkan DOM dari URL (checkbox, year, sort)
    var st = readState();
    MULTI.forEach(function (k) {
        $('#sonicFacetForm input[name="' + k + '[]"]').each(function () {
            this.checked = st[k].indexOf(this.value) >= 0;
            $(this).closest('.sonic-facet-check').toggleClass('on', this.checked);
        });
    });
    $('#sonicFacetForm input[name="publishyear"]').val(st.publishyear);
    if ($('#sonicSort').length) $('#sonicSort').val(st.sort);
    initYearSlider(st);

    // Interaksi
    $(document).on('change', '#sonicFacetForm input[type="checkbox"]', function () {
        $(this).closest('.sonic-facet-check').toggleClass('on', this.checked);
        apply();
    });
    $(document).on('change', '#sonicSort', apply);
    $(document).on('submit', '#sonicFacetForm', function (e) { e.preventDefault(); apply(); });
    $(document).on('keydown', '#sonicFacetForm input[name="publishyear"]', function (e) { if (e.key === 'Enter') { e.preventDefault(); apply(); } });

    // Collapse mobile
    $(document).on('click', '#sonicFacetToggle', function () { $('#sonicFacet').toggleClass('collapsed'); });
    if ($(window).width() < 900) $('#sonicFacet').addClass('collapsed');
});

;/* --- sonic-member.js --- */
/**
 * SONIC MEMBER — count-up statistik + tilt holografik + cinematic member login
 * + BATCH 6: kartu digital ber-QR, target baca tahunan, wishlist→reservasi 1 klik.
 * + FUNGSIONAL: T5 (reservasi nyata via sendReserve), F3 (.ics + WhatsApp).
 * (konsolidasi: tidak ada file JS login terpisah; semua fitur lama dipertahankan)
 */
jQuery(function ($) {
    'use strict';

    // Count-up angka statistik
    $('.sonic-holo-stat .num').each(function () {
        var $n = $(this), target = parseInt($n.data('count') || '0', 10), cur = 0;
        if (target <= 0) { $n.text('0'); return; }
        var step = Math.max(1, Math.round(target / 30));
        var iv = setInterval(function () {
            cur += step;
            if (cur >= target) { cur = target; clearInterval(iv); }
            $n.text(cur);
        }, 40);
    });

    // Tilt 3D kartu holografik
    var card = document.getElementById('sonicHoloCard');
    if (card) {
        card.addEventListener('mousemove', function (e) {
            var r = card.getBoundingClientRect();
            var x = (e.clientX - r.left) / r.width - 0.5;
            var y = (e.clientY - r.top) / r.height - 0.5;
            card.style.transform = 'perspective(900px) rotateY(' + (x * 8) + 'deg) rotateX(' + (-y * 8) + 'deg)';
        });
        card.addEventListener('mouseleave', function () { card.style.transform = ''; });
    }

    /* ===== T5: WISHLIST → RESERVASI NYATA (basket + sendReserve, kontrak core) ===== */
    $(document).on('click', '.sonic-wish-reserve', function (e) {
        e.preventDefault();
        var $b = $(this); if ($b.data('busy')) return; $b.data('busy', true);
        var id = $b.attr('data-biblio');
        var label = $b.html();
        $b.html('<i class="fas fa-spinner fa-spin"></i> Memproses…');
        $.post('index.php?p=member', { biblio: [id], callback: 'json' })
            .done(function (data) {
                if (typeof data === 'string') {
                    try { data = JSON.parse(data); }
                    catch (err) { window.location = 'index.php?p=member&destination=' + encodeURIComponent(window.location.href); return; }
                }
                if (!(data && data.status)) {
                    if (window.toastr) toastr.error((data && data.message) || 'Gagal menambahkan ke basket');
                    $b.data('busy', false).html(label); return;
                }
                // T5: kirim reservasi sungguhan. Core: JSON bila reserve_direct_database aktif,
                // atau HTML/email bila tidak — keduanya dianggap "terkirim".
                $.post('index.php?p=member', { sendReserve: 1 })
                    .done(function (r) {
                        var ok = true, msg = 'Reservasi dikirim. Cek status di dashboard.';
                        if (typeof r === 'string') {
                            try {
                                var j = JSON.parse(r);
                                if (Array.isArray(j)) { ok = j.every(function (x) { return x && (x.status === 'SUCCESS' || x.status === true); }); msg = (j[0] && j[0].message) || msg; }
                            } catch (e2) { /* jalur email core */ }
                        } else if (r && typeof r === 'object') { ok = !!r.status; msg = r.message || msg; }
                        if (window.toastr) (ok ? toastr.success(msg) : toastr.warning(msg));
                        setTimeout(function () { window.location = 'index.php?p=member'; }, 1200);
                    })
                    .fail(function () { window.location = 'index.php?p=member&sec=title_basket'; });
            })
            .fail(function () { if (window.toastr) toastr.error('Gagal menambahkan ke basket'); $b.data('busy', false).html(label); });
    });

    /* ===== F3: EKSPOR KALENDER .ICS (jatuh tempo + alarm H-1) ===== */
    $(document).on('click', '#sonicIcsBtn', function () {
        var rows = document.querySelectorAll('.sonic-loan-row[data-due]');
        var L = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//SONIC OPAC//ID', 'CALSCALE:GREGORIAN'];
        var n = 0;
        rows.forEach(function (r, i) {
            var due = (r.getAttribute('data-due') || '').replace(/-/g, ''); if (!due) return;
            var title = (r.getAttribute('data-title') || 'Buku').replace(/[,;]/g, ' ');
            L.push('BEGIN:VEVENT', 'UID:sonic-' + i + '-' + due + '@opac', 'DTSTART;VALUE=DATE:' + due, 'DTEND;VALUE=DATE:' + due,
                'SUMMARY:Kembalikan: ' + title, 'BEGIN:VALARM', 'TRIGGER:-P1D', 'ACTION:DISPLAY', 'DESCRIPTION:Besok jatuh tempo', 'END:VALARM', 'END:VEVENT');
            n++;
        });
        L.push('END:VCALENDAR');
        if (!n) { if (window.toastr) toastr.info('Tidak ada pinjaman aktif.'); return; }
        var a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob([L.join('\r\n')], { type: 'text/calendar' }));
        a.download = 'jatuh-tempo.ics'; document.body.appendChild(a); a.click();
        setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 150);
        if (window.toastr) toastr.success('Kalender jatuh tempo diunduh (.ics)');
    });

    /* ===== F3: PENGINGAT WHATSAPP ===== */
    $(document).on('click', '#sonicWaBtn', function () {
        var rows = document.querySelectorAll('.sonic-loan-row[data-due]');
        var lines = [];
        rows.forEach(function (r) { var d = r.getAttribute('data-due'); if (d) lines.push('• ' + (r.getAttribute('data-title') || 'Buku') + ' — ' + d); });
        if (!lines.length) { if (window.toastr) toastr.info('Tidak ada pinjaman aktif.'); return; }
        window.open('https://wa.me/?text=' + encodeURIComponent('Pengingat pengembalian buku:\n' + lines.join('\n')), '_blank', 'noopener');
    });
});

/* ===== CINEMATIC MEMBER LOGIN (MISI 4) — hanya aktif di halaman login member ===== */
(function () {
    'use strict';
    function isMemberLoginPage() {
        var p = new URLSearchParams(window.location.search);
        return p.get('p') === 'member' && !p.get('sec') && !document.getElementById('sonicHoloCard');
    }
    document.addEventListener('DOMContentLoaded', function () {
        if (!isMemberLoginPage()) return;
        var frame = document.querySelector('.sonic-member-wrap .sonic-auth-frame');
        if (!frame) return;
        frame.classList.add('sonic-login-cinema');

        // Banner uplink
        var body = frame.querySelector('.sonic-auth-body');
        if (body) {
            var banner = document.createElement('div');
            banner.className = 'sonic-login-banner';
            banner.innerHTML = '<span class="t"><i class="fas fa-satellite-dish"></i> Member Portal // Secure Uplink</span>';
            body.insertBefore(banner, body.firstChild);
        }

        // Toggle show/hide password
        frame.querySelectorAll('input[type="password"]').forEach(function (pw) {
            if (pw.dataset.sonicPw) return;
            pw.dataset.sonicPw = '1';
            var wrap = document.createElement('span');
            wrap.className = 'sonic-pw-wrap';
            pw.parentNode.insertBefore(wrap, pw);
            wrap.appendChild(pw);
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'sonic-pw-toggle';
            btn.setAttribute('aria-label', 'Toggle password visibility');
            btn.innerHTML = '<i class="far fa-eye"></i>';
            wrap.appendChild(btn);
            btn.addEventListener('click', function () {
                var show = pw.type === 'password';
                pw.type = show ? 'text' : 'password';
                btn.innerHTML = show ? '<i class="far fa-eye-slash"></i>' : '<i class="far fa-eye"></i>';
                pw.focus();
            });
        });

        // Loading state saat submit
        var form = frame.querySelector('form');
        if (form) {
            form.addEventListener('submit', function () {
                var sb = form.querySelector('input[type="submit"],button[type="submit"]');
                if (sb) sb.classList.add('sonic-submit-loading');
            });
        }
    });
})();

/* ===== BATCH 6: KARTU DIGITAL ber-QR + TARGET BACA TAHUNAN ===== */
(function () {
    'use strict';

    /* Kartu digital: QR dari lib qrcode lokal (Batch 4). Fallback: tampilkan ID teks. */
        function initCardQr() { var card = document.getElementById('sonicHoloCard'); if (!card || card.getAttribute('data-qr-init') === '1') return;
        var id = card.getAttribute('data-member-id'); if (!id) return;
        var name = card.getAttribute('data-member-name') || '';
        var qrCell = document.getElementById('sonicHoloQr');
        var btn = document.getElementById('sonicCardQrBtn');
        function makeQr(cellSize) {
            if (typeof window.qrcode !== 'function') return null;
            try { var qr = window.qrcode(0, 'M'); qr.addData(id); qr.make(); return qr.createSvgTag(cellSize, 1); }
            catch (e) { return null; }
        }
        if (qrCell) { var svg = makeQr(3); if (svg) qrCell.innerHTML = svg; else qrCell.textContent = id; }
        function openModal() {
            var m = document.getElementById('sonicCardQrModal');
            if (!m) {
                m = document.createElement('div'); m.id = 'sonicCardQrModal'; m.className = 'sonic-qr-modal';
                m.innerHTML = '<div class="sonic-qr-modal-card"><button type="button" class="sonic-qr-modal-close" data-close>&times;</button>' +
                    '<div class="sonic-qr-modal-title"></div><div class="sonic-qr-modal-qr"></div>' +
                    '<div class="sonic-qr-modal-id"></div><div class="sonic-qr-modal-hint"></div></div>';
                document.body.appendChild(m);
                m.addEventListener('click', function (e) { if (e.target === m || e.target.hasAttribute('data-close')) m.classList.remove('show'); });
                document.addEventListener('keydown', function (e) { if (e.key === 'Escape') m.classList.remove('show'); });
            }
            m.querySelector('.sonic-qr-modal-title').textContent = name || 'Kartu Anggota';
            var big = makeQr(6);
            m.querySelector('.sonic-qr-modal-qr').innerHTML = big || ('<span class="sonic-qr-modal-fallback"></span>');
            if (!big) m.querySelector('.sonic-qr-modal-fallback').textContent = id;
            m.querySelector('.sonic-qr-modal-id').textContent = id;
            m.querySelector('.sonic-qr-modal-hint').textContent = big
                ? 'Scan QR ini di kiosk untuk check-in'
                : 'Lib QR belum dimuat (jalankan php tools/fetch_qr.php). Tunjukkan ID ini ke petugas.';
            m.classList.add('show');
        }
        if (btn) btn.addEventListener('click', openModal);
        if (qrCell) qrCell.addEventListener('click', openModal);
    }

    /* Target baca tahunan: progress dari data sirkulasi, target disimpan di perangkat (per anggota). */
    function initGoal() {
        var quest = document.getElementById('sonicReadingQuest'); if (!quest) return;
        var mid = quest.getAttribute('data-member-id') || 'guest';
        var done = parseInt(quest.getAttribute('data-year-count'), 10) || 0;
        var key = 'sonicReadingGoal_' + mid;
        var target = 12;
        try { var s = localStorage.getItem(key); if (s) { var v = parseInt(s, 10); if (v >= 1 && v <= 365) target = v; } } catch (e) {}
        var input = document.getElementById('sonicQuestInput');
        var targetEl = document.getElementById('sonicQuestTarget');
        var doneEl = document.getElementById('sonicQuestDone');
        var fill = document.getElementById('sonicQuestFill');
        function paint() {
            if (targetEl) targetEl.textContent = target;
            if (doneEl) doneEl.textContent = done;
            if (fill) fill.style.width = Math.min(100, Math.round(done / target * 100)) + '%';
            if (input) input.value = target;
        }
        paint();
        if (input) input.addEventListener('change', function () {
            var v = parseInt(input.value, 10);
            if (!(v >= 1 && v <= 365)) { input.value = target; return; }
            target = v; try { localStorage.setItem(key, String(target)); } catch (e) {}
            paint();
        });
    }

    function init() { initCardQr(); initGoal(); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();

;/* --- sonic-footer.js --- */
/**
 * SONIC FOOTER — Interactive Elements (FINAL)
 * Ringan: counter pakai requestAnimationFrame (bukan setInterval 16ms),
 * guard bila footer/IO tidak ada, hormati prefers-reduced-motion.
 */
jQuery(function ($) {
    'use strict';

    var statsAnimated = false;
    var $stats = $('.sonic-stat-number');
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function animateStats() {
        if (statsAnimated) return;
        statsAnimated = true;
        $stats.each(function () {
            var el = this;
            var target = parseInt(el.getAttribute('data-target'), 10) || 0;
            if (reduceMotion || target <= 0) { el.textContent = target.toLocaleString(); return; }
            var start = null, duration = 1600;
            function step(ts) {
                if (start === null) start = ts;
                var p = Math.min(1, (ts - start) / duration);
                var eased = 1 - Math.pow(1 - p, 3);
                el.textContent = Math.floor(target * eased).toLocaleString();
                if (p < 1) requestAnimationFrame(step);
            }
            requestAnimationFrame(step);
        });
    }

    var $footer = $('#sonicFooter');
    if ($footer.length && 'IntersectionObserver' in window) {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) { animateStats(); observer.disconnect(); }
            });
        }, { threshold: 0.25 });
        observer.observe($footer[0]);
    } else {
        animateStats();
    }

    // Smooth scroll hanya untuk anchor yang benar-benar ada
    $('.sonic-footer-links a').on('click', function (e) {
        var href = $(this).attr('href');
        if (href && href.charAt(0) === '#') {
            var $target = $(href);
            if ($target.length) {
                e.preventDefault();
                $('html, body').animate({ scrollTop: $target.offset().top - 100 }, 600);
            }
        }
    });

    $('.sonic-search-box input').on('focus', function () {
        $(this).closest('.sonic-search-box').addClass('focused');
    }).on('blur', function () {
        $(this).closest('.sonic-search-box').removeClass('focused');
    });
});

/* ===== BATCH 12 — Dock widget ke footer (di bawah tombol sosmed).
   Tanya Pustakawan + Scholar dock dipindah ke kolom brand footer sehingga
   hanya terlihat saat scroll mencapai footer (mirip back-to-top). ===== */
(function () {
    'use strict';
    function relocate() {
        if (document.getElementById('sonicFooterWidgets')) return;
        var brand = document.querySelector('.sonic-footer-brand');
        if (!brand) return;
        var social = document.querySelector('.sonic-social-links');
        var box = document.createElement('div');
        box.className = 'sonic-footer-widgets'; box.id = 'sonicFooterWidgets';
        if (social && social.parentNode === brand) social.parentNode.insertBefore(box, social.nextSibling);
        else brand.appendChild(box);
        function pin(n) { if (!n) return;
            n.style.setProperty('position', 'static', 'important');
            n.style.setProperty('bottom', 'auto', 'important');
            n.style.setProperty('left', 'auto', 'important');
            n.style.setProperty('right', 'auto', 'important');
            n.style.setProperty('top', 'auto', 'important');
            n.style.setProperty('transform', 'none', 'important');
        }
        var dock = document.querySelector('.sonic-scholar-dock');
        if (dock) { pin(dock); dock.style.setProperty('opacity', '1', 'important'); dock.style.setProperty('pointer-events', 'auto', 'important'); dock.dataset.inFooter = '1'; box.appendChild(dock); }
        var ask = document.getElementById('sonicAsk');
        if (ask) { pin(ask); box.appendChild(ask); pin(document.getElementById('sonicAskFab')); pin(document.getElementById('sonicAskPanel')); }
        document.body.classList.add('sonic-widgets-in-footer');
    }
    if (document.readyState === 'complete') relocate();
    else window.addEventListener('load', relocate);
})();

;/* --- sonic-librarian.js --- */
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

;/* --- sonic-info.js --- */
/**
 * SONIC INFO DECK — Auto-enhance Library Information page
 * Inject icons ke heading, wrap contact info jadi grid cards
 */
jQuery(function($) {
    'use strict';
    
    var $deck = $('#sonicInfoDeck');
    if (!$deck.length) return;
    
    var $inner = $deck.find('.sonic-info-deck-inner');
    
    // ===== 1. Inject icons ke setiap heading berdasarkan keyword =====
    $inner.find('h1, h2, h3').each(function() {
        var text = $(this).text().toLowerCase();
        var iconClass = 'fas fa-info-circle';
        
        if (text.includes('contact') || text.includes('kontak')) {
            iconClass = 'fas fa-address-card';
        } else if (text.includes('opening') || text.includes('hours') || text.includes('jam')) {
            iconClass = 'far fa-clock';
        } else if (text.includes('collection') || text.includes('koleksi')) {
            iconClass = 'fas fa-book-open';
        } else if (text.includes('member') || text.includes('anggota')) {
            iconClass = 'fas fa-id-card';
        } else if (text.includes('rule') || text.includes('aturan') || text.includes('regulation')) {
            iconClass = 'fas fa-gavel';
        } else if (text.includes('service') || text.includes('layanan')) {
            iconClass = 'fas fa-concierge-bell';
        } else if (text.includes('fee') || text.includes('biaya') || text.includes('denda')) {
            iconClass = 'fas fa-coins';
        } else if (text.includes('location') || text.includes('lokasi') || text.includes('map')) {
            iconClass = 'fas fa-map-marked-alt';
        } else if (text.includes('history') || text.includes('sejarah')) {
            iconClass = 'fas fa-landmark';
        } else if (text.includes('vision') || text.includes('visi') || text.includes('misi')) {
            iconClass = 'fas fa-eye';
        }
        
        // Inject icon sebelum text heading
        if (!$(this).find('.sonic-section-icon').length) {
            $(this).prepend('<span class="sonic-section-icon"><i class="' + iconClass + '"></i></span>');
        }
    });
    
    // ===== 2. Wrap Contact Information jadi grid cards =====
    // Cari heading "Contact Information" lalu bungkus isinya
    $inner.find('h1, h2, h3').each(function() {
        var text = $(this).text().toLowerCase();
        if (text.includes('contact') || text.includes('kontak')) {
            var $heading = $(this);
            var $cards = $();
            var $next = $heading.next();
            
            // Kumpulkan semua elemen sampai heading berikutnya
            while ($next.length && !$next.is('h1, h2, h3')) {
                $cards = $cards.add($next);
                $next = $next.next();
            }
            
            if ($cards.length > 0) {
                $cards.wrapAll('<div class="sonic-contact-grid"></div>');
            }
        }
    });
    
    // ===== 3. Style individual contact fields jadi cards =====
    $inner.find('.sonic-contact-grid p').each(function() {
        var $p = $(this);
        var text = $p.text().toLowerCase();
        var icon = 'fas fa-info-circle';
        
        if (text.includes('address') || text.includes('alamat')) {
            icon = 'fas fa-map-marker-alt';
        } else if (text.includes('phone') || text.includes('telepon') || text.includes('nomor')) {
            icon = 'fas fa-phone-alt';
        } else if (text.includes('fax')) {
            icon = 'fas fa-fax';
        } else if (text.includes('email') || text.includes('surel') || text.includes('@')) {
            icon = 'fas fa-envelope';
        } else if (text.includes('web') || text.includes('website') || text.includes('url')) {
            icon = 'fas fa-globe';
        }
        
        // Inject icon ke strong label
        $p.find('strong, b').each(function() {
            if (!$(this).find('i').length) {
                $(this).prepend('<i class="' + icon + '" style="margin-right:0.5rem;"></i>');
            }
        });
    });
    
    // ===== 4. Wrap Opening Hours jadi timeline =====
    $inner.find('h1, h2, h3').each(function() {
        var text = $(this).text().toLowerCase();
        if (text.includes('opening') || text.includes('hours') || text.includes('jam')) {
            var $heading = $(this);
            var $hours = $();
            var $next = $heading.next();
            
            while ($next.length && !$next.is('h1, h2, h3')) {
                $hours = $hours.add($next);
                $next = $next.next();
            }
            
            if ($hours.length > 0) {
                $hours.wrapAll('<div class="sonic-hours-timeline"></div>');
            }
        }
    });
    
    // ===== 5. Inject icon ke hari di Opening Hours =====
    $inner.find('.sonic-hours-timeline p strong, .sonic-hours-timeline p b').each(function() {
        var text = $(this).text().toLowerCase();
        var icon = 'far fa-calendar';
        
        if (text.includes('monday') || text.includes('senin')) icon = 'fas fa-calendar-day';
        else if (text.includes('saturday') || text.includes('sabtu')) icon = 'fas fa-calendar-week';
        else if (text.includes('sunday') || text.includes('minggu') || text.includes('ahad')) icon = 'fas fa-calendar-check';
        else if (text.includes('friday') || text.includes('jumat')) icon = 'fas fa-mosque';
        
        if (!$(this).find('i').length) {
            $(this).prepend('<i class="' + icon + '" style="margin-right:0.5rem;"></i>');
        }
    });
    
    // ===== 6. Collections & Membership cards =====
    $inner.find('h1, h2, h3').each(function() {
        var text = $(this).text().toLowerCase();
        if (text.includes('collection') || text.includes('koleksi') || 
            text.includes('member') || text.includes('anggota')) {
            var $heading = $(this);
            var $next = $heading.next('p');
            if ($next.length && !$next.find('.sonic-info-card').length) {
                $next.addClass('sonic-info-card');
            }
        }
    });
    
    if (window.SONIC_DEBUG) console.log('%c SONIC Info Deck Enhanced', 'color: #2c83a0; font-size: 14px; font-weight: bold;');
});

;/* --- sonic-particles.js --- */
/**
 * SONIC OPAC — Floating Particles (configurable via Kustomisasi)
 * window.SONIC_CFG.particle: books | stars | bolts | mixed | none
 */
(function () {
    'use strict';
    var CFG = window.SONIC_CFG || {};
    var PTYPE = CFG.particle || 'books';
    if (PTYPE === 'none') return;

    var REDUCED = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ===== LAYER CANVAS ===== */
    var canvas = document.createElement('canvas');
    canvas.id = 'sonicParticles';
    canvas.setAttribute('aria-hidden', 'true');
    document.body.insertBefore(canvas, document.body.firstChild);
    var ctx = canvas.getContext('2d');

    var PALETTE = {
        books: ['#2c83a0', '#ff9600', '#7a5cff', '#3d4750'],
        stars: ['#ffd700', '#2c83a0', '#ffffff', '#ff9600'],
        bolts: ['#2c83a0', '#ffe600', '#ff9600', '#3d4750'],
        mixed: ['#2c83a0', '#ff9600', '#ffd700', '#7a5cff']
    }[PTYPE] || ['#2c83a0', '#ff9600', '#7a5cff', '#3d4750'];
    var TYPES = {
        books: ['page', 'page', 'page', 'book', 'bookopen'],
        stars: ['star', 'star', 'star', 'spark'],
        bolts: ['bolt', 'bolt', 'spark'],
        mixed: ['page', 'book', 'star', 'bolt', 'bookopen']
    }[PTYPE] || ['page', 'page', 'book'];
    var SIZES = [16, 22, 30, 40];

    function rgba(hex, a) {
        var n = parseInt(hex.slice(1), 16);
        return 'rgba(' + (n >> 16 & 255) + ',' + (n >> 8 & 255) + ',' + (n & 255) + ',' + a + ')';
    }

    /* ===== SPRITE PRE-RENDER (glow baked-in => performa tinggi) ===== */
    function makeSprite(type, color, s) {
        var dim = Math.ceil(s * 2);
        var c = document.createElement('canvas');
        c.width = dim; c.height = dim;
        var g = c.getContext('2d');
        g.translate(dim / 2, dim / 2);
        g.strokeStyle = color; g.fillStyle = color;
        g.lineJoin = 'round'; g.lineCap = 'round';
        g.shadowColor = color; g.shadowBlur = s * 0.5;
        g.lineWidth = Math.max(1.1, s * 0.07);

        if (type === 'page') {
            var w = s * 0.78, h = s * 1.0, f = s * 0.26;
            g.beginPath();
            g.moveTo(-w / 2, -h / 2); g.lineTo(w / 2 - f, -h / 2); g.lineTo(w / 2, -h / 2 + f);
            g.lineTo(w / 2, h / 2); g.lineTo(-w / 2, h / 2); g.closePath();
            g.save(); g.globalAlpha = 0.12; g.fill(); g.restore();
            g.stroke();
            g.beginPath();
            g.moveTo(w / 2 - f, -h / 2); g.lineTo(w / 2 - f, -h / 2 + f); g.lineTo(w / 2, -h / 2 + f);
            g.stroke();
            g.save(); g.shadowBlur = s * 0.2; g.globalAlpha = 0.8; g.lineWidth = Math.max(1, s * 0.05);
            for (var i = 0; i < 3; i++) {
                var ly = -h / 2 + f + s * 0.22 + i * s * 0.2;
                g.beginPath();
                g.moveTo(-w / 2 + s * 0.14, ly);
                g.lineTo(w / 2 - s * 0.14 - (i === 2 ? s * 0.22 : 0), ly);
                g.stroke();
            }
            g.restore();
        } else if (type === 'book') {
            var bw = s * 0.82, bh = s * 0.62;
            g.beginPath();
            if (g.roundRect) g.roundRect(-bw / 2, -bh / 2, bw, bh, s * 0.08);
            else g.rect(-bw / 2, -bh / 2, bw, bh);
            g.save(); g.globalAlpha = 0.12; g.fill(); g.restore();
            g.stroke();
            g.beginPath(); g.moveTo(-bw / 2 + s * 0.16, -bh / 2); g.lineTo(-bw / 2 + s * 0.16, bh / 2); g.stroke();
            g.save(); g.globalAlpha = 0.8; g.shadowBlur = s * 0.2;
            g.beginPath(); g.moveTo(-bw / 2 + s * 0.3, -bh / 2 + s * 0.16); g.lineTo(bw / 2 - s * 0.14, -bh / 2 + s * 0.16); g.stroke();
            g.restore();
        } else if (type === 'bookopen') {
            var ow = s * 0.5, oh = s * 0.42;
            g.beginPath();
            g.moveTo(0, -oh * 0.35);
            g.quadraticCurveTo(-ow * 0.55, -oh, -ow, -oh * 0.75);
            g.lineTo(-ow, oh * 0.55);
            g.quadraticCurveTo(-ow * 0.5, oh * 0.3, 0, oh * 0.65);
            g.quadraticCurveTo(ow * 0.5, oh * 0.3, ow, oh * 0.55);
            g.lineTo(ow, -oh * 0.75);
            g.quadraticCurveTo(ow * 0.55, -oh, 0, -oh * 0.35);
            g.closePath();
            g.save(); g.globalAlpha = 0.12; g.fill(); g.restore();
            g.stroke();
            g.beginPath(); g.moveTo(0, -oh * 0.35); g.lineTo(0, oh * 0.65); g.stroke();
        } else if (type === 'star') {
            var R = s * 0.5, r2 = s * 0.22, pts = [];
            for (var k = 0; k < 10; k++) {
                var ang = -Math.PI / 2 + k * Math.PI / 5, rad = (k % 2 === 0) ? R : r2;
                pts.push([Math.cos(ang) * rad, Math.sin(ang) * rad]);
            }
            g.beginPath(); g.moveTo(pts[0][0], pts[0][1]);
            for (var k2 = 1; k2 < 10; k2++) g.lineTo(pts[k2][0], pts[k2][1]);
            g.closePath();
            g.save(); g.globalAlpha = 0.15; g.fill(); g.restore(); g.stroke();
        } else if (type === 'bolt') {
            var u = s / 20;
            g.beginPath();
            g.moveTo(2 * u, -10 * u); g.lineTo(-4 * u, 1 * u); g.lineTo(0, 1 * u);
            g.lineTo(-2 * u, 10 * u); g.lineTo(4 * u, -1 * u); g.lineTo(0, -1 * u); g.closePath();
            g.save(); g.globalAlpha = 0.15; g.fill(); g.restore(); g.stroke();
        } else { /* spark */
            var L = s * 0.5;
            g.beginPath(); g.moveTo(0, -L); g.lineTo(0, L); g.moveTo(-L, 0); g.lineTo(L, 0); g.stroke();
            g.save(); g.globalAlpha = 0.6;
            g.beginPath(); g.moveTo(-L * 0.5, -L * 0.5); g.lineTo(L * 0.5, L * 0.5);
            g.moveTo(L * 0.5, -L * 0.5); g.lineTo(-L * 0.5, L * 0.5); g.stroke();
            g.restore();
        }
        return c;
    }

    function makeGlint(color, s) {
        var dim = Math.ceil(s * 4), c = document.createElement('canvas');
        c.width = c.height = dim;
        var g = c.getContext('2d'), r = dim / 2;
        var grad = g.createRadialGradient(r, r, 0, r, r, r);
        grad.addColorStop(0, rgba(color, 0.9));
        grad.addColorStop(0.3, rgba(color, 0.35));
        grad.addColorStop(1, rgba(color, 0));
        g.fillStyle = grad;
        g.fillRect(0, 0, dim, dim);
        return c;
    }

    /* ===== STATE ===== */
    var W = 0, H = 0, DPR = 1, parts = [], glints = [];
    var scrollY = window.scrollY || 0;
    var mx = 0, my = 0, tmx = 0, tmy = 0;

    function targetCount() { return Math.max(14, Math.min(40, Math.round((W * H) / 42000))); }

    function makePart() {
        var z = 0.45 + Math.random() * 0.75;
        var si = z < 0.68 ? 0 : (z < 0.88 ? 1 : (z < 1.05 ? 2 : 3));
        var ci = Math.random() < 0.55 ? 0 : (Math.random() < 0.6 ? 3 : (Math.random() < 0.5 ? 1 : 2));
        return {
            sp: makeSprite(TYPES[Math.floor(Math.random() * TYPES.length)], PALETTE[ci], SIZES[si]),
            x: Math.random() * W, y: Math.random() * (H + 160) - 80, z: z,
            vy: 6 + Math.random() * 14,
            swA: 12 + Math.random() * 30, swF: 0.25 + Math.random() * 0.5,
            flF: 0.5 + Math.random() * 0.9,
            ph: Math.random() * Math.PI * 2, ph2: Math.random() * Math.PI * 2,
            rot: (Math.random() - 0.5) * 0.9, vr: (Math.random() - 0.5) * 0.25,
            al: 0.10 + z * 0.14
        };
    }

    function makeGlintP() {
        var ci = Math.random() < 0.6 ? 0 : 1;
        return {
            sp: makeGlint(PALETTE[ci], 3 + Math.random() * 3),
            x: Math.random() * W, y: Math.random() * H,
            z: 0.4 + Math.random() * 0.8,
            vy: 4 + Math.random() * 8,
            ph: Math.random() * 6.28,
            tw: 0.6 + Math.random() * 1.6
        };
    }

    function resize() {
        DPR = Math.min(2, window.devicePixelRatio || 1);
        W = window.innerWidth; H = window.innerHeight;
        canvas.width = W * DPR; canvas.height = H * DPR;
        canvas.style.width = W + 'px'; canvas.style.height = H + 'px';
        ctx.setTransform(DPR, 0, 0, DPR, 0, 0);
        var n = targetCount(), gn = Math.round(n * 0.7);
        while (parts.length < n) parts.push(makePart());
        if (parts.length > n) parts.length = n;
        while (glints.length < gn) glints.push(makeGlintP());
        if (glints.length > gn) glints.length = gn;
    }

    /* ===== RENDER LOOP ===== */
    var last = 0;
    function draw(t) {
        ctx.clearRect(0, 0, W, H);
        var i, p, m = 90, span = H + 2 * m;
        for (i = 0; i < parts.length; i++) {
            p = parts[i];
            var yy = p.y - scrollY * 0.10 * p.z;
            yy = (((yy + m) % span) + span) % span - m;
            var xx = p.x + Math.sin(t * p.swF + p.ph) * p.swA + mx * 14 * p.z;
            yy = yy + my * 10 * p.z;
            var sc = 0.4 + 0.6 * Math.abs(Math.sin(t * p.flF + p.ph2));
            var a = p.al * (0.8 + 0.2 * Math.sin(t * 0.9 + p.ph));
            ctx.save();
            ctx.translate(xx, yy);
            ctx.rotate(p.rot + Math.sin(t * p.flF * 0.7 + p.ph) * 0.25);
            ctx.scale(sc, 1);
            ctx.globalAlpha = a;
            ctx.drawImage(p.sp, -p.sp.width / 2, -p.sp.height / 2);
            ctx.restore();
        }
        for (i = 0; i < glints.length; i++) {
            p = glints[i];
            var gy = (((p.y - scrollY * 0.06 * p.z + m) % span) + span) % span - m;
            var tw = Math.sin(t * p.tw + p.ph);
            ctx.globalAlpha = 0.18 + 0.4 * Math.max(0, tw);
            var gs = 0.7 + 0.3 * tw;
            ctx.drawImage(p.sp, p.x + mx * 8 * p.z - p.sp.width / 2 * gs, gy - p.sp.height / 2 * gs, p.sp.width * gs, p.sp.height * gs);
        }
        ctx.globalAlpha = 1;
    }

    function frame(ts) {
        var t = ts / 1000;
        var dt = Math.min(0.05, (t - last) || 0.016);
        last = t;
        mx += (tmx - mx) * 0.04; my += (tmy - my) * 0.04;
        for (var i = 0; i < parts.length; i++) {
            parts[i].y -= parts[i].vy * parts[i].z * dt;
            parts[i].rot += parts[i].vr * dt;
            if (parts[i].y < -90) { parts[i].y = H + 90; parts[i].x = Math.random() * W; }
        }
        for (var j = 0; j < glints.length; j++) {
            glints[j].y -= glints[j].vy * glints[j].z * dt;
            if (glints[j].y < -40) { glints[j].y = H + 40; glints[j].x = Math.random() * W; }
        }
        draw(t);
        if (!document.hidden) requestAnimationFrame(frame);
    }
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden && !REDUCED) { last = 0; requestAnimationFrame(frame); }
    });

    /* ===== EVENTS ===== */
    window.addEventListener('scroll', function () { scrollY = window.scrollY || 0; }, { passive: true });
    window.addEventListener('mousemove', function (e) {
        tmx = (e.clientX / W - 0.5) * 2; tmy = (e.clientY / H - 0.5) * 2;
    }, { passive: true });
    window.addEventListener('resize', resize);

    function start() {
        resize();
        canvas.classList.add('on');
        if (REDUCED) { draw(1); return; }
        requestAnimationFrame(frame);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();

;/* --- sonic-detail.js --- */
/**
 * SONIC OPAC — Detail Record Revolution (FINAL — BATCH 4)
 * Modul 1: 3D Book, Tabs, Citations+Export, Cover, Micro-interactions.
 * Modul 2 (Fase 3): Zoom, QR, Reader, Copy Call, Reviews.
 * BATCH 4: token ulasan rotasi Tahan form.reset() (fix submit ke-2 = 403),
 *          selector token tanpa hash hardcode, guard respons JSON, QR lokal otomatis.
 * KEAMANAN: K4 (pdfjs 4.x ESM + isEvalSupported:false), S7 (QR lokal-saja),
 *           F2 (hapus ulasan sendiri / laporkan ulasan orang).
 * FUNGSIONAL: T4 (flipbook single-fetch — hapus rantai unduh ganda).
 */
(function () {
    'use strict';
    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var hoverCapable = window.matchMedia && window.matchMedia('(hover: hover)').matches;
    function $(s, c) { return (c || document).querySelector(s); }
    function $all(s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); }
    function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }
    function raf(fn) { var t = false, args; return function () { args = arguments; if (!t) { t = true; requestAnimationFrame(function () { t = false; fn.apply(null, args); }); } }; }

    var toastEl = $('#copyToast'), toastText = $('#copyToastText'), toastTimer = null;
    function toast(msg) { if (toastEl && toastText) { toastText.textContent = msg; toastEl.classList.add('show'); clearTimeout(toastTimer); toastTimer = setTimeout(function () { toastEl.classList.remove('show'); }, 2500); } else if (window.toastr) toastr.success(msg); }
    function copyText(text) {
        function fb() { var ta = document.createElement('textarea'); ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0'; document.body.appendChild(ta); ta.select(); try { document.execCommand('copy'); toast('Teks disalin ke clipboard!'); } catch (e) {} document.body.removeChild(ta); }
        if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(text).then(function () { toast('Teks disalin ke clipboard!'); }, fb); else fb();
    }

    function enhanceCover() {
        var book = $('#sonicBook3D'); if (!book) return;
        var img = book.querySelector('img'); if (!img || img.dataset.sonicCover) return;
        img.dataset.sonicCover = '1'; img.classList.add('sonic-cover-img');
        img.setAttribute('loading', 'eager'); img.setAttribute('decoding', 'async'); img.setAttribute('fetchpriority', 'high');
        var sk = document.createElement('div'); sk.className = 'sonic-cover-skeleton'; sk.innerHTML = '<i class="fas fa-book"></i>'; book.appendChild(sk);
        var done = false;
        function ready() { if (done) return; done = true; img.classList.add('ready'); sk.classList.add('hide'); setTimeout(function () { if (sk.parentNode) sk.parentNode.removeChild(sk); }, 500); }
        if (img.complete && img.naturalWidth > 0) ready();
        else { img.addEventListener('load', ready, { once: true }); img.addEventListener('error', function () { if (!/image\.png/.test(img.src)) img.src = './images/default/image.png'; ready(); }, { once: true }); setTimeout(ready, 6000); }
    }

    function initBook() {
        var book = $('#sonicBook3D'); if (!book) return;
        var inner = $('.sonic-book-3d-inner', book); if (!inner) return;
        var dragging = false, sx = 0, sy = 0, cx = -20, cy = 5, rect = null;
        var write = raf(function (t) { inner.style.transform = t; });
        function getRect() { if (!rect) rect = book.getBoundingClientRect(); return rect; }
        window.addEventListener('resize', function () { rect = null; }, { passive: true });
        window.addEventListener('scroll', function () { rect = null; }, { passive: true });
        book.addEventListener('pointerenter', function () { rect = book.getBoundingClientRect(); });
        book.addEventListener('pointermove', function (e) {
            if (dragging) { cx = clamp(cx + (e.clientX - sx) * 0.3, -60, 60); cy = clamp(cy - (e.clientY - sy) * 0.3, -30, 30); sx = e.clientX; sy = e.clientY; write('rotateY(' + cx + 'deg) rotateX(' + cy + 'deg)'); }
            else if (hoverCapable && !reduced) { var r = getRect(); var x = (e.clientX - r.left) / r.width - 0.5, y = (e.clientY - r.top) / r.height - 0.5; write('rotateY(' + (x * 40 - 20) + 'deg) rotateX(' + (-y * 30 + 5) + 'deg)'); }
        });
        book.addEventListener('pointerdown', function (e) { dragging = true; sx = e.clientX; sy = e.clientY; book.classList.add('grabbing'); if (book.setPointerCapture) book.setPointerCapture(e.pointerId); });
        function endDrag(e) { dragging = false; book.classList.remove('grabbing'); if (book.releasePointerCapture && e.pointerId != null) { try { book.releasePointerCapture(e.pointerId); } catch (err) {} } }
        book.addEventListener('pointerup', endDrag); book.addEventListener('pointercancel', endDrag);
        book.addEventListener('pointerleave', function () { if (!dragging) write('rotateY(-20deg) rotateX(5deg)'); });
    }

    function initTabs() {
        var list = $('.sonic-detail-tabs'); if (!list) return;
        var tabs = $all('.sonic-tab', list), panels = $all('.sonic-tab-panel');
        list.setAttribute('role', 'tablist');
        function activate(tab) {
            var target = tab.getAttribute('data-tab');
            tabs.forEach(function (t) { t.classList.remove('active'); t.setAttribute('aria-selected', 'false'); t.tabIndex = -1; });
            panels.forEach(function (p) { p.classList.remove('active'); });
            tab.classList.add('active'); tab.setAttribute('aria-selected', 'true'); tab.tabIndex = 0;
            var panel = $('#tab-' + target); if (panel) panel.classList.add('active');
        }
        tabs.forEach(function (tab) {
            var target = tab.getAttribute('data-tab');
            tab.setAttribute('role', 'tab'); tab.id = 'sonic-tab-' + target;
            tab.setAttribute('aria-controls', 'tab-' + target);
            tab.setAttribute('aria-selected', tab.classList.contains('active') ? 'true' : 'false');
            tab.tabIndex = tab.classList.contains('active') ? 0 : -1;
            var panel = $('#tab-' + target); if (panel) { panel.setAttribute('role', 'tabpanel'); panel.setAttribute('aria-labelledby', tab.id); }
            tab.addEventListener('click', function () { activate(tab); });
            tab.addEventListener('keydown', function (e) {
                var idx = tabs.indexOf(tab), n = null;
                if (e.key === 'ArrowRight') n = (idx + 1) % tabs.length; else if (e.key === 'ArrowLeft') n = (idx - 1 + tabs.length) % tabs.length; else if (e.key === 'Home') n = 0; else if (e.key === 'End') n = tabs.length - 1;
                if (n !== null) { e.preventDefault(); tabs[n].focus(); activate(tabs[n]); }
            });
        });
        function applyHash() { var h = (window.location.hash || '').replace('#', ''); var map = { attachment: 'digital', comment: 'comments' }; if (map[h]) { var btn = $('.sonic-tab[data-tab="' + map[h] + '"]'); if (btn) activate(btn); } }
        window.addEventListener('load', applyHash); window.addEventListener('hashchange', applyHash);
    }

    function initCitations() {
        document.addEventListener('click', function (e) {
            var copyBtn = e.target.closest ? e.target.closest('.sonic-cite-copy') : null;
            if (copyBtn) { var body = $('#citation-' + copyBtn.getAttribute('data-style').toLowerCase()); if (body) copyText(body.textContent || body.innerText); return; }
            if (e.target.closest && e.target.closest('#copyAllCitations')) {
                var all = []; $all('.sonic-citation-card').forEach(function (card) { var s = $('.sonic-citation-style', card), b = $('.sonic-citation-body', card); if (s && b) all.push(s.textContent + ':\n' + (b.textContent || b.innerText)); });
                if (all.length) copyText(all.join('\n\n')); return;
            }
            var exp = e.target.closest ? e.target.closest('[data-export]') : null;
            if (exp) exportCite(exp.getAttribute('data-export'));
        });
    }
    function exportCite(type) {
        var el = $('#sonicCiteData'); if (!el) return;
        var d; try { d = JSON.parse(el.textContent); } catch (e) { return; }
        function buildRIS() { var L = ['TY  - BOOK']; (d.authors || []).forEach(function (a) { L.push('AU  - ' + a); }); L.push('TI  - ' + d.title); if (d.edition) L.push('ET  - ' + d.edition); if (d.place) L.push('CY  - ' + d.place); if (d.publisher) L.push('PB  - ' + d.publisher); if (d.year) L.push('PY  - ' + d.year); if (d.isbn) L.push('SN  - ' + d.isbn); L.push('UR  - ' + d.url, 'ER  - '); return L.join('\r\n'); }
        function bibKey() { var a = (d.authors && d.authors[0]) ? d.authors[0].split(' ').pop() : 'anon'; return ((a + (d.year || '')).replace(/[^a-zA-Z0-9]/g, '').toLowerCase()) || 'book'; }
        function buildBib() { var L = ['@book{' + bibKey() + ',']; L.push('  title     = {' + d.title + '},'); if (d.authors && d.authors.length) L.push('  author    = {' + d.authors.join(' and ') + '},'); if (d.year) L.push('  year      = {' + d.year + '},'); if (d.publisher) L.push('  publisher = {' + d.publisher + '},'); if (d.place) L.push('  address   = {' + d.place + '},'); if (d.edition) L.push('  edition   = {' + d.edition + '},'); if (d.isbn) L.push('  isbn      = {' + d.isbn + '},'); L.push('  url       = {' + d.url + '}', '}'); return L.join('\n'); }
        function buildEN() { var L = ['%0 Book']; (d.authors || []).forEach(function (a) { L.push('%A ' + a); }); L.push('%T ' + d.title); if (d.edition) L.push('%E ' + d.edition); if (d.place) L.push('%C ' + d.place); if (d.publisher) L.push('%I ' + d.publisher); if (d.year) L.push('%D ' + d.year); if (d.isbn) L.push('%@ ' + d.isbn); L.push('%U ' + d.url); return L.join('\r\n'); }
        function download(name, content, mime) { var blob = new Blob([content], { type: (mime || 'text/plain') + ';charset=utf-8' }); var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = name; document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 150); }
        var base = 'sonic-' + (d.id || 'book');
        if (type === 'ris') { download(base + '.ris', buildRIS(), 'application/x-research-info-systems'); toast('RIS diunduh — siap impor ke Mendeley/Zotero'); }
        else if (type === 'bibtex') { download(base + '.bib', buildBib(), 'application/x-bibtex'); toast('BibTeX diunduh — siap dipakai di LaTeX'); }
        else if (type === 'endnote') { download(base + '.enw', buildEN(), 'application/x-endnote-refer'); toast('EndNote diunduh — siap impor ke EndNote'); }
    }

    function initHeart() {
        var btn = $('#bookmarkBtn'), burst = $('#heartBurst'); if (!btn || !burst || reduced) return;
        btn.addEventListener('click', function (e) {
            if (!btn.classList.contains('active')) return;
            burst.style.left = e.clientX + 'px'; burst.style.top = e.clientY + 'px';
            for (var i = 0; i < 12; i++) { var h = document.createElement('div'); h.className = 'heart-particle'; h.innerHTML = '<svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor" aria-hidden="true"><path d="M12 21s-7.5-4.9-9.5-9C1 8.5 3 5 6.5 5c2 0 3.5 1 5.5 3 2-2 3.5-3 5.5-3C21 5 23 8.5 21.5 12c-2 4.1-9.5 9-9.5 9z"/></svg>'; var ang = (i / 12) * Math.PI * 2, dist = 60 + Math.random() * 40; h.style.setProperty('--tx', Math.cos(ang) * dist + 'px'); h.style.setProperty('--ty', Math.sin(ang) * dist + 'px'); burst.appendChild(h); setTimeout(function (n) { return function () { if (n.parentNode) n.parentNode.removeChild(n); }; }(h), 1000); }
        });
    }
    function initSpotlight() {
        if (!hoverCapable || reduced) return;
        $all('.sonic-info-block').forEach(function (block) {
            var move = raf(function (e) { var r = block.getBoundingClientRect(); block.style.setProperty('--mx', ((e.clientX - r.left) / r.width) * 100 + '%'); block.style.setProperty('--my', ((e.clientY - r.top) / r.height) * 100 + '%'); });
            block.addEventListener('mouseenter', function () { block.classList.add('spotlight'); });
            block.addEventListener('mousemove', move);
            block.addEventListener('mouseleave', function () { block.classList.remove('spotlight'); });
        });
    }

    function boot() { enhanceCover(); initBook(); initTabs(); initCitations(); initHeart(); initSpotlight(); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();

/* ===== MODUL 2 — FASE 3: Zoom, QR, Reader, Copy Call, Reviews (BATCH 4 + KEAMANAN) ===== */
(function () {
    'use strict';
    function $(s, c) { return (c || document).querySelector(s); }
    function $all(s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); }
    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
    function base() { if (window.SONIC_CFG && window.SONIC_CFG.base) return window.SONIC_CFG.base; var l = $('link[href*="sonic-base.css"]'); return l ? l.href.replace(/assets\/css\/sonic-base\.css.*$/, '') : 'template/sonic/'; }

    var toastTimer2 = null;
    function toast(m) { var t = $('#copyToast'), x = $('#copyToastText'); if (t && x) { x.textContent = m; t.classList.add('show'); clearTimeout(toastTimer2); toastTimer2 = setTimeout(function () { t.classList.remove('show'); }, 2200); } else if (window.toastr) toastr.success(m); }
    function copy(text) {
        function fb() { var ta = document.createElement('textarea'); ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0'; document.body.appendChild(ta); ta.select(); try { document.execCommand('copy'); toast('Disalin!'); } catch (e) {} document.body.removeChild(ta); }
        if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(text).then(function () { toast('Disalin!'); }, fb); else fb();
    }

    var escBound = false;
    function modal(id, html) {
        var m = document.getElementById(id);
        if (!m) {
            m = document.createElement('div'); m.id = id; m.className = 'sonic-modal';
            m.innerHTML = '<div class="sonic-terminal sonic-terminal-wide"><div class="sonic-terminal-head"><span class="sonic-dot r"></span><span class="sonic-dot y"></span><span class="sonic-dot g"></span><span class="sonic-terminal-title"></span><button type="button" class="sonic-terminal-close" data-close>&times;</button></div><div class="sonic-terminal-body"></div></div>';
            document.body.appendChild(m);
            m.addEventListener('click', function (e) { if (e.target === m || e.target.hasAttribute('data-close')) m.classList.remove('active'); });
        }
        if (!escBound) { escBound = true; document.addEventListener('keydown', function (e) { if (e.key === 'Escape') $all('.sonic-modal.active').forEach(function (x) { x.classList.remove('active'); }); }); }
        m.querySelector('.sonic-terminal-title').textContent = id;
        m.querySelector('.sonic-terminal-body').innerHTML = html;
        m.classList.add('active'); return m;
    }

    function initZoom() { var b = $('#sonicZoomBtn'); if (!b) return; b.addEventListener('click', function () { modal('sonicZoomModal', '<div class="sonic-zoom-wrap"><img src="' + esc(b.getAttribute('data-large')) + '" alt="cover"></div>'); }); }

    function initQr() {
        var b = $('#sonicQrBtn'); if (!b) return;
        b.addEventListener('click', function () {
            var url = b.getAttribute('data-url') || window.location.href;
            var html = null;
            /* QR lokal otomatis bila assets/plugin/qrcode/qrcode.min.js dimuat (lihat footer + tools/fetch_qr.php). */
            if (typeof window.qrcode === 'function') {
                try {
                    var qr = window.qrcode(0, 'M'); qr.addData(url); qr.make();
                    html = '<div class="sonic-qr-wrap"><div style="display:flex;justify-content:center;background:#fff;padding:10px;border-radius:10px;">' + qr.createSvgTag(4, 2) + '</div><p class="sonic-qr-url">' + esc(url) + '</p><button type="button" class="sonic-mini-btn" id="sonicQrCopy"><i class="fas fa-link"></i> Salin URL</button></div>';
                } catch (e) { html = null; }
            }
            if (!html) {
                /* S7 FIX: tanpa layanan pihak ketiga (api.qrserver.com dihapus) → privasi & offline.
                   Bila library QR lokal belum ada, tampilkan URL + instruksi, bukan kirim URL ke server luar. */
                html = '<div class="sonic-qr-wrap"><p class="sonic-qr-url">' + esc(url) + '</p><p style="color:var(--sonic-muted);font-size:.85rem;">QR lokal belum tersedia. Jalankan <code>php tools/fetch_qr.php</code> lalu muat ulang, atau salin URL di atas.</p><button type="button" class="sonic-mini-btn" id="sonicQrCopy"><i class="fas fa-link"></i> Salin URL</button></div>';
            }
            modal('sonicQrModal', html);
            var c = $('#sonicQrCopy'); if (c) c.addEventListener('click', function () { copy(url); });
        });
    }

    function initCopyCall() { var b = $('#sonicCopyCall'); if (!b) return; b.addEventListener('click', function () { copy(b.getAttribute('data-call')); }); }

    /* ===== MODUL 2b — FLIPBOOK READER (Batch 7): Standar utuh + Flip Buku ===== */
    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function pdfUrlFrom(href) {
        var m = href.match(/[?&]file=([^&]+)/);
        if (m) { try { return decodeURIComponent(m[1]); } catch (e) { return m[1]; } }
        return href;
    }
    /* K4 FIX v2: PDF.js 4.x (ESM) dimuat lewat dynamic import yang dibungkus Function,
       sehingga token `import` TIDAK muncul sebagai kode di sumber bundle (classic script).
       Menutup SyntaxError "Cannot use import statement outside a module" yang membuat
       SELURUH bundle gagal parse → boot screen tidak hilang. Fitur lain tidak disentuh. */
    function loadPdfJs() {
        if (window.pdfjsLib) return Promise.resolve(window.pdfjsLib);
        var url = new URL(base() + 'assets/plugin/pdfjs/build/pdf.min.mjs', window.location.href).href;
        var worker = new URL(base() + 'assets/plugin/pdfjs/build/pdf.worker.min.mjs', window.location.href).href;
        var dynImport;
        try { dynImport = new Function('u', 'return import(u);'); }
        catch (e) { return Promise.reject(new Error('dynamic-import-unsupported')); }
        return dynImport(url).then(function (lib) {
            try { if (lib.GlobalWorkerOptions) lib.GlobalWorkerOptions.workerSrc = worker; } catch (e) {}
            window.pdfjsLib = lib;
            return lib;
        });
    }

    function openReader(href) {
        var pdfUrl = pdfUrlFrom(href);
        var root = $('.sonic-detail-revolution');
        var biblioId = root ? root.getAttribute('data-biblio-id') : '0';
        var posKey = 'sonicFlipPos:' + biblioId + ':' + pdfUrl;
        var shell =
            '<div class="sonic-reader-bar">' +
              '<div class="sonic-reader-modes">' +
                '<button type="button" class="sonic-mini-btn sonic-reader-mode" data-mode="flip" aria-pressed="false"><i class="fas fa-book"></i> Flip Buku</button>' +
                '<button type="button" class="sonic-mini-btn sonic-reader-mode" data-mode="std" aria-pressed="false"><i class="fas fa-file-pdf"></i> Standar</button>' +
              '</div>' +
              '<a class="sonic-mini-btn" href="' + esc(href) + '" target="_blank" rel="noopener"><i class="fas fa-external-link-alt"></i> Tab baru</a>' +
            '</div>' +
            '<div class="sonic-reader-flip" hidden>' +
              '<div class="sonic-flip-toolbar">' +
                '<button type="button" class="sonic-mini-btn" data-flip="first" title="Awal"><i class="fas fa-angle-double-left"></i></button>' +
                '<button type="button" class="sonic-mini-btn" data-flip="prev" title="Sebelumnya"><i class="fas fa-angle-left"></i></button>' +
                '<span class="sonic-flip-indicator">—</span>' +
                '<button type="button" class="sonic-mini-btn" data-flip="next" title="Berikutnya"><i class="fas fa-angle-right"></i></button>' +
                '<button type="button" class="sonic-mini-btn" data-flip="last" title="Akhir"><i class="fas fa-angle-double-right"></i></button>' +
                '<span class="sonic-flip-progress"><i></i></span>' +
                '<button type="button" class="sonic-mini-btn" data-flip="zoomout" title="Perkecil"><i class="fas fa-search-minus"></i></button>' +
                '<button type="button" class="sonic-mini-btn" data-flip="zoomin" title="Perbesar"><i class="fas fa-search-plus"></i></button>' +
                '<button type="button" class="sonic-mini-btn" data-flip="full" title="Layar penuh"><i class="fas fa-expand"></i></button>' +
              '</div>' +
              '<div class="sonic-flip-stage">' +
                '<div class="sonic-flip-book">' +
                  '<div class="sonic-flip-page left"><img alt="" hidden><span class="blank"></span></div>' +
                  '<div class="sonic-flip-page right"><img alt="" hidden><span class="blank"></span></div>' +
                  '<div class="sonic-flip-leaf" hidden><div class="face front"><img alt=""></div><div class="face back"><img alt=""></div></div>' +
                '</div>' +
              '</div>' +
              '<div class="sonic-flip-status"></div>' +
            '</div>' +
            '<div class="sonic-reader-std" hidden><iframe class="sonic-reader-frame" title="reader" src="about:blank"></iframe></div>';
        var m = modal('sonicReaderModal', shell);

        var els = {
            flip: m.querySelector('.sonic-reader-flip'),
            std: m.querySelector('.sonic-reader-std'),
            frame: m.querySelector('.sonic-reader-frame'),
            stage: m.querySelector('.sonic-flip-stage'),
            book: m.querySelector('.sonic-flip-book'),
            left: m.querySelector('.sonic-flip-page.left'),
            right: m.querySelector('.sonic-flip-page.right'),
            leaf: m.querySelector('.sonic-flip-leaf'),
            ind: m.querySelector('.sonic-flip-indicator'),
            prog: m.querySelector('.sonic-flip-progress i'),
            status: m.querySelector('.sonic-flip-status'),
            modes: $all('.sonic-reader-mode', m)
        };
        var st = { pdf: null, num: 0, leaves: 0, f: 0, zoom: 1, cache: {}, pending: {}, busy: false, ready: false, loading: false, mode: 'flip' };

        function status(msg, html) { if (html) els.status.innerHTML = msg; else els.status.textContent = msg; }
        function savePos() { try { localStorage.setItem(posKey, String(st.f)); } catch (e) {} }
        function setPage(el, url) {
            var img = el.querySelector('img'), blank = el.querySelector('.blank');
            if (url) { img.src = url; img.hidden = false; if (blank) blank.textContent = ''; }
            else { img.hidden = true; if (blank) blank.textContent = ''; }
        }
        /* Antrean render maks 2 agar tidak berebut CPU dengan animasi */
        var rq = [], rActive = 0;
        function pump() {
            while (rActive < 2 && rq.length) {
                var job = rq.shift(); rActive++;
                job(function () { rActive--; pump(); });
            }
        }
        function pageImg(i) {
            if (i < 0 || i >= st.num) return Promise.resolve(null);
            var key = 'p' + i;
            if (st.cache[key]) return Promise.resolve(st.cache[key]);
            if (st.pending[key]) return st.pending[key];
            var p = new Promise(function (resolve) {
                rq.push(function (done) {
                    st.pdf.getPage(i + 1).then(function (page) {
                        var h = els.stage.clientHeight || 480;
                        var bv = page.getViewport({ scale: 1 });
                        var dpr = Math.min(2, window.devicePixelRatio || 1);
                        var vp = page.getViewport({ scale: (h / bv.height) * dpr });
                        var cv = document.createElement('canvas');
                        cv.width = Math.max(1, Math.floor(vp.width)); cv.height = Math.max(1, Math.floor(vp.height));
                        var ctx = cv.getContext('2d', { alpha: false });
                        ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, cv.width, cv.height);
                        return page.render({ canvasContext: ctx, viewport: vp }).promise.then(function () {
                            var url = cv.toDataURL('image/jpeg', 0.85);
                            st.cache[key] = url;
                            var ks = Object.keys(st.cache);
                            if (ks.length > 48) delete st.cache[ks[0]];
                            resolve(url);
                        });
                    }).catch(function () { resolve(null); }).then(function () { delete st.pending[key]; done(); });
                });
                pump();
            });
            st.pending[key] = p;
            return p;
        }
        function updateHud() {
            var L = 2 * st.f - 1, R = 2 * st.f;
            var lt = (L >= 0 && L < st.num) ? (L + 1) : null;
            var rt = (R >= 0 && R < st.num) ? (R + 1) : null;
            els.ind.textContent = lt && rt ? ('Halaman ' + lt + '–' + rt + ' / ' + st.num) : (rt ? ('Halaman ' + rt + ' / ' + st.num) : (lt ? ('Halaman ' + lt + ' / ' + st.num) : '—'));
            els.prog.style.width = (st.leaves ? (st.f / st.leaves) * 100 : 0) + '%';
        }
        function renderSpread() {
            if (!st.ready) return;
            status('Merender halaman…');
            els.book.style.transform = 'scale(' + st.zoom + ')';
            var L = 2 * st.f - 1, R = 2 * st.f;
            Promise.all([pageImg(L), pageImg(R)]).then(function (r) {
                setPage(els.left, r[0]); setPage(els.right, r[1]);
                updateHud();
                if (!r[0] && !r[1] && st.num > 0) {
                    status('Render halaman gagal (kemungkinan CSP blob). Coba mode Standar atau muat ulang.', false);
                    try { if (window.SONIC_DEBUG) console.warn('[sonic-flip] render kosong — cek CSP img-src blob:'); } catch (e) {}
                } else status('');
            });
        }
        /* Prefetch dua arah saat idle → flip maju/mundur selalu dari cache */
        function prefetch() {
            if (!st.ready) return;
            var idle = window.requestIdleCallback || function (fn) { return setTimeout(fn, 120); };
            idle(function () {
                [st.f + 1, st.f - 1].forEach(function (n) {
                    if (n < 0 || n > st.leaves) return;
                    pageImg(2 * n - 1); pageImg(2 * n);
                });
            });
        }
        function commitTo(target) {
            st.f = target; st.busy = false;
            savePos(); renderSpread(); prefetch();
        }
        function flip(dir) {
            if (!st.ready || st.busy) return;
            var target = st.f + dir;
            if (target < 0 || target > st.leaves) return;
            st.busy = true;
            var side, frontIdx, backIdx, underIdx;
            if (dir > 0) { side = 'right'; frontIdx = 2 * st.f; backIdx = 2 * st.f + 1; underIdx = 2 * st.f + 2; }
            else { side = 'left'; frontIdx = 2 * st.f - 1; backIdx = 2 * st.f - 2; underIdx = 2 * st.f - 3; }
            Promise.all([pageImg(frontIdx), pageImg(backIdx), pageImg(underIdx)]).then(function (r) {
                els.leaf.className = 'sonic-flip-leaf ' + side;
                els.leaf.querySelector('.front img').src = r[0] || '';
                els.leaf.querySelector('.back img').src = r[1] || '';
                if (dir > 0) setPage(els.right, r[2]); else setPage(els.left, r[2]);
                els.leaf.hidden = false;
                void els.leaf.offsetWidth;
                var done = false;
                function commit() {
                    if (done) return; done = true;
                    els.leaf.removeEventListener('transitionend', commit);
                    els.leaf.hidden = true; els.leaf.classList.remove('go');
                    commitTo(target);
                }
                if (reducedMotion) { commit(); return; }
                els.leaf.classList.add('go');
                els.leaf.addEventListener('transitionend', commit);
                setTimeout(commit, 950);
            });
        }
        function jump(target) {
            if (!st.ready || st.busy) return;
            target = Math.max(0, Math.min(st.leaves, target));
            commitTo(target);
        }
        /* Zoom = transform CSS (GPU, instan), bukan render ulang */
        function setZoom(z) {
            st.zoom = Math.max(0.6, Math.min(2.4, z));
            els.book.style.transform = 'scale(' + st.zoom + ')';
        }
        function toggleFull() {
            if (document.fullscreenElement) { if (document.exitFullscreen) document.exitFullscreen(); }
            else if (els.stage.requestFullscreen) els.stage.requestFullscreen();
        }
        /* Resolve URL PDF asli (wrapper fstream mengembalikan HTML), lalu parse &
           render dengan PDF.js vendored 4.x — decode JPEG tanpa blob-Image → aman CSP. */
        function coreWin() { try { return els.frame.contentWindow; } catch (e) { return null; } }
        function absUrl(u) { try { return new URL(u, window.location.href).href; } catch (e) { return u; } }
         /* Ambil byte PDF sendiri: validasi magic %PDF-, fallback Range, multi-URL.
           Lalu serahkan byte mentah ke PDF.js (data) → bypass lapisan jaringan PDF.js. */
        function fetchPdfBytes(url) {
            function attempt(headers) {
                return fetch(url, { credentials: 'same-origin', headers: headers || {} }).then(function (r) {
                    if (!r.ok && r.status !== 206) return null;
                    return r.arrayBuffer().then(function (buf) {
                        if (!buf || buf.byteLength < 5) return null;
                        var u = new Uint8Array(buf, 0, 5);
                        if (String.fromCharCode(u[0], u[1], u[2], u[3], u[4]) !== '%PDF-') return null;
                        return buf;
                    });
                }).catch(function () { return null; });
            }
            return attempt({ Range: 'bytes=0-' }).then(function (b) { return b || attempt(); });
        }
        function candidateUrls() {
            var list = [];
            function push(u) { if (u && list.indexOf(u) < 0) list.push(u); }
            push(absUrl(pdfUrl));
            push(absUrl(pdfUrl.replace(/p=fstream(?![\w-])/, 'p=fstream-pdf')));
            try {
                var w = coreWin(); var app = w && w.PDFViewerApplication;
                var u = app && (app.url || (app.pdfLoadingTask && app.pdfLoadingTask.url) || app.baseUrl);
                if (u) push(absUrl(u));
            } catch (e) {}
            return fetch(pdfUrl, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (txt) {
                var re = /["']([^"'\s<>]*(?:p=fstream[^"'\s<>]*|\.pdf(?:\?[^"'\s<>]*)?))["']/gi, m;
                while ((m = re.exec(txt))) push(absUrl(decodeURIComponent(m[1])));
                var d = txt.match(/defaultUrl\s*=\s*["']([^"']+)["']/i);
                if (d) push(absUrl(decodeURIComponent(d[1])));
                return list;
            }).catch(function () { return list; });
        }
        function ensureBook() {
            if (st.ready || st.loading) return;
            st.loading = true;
            status('Memuat mesin PDF & dokumen…');
            candidateUrls().then(function (urls) {
                var i = 0;
                /* T4 FIX: SATU rantai unduh. Sebelumnya ada IIFE `next()` yang dipanggil
                   lalu dibuang, berjalan bersamaan dengan `loop()` dan berbagi indeks i →
                   PDF terunduh 2x + unhandled promise rejection. Kini hanya loop yang
                   di-return: unduh sekali, urut kandidat, bersih. */
                return (function loop() {
                    if (i >= urls.length) return Promise.reject(new Error('pdf-bytes-not-found'));
                    var u = urls[i++];
                    return fetchPdfBytes(u).then(function (buf) { return buf || loop(); });
                })();
            }).then(function (buf) {
                return loadPdfJs().then(function (lib) {
                    /* K4: isEvalSupported:false = mitigasi tambahan CVE-2024-4367. */
                    return lib.getDocument({ data: new Uint8Array(buf), withCredentials: true, isEvalSupported: false }).promise;
                });
            }).then(function (doc) {
                st.pdf = doc; st.num = doc.numPages; st.leaves = Math.ceil(st.num / 2);
                var saved = 0; try { saved = parseInt(localStorage.getItem(posKey) || '0', 10) || 0; } catch (e) {}
                st.f = Math.max(0, Math.min(st.leaves, saved));
                st.ready = true; st.loading = false;
                status(''); renderSpread(); prefetch();
            }).catch(function (err) {
                st.loading = false;
                try { if (window.SONIC_DEBUG) console.error('[sonic-flip]', err); } catch (e) {}
                status('Gagal memuat mode flip: ' + esc(err && err.message ? err.message : String(err)) +
                    ' <button type="button" class="sonic-mini-btn" data-flip="retry"><i class="fas fa-redo"></i> Coba lagi</button>' +
                    ' <button type="button" class="sonic-mini-btn" data-flip="std"><i class="fas fa-file-pdf"></i> Standar</button>', true);
                if (!els.status.dataset.bound) {
                    els.status.dataset.bound = '1';
                    els.status.addEventListener('click', function (e) {
                        var b = e.target.closest('[data-flip]'); if (!b) return;
                        var act = b.getAttribute('data-flip');
                        if (act === 'retry') { status(''); ensureBook(); }
                        else if (act === 'std') setMode('std');
                    });
                }
            });
        }
        function setMode(mode) {
            st.mode = mode;
            try { localStorage.setItem('sonicReaderMode', mode); } catch (e) {}
            els.modes.forEach(function (b) { b.setAttribute('aria-pressed', String(b.getAttribute('data-mode') === mode)); });
            els.flip.hidden = mode !== 'flip';
            els.std.hidden = mode !== 'std';
            if (mode === 'std') { if (els.frame.src === 'about:blank' || !els.frame.src) els.frame.src = href; }
            else ensureBook();
        }

        els.modes.forEach(function (b) { b.addEventListener('click', function () { setMode(b.getAttribute('data-mode')); }); });
        m.querySelector('.sonic-flip-toolbar').addEventListener('click', function (e) {
            var b = e.target.closest('[data-flip]'); if (!b) return;
            var act = b.getAttribute('data-flip');
            if (act === 'next') flip(1);
            else if (act === 'prev') flip(-1);
            else if (act === 'first') jump(0);
            else if (act === 'last') jump(st.leaves);
            else if (act === 'zoomin') setZoom(st.zoom + 0.2);
            else if (act === 'zoomout') setZoom(st.zoom - 0.2);
            else if (act === 'full') toggleFull();
            else if (act === 'std') setMode('std');
        });
        els.right.addEventListener('click', function () { flip(1); });
        els.left.addEventListener('click', function () { flip(-1); });
        var sx = 0, sy = 0, pid = null;
        els.stage.addEventListener('pointerdown', function (e) { pid = e.pointerId; sx = e.clientX; sy = e.clientY; });
        els.stage.addEventListener('pointerup', function (e) {
            if (pid === null || e.pointerId !== pid) return; pid = null;
            var dx = e.clientX - sx, dy = e.clientY - sy;
            if (Math.abs(dx) > 48 && Math.abs(dx) > Math.abs(dy) * 1.4) flip(dx < 0 ? 1 : -1);
        });
        els.stage.addEventListener('pointercancel', function () { pid = null; });
        document.addEventListener('keydown', function (e) {
            if (!m.classList.contains('active') || st.mode !== 'flip') return;
            if (e.key === 'ArrowRight') { e.preventDefault(); flip(1); }
            else if (e.key === 'ArrowLeft') { e.preventDefault(); flip(-1); }
            else if (e.key === 'Home') { e.preventDefault(); jump(0); }
            else if (e.key === 'End') { e.preventDefault(); jump(st.leaves); }
            else if (e.key === '+' || e.key === '=') setZoom(st.zoom + 0.2);
            else if (e.key === '-') setZoom(st.zoom - 0.2);
            else if (e.key === 'f' || e.key === 'F') toggleFull();
        });
        document.addEventListener('fullscreenchange', function () {
            var b = m.querySelector('[data-flip="full"] i');
            if (b) b.className = document.fullscreenElement ? 'fas fa-compress' : 'fas fa-expand';
        });

        var pref = 'flip'; try { pref = localStorage.getItem('sonicReaderMode') || 'flip'; } catch (e) {}
        setMode(pref === 'std' ? 'std' : 'flip');
    }

    function initReader() {
        var deck = $('.sonic-attach-deck');
        $all('.sonic-attach-deck a').forEach(function (a) {
            var href = a.getAttribute('href') || ''; var txt = (a.textContent || '') + ' ' + href;
            var isPdf = /\.pdf(\?|#|$)/i.test(txt) || /pdfjs|viewer\.html/i.test(href) ||
                (/fstream/i.test(href) && !/\.(docx?|xlsx?|pptx?|zip|rar|7z|mp4|mp3|avi|jpg|jpeg|png|gif|epub|mobi)(\?|#|$)/i.test(txt));
            if (!isPdf) return; if (a.dataset.sonicRead) return; a.dataset.sonicRead = '1';
            var btn = document.createElement('button'); btn.type = 'button'; btn.className = 'sonic-mini-btn sonic-read-btn'; btn.innerHTML = '<i class="fas fa-book-open"></i> Baca';
            btn.addEventListener('click', function (e) { e.preventDefault(); openReader(href); });
            a.parentNode.insertBefore(btn, a.nextSibling);
        });
        /* Intercept klik link PDF pada FASE CAPTURE — berjalan SEBELUM handler colorbox core,
           sehingga link nama file membuka reader SONIC (flip/standar), bukan colorbox.
           Lampiran non-PDF tidak disentuh (tidak punya dataset.sonicRead). */
        if (deck && !deck.dataset.sonicFlipBind) {
            deck.dataset.sonicFlipBind = '1';
            deck.addEventListener('click', function (e) {
                var a = e.target.closest ? e.target.closest('a') : null;
                if (!a || !a.dataset.sonicRead) return;
                e.preventDefault();
                e.stopPropagation();
                openReader(a.getAttribute('href') || '');
            }, true);
        }
    }

    function stars(n) { var s = ''; for (var i = 1; i <= 5; i++) s += '<i class="' + (i <= Math.round(n) ? 'fas' : 'far') + ' fa-star"></i>'; return s; }

    /* BATCH 4: cari field token tanpa hash hardcode; dukung nama apa pun dari server. */
    function findTokenField(form, name) {
        if (name) { var byName = form.querySelector('input[name="' + name + '"]'); if (byName) return byName; }
        return form.querySelector('input[type="hidden"][name^="_csrf_token_"]') || form.querySelector('input[type="hidden"][name="csrf_token"]');
    }

    function initReviews() {
        var root = $('.sonic-detail-revolution'); if (!root) return;
        var id = root.getAttribute('data-biblio-id');
        var logged = root.getAttribute('data-logged') === '1';
        var sum = $('#sonicRatingSummary'), list = $('#sonicReviewList');
        var form = $('#sonicReviewForm');
        var starBox = $('#sonicReviewStars'), ratingInput = $('#sonicRatingInput');

        /* F2: helper aksi (delete/report) — pakai token form yang sama + rotasi. */
        function rotate(d) {
            if (!form || !d) return;
            var el = findTokenField(form, d.token_name);
            if (d.new_token && el) { el.setAttribute('value', d.new_token); el.value = d.new_token; }
        }
        function actionForm(action, reviewId) {
            var fd = new FormData();
            fd.append('action', action);
            fd.append('biblio_id', id);
            if (reviewId != null) fd.append('review_id', String(reviewId));
            var tf = form ? findTokenField(form, null) : null;
            if (tf) fd.append(tf.name, tf.value);
            return fd;
        }
        function postAction(fd) {
            return fetch(base() + 'api/review.php', { method: 'POST', body: fd })
                .then(function (r) { return r.json(); })
                .then(function (d) { rotate(d); return d; });
        }

        function load() {
            fetch(base() + 'api/review.php?biblio_id=' + encodeURIComponent(id)).then(function (r) { return r.json(); }).then(function (d) {
                if (!d || typeof d !== 'object') return;
                var avg = Number(d.avg) || 0, count = Number(d.count) || 0;
                if (sum) sum.innerHTML = '<span class="sonic-stars">' + stars(avg) + '</span> <b>' + avg + '</b> / 5 · ' + count + ' ulasan';
                var items = Array.isArray(d.items) ? d.items : [];
                if (list) {
                    list.innerHTML = items.length ? '' : '<p class="sonic-review-empty">Belum ada ulasan. Jadilah yang pertama!</p>';
                    items.forEach(function (it) {
                        var rid = parseInt(it.review_id, 10) || 0;
                        var el = document.createElement('div'); el.className = 'sonic-review-item';
                        var actions = '';
                        if (it.own) {
                            actions = '<button type="button" class="sonic-mini-btn sonic-review-del" data-review-del="' + rid + '" aria-label="Hapus ulasan saya"><i class="fas fa-trash-alt"></i> Hapus</button>';
                        } else if (logged) {
                            actions = '<button type="button" class="sonic-mini-btn sonic-review-report" data-review-report="' + rid + '" aria-label="Laporkan ulasan ini"><i class="fas fa-flag"></i> Laporkan</button>';
                        }
                        el.innerHTML = '<div class="sonic-review-head"><span class="sonic-stars">' + stars(it.rating) + '</span><strong>' + esc(it.member_name || 'Pemustaka') + '</strong><em>' + esc((it.created_at || '').slice(0, 10)) + '</em></div><p>' + esc(it.review) + '</p>' + (actions ? '<div class="sonic-review-actions">' + actions + '</div>' : '');
                        list.appendChild(el);
                    });
                }
            }).catch(function () {});
        }
        load();

        /* F2: delegasi klik Hapus / Laporkan (sekali bind). */
        if (list) list.addEventListener('click', function (e) {
            var del = e.target.closest ? e.target.closest('[data-review-del]') : null;
            if (del) {
                if (!window.confirm('Hapus ulasan Anda untuk buku ini?')) return;
                postAction(actionForm('delete', del.getAttribute('data-review-del'))).then(function (d) {
                    toast((d && d.message) || 'Ulasan dihapus'); if (d && d.status) load();
                }).catch(function () { toast('Gagal menghapus ulasan'); });
                return;
            }
            var rep = e.target.closest ? e.target.closest('[data-review-report]') : null;
            if (rep) {
                if (!window.confirm('Laporkan ulasan ini ke pustakawan?')) return;
                postAction(actionForm('report', rep.getAttribute('data-review-report'))).then(function (d) {
                    toast((d && d.message) || 'Laporan diterima');
                }).catch(function () { toast('Gagal mengirim laporan'); });
            }
        });

        function paintStars(v) { if (!starBox) return; $all('button', starBox).forEach(function (x) { var on = parseInt(x.getAttribute('data-star'), 10) <= v; x.innerHTML = '<i class="' + (on ? 'fas' : 'far') + ' fa-star"></i>'; }); }
        if (starBox) starBox.addEventListener('click', function (e) { var b = e.target.closest('button[data-star]'); if (!b) return; var v = parseInt(b.getAttribute('data-star'), 10); if (ratingInput) ratingInput.value = v; paintStars(v); });
        if (form) form.addEventListener('submit', function (e) {
            e.preventDefault();
            var sb = form.querySelector('button[type="submit"],input[type="submit"]');
            if (sb) sb.disabled = true;
            var fd = new FormData(form);
            fetch(base() + 'api/review.php', { method: 'POST', body: fd }).then(function (r) { return r.json(); }).then(function (d) {
                if (!d || typeof d !== 'object') { toast('Respons tidak valid'); return; }
                /* FIX BATCH 4: setAttribute ikut memperbarui defaultValue, sehingga form.reset()
                   TIDAK membuang token rotasi → ulasan ke-2/ketiga tetap lolos CSRF. */
                var tokenEl = findTokenField(form, d.token_name);
                if (d.new_token && tokenEl) { tokenEl.setAttribute('value', d.new_token); tokenEl.value = d.new_token; }
                toast(d.message || 'Tersimpan');
                if (d.status) {
                    form.reset();
                    if (d.new_token && tokenEl) tokenEl.value = d.new_token; // jaga-jaga pasca reset
                    if (ratingInput) ratingInput.value = 5;
                    paintStars(5); load();
                }
            }).catch(function () { toast('Gagal mengirim ulasan'); }).then(function () { if (sb) sb.disabled = false; });
        });
    }

    function boot3() { initZoom(); initQr(); initCopyCall(); initReader(); initReviews(); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot3); else boot3();
})();

/* ===== MODUL 3 — BATCH 10: SERIES EXPLORER ===== */
(function () {
    'use strict';
    function $(s, c) { return (c || document).querySelector(s); }
    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
    function base() { if (window.SONIC_CFG && window.SONIC_CFG.base) return window.SONIC_CFG.base; var l = $('link[href*="sonic-base.css"]'); return l ? l.href.replace(/assets\/css\/sonic-base\.css.*$/, '') : 'template/sonic/'; }
    function init() {
        var root = $('.sonic-detail-revolution'); if (!root) return;
        var series = (root.getAttribute('data-series') || '').trim();
        var id = root.getAttribute('data-biblio-id');
        if (!series || !id) return;
        fetch(base() + 'api/discovery.php?action=series&id=' + encodeURIComponent(id), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (items) {
                if (!Array.isArray(items) || !items.length) return;
                var main = $('.sonic-detail-main', root) || root;
                var sec = document.createElement('div');
                sec.className = 'sonic-discovery-section sonic-series-section';
                sec.innerHTML = '<h5><i class="fas fa-layer-group"></i> Seri: ' + esc(series) + '</h5>' +
                    '<p class="sonic-discovery-sub">Buku lain dalam seri yang sama</p>';
                var rail = document.createElement('div'); rail.className = 'sonic-rail';
                items.forEach(function (b) {
                    var a = document.createElement('a');
                    a.className = 'sonic-book';
                    a.href = 'index.php?p=show_detail&id=' + encodeURIComponent(b.id);
                    a.innerHTML = '<div class="sonic-book-cover"><img loading="lazy" src="' + esc(b.cover || './images/default/image.png') + '" alt="' + esc(b.title) + '" onerror="this.src=\'./images/default/image.png\'"></div>' +
                        '<h4 class="sonic-book-title">' + esc(b.title) + '</h4>' +
                        '<p class="sonic-book-author">' + esc(b.author || b.year || '') + '</p>';
                    rail.appendChild(a);
                });
                var wrap = document.createElement('div'); wrap.className = 'sonic-rail-wrap';
                var nav = document.createElement('div'); nav.className = 'sonic-rail-nav';
                function mk(icon, label) { var b = document.createElement('button'); b.type = 'button'; b.className = 'sonic-mini-btn'; b.setAttribute('aria-label', label); b.innerHTML = '<i class="fas ' + icon + '"></i>'; return b; }
                var prev = mk('fa-chevron-left', 'Geser kiri'), next = mk('fa-chevron-right', 'Geser kanan');
                prev.addEventListener('click', function () { rail.scrollBy({ left: -260, behavior: 'smooth' }); });
                next.addEventListener('click', function () { rail.scrollBy({ left: 260, behavior: 'smooth' }); });
                nav.appendChild(prev); nav.appendChild(next);
                wrap.appendChild(nav); wrap.appendChild(rail);
                sec.appendChild(wrap);
                var more = document.createElement('a');
                more.className = 'sonic-mini-btn sonic-shelf-more';
                more.href = 'index.php?keywords=' + encodeURIComponent(series) + '&search=search';
                more.innerHTML = '<i class="fas fa-compass"></i> Jelajahi seri ini';
                sec.appendChild(more);
                main.appendChild(sec);
                function upd() { var max = rail.scrollWidth - rail.clientWidth; nav.style.display = max > 4 ? 'flex' : 'none'; }
                rail.addEventListener('scroll', upd, { passive: true });
                window.addEventListener('resize', upd);
                setTimeout(upd, 60);
            })
            .catch(function () {});
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();

;/* --- sonic-suggest.js --- */
/**
 * SONIC OPAC — Smart Autocomplete (BATCH 5: instant search kaya hasil)
 * Dropdown kini menampilkan COVER + JUDUL + PENGARANG + TAHUN untuk item judul;
 * klik item judul → langsung ke halaman detail. Baris "lihat semua hasil" tetap
 * menjalankan pencarian penuh (perilaku lama dipertahankan). Author/subjek tetap
 * mengisi input + submit seperti sebelumnya. ARIA combobox (Batch 4) dipertahankan.
 */
(function () {
    'use strict';

    function findEndpoint() {
        if (window.SONIC_CFG && window.SONIC_CFG.base) return window.SONIC_CFG.base + 'api/suggest.php';
        var link = document.querySelector('link[href*="sonic-base.css"]');
        if (link) return link.href.replace(/assets\/css\/sonic-base\.css.*$/, '') + 'api/suggest.php';
        return 'template/sonic/api/suggest.php';
    }
    var ENDPOINT = findEndpoint();
    var RICH = !(window.SONIC_CFG && window.SONIC_CFG.discovery && window.SONIC_CFG.discovery.rich === false);

    var ICONS = { title: 'fa-book', author: 'fa-user-edit', subject: 'fa-tags' };
    var _tagAuthor = document.querySelector('[data-search-mode="author"]');
    var _isId = _tagAuthor ? /pengarang/i.test(_tagAuthor.textContent) : !!(window.SONIC_CFG && window.SONIC_CFG.lang === 'id');
    var LABEL = _isId
        ? { title: 'Judul', author: 'Pengarang', subject: 'Subjek' }
        : { title: 'Title', author: 'Author', subject: 'Subject' };
    var ALL_LABEL = _isId ? 'Lihat semua hasil untuk' : 'See all results for';
    var MODE  = { title: 'keywords', author: 'author', subject: 'subject' };

    function escapeHtml(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }

    function highlight(label, q) {
        var safe = escapeHtml(label);
        var idx = label.toLowerCase().indexOf(q.toLowerCase());
        if (idx < 0) return safe;
        var before = escapeHtml(label.slice(0, idx));
        var match = escapeHtml(label.slice(idx, idx + q.length));
        var after = escapeHtml(label.slice(idx + q.length));
        return before + '<mark>' + match + '</mark>' + after;
    }

    var uid = 0;
    function attach(input) {
        if (!input || input.dataset.sonicSuggest) return;
        input.dataset.sonicSuggest = '1';

        var wrap = input.closest('.sonic-input-wrap') || input.closest('.sonic-search-box') || input.parentElement;
        var box = document.createElement('div');
        box.className = 'sonic-suggest';
        box.id = 'sonicSuggestList' + (++uid);
        box.setAttribute('role', 'listbox');
        wrap.appendChild(box);

        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-expanded', 'false');
        input.setAttribute('aria-controls', box.id);

        var items = [], sel = -1, ctrl = null, timer = null;

        function close() { box.classList.remove('open', 'loading'); sel = -1; items = []; input.setAttribute('aria-expanded', 'false'); input.removeAttribute('aria-activedescendant'); }

        function render(q) {
            if (!items.length) { close(); return; }
            box.innerHTML = '';
            items.forEach(function (it, i) {
                var el = document.createElement('div');
                el.className = 'sonic-suggest-item' + (i === sel ? ' sel' : '');
                el.id = box.id + '-opt' + i;
                el.setAttribute('role', 'option');
                el.setAttribute('aria-selected', i === sel ? 'true' : 'false');
                if (RICH && it.t === 'title' && it.id) {
                    el.classList.add('rich');
                    var meta = [it.author || '', it.year || ''].filter(Boolean).join(' · ');
                    var cover = it.cover
                        ? '<img class="s-cover" src="' + escapeHtml(it.cover) + '" alt="" loading="lazy" onerror="this.style.visibility=\'hidden\'">'
                        : '<i class="fas fa-book s-cover-fallback"></i>';
                    el.innerHTML = cover +
                        '<span class="s-body"><span class="s-label">' + highlight(it.v, q) + '</span>' +
                        (meta ? '<span class="s-meta">' + escapeHtml(meta) + '</span>' : '') + '</span>' +
                        '<span class="s-type">' + LABEL.title + '</span>';
                } else {
                    el.innerHTML = '<i class="fas ' + (ICONS[it.t] || 'fa-book') + '"></i>' +
                                   '<span class="s-label">' + highlight(it.v, q) + '</span>' +
                                   '<span class="s-type">' + (LABEL[it.t] || '') + '</span>';
                }
                el.addEventListener('mousedown', function (e) { e.preventDefault(); pick(it); });
                box.appendChild(el);
            });
            /* Baris "lihat semua hasil" — mempertahankan jalur pencarian lama */
            var all = document.createElement('div');
            all.className = 'sonic-suggest-all';
            all.innerHTML = '<i class="fas fa-bolt"></i> ' + ALL_LABEL + ' &ldquo;' + escapeHtml(q) + '&rdquo;';
            all.addEventListener('mousedown', function (e) {
                e.preventDefault(); close();
                var form = input.closest('form'); if (form) form.submit();
            });
            box.appendChild(all);
            box.classList.add('open');
            input.setAttribute('aria-expanded', 'true');
            if (sel >= 0) input.setAttribute('aria-activedescendant', box.id + '-opt' + sel);
            else input.removeAttribute('aria-activedescendant');
        }

        function pick(it) {
            /* BATCH 5: judul dengan id → langsung ke detail (instant search) */
            if (RICH && it.t === 'title' && it.id) {
                close();
                window.location.href = 'index.php?p=show_detail&id=' + encodeURIComponent(it.id);
                return;
            }
            input.value = it.v;
            input.name = MODE[it.t] || 'keywords';
            var tags = document.querySelectorAll('[data-search-mode]');
            if (tags.length) {
                tags.forEach(function (b) { b.classList.toggle('active', b.getAttribute('data-search-mode') === input.name); });
            }
            close();
            var form = input.closest('form');
            if (form) form.submit();
        }

        function fetchSuggest(q) {
            if (ctrl) ctrl.abort();
            ctrl = new AbortController();
            box.classList.add('loading');
            fetch(ENDPOINT + '?q=' + encodeURIComponent(q), { signal: ctrl.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    box.classList.remove('loading');
                    items = Array.isArray(data) ? data : [];
                    sel = -1;
                    render(q);
                })
                .catch(function () { box.classList.remove('loading'); });
        }

        input.addEventListener('input', function () {
            clearTimeout(timer);
            var q = input.value.trim();
            if (q.length < 2) { close(); return; }
            timer = setTimeout(function () { fetchSuggest(q); }, 220);
        });

        input.addEventListener('keydown', function (e) {
            if (!box.classList.contains('open')) return;
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                if (!items.length) return;
                sel = e.key === 'ArrowDown' ? (sel + 1) % items.length : (sel - 1 + items.length) % items.length;
                render(input.value.trim());
            } else if (e.key === 'Enter' && sel >= 0) {
                e.preventDefault();
                pick(items[sel]);
            } else if (e.key === 'Escape') {
                close();
            }
        });

        input.addEventListener('blur', function () { setTimeout(close, 140); });
        input.addEventListener('focus', function () {
            var q = input.value.trim();
            if (q.length >= 2 && items.length) render(q);
        });
    }

    function init() {
        attach(document.getElementById('sonic-keywords'));
        document.querySelectorAll('.sonic-footer-search input[name="keywords"]').forEach(attach);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();

    if (window.SONIC_DEBUG) console.log('%c🔮 SONIC Smart Autocomplete (rich): ACTIVE', 'color:#2c83a0;font-size:14px;font-weight:700;');
})();

;/* --- sonic-result.js --- */
/**
 * SONIC OPAC — Search Experience (Fase 2 FINAL — BATCH 4)
 * BATCH 4: base URL dari SONIC_CFG (bundle/rename-safe), i18n ID/EN,
 *          badge facet jujur (tooltip + disembunyikan saat query aktif),
 *          console hanya saat SONIC_DEBUG. Semua fitur lama dipertahankan.
 */
(function () {
    'use strict';

    function qs(s) { return document.querySelector(s); }
    function qsa(s) { return Array.prototype.slice.call(document.querySelectorAll(s)); }
    function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
    function findBase() {
        if (window.SONIC_CFG && window.SONIC_CFG.base) return window.SONIC_CFG.base;
        var link = document.querySelector('link[href*="sonic-base.css"]');
        return link ? link.href.replace(/assets\/css\/sonic-base\.css.*$/, '') : 'template/sonic/';
    }
    function readFilter() {
        try { return JSON.parse(new URLSearchParams(window.location.search).get('filter') || '{}') || {}; }
        catch (e) { return {}; }
    }
    var IS_ID = !!(window.SONIC_CFG && window.SONIC_CFG.lang === 'id');
    var L = IS_ID
        ? { noRes: 'Tidak ada hasil', noResDesc: 'Kami tidak menemukan koleksi yang cocok dengan pencarian Anda', tryOther: 'Coba kata kunci lain atau kurangi filter.', reset: 'Reset Filter', home: 'Kembali ke Beranda', total: 'total hasil', onPage: 'hasil di halaman ini', savedEmpty: 'Belum ada pencarian tersimpan.', savedOk: 'Pencarian disimpan', savedDefault: 'Pencarian tersimpan', remove: 'Hapus', clearGroup: 'Hapus filter grup ini', facetGlobal: 'Jumlah total di seluruh katalog (bukan hanya hasil pencarian ini)' }
        : { noRes: 'No results found', noResDesc: 'We couldn\'t find any collection matching your query', tryOther: 'Try different keywords or remove some filters.', reset: 'Reset Filters', home: 'Back to Home', total: 'total results', onPage: 'on this page', savedEmpty: 'No saved searches yet.', savedOk: 'Search saved', savedDefault: 'Saved search', remove: 'Remove', clearGroup: 'Remove this filter', facetGlobal: 'Total across the whole catalog (not just this search)' };

    function emptyStateHTML(qLabels) {
        return '<div class="sonic-empty">' +
            '<svg viewBox="0 0 200 180" fill="none" xmlns="http://www.w3.org/2000/svg">' +
            '<g class="float" stroke="#2c83a0" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M40 120 Q70 105 100 118 Q130 105 160 120 L160 62 Q130 50 100 62 Q70 50 40 62 Z"/><path d="M100 62 L100 118"/></g>' +
            '<g stroke="#ff9600" stroke-width="4" stroke-linecap="round"><circle cx="100" cy="86" r="34"/><path d="M125 111 L152 138"/></g>' +
            '<line class="scan" x1="74" y1="86" x2="126" y2="86" stroke="#2c83a0" stroke-width="2"/></svg>' +
            '<h3>' + L.noRes + '</h3>' +
            '<p>' + L.noResDesc + (qLabels.length ? ' <strong style="color:var(--sonic-neon)">' + esc(qLabels.join(' · ')) + '</strong>' : '') + '. ' + L.tryOther + '</p>' +
            '<div class="sonic-empty-actions"><a class="sonic-btn" href="index.php?search=search"><i class="fas fa-undo"></i> ' + L.reset + '</a><a class="sonic-btn-outline" href="index.php"><i class="fas fa-home"></i> ' + L.home + '</a></div></div>';
    }

    /* ===== Saved searches (localStorage) ===== */
    var SKEY = 'sonicSavedSearches';
    function loadSaved() { try { return JSON.parse(localStorage.getItem(SKEY) || '[]'); } catch (e) { return []; } }
    function storeSaved(a) { try { localStorage.setItem(SKEY, JSON.stringify(a.slice(0, 20))); } catch (e) {} }
    function renderSaved() {
        var list = qs('#sonicSavedList'); if (!list) return;
        var arr = loadSaved(); list.innerHTML = '';
        if (!arr.length) { list.innerHTML = '<p class="sonic-saved-empty">' + L.savedEmpty + '</p>'; return; }
        arr.forEach(function (it, i) {
            var row = document.createElement('div'); row.className = 'sonic-saved-item';
            row.innerHTML = '<a href="' + esc(it.url) + '"><i class="fas fa-search"></i>' + esc(it.label) + '</a><button type="button" data-i="' + i + '" class="sonic-facet-clear" title="' + L.remove + '">&times;</button>';
            list.appendChild(row);
        });
    }
    function initSaved() {
        var btn = qs('#sonicSaveSearch'), panel = qs('#sonicSavedPanel'), close = qs('#sonicSavedClose'), list = qs('#sonicSavedList');
        if (btn) btn.addEventListener('click', function () {
            var arr = loadSaved();
            var label = (new URLSearchParams(window.location.search).get('keywords') || L.savedDefault);
            arr.unshift({ url: window.location.href, label: label, ts: Date.now() });
            storeSaved(arr); renderSaved(); if (panel) panel.style.display = 'block';
            if (window.toastr) toastr.success(L.savedOk);
        });
        if (close) close.addEventListener('click', function () { if (panel) panel.style.display = 'none'; });
        if (list) list.addEventListener('click', function (e) {
            var b = e.target.closest('button[data-i]'); if (!b) return;
            var arr = loadSaved(); arr.splice(parseInt(b.getAttribute('data-i'), 10), 1); storeSaved(arr); renderSaved();
        });
        renderSaved();
    }

    /* ===== Export links (kontrak core) ===== */
    function initExport() {
        var base = window.location.href.split('#')[0];
        function withParam(k) { return base + (base.indexOf('?') >= 0 ? '&' : '?') + k + '=true'; }
        var rss = qs('#sonicRss'), jl = qs('#sonicJsonLd'), xml = qs('#sonicXml');
        if (rss) rss.href = withParam('rss');
        if (jl) jl.href = withParam('JSONLD');
        if (xml) xml.href = withParam('resultXML');
    }

    document.addEventListener('DOMContentLoaded', function () {
        var main = qs('.sonic-result-main');
        if (!main) return;
        var params = new URLSearchParams(window.location.search);
        var filter = readFilter();

        /* ===== 1. SUMMARY BAR + STAGGER / EMPTY STATE ===== */
        var cards = qsa('.sonic-result-main .sonic-list-card, .sonic-result-main .sonic-book');
        var qLabels = [];
        ['keywords', 'title', 'author', 'subject', 'isbn', 'callnumber'].forEach(function (k) { if (params.get(k)) qLabels.push(k + ': ' + params.get(k)); });
        ['gmd', 'location', 'colltype'].forEach(function (k) {
            var v = filter[k]; if (Array.isArray(v)) v.forEach(function (x) { qLabels.push(x); }); else if (v) qLabels.push(v);
        });

        var hasPaging = qs('.sonic-result-main .biblioPaging') || qs('.sonic-result-main .sonic-paging');
        if (cards.length === 0 && !hasPaging) {
            var holder = document.createElement('div'); holder.innerHTML = emptyStateHTML(qLabels);
            main.appendChild(holder.firstChild);
        } else {
            var total = null; var foundStrong = qs('.search-found-info strong');
            if (foundStrong) { var n = parseInt(foundStrong.textContent.replace(/[^\d]/g, ''), 10); if (!isNaN(n)) total = n; }
            var bar = document.createElement('div'); bar.className = 'sonic-result-bar';
            var countLabel = total !== null ? L.total : (IS_ID ? L.onPage : ('result' + (cards.length === 1 ? '' : 's') + ' ' + L.onPage));
            bar.innerHTML = '<span><i class="fas fa-bolt"></i> <b>' + (total !== null ? total : cards.length) + '</b> ' + countLabel + '</span>' +
                (qLabels.length ? '<span class="sonic-result-q"><i class="fas fa-search"></i> ' + esc(qLabels.join(' · ')) + '</span>' : '');
            var toolbar = main.querySelector('.sonic-result-toolbar');
            if (toolbar) toolbar.insertAdjacentElement('afterend', bar); else main.insertBefore(bar, main.firstChild);
            cards.forEach(function (c, i) { c.style.animationDelay = (i * 60) + 'ms'; c.classList.add('sonic-rise'); });
        }

        /* ===== 2. FACET: grup aktif + clear per grup (multi-select) ===== */
        qsa('#sonicFacet .sonic-facet-group').forEach(function (g) {
            var boxes = qsa('input[type="checkbox"]', g);
            if (!boxes.length) return;
            var anyOn = boxes.some(function (b) { return b.checked; });
            if (!anyOn) return;
            g.classList.add('active');
            var label = g.querySelector('label'); if (!label) return;
            var clr = document.createElement('button');
            clr.type = 'button'; clr.className = 'sonic-facet-clear'; clr.title = L.clearGroup; clr.innerHTML = '&times;';
            clr.addEventListener('click', function () {
                boxes.forEach(function (b) { b.checked = false; var w = b.closest('.sonic-facet-check'); if (w) w.classList.remove('on'); });
                boxes[0].dispatchEvent(new Event('change', { bubbles: true }));
            });
            label.appendChild(clr);
        });

        /* ===== 3. BADGE JUMLAH OPSI FACET (jujur: global vs query aktif) ===== */
        var queryActive = !!params.get('keywords') || Object.keys(filter).some(function (k) { return k !== 'sort' && filter[k] && (!Array.isArray(filter[k]) || filter[k].length); });
        var countEls = qsa('.sonic-facet-count');
        countEls.forEach(function (el) { el.title = L.facetGlobal; });
        if (!queryActive) {
            fetch(findBase() + 'api/facet-counts.php', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    countEls.forEach(function (el) {
                        var f = el.getAttribute('data-facet'), v = el.getAttribute('data-value');
                        var map = data[f] || {};
                        if (map[v] != null) el.textContent = map[v];
                    });
                })
                .catch(function () { /* silent */ });
        } else {
            countEls.forEach(function (el) { el.textContent = ''; });
        }

        initSaved();
        initExport();
    });

    if (window.SONIC_DEBUG) console.log('%c🎛 SONIC Search Experience: ACTIVE', 'color:#2c83a0;font-size:14px;font-weight:700;');
})();

;/* --- sonic-premium.js --- */
/**
 * SONIC PREMIUM — Batch 3 + BATCH 5 (additif, tanpa dependensi baru)
 * 1) Terakhir Dilihat (client-side) — rail snap + navigasi + tanggal lokal (TETAP)
 * 2) Mungkin maksud Anda… — BATCH 5: fuzzy via api/discovery.php (index_words bawaan 9.8),
 *    fallback otomatis ke suggest.php (perilaku lama) bila index kosong / endpoint gagal.
 * F6: riwayat baca auto-expire > 14 hari (privasi komputer publik perpustakaan).
 * Tidak mengubah fitur lama; semua di-guard try/catch.
 */
(function () {
    'use strict';
    var LS = 'sonicViewed';
    var VIEWED_TTL = 14 * 24 * 60 * 60 * 1000; // F6: 14 hari
    var LANG = (window.SONIC_CFG && window.SONIC_CFG.lang) || (document.documentElement.lang || 'en');
    var IS_ID = /^id/i.test(String(LANG));
    var DYM_LABEL = IS_ID ? 'Mungkin maksud Anda' : 'Did you mean';
    var DYM_ON = !(window.SONIC_CFG && window.SONIC_CFG.discovery && window.SONIC_CFG.discovery.dym === false);

    function base() {
        if (window.SONIC_CFG && window.SONIC_CFG.base) return window.SONIC_CFG.base;
        var l = document.querySelector('link[href*="sonic-base.css"]');
        return l ? l.href.replace(/assets\/css\/sonic-base\.css.*$/, '') : 'template/sonic/';
    }
    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
    function read() {
        try {
            var a = JSON.parse(localStorage.getItem(LS) || '[]');
            if (!Array.isArray(a)) return [];
            var now = Date.now();
            var b = a.filter(function (x) { return x && (now - (parseInt(x.ts, 10) || 0)) < VIEWED_TTL; }); // F6: buang yang kedaluwarsa
            if (b.length !== a.length) { try { localStorage.setItem(LS, JSON.stringify(b.slice(0, 12))); } catch (e) {} }
            return b;
        } catch (e) { return []; }
    }
    function write(a) { try { localStorage.setItem(LS, JSON.stringify(a.slice(0, 12))); } catch (e) {} }
    function fmtDate(ts) {
        try { return new Date(ts || Date.now()).toLocaleDateString(IS_ID ? 'id-ID' : 'en-US', { day: '2-digit', month: 'short', year: 'numeric' }); }
        catch (e) { return ''; }
    }

    /* ===== 1. Catat buku yang dilihat (halaman detail) ===== */
    function recordView() {
        var root = document.querySelector('.sonic-detail-revolution'); if (!root) return;
        var id = root.getAttribute('data-biblio-id'); if (!id) return;
        var tEl = document.querySelector('.sonic-detail-title');
        var img = document.querySelector('.sonic-book-face.front img');
        var a = read().filter(function (x) { return String(x.id) !== String(id); });
        a.unshift({
            id: id,
            title: tEl ? tEl.textContent.trim() : '',
            cover: img ? img.getAttribute('src') : '',
            url: location.href.split('#')[0],
            ts: Date.now()
        });
        write(a);
    }

    /* ===== 1b. Rak "Terakhir Dilihat" di home ===== */
    function renderViewed() {
        var sec = document.getElementById('sonicViewedSection');
        var grid = document.getElementById('sonicViewedGrid');
        if (!sec || !grid) return;
        var a = read();
        if (!a.length) { sec.style.display = 'none'; return; }
        grid.innerHTML = '';
        a.slice(0, 8).forEach(function (it) {
            var el = document.createElement('a');
            el.className = 'sonic-book';
            el.href = it.url || ('index.php?p=show_detail&id=' + encodeURIComponent(it.id));
            var cover = it.cover || './images/default/image.png';
            el.innerHTML = '<div class="sonic-book-cover"><img loading="lazy" src="' + esc(cover) + '" alt="' + esc(it.title) + '" onerror="this.src=\'./images/default/image.png\'"></div>' +
                '<h4 class="sonic-book-title">' + esc(it.title) + '</h4>' +
                '<p class="sonic-book-author"><i class="fas fa-history"></i> ' + esc(fmtDate(it.ts)) + '</p>';
            grid.appendChild(el);
        });
        sec.style.display = '';

        var clr = document.getElementById('sonicViewedClear');
        if (clr) clr.addEventListener('click', function () {
            try { localStorage.removeItem(LS); } catch (e) {}
            grid.innerHTML = ''; sec.style.display = 'none';
        });

        var sub = sec.querySelector('.sonic-section-sub');
        if (sub && !sub.querySelector('.sonic-viewed-nav')) {
            var nav = document.createElement('span'); nav.className = 'sonic-viewed-nav';
            function mk(icon, label) {
                var b = document.createElement('button');
                b.type = 'button'; b.className = 'sonic-mini-btn'; b.setAttribute('aria-label', label);
                b.innerHTML = '<i class="fas ' + icon + '"></i>';
                return b;
            }
            var prev = mk('fa-chevron-left', IS_ID ? 'Geser kiri' : 'Scroll left');
            var next = mk('fa-chevron-right', IS_ID ? 'Geser kanan' : 'Scroll right');
            prev.addEventListener('click', function () { grid.scrollBy({ left: -240, behavior: 'smooth' }); });
            next.addEventListener('click', function () { grid.scrollBy({ left: 240, behavior: 'smooth' }); });
            nav.appendChild(prev); nav.appendChild(next); sub.appendChild(nav);
            function upd() {
                var max = grid.scrollWidth - grid.clientWidth;
                nav.style.display = max > 4 ? 'inline-flex' : 'none';
            }
            grid.addEventListener('scroll', upd, { passive: true });
            window.addEventListener('resize', upd);
            upd();
        }
    }

    /* ===== 2. Did-you-mean (BATCH 5: fuzzy dulu, fallback lama) ===== */
    function renderDYM(sugg, kw) {
        var main = document.querySelector('.sonic-result-main'); if (!main) return;
        if (document.getElementById('sonicDYM')) return;
        var seen = {}, clean = [];
        (sugg || []).forEach(function (v) {
            v = String(v || '').trim(); var k = v.toLowerCase();
            if (!v || k === kw.toLowerCase() || seen[k]) return;
            seen[k] = 1; clean.push(v);
        });
        if (!clean.length) return;
        var box = document.createElement('div');
        box.id = 'sonicDYM'; box.className = 'sonic-dym';
        var html = '<span class="sonic-dym-label"><i class="fas fa-lightbulb"></i> ' + esc(DYM_LABEL) + ': </span>';
        clean.slice(0, 5).forEach(function (v) {
            html += '<a class="sonic-tag sonic-dym-chip" href="index.php?keywords=' + encodeURIComponent(v) + '&search=search">' + esc(v) + '</a>';
        });
        box.innerHTML = html;
        main.insertBefore(box, main.firstChild);
    }

    function legacyDYM(kw) {
        /* Perilaku Batch 3 dipertahankan utuh sebagai fallback */
        fetch(base() + 'api/suggest.php?q=' + encodeURIComponent(kw), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                var items = Array.isArray(data) ? data : [];
                var sugg = [];
                items.forEach(function (it) { if (it.t === 'title') sugg.push(it.v); });
                renderDYM(sugg, kw);
            })
            .catch(function () {});
    }

    function didYouMean() {
        var main = document.querySelector('.sonic-result-main'); if (!main) return;
        var kw = (new URLSearchParams(location.search).get('keywords') || '').trim();
        if (!kw || !DYM_ON) return;
        var hasCards = main.querySelector('.sonic-book, .sonic-list-card');
        var empty = main.querySelector('.sonic-empty');
        if (hasCards && !empty) return;
        if (document.getElementById('sonicDYM')) return;
        fetch(base() + 'api/discovery.php?action=dym&q=' + encodeURIComponent(kw), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                var sugg = (d && Array.isArray(d.suggestions)) ? d.suggestions : [];
                if (sugg.length) renderDYM(sugg, kw);
                else legacyDYM(kw);
            })
            .catch(function () { legacyDYM(kw); });
    }

    function init() { recordView(); renderViewed(); didYouMean(); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();

;/* --- sonic-discovery.js --- */
/**
 * SONIC DISCOVERY — BATCH 5 (additif)
 * Halaman detail:
 *   1) Virtual Shelf — "buku di sebelah rak ini" (tetangga call number, buku kini di tengah)
 *   2) Co-loan — "Peminjam buku ini juga meminjam…" (agregat anonim dari data sirkulasi)
 * Data dari api/discovery.php (cache server). Semua di-guard; tanpa data → seksi tidak muncul.
 * Toggle Kustomisasi dihormati via SONIC_CFG.discovery.
 */
(function () {
    'use strict';
    var CFG = window.SONIC_CFG || {};
    var D = CFG.discovery || {};
    var IS_ID = /^id/i.test(String(CFG.lang || document.documentElement.lang || 'en'));

    function base() {
        if (CFG.base) return CFG.base;
        var l = document.querySelector('link[href*="sonic-base.css"]');
        return l ? l.href.replace(/assets\/css\/sonic-base\.css.*$/, '') : 'template/sonic/';
    }
    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
    function detailUrl(id) { return 'index.php?p=show_detail&id=' + encodeURIComponent(id); }

    function card(b, extraClass, badge) {
        var el = document.createElement(b.id ? 'a' : 'div');
        el.className = 'sonic-book' + (extraClass ? ' ' + extraClass : '');
        if (b.id) el.href = detailUrl(b.id);
        var cover = b.cover || './images/default/image.png';
        var meta = b.call_number ? b.call_number : (b.author || b.year || '');
        el.innerHTML = '<div class="sonic-book-cover"><img loading="lazy" src="' + esc(cover) + '" alt="' + esc(b.title) + '" onerror="this.src=\'./images/default/image.png\'">' +
            (badge ? '<span class="sonic-rail-badge">' + badge + '</span>' : '') + '</div>' +
            '<h4 class="sonic-book-title">' + esc(b.title) + '</h4>' +
            '<p class="sonic-book-author">' + esc(meta) + '</p>';
        return el;
    }

    function section(id, icon, title, sub) {
        var sec = document.createElement('div');
        sec.className = 'sonic-discovery-section'; sec.id = id;
        sec.innerHTML = '<h5><i class="fas ' + icon + '"></i> ' + esc(title) + '</h5>' +
            (sub ? '<p class="sonic-discovery-sub">' + sub + '</p>' : '');
        return sec;
    }

    function railWrap(rail, labelPrev, labelNext) {
        var wrap = document.createElement('div'); wrap.className = 'sonic-rail-wrap';
        var nav = document.createElement('div'); nav.className = 'sonic-rail-nav';
        function mk(icon, label) {
            var b = document.createElement('button');
            b.type = 'button'; b.className = 'sonic-mini-btn'; b.setAttribute('aria-label', label);
            b.innerHTML = '<i class="fas ' + icon + '"></i>';
            return b;
        }
        var prev = mk('fa-chevron-left', labelPrev), next = mk('fa-chevron-right', labelNext);
        prev.addEventListener('click', function () { rail.scrollBy({ left: -260, behavior: 'smooth' }); });
        next.addEventListener('click', function () { rail.scrollBy({ left: 260, behavior: 'smooth' }); });
        nav.appendChild(prev); nav.appendChild(next);
        wrap.appendChild(nav); wrap.appendChild(rail);
        function upd() {
            var max = rail.scrollWidth - rail.clientWidth;
            nav.style.display = max > 4 ? 'flex' : 'none';
        }
        rail.addEventListener('scroll', upd, { passive: true });
        window.addEventListener('resize', upd);
        setTimeout(upd, 60);
        return wrap;
    }

    /* ===== 1. Virtual Shelf ===== */
    function initShelf(root, id) {
        if (D.shelf === false) return;
        fetch(base() + 'api/discovery.php?action=shelf&id=' + encodeURIComponent(id), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d || !d.current) return;
                var before = Array.isArray(d.before) ? d.before : [];
                var after = Array.isArray(d.after) ? d.after : [];
                if (!before.length && !after.length) return;
                var main = root.querySelector('.sonic-detail-main') || root;
                var title = IS_ID ? 'Virtual Shelf — buku di sebelah rak ini' : 'Virtual Shelf — books next to this one';
                var sub = (IS_ID ? 'Urut nomor panggil di rak: ' : 'Shelf order by call number: ') + '<b>' + esc(d.key || '') + '</b>';
                var sec = section('sonicShelf', 'fa-book-reader', title, sub);
                var rail = document.createElement('div'); rail.className = 'sonic-rail';
                before.forEach(function (b) { rail.appendChild(card(b)); });
                var cur = card(d.current, 'current', '<i class="fas fa-eye"></i> ' + (IS_ID ? 'Sedang dilihat' : 'Viewing'));
                rail.appendChild(cur);
                after.forEach(function (b) { rail.appendChild(card(b)); });
                sec.appendChild(railWrap(rail, IS_ID ? 'Geser kiri' : 'Scroll left', IS_ID ? 'Geser kanan' : 'Scroll right'));
                if (d.prefix) {
                    var more = document.createElement('a');
                    more.className = 'sonic-mini-btn sonic-shelf-more';
                    more.href = 'index.php?search=search&filter=' + encodeURIComponent(JSON.stringify({ callnumber: d.prefix }));
                    more.innerHTML = '<i class="fas fa-compass"></i> ' + (IS_ID ? 'Jelajahi rak ini' : 'Browse this shelf');
                    sec.appendChild(more);
                }
                main.appendChild(sec);
                /* Posisikan buku kini di tengah rail — tanpa menggeser halaman */
                setTimeout(function () {
                    rail.scrollLeft = Math.max(0, cur.offsetLeft - (rail.clientWidth / 2) + (cur.offsetWidth / 2));
                }, 80);
            })
            .catch(function () {});
    }

    /* ===== 2. Co-loan ===== */
    function initColoan(root, id) {
        if (D.coloan === false) return;
        fetch(base() + 'api/discovery.php?action=coloan&id=' + encodeURIComponent(id), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (items) {
                if (!Array.isArray(items) || !items.length) return;
                var main = root.querySelector('.sonic-detail-main') || root;
                var title = IS_ID ? 'Peminjam buku ini juga meminjam…' : 'Borrowers of this book also borrowed…';
                var sub = IS_ID ? 'Rekomendasi dari pola sirkulasi — anonim, tanpa data pribadi' : 'Recommendations from circulation patterns — anonymous, no personal data';
                var sec = section('sonicColoan', 'fa-users', title, esc(sub));
                var rail = document.createElement('div'); rail.className = 'sonic-rail';
                items.forEach(function (b) {
                    var badge = '<i class="fas fa-user-friends"></i> ×' + (parseInt(b.score, 10) || 0);
                    rail.appendChild(card(b, '', badge));
                });
                sec.appendChild(railWrap(rail, IS_ID ? 'Geser kiri' : 'Scroll left', IS_ID ? 'Geser kanan' : 'Scroll right'));
                main.appendChild(sec);
            })
            .catch(function () {});
    }

    function init() {
        var root = document.querySelector('.sonic-detail-revolution');
        if (!root) return;
        var id = root.getAttribute('data-biblio-id');
        if (!id) return;
        try { initShelf(root, id); } catch (e) {}
        try { initColoan(root, id); } catch (e) {}
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();

    if (window.SONIC_DEBUG) console.log('%c🧭 SONIC Discovery (shelf + co-loan): ACTIVE', 'color:#2c83a0;font-size:14px;font-weight:700;');
})();

;/* --- sonic-platform.js --- */
/** SONIC PLATFORM — BATCH 8: tema dark/light/auto + kontrol font + skip-link. */
(function () {
    'use strict';
    var P = (window.SONIC_CFG || {}).platform || {};
    var d = document.documentElement;
    function eff(m) { return m === 'auto' ? (window.matchMedia && matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark') : m; }
    function curMode() { try { return localStorage.getItem('sonicTheme') || P.theme || 'auto'; } catch (e) { return P.theme || 'auto'; } }
    function curFont() { try { return parseInt(localStorage.getItem('sonicFontScale') || '100', 10) || 100; } catch (e) { return 100; } }
    function applyTheme(m) {
        d.setAttribute('data-theme', eff(m)); d.setAttribute('data-theme-mode', m);
        try { localStorage.setItem('sonicTheme', m); } catch (e) {}
        var b = document.getElementById('sonicThemeBtn');
        if (b) { b.setAttribute('data-mode', m); b.title = 'Theme: ' + m; b.innerHTML = m === 'light' ? '<i class="fas fa-sun"></i>' : (m === 'dark' ? '<i class="fas fa-moon"></i>' : '<i class="fas fa-adjust"></i>'); }
    }
    function applyFont(p) { p = Math.max(80, Math.min(140, p)); d.style.fontSize = p + '%'; try { localStorage.setItem('sonicFontScale', String(p)); } catch (e) {} }
    function init() {
        applyTheme(curMode());
        var tb = document.getElementById('sonicThemeBtn');
        if (tb) tb.addEventListener('click', function () { var o = ['auto', 'dark', 'light']; applyTheme(o[(o.indexOf(curMode()) + 1) % 3]); });
        if (window.matchMedia) { try { matchMedia('(prefers-color-scheme: light)').addEventListener('change', function () { if (curMode() === 'auto') applyTheme('auto'); }); } catch (e) {} }
        var fm = document.getElementById('sonicFontMinus'), fr = document.getElementById('sonicFontReset'), fp = document.getElementById('sonicFontPlus');
        if (fm) fm.addEventListener('click', function () { applyFont(curFont() - 10); });
        if (fr) fr.addEventListener('click', function () { applyFont(100); });
        if (fp) fp.addEventListener('click', function () { applyFont(curFont() + 10); });
        var sk = document.querySelector('.sonic-skip-link');
        if (sk) sk.addEventListener('click', function () { var t = document.getElementById('sonicMain'); if (t) t.focus(); });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();

;/* --- sonic-palette.js --- */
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

;/* --- sonic-pwa.js --- */
/** SONIC PWA (B9) — register SW root-scope via sw.php + install prompt +
 *  banner offline + share_target routing. Additif, tanpa dependensi. */
(function () {
    'use strict';
    var CFG = window.SONIC_CFG || {};
    if (CFG.platform && CFG.platform.pwa === false) return;
    var IS_ID = (CFG.lang || 'id') === 'id';
    function base() { return CFG.base || 'template/sonic/'; }
    function root() { return base().replace(/template\/[^/]+\/$/, ''); }
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.getRegistrations().then(function (regs) {
                regs.forEach(function (r) {
                    var u = (r.active && r.active.scriptURL) || '';
                    if (/assets\/sw\.js$/.test(u)) r.unregister();
                });
            }).catch(function () {});
            navigator.serviceWorker.register(base() + 'sw.php', { scope: root() }).catch(function () {});
        });
    }
    try {
        var q = new URLSearchParams(location.search);
        var shared = q.get('url') || q.get('text') || q.get('title');
        if (shared && !q.get('search') && !q.get('p') && /index\.php$/.test(location.pathname)) {
            location.replace(root() + 'index.php?search=search&keywords=' + encodeURIComponent(shared.slice(0, 120)));
            return;
        }
    } catch (e) {}
    var bar = document.createElement('div');
    bar.className = 'sonic-netbar'; bar.hidden = true;
    bar.innerHTML = '<i class="fas fa-wifi" aria-hidden="true"></i> <span></span>';
    document.body.appendChild(bar);
    function net() {
        var on = navigator.onLine;
        bar.hidden = on;
        bar.classList.toggle('off', !on);
        bar.querySelector('span').textContent = on ? '' : (IS_ID ? 'Anda offline — beberapa fitur terbatas' : 'You are offline — some features are limited');
    }
    window.addEventListener('online', net); window.addEventListener('offline', net); net();
    var deferred = null;
    var btn = document.createElement('button');
    btn.type = 'button'; btn.className = 'sonic-install'; btn.hidden = true;
    btn.innerHTML = '<i class="fas fa-download" aria-hidden="true"></i> ' + (IS_ID ? 'Pasang Aplikasi' : 'Install App');
    document.body.appendChild(btn);
    window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); deferred = e; btn.hidden = false; });
    btn.addEventListener('click', function () {
        if (!deferred) return;
        deferred.prompt();
        deferred.userChoice.then(function () { deferred = null; btn.hidden = true; });
    });
    window.addEventListener('appinstalled', function () { btn.hidden = true; deferred = null; });
})();

;/* --- sonic-scholar.js --- */
/**
 * SONIC SCHOLAR PACK — BATCH 11 (additif, tanpa dependensi baru)
 * 1) Rak Saya: rak kurasi tanpa login + catatan + ekspor RIS/BibTeX/CSV + cetak + tautan berbagi
 * 2) Bandingkan: maks 3 buku berdampingan + rating live (api/review.php)
 * 3) Bacakan: TTS deskripsi (speechSynthesis, id-ID/en-US)
 * 4) Pindai ISBN: html5-qrcode lokal (sama dgn kiosk) → cari ISBN
 * Kontrak: window.SONIC_CFG, #sonicCiteData, api/suggest.php, pola modal .sonic-terminal.
 */
(function () {
    'use strict';
    if (window.__sonicScholar) return; window.__sonicScholar = true;
    var CFG = window.SONIC_CFG || {}, S = CFG.scholar || {};
    var IS_ID = /^id/i.test(String(CFG.lang || document.documentElement.lang || 'en'));
    var SHELF_KEY = 'sonicSchelf.v1', CMP_KEY = 'sonicCompare.v1', VIEW_KEY = 'sonicSchelfView';
    var MAX_SHELF = 300, MAX_CMP = 3;

    function base() { if (CFG.base) return CFG.base; var l = document.querySelector('link[href*="sonic-base.css"]'); return l ? l.href.replace(/assets\/css\/sonic-base\.css.*$/, '') : 'template/sonic/'; }
    function $(s, c) { return (c || document).querySelector(s); }
    function $all(s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); }
    function el(t, c, h) { var n = document.createElement(t); if (c) n.className = c; if (h != null) n.innerHTML = h; return n; }
    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
    function toast(m, t) { if (window.toastr) toastr[t || 'success'](m); }
    function lsGet(k, f) { try { var v = localStorage.getItem(k); return v ? JSON.parse(v) : f; } catch (e) { return f; } }
    function lsSet(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
    function detailUrl(id) { return 'index.php?p=show_detail&id=' + encodeURIComponent(id); }
    function debounce(fn, ms) { var t; return function () { var a = arguments, c = this; clearTimeout(t); t = setTimeout(function () { fn.apply(c, a); }, ms); }; }
    function download(name, text, mime) { var a = el('a'); a.href = URL.createObjectURL(new Blob([text], { type: (mime || 'text/plain') + ';charset=utf-8' })); a.download = name; document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 300); }
    function copyText(t) { if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(t); return new Promise(function (res, rej) { var ta = el('textarea'); ta.value = t; ta.style.cssText = 'position:fixed;opacity:0'; document.body.appendChild(ta); ta.select(); try { document.execCommand('copy'); res(); } catch (e) { rej(e); } ta.remove(); }); }

    var L = IS_ID
        ? { shelf: 'Rak Saya', add: 'Rak', saved: 'Di Rak', cmp: 'Bandingkan', scan: 'Pindai ISBN', tts: 'Bacakan', ph: 'Saring rak…', empty: 'Rak masih kosong. Buka detail buku lalu klik "Rak", atau tambah dari hasil pencarian di panel Bandingkan.', note: 'Catatan pribadi…', del: 'Hapus', undo: 'Urungkan', deleted: 'Dihapus dari rak', clear: 'Kosongkan', clearQ: 'Kosongkan seluruh Rak Saya?', sel: 'dipilih', exp: 'Ekspor', print: 'Cetak', share: 'Bagikan Rak', link: 'Salin Tautan Rak', imported: ' koleksi diimpor ke rak', importQ: 'Impor koleksi dari tautan ini ke Rak Saya?', tooLong: 'Rak terlalu besar untuk tautan — gunakan Ekspor RIS/CSV.', scanTitle: 'Pindai ISBN Buku', scanHint: 'Arahkan barcode ISBN (EAN-13) ke kamera. Kamera butuh HTTPS/localhost.', scanManual: 'Atau ketik ISBN manual…', scanFail: 'Kamera/lib tidak tersedia. Gunakan input manual di bawah.', scanHttps: 'Kamera hanya aktif di HTTPS/localhost. Gunakan input manual.', scanOk: 'ISBN terbaca: ', cmpTitle: 'Bandingkan Buku', cmpAdd: 'Tambah buku: ketik judul…', cmpFull: 'Maksimal 3 buku. Hapus salah satu dulu.', cmpEmpty: 'Belum ada buku pembanding. Klik "Bandingkan" di halaman detail, atau cari di bawah.', rating: 'Rating', avail: 'Tersedia', open: 'Buka', remove: 'Hapus', reading: 'Membacakan…', paused: 'Jeda', ttsFail: 'Gagal membacakan teks.' }
        : { shelf: 'My Shelf', add: 'Shelf', saved: 'Saved', cmp: 'Compare', scan: 'Scan ISBN', tts: 'Read aloud', ph: 'Filter shelf…', empty: 'Shelf is empty. Open a book detail and click "Shelf".', note: 'Personal note…', del: 'Remove', undo: 'Undo', deleted: 'Removed from shelf', clear: 'Clear all', clearQ: 'Clear the whole shelf?', sel: 'selected', exp: 'Export', print: 'Print', share: 'Share Shelf', link: 'Copy Shelf Link', imported: ' items imported', importQ: 'Import these items into your shelf?', tooLong: 'Shelf too large for a link — use RIS/CSV export.', scanTitle: 'Scan Book ISBN', scanHint: 'Point the ISBN barcode (EAN-13) at the camera. Camera needs HTTPS/localhost.', scanManual: 'Or type ISBN manually…', scanFail: 'Camera/lib unavailable. Use manual input below.', scanHttps: 'Camera only works on HTTPS/localhost. Use manual input.', scanOk: 'ISBN read: ', cmpTitle: 'Compare Books', cmpAdd: 'Add book: type a title…', cmpFull: 'Maximum 3 books. Remove one first.', cmpEmpty: 'No books to compare yet. Click "Compare" on a detail page, or search below.', rating: 'Rating', avail: 'Available', open: 'Open', remove: 'Remove', reading: 'Reading…', paused: 'Paused', ttsFail: 'Failed to read text.' };

    /* ===== modal pola terminal SONIC ===== */
    function modal(id, title, onClose) {
        var m = document.getElementById(id);
        if (!m) {
            m = el('div', 'sonic-modal'); m.id = id; m.setAttribute('data-scholar', '1');
            m.innerHTML = '<div class="sonic-terminal sonic-terminal-wide"><div class="sonic-terminal-head"><span class="sonic-dot r"></span><span class="sonic-dot y"></span><span class="sonic-dot g"></span><span class="sonic-terminal-title"></span><button type="button" class="sonic-terminal-close" data-close>&times;</button></div><div class="sonic-terminal-body"></div></div>';
            document.body.appendChild(m);
            m.addEventListener('click', function (e) { if (e.target === m || e.target.hasAttribute('data-close')) close(); });
        }
        m.querySelector('.sonic-terminal-title').innerHTML = title;
        var body = m.querySelector('.sonic-terminal-body'); body.innerHTML = '';
        function close() { m.classList.remove('active'); if (onClose) try { onClose(); } catch (e) {} }
        m.classList.add('active');
        return { body: body, close: close, root: m };
    }
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') $all('.sonic-modal[data-scholar].active').forEach(function (m) { m.classList.remove('active'); }); });

    /* ===== data buku ===== */
    function auArr(m) { var a = m.authors; if (Array.isArray(a)) return a.map(function (x) { return String(x).trim(); }).filter(Boolean); return String(a || '').split(/;|·/).map(function (x) { return x.trim(); }).filter(Boolean); }
    function detailMeta() {
        var src = $('#sonicCiteData'); if (!src) return null;
        var d; try { d = JSON.parse(src.textContent); } catch (e) { return null; }
        var root = $('.sonic-detail-revolution');
        var img = $('.sonic-book-3d img'); var call = $('.sonic-call-number strong');
        var nums = $all('.sonic-avail-number');
        return { id: d.id, title: d.title, authors: d.authors || [], year: d.year || '', publisher: d.publisher || '', place: d.place || '', edition: d.edition || '', isbn: d.isbn || '', gmd: d.gmd || '', url: d.url || detailUrl(d.id), cover: img ? img.getAttribute('src') : '', call: call ? call.textContent.trim() : '', avail: nums.length ? nums[0].textContent.trim() : '', total: nums.length > 2 ? nums[2].textContent.trim() : '' };
    }
    function coverImg(m, cls) { return '<img class="' + (cls || 'sonic-schelf-cover') + '" loading="lazy" alt="" src="' + esc(m.cover || './images/default/image.png') + '" onerror="this.src=\'./images/default/image.png\'">'; }

    /* ===== Rak Saya ===== */
    function shelfRead() { var a = lsGet(SHELF_KEY, []); return Array.isArray(a) ? a : []; }
    function shelfWrite(a) { lsSet(SHELF_KEY, a.slice(0, MAX_SHELF)); paintBadge(); }
    function shelfHas(id) { return shelfRead().some(function (x) { return String(x.id) === String(id); }); }
    function shelfAdd(m) {
        if (!m || !m.id) return false;
        var a = shelfRead(), i = -1;
        a.some(function (x, k) { if (String(x.id) === String(m.id)) { i = k; return true; } return false; });
        if (i >= 0) { var old = a[i];['title', 'authors', 'year', 'publisher', 'place', 'edition', 'isbn', 'call', 'cover', 'gmd', 'avail', 'total'].forEach(function (k) { if (m[k] && (!old[k] || (Array.isArray(old[k]) && !old[k].length))) old[k] = m[k]; }); shelfWrite(a); return 'updated'; }
        if (a.length >= MAX_SHELF) { toast('Rak penuh (maks ' + MAX_SHELF + ').', 'warning'); return false; }
        m.note = m.note || ''; m.added = Date.now(); m.url = m.url || detailUrl(m.id);
        a.unshift(m); shelfWrite(a); return 'added';
    }
    function shelfToggle(m) {
        if (shelfHas(m.id)) { var a = shelfRead(), idx = -1, item = null; a.some(function (x, k) { if (String(x.id) === String(m.id)) { idx = k; item = x; return true; } return false; }); a.splice(idx, 1); shelfWrite(a); lastUndo = { item: item, index: idx }; toast(L.deleted, 'info'); return false; }
        var r = shelfAdd(m); if (r === 'added') toast(IS_ID ? '<i class="fas fa-book" aria-hidden="true"></i> Tersimpan ke Rak Saya' : '<i class="fas fa-book" aria-hidden="true"></i> Saved to My Shelf'); return r === 'added';
    }
    var lastUndo = null;
    function paintBadge() { var b = $('.sonic-schelf-badge'); if (!b) return; var n = shelfRead().length; b.textContent = n > 99 ? '99+' : n; b.hidden = !n; }

    /* ===== ekspor daftar pustaka ===== */
    function parseName(s) { s = String(s).replace(/\s+/g, ' ').trim(); if (s.indexOf(',') > -1) { var p = s.split(','); return { last: p[0].trim(), first: p.slice(1).join(',').trim(), raw: s }; } var t = s.split(' '); var last = t.pop(); return { last: last, first: t.join(' '), raw: s }; }
    function ini(f) { return f ? f.split(/[\s.]+/).filter(Boolean).map(function (w) { return w[0].toUpperCase() + '.'; }).join(' ') : ''; }
    function risFor(items) { return items.map(function (m) { var r = ['TY  - BOOK']; auArr(m).forEach(function (a) { r.push('AU  - ' + a); }); if (m.title) r.push('TI  - ' + m.title); if (m.year) r.push('PY  - ' + m.year); if (m.publisher) r.push('PB  - ' + m.publisher); if (m.place) r.push('CY  - ' + m.place); if (m.edition) r.push('ET  - ' + m.edition); if (m.isbn) r.push('SN  - ' + m.isbn); if (m.call) r.push('N1  - Call number: ' + m.call); if (m.note) r.push('N1  - Catatan: ' + m.note); r.push('UR  - ' + (m.url || detailUrl(m.id)), 'ER  - '); return r.join('\n'); }).join('\n\n'); }
    function bibFor(items) { return items.map(function (m) { var A = auArr(m).map(parseName); var key = ((A[0] ? A[0].last : 'anon').toLowerCase().replace(/[^a-z0-9]/g, '') || 'anon') + (m.year || '') + String(m.title || '').split(' ')[0].toLowerCase().replace(/[^a-z0-9]/g, ''); var f = [['title', m.title], ['author', A.map(function (a) { return a.raw; }).join(' and ')], ['year', m.year], ['publisher', m.publisher], ['address', m.place], ['edition', m.edition], ['isbn', m.isbn], ['note', m.call ? 'Call number: ' + m.call : '']]; return '@book{' + key + ',\n' + f.filter(function (x) { return x[1]; }).map(function (x) { return '  ' + x[0] + ' = {' + x[1] + '}'; }).join(',\n') + '\n}'; }).join('\n\n'); }
    function csvFor(items) { return ['id,title,authors,year,publisher,isbn,call_number,url,note'].concat(items.map(function (m) { return [m.id, m.title, auArr(m).join('; '), m.year, m.publisher, m.isbn, m.call, m.url || detailUrl(m.id), m.note || ''].map(function (v) { return '"' + String(v == null ? '' : v).replace(/"/g, '""') + '"'; }).join(','); })).join('\r\n'); }
    function apaLine(m) { var A = auArr(m).map(parseName); var f = A.map(function (a) { return a.last + (a.first ? ', ' + ini(a.first) : ''); }); var au = f.length ? (f.length === 1 ? f[0] : f.slice(0, -1).join(', ') + ', & ' + f.slice(-1)) : ''; return (au ? au + ' (' + (m.year || 'n.d.') + '). ' : '') + m.title + (m.edition ? ' (' + m.edition + ')' : '') + '. ' + (m.publisher || ''); }
    function printItems(items) { var w = window.open('', '_blank'); if (!w) { toast('Popup diblokir — izinkan popup untuk mencetak.', 'error'); return; } var rows = items.map(function (m, i) { return '<tr><td>' + (i + 1) + '</td><td><b>' + esc(m.title) + '</b><br><small>' + esc(auArr(m).join('; ')) + (m.year ? ' · ' + esc(m.year) : '') + (m.call ? ' · ' + esc(m.call) : '') + '</small><br><span class="apa">' + esc(apaLine(m)) + '</span>' + (m.note ? '<br><em>Catatan: ' + esc(m.note) + '</em>' : '') + '</td><td>' + esc(m.isbn || '') + '</td></tr>'; }).join(''); w.document.write('<!doctype html><html><head><title>Rak Saya — SONIC OPAC</title><style>body{font-family:Georgia,serif;padding:28px;color:#111}h1{font-size:19px}table{width:100%;border-collapse:collapse;font-size:12.5px}td{border-bottom:1px solid #ccc;padding:8px 6px;vertical-align:top}small{color:#555}.apa{color:#222}</style></head><body><h1>Rak Saya — Daftar Pustaka</h1><p>' + new Date().toLocaleString(IS_ID ? 'id-ID' : 'en-US') + ' · ' + items.length + ' judul · format APA</p><table>' + rows + '</table></body></html>'); w.document.close(); setTimeout(function () { w.print(); }, 350); }
    function exportShelf(kind, items) { if (!items.length) { toast(L.empty, 'warning'); return; } if (kind === 'ris') download('rak-saya.ris', risFor(items), 'application/x-research-info-systems'); else if (kind === 'bib') download('rak-saya.bib', bibFor(items), 'application/x-bibtex'); else if (kind === 'csv') download('rak-saya.csv', '\ufeff' + csvFor(items), 'text/csv'); else if (kind === 'print') { printItems(items); return; } toast(L.exp + ' ' + kind.toUpperCase() + ' <i class="fas fa-check" aria-hidden="true"></i> (' + items.length + ')'); }

    /* ===== tautan berbagi rak ===== */
    function b64enc(s) { return btoa(unescape(encodeURIComponent(s))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, ''); }
    function b64dec(s) { s = s.replace(/-/g, '+').replace(/_/g, '/'); while (s.length % 4) s += '='; return decodeURIComponent(escape(atob(s))); }
    function shareShelf() { var items = shelfRead().map(function (m) { return { id: m.id, title: m.title, authors: auArr(m), year: m.year, publisher: m.publisher, isbn: m.isbn, call: m.call, cover: m.cover, note: m.note }; }); var url = location.href.split('#')[0] + '#schelf=' + b64enc(JSON.stringify(items)); if (url.length > 8000) { toast(L.tooLong, 'warning'); return; } copyText(url).then(function () { toast(L.link + ' <i class="fas fa-check" aria-hidden="true"></i> '); }).catch(function () { prompt(L.link, url); }); }
    function importFromHash() { var m = location.hash.match(/#schelf=([A-Za-z0-9\-_]+)/); if (!m) return; var items; try { items = JSON.parse(b64dec(m[1])); } catch (e) { return; } if (!Array.isArray(items) || !items.length) return; var M = modal('sonicImportModal', L.share); M.body.innerHTML = '<p style="color:var(--sonic-text)">' + esc(L.importQ) + ' (' + items.length + ')</p><div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1rem"><button type="button" class="sonic-btn-outline" data-no><i class="fas fa-times" aria-hidden="true"></i> </button><button type="button" class="sonic-btn" data-yes><i class="fas fa-file-import" aria-hidden="true"></i>  ' + esc(L.exp === 'Ekspor' ? 'Impor' : 'Import') + '</button></div>'; $('[data-no]', M.body).onclick = M.close; $('[data-yes]', M.body).onclick = function () { var n = 0; items.forEach(function (it) { if (it && it.id && shelfAdd(it) === 'added') n++; }); M.close(); toast(n + L.imported); try { history.replaceState(null, '', location.href.split('#')[0]); } catch (e) {} }; }

    /* ===== UI Rak Saya ===== */
    var shelfSel = {};
    function openShelf() {
        if (S.shelf === false) return;
        var M = modal('sonicSchelfModal', '<i class="fas fa-book" aria-hidden="true"></i> ' + L.shelf);
        var view = lsGet(VIEW_KEY, { q: '', sort: 'added' });
        M.body.innerHTML =
            '<div class="sonic-schelf-tools"><input type="text" class="sonic-schelf-q" placeholder="' + esc(L.ph) + '" value="' + esc(view.q) + '"><select class="sonic-schelf-sort sonic-facet-select"><option value="added">' + (IS_ID ? 'Terbaru disimpan' : 'Recently added') + '</option><option value="title">' + (IS_ID ? 'Judul A–Z' : 'Title A–Z') + '</option><option value="author">' + (IS_ID ? 'Pengarang A–Z' : 'Author A–Z') + '</option><option value="year">' + (IS_ID ? 'Tahun terbaru' : 'Newest year') + '</option></select></div>' +
            '<div class="sonic-schelf-bulk" hidden></div><div class="sonic-schelf-undo" hidden></div><div class="sonic-schelf-list"></div>' +
            '<div class="sonic-schelf-foot"><button type="button" class="sonic-mini-btn" data-exp="ris"><i class="fas fa-file-export"></i> RIS</button><button type="button" class="sonic-mini-btn" data-exp="bib"><i class="fas fa-file-export"></i> BibTeX</button><button type="button" class="sonic-mini-btn" data-exp="csv"><i class="fas fa-file-csv"></i> CSV</button><button type="button" class="sonic-mini-btn" data-exp="print"><i class="fas fa-print"></i> ' + esc(L.print) + '</button><button type="button" class="sonic-mini-btn" data-share><i class="fas fa-link"></i> ' + esc(L.link) + '</button><span style="flex:1"></span><button type="button" class="sonic-mini-btn sonic-schelf-clear"><i class="fas fa-trash-alt"></i> ' + esc(L.clear) + '</button></div>';
        var q = $('.sonic-schelf-q', M.body), sort = $('.sonic-schelf-sort', M.body), list = $('.sonic-schelf-list', M.body), bulk = $('.sonic-schelf-bulk', M.body), undoBar = $('.sonic-schelf-undo', M.body);
        sort.value = view.sort; shelfSel = {};
        function filtered() { var a = shelfRead(); var qq = view.q.toLowerCase(); if (qq) a = a.filter(function (m) { return (m.title + ' ' + auArr(m).join(' ') + ' ' + (m.note || '')).toLowerCase().indexOf(qq) > -1; }); return a.slice().sort(function (x, y) { return view.sort === 'title' ? String(x.title).localeCompare(String(y.title)) : view.sort === 'author' ? auArr(x).join('').localeCompare(auArr(y).join('')) : view.sort === 'year' ? (parseInt(y.year, 10) || 0) - (parseInt(x.year, 10) || 0) : (y.added || 0) - (x.added || 0); }); }
        function render() {
            var items = filtered();
            Object.keys(shelfSel).forEach(function (id) { if (!shelfHas(id)) delete shelfSel[id]; });
            var n = Object.keys(shelfSel).length;
            bulk.hidden = !n; bulk.innerHTML = n ? '<b>' + n + ' ' + esc(L.sel) + '</b><button type="button" class="sonic-mini-btn" data-bexp><i class="fas fa-file-export"></i> RIS</button><button type="button" class="sonic-mini-btn" data-bdel><i class="fas fa-trash-alt"></i> ' + esc(L.del) + '</button><button type="button" class="sonic-mini-btn" data-bnone><i class="fas fa-times" aria-hidden="true"></i> </button>' : '';
            if (!items.length) { list.innerHTML = '<p class="sonic-schelf-empty">' + esc(L.empty) + '</p>'; return; }
            list.innerHTML = items.map(function (m) { return '<div class="sonic-schelf-row" data-id="' + esc(m.id) + '"><input type="checkbox" data-sel "' + esc(m.id) + '" ' + (shelfSel[m.id] ? 'checked' : '') + '>' + coverImg(m) + '<div class="sonic-schelf-info"><a class="sonic-schelf-title" href="' + esc(m.url || detailUrl(m.id)) + '">' + esc(m.title) + '</a><div class="sonic-schelf-meta">' + esc(auArr(m).join('; ')) + (m.year ? ' · ' + esc(m.year) : '') + (m.call ? ' · ' + esc(m.call) : '') + '</div><div class="sonic-schelf-note">' + (m.note ? '<i class="fas fa-pen" aria-hidden="true"></i> ' + esc(m.note) : '') + '</div></div><div class="sonic-schelf-acts"><button type="button" class="sonic-mini-btn" data-note title="' + esc(L.note) + '"><i class="fas fa-pen"></i></button><button type="button" class="sonic-mini-btn" data-cmp title="' + esc(L.cmp) + '"><i class="fas fa-balance-scale"></i></button><button type="button" class="sonic-mini-btn" data-del title="' + esc(L.del) + '"><i class="fas fa-trash-alt"></i></button></div></div>'; }).join('');
        }
        function showUndo() { if (!lastUndo || !lastUndo.item) { undoBar.hidden = true; return; } undoBar.hidden = false; undoBar.innerHTML = esc(L.deleted) + ': <b>' + esc(lastUndo.item.title) + '</b> <button type="button" class="sonic-mini-btn" data-undo><i class="fas fa-undo"></i> ' + esc(L.undo) + '</button>'; clearTimeout(showUndo.t); showUndo.t = setTimeout(function () { undoBar.hidden = true; lastUndo = null; }, 6000); }
        q.addEventListener('input', debounce(function () { view.q = q.value; lsSet(VIEW_KEY, view); render(); }, 150));
        sort.addEventListener('change', function () { view.sort = sort.value; lsSet(VIEW_KEY, view); render(); });
        M.body.addEventListener('click', function (e) {
            var ex = e.target.closest('[data-exp]'); if (ex) { exportShelf(ex.getAttribute('data-exp'), filtered()); return; }
            if (e.target.closest('[data-share]')) { shareShelf(); return; }
            if (e.target.closest('.sonic-schelf-clear')) { if (!shelfRead().length || !window.confirm(L.clearQ)) return; lsSet(SHELF_KEY + '.bak', shelfRead()); shelfWrite([]); render(); toast(L.deleted, 'info'); return; }
            if (e.target.closest('[data-undo]')) { if (lastUndo && lastUndo.item) { var a = shelfRead(); a.splice(Math.min(lastUndo.index, a.length), 0, lastUndo.item); shelfWrite(a); lastUndo = null; undoBar.hidden = true; render(); } return; }
            if (e.target.closest('[data-bexp]')) { exportShelf('ris', shelfRead().filter(function (m) { return shelfSel[m.id]; })); return; }
            if (e.target.closest('[data-bdel]')) { var a = shelfRead().filter(function (m) { return !shelfSel[m.id]; }); shelfWrite(a); shelfSel = {}; render(); return; }
            if (e.target.closest('[data-bnone]')) { shelfSel = {}; render(); return; }
            var row = e.target.closest('.sonic-schelf-row'); if (!row) return;
            var id = row.getAttribute('data-id'); var m = shelfRead().filter(function (x) { return String(x.id) === String(id); })[0];
            if (e.target.closest('[data-del]')) { var a2 = shelfRead(), idx = -1; a2.some(function (x, k) { if (String(x.id) === String(id)) { idx = k; return true; } return false; }); lastUndo = { item: a2[idx], index: idx }; a2.splice(idx, 1); shelfWrite(a2); render(); showUndo(); return; }
            if (e.target.closest('[data-cmp]')) { if (m) cmpToggle(m); return; }
            if (e.target.closest('[data-note]')) { var holder = $('.sonic-schelf-note', row); holder.innerHTML = '<input class="sonic-schelf-note-inp" maxlength="140" placeholder="' + esc(L.note) + '" value="' + esc(m && m.note || '') + '">'; var inp = $('input', holder); inp.focus(); var commit = function () { var a3 = shelfRead(); a3.forEach(function (x) { if (String(x.id) === String(id)) x.note = inp.value.slice(0, 140); }); shelfWrite(a3); render(); }; inp.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') commit(); if (ev.key === 'Escape') render(); }); inp.addEventListener('blur', commit); return; }
        });
        M.body.addEventListener('change', function (e) { var c = e.target.closest('[data-sel]'); if (!c) return; var id = c.getAttribute('data-sel'); if (c.checked) shelfSel[id] = 1; else delete shelfSel[id]; render(); });
        render(); setTimeout(function () { q.focus(); }, 40);
    }

    /* ===== Bandingkan ===== */
    function cmpRead() { var a = lsGet(CMP_KEY, []); return Array.isArray(a) ? a : []; }
    function cmpWrite(a) { lsSet(CMP_KEY, a.slice(0, MAX_CMP)); }
    function cmpToggle(m) { if (S.compare === false) return; var a = cmpRead(); var i = -1; a.some(function (x, k) { if (String(x.id) === String(m.id)) { i = k; return true; } return false; }); if (i >= 0) { a.splice(i, 1); cmpWrite(a); toast(L.remove + ': ' + m.title, 'info'); } else { if (a.length >= MAX_CMP) { toast(L.cmpFull, 'warning'); return; } a.push(m); cmpWrite(a); toast(L.cmp + ': ' + esc(m.title) + ' <i class="fas fa-check" aria-hidden="true"></i> '); } paintDetailBtns(); if ($('#sonicCompareModal.active')) openCompare(); }
    function openCompare() {
        if (S.compare === false) return;
        var M = modal('sonicCompareModal', '<i class="fas fa-balance-scale" aria-hidden="true"></i> ' + L.cmpTitle);
        var items = cmpRead();
        var html = '<div class="sonic-cmp-add"><input type="text" class="sonic-cmp-q" placeholder="' + esc(L.cmpAdd) + '"><div class="sonic-cmp-sug"></div></div>';
        if (!items.length) html += '<p class="sonic-schelf-empty">' + esc(L.cmpEmpty) + '</p>';
        else {
            var rows = [['cover', ''], ['title', IS_ID ? 'Judul' : 'Title'], ['authors', IS_ID ? 'Pengarang' : 'Author'], ['year', IS_ID ? 'Tahun' : 'Year'], ['publisher', IS_ID ? 'Penerbit' : 'Publisher'], ['place', IS_ID ? 'Tempat' : 'Place'], ['edition', IS_ID ? 'Edisi' : 'Edition'], ['isbn', 'ISBN'], ['call', 'Call Number'], ['avail', L.avail], ['rating', L.rating]];
            html += '<div class="sonic-cmp-scroll"><table class="sonic-cmp-table"><tr><th></th>' + items.map(function (m) { return '<th><button type="button" class="sonic-mini-btn" data-cmp-del="' + esc(m.id) + '" title="' + esc(L.remove) + '"><i class="fas fa-times"></i></button></th>'; }).join('') + '</tr>';
            rows.forEach(function (r) {
                html += '<tr><td class="sonic-cmp-lbl">' + esc(r[1]) + '</td>' + items.map(function (m) {
                    var v = '';
                    if (r[0] === 'cover') v = coverImg(m, 'sonic-cmp-cover');
                    else if (r[0] === 'title') v = '<a href="' + esc(m.url || detailUrl(m.id)) + '"><b>' + esc(m.title) + '</b></a>';
                    else if (r[0] === 'authors') v = esc(auArr(m).join('; '));
                    else if (r[0] === 'rating') v = '<span data-rate="' + esc(m.id) + '">…</span>';
                    else if (r[0] === 'avail') v = m.avail ? esc(m.avail) + (m.total ? ' / ' + esc(m.total) : '') : '—';
                    else v = esc(m[r[0]] || '—');
                    return '<td>' + v + '</td>';
                }).join('') + '</tr>';
            });
            html += '</table></div>';
        }
        M.body.innerHTML = html;
        items.forEach(function (m) { fetch(base() + 'api/review.php?biblio_id=' + encodeURIComponent(m.id), { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (d) { var c = $('[data-rate="' + m.id + '"]', M.body); if (c) c.innerHTML = d && d.count ? '<i class="fas fa-star" aria-hidden="true"></i> ' + esc(d.avg) + ' (' + d.count + ')' : '—'; }).catch(function () { var c = $('[data-rate="' + m.id + '"]', M.body); if (c) c.textContent = '—'; }); });
        M.body.addEventListener('click', function (e) { var d = e.target.closest('[data-cmp-del]'); if (d) { cmpWrite(cmpRead().filter(function (x) { return String(x.id) !== d.getAttribute('data-cmp-del'); })); openCompare(); } });
        var q = $('.sonic-cmp-q', M.body), sug = $('.sonic-cmp-sug', M.body), ctrl = null;
        q.addEventListener('input', debounce(function () {
            var v = q.value.trim(); if (v.length < 2) { sug.innerHTML = ''; return; }
            if (ctrl) try { ctrl.abort(); } catch (e) {} ctrl = new AbortController();
            fetch(base() + 'api/suggest.php?q=' + encodeURIComponent(v), { signal: ctrl.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (data) {
                sug.innerHTML = (Array.isArray(data) ? data : []).filter(function (it) { return it.t === 'title' && it.id; }).map(function (it) { return '<button type="button" class="sonic-cmp-sug-item" data-add="' + esc(it.id) + '" data-title="' + esc(it.v) + '" data-author="' + esc(it.author || '') + '" data-year="' + esc(it.year || '') + '" data-cover="' + esc(it.cover || '') + '"><i class="fas fa-book"></i> ' + esc(it.v) + ' <small>' + esc(it.author || '') + '</small></button>'; }).join('');
            }).catch(function () {});
        }, 250));
        sug.addEventListener('click', function (e) { var b = e.target.closest('[data-add]'); if (!b) return; cmpToggle({ id: b.getAttribute('data-add'), title: b.getAttribute('data-title'), authors: b.getAttribute('data-author'), year: b.getAttribute('data-year'), cover: b.getAttribute('data-cover'), url: detailUrl(b.getAttribute('data-add')) }); });
    }

    /* ===== TTS deskripsi ===== */
    function initTts() {
        if (S.tts === false || !('speechSynthesis' in window)) return;
        var blk = $('#tab-description .sonic-info-block'); if (!blk) return;
        var txt = $('.sonic-abstract-text', blk); if (!txt || !txt.textContent.trim()) return;
        var bar = el('div', 'sonic-tts-bar');
        bar.innerHTML = '<button type="button" class="sonic-mini-btn" data-tts="play"><i class="fas fa-volume-up"></i> ' + esc(L.tts) + '</button><button type="button" class="sonic-mini-btn" data-tts="pause" hidden><i class="fas fa-pause"></i></button><button type="button" class="sonic-mini-btn" data-tts="stop" hidden><i class="fas fa-stop"></i></button><select class="sonic-tts-rate sonic-facet-select" title="Speed"><option value="0.8">0.8×</option><option value="1" selected>1×</option><option value="1.2">1.2×</option><option value="1.5">1.5×</option></select><span class="sonic-tts-status" aria-live="polite"></span>';
        var h5 = $('h5', blk); if (h5 && h5.nextSibling) blk.insertBefore(bar, h5.nextSibling); else blk.appendChild(bar);
        var chunks = [], idx = 0, active = false;
        function build() { var text = txt.textContent.replace(/\s+/g, ' ').trim(); var parts = text.match(/[^.!?]+[.!?]*/g) || [text]; chunks = []; var cur = ''; parts.forEach(function (p) { if ((cur + p).length > 180 && cur) { chunks.push(cur); cur = p; } else cur += p; }); if (cur) chunks.push(cur); }
        function status(m) { $('.sonic-tts-status', bar).textContent = m || ''; }
        function paint() { $('[data-tts="play"]', bar).hidden = active; $('[data-tts="pause"]', bar).hidden = !active; $('[data-tts="stop"]', bar).hidden = !active; }
        function speakNext() { if (idx >= chunks.length) { active = false; paint(); status(''); return; } var u = new SpeechSynthesisUtterance(chunks[idx]); u.lang = IS_ID ? 'id-ID' : 'en-US'; u.rate = parseFloat($('.sonic-tts-rate', bar).value) || 1; u.onend = function () { idx++; speakNext(); }; u.onerror = function () { active = false; paint(); status(L.ttsFail); }; status(L.reading + ' (' + (idx + 1) + '/' + chunks.length + ')'); speechSynthesis.speak(u); }
        function stop() { try { speechSynthesis.cancel(); } catch (e) {} active = false; idx = 0; paint(); status(''); }
        bar.addEventListener('click', function (e) { var b = e.target.closest('[data-tts]'); if (!b) return; var a = b.getAttribute('data-tts'); if (a === 'play') { if (speechSynthesis.paused && active) { speechSynthesis.resume(); status(L.reading); return; } build(); idx = 0; active = true; paint(); try { speechSynthesis.cancel(); } catch (e2) {} speakNext(); } else if (a === 'pause') { if (active) { speechSynthesis.pause(); status(L.paused); } } else stop(); });
        window.addEventListener('pagehide', stop);
    }

    /* ===== Pindai ISBN ===== */
    var scanP = null;
    function loadScanLib() { if (window.Html5Qrcode) return Promise.resolve(); if (!scanP) scanP = new Promise(function (res, rej) { var s = document.createElement('script'); s.src = base() + 'assets/plugin/html5-qrcode/html5-qrcode.min.js'; s.onload = res; s.onerror = function () { rej(new Error('lib')); }; document.head.appendChild(s); }); return scanP; }
    function goIsbn(v) { v = String(v).replace(/[^0-9Xx]/g, ''); if (v.length < 8) { toast('ISBN tidak valid.', 'warning'); return; } location.href = 'index.php?isbn=' + encodeURIComponent(v) + '&search=search'; }
    function openScan() {
        if (S.scan === false) return;
        var scanner = null, stopped = false;
        function stop() { stopped = true; if (scanner) { try { scanner.stop().then(function () { try { scanner.clear(); } catch (e) {} }).catch(function () {}); } catch (e) {} scanner = null; } }
        var M = modal('sonicScanModal', '<i class="fas fa-camera" aria-hidden="true"></i> ' + L.scanTitle, stop);
        M.body.innerHTML = '<div class="sonic-scan-wrap"><div id="sonicScanReader" class="sonic-scan-reader"></div><p class="sonic-scan-status" id="sonicScanStatus">' + esc(L.scanHint) + '</p><form class="sonic-scan-manual"><input type="text" class="sonic-facet-input" placeholder="' + esc(L.scanManual) + '" inputmode="numeric" autocomplete="off"><button type="submit" class="sonic-btn"><i class="fas fa-bolt"></i> ' + (IS_ID ? 'Cari' : 'Search') + '</button></form></div>';
        $('.sonic-scan-manual', M.body).addEventListener('submit', function (e) { e.preventDefault(); stop(); goIsbn($('input', e.target).value); });
        var st = $('#sonicScanStatus', M.body);
        if (!window.isSecureContext) { st.textContent = L.scanHttps; return; }
        loadScanLib().then(function () {
            if (stopped || !M.root.classList.contains('active')) return;
            scanner = new Html5Qrcode('sonicScanReader');
            var fmts = window.Html5QrcodeSupportedFormats ? [Html5QrcodeSupportedFormats.EAN_13, Html5QrcodeSupportedFormats.EAN_8, Html5QrcodeSupportedFormats.UPC_A, Html5QrcodeSupportedFormats.UPC_E] : undefined;
            return scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: { width: 260, height: 160 }, formatsToSupport: fmts }, function (code) { if (stopped) return; if (/^\d{8,14}$/.test(code)) { st.textContent = L.scanOk + code; stop(); setTimeout(function () { goIsbn(code); }, 250); } }, function () {});
        }).catch(function () { st.textContent = L.scanFail; });
    }

    /* ===== dock + tombol detail + injeksi pencarian ===== */
    function buildDock() {
        if (S.shelf === false && S.scan === false) return;
        var dock = el('div', 'sonic-scholar-dock');
        dock.innerHTML = (S.shelf !== false ? '<button type="button" class="sonic-scholar-dock-btn" id="sonicSchelfDock" title="' + esc(L.shelf) + ' (Ctrl+B)" aria-label="' + esc(L.shelf) + '"><i class="fas fa-bookmark"></i><span class="sonic-schelf-badge" hidden>0</span></button>' : '') + (S.scan !== false ? '<button type="button" class="sonic-scholar-dock-btn" id="sonicScanDock" title="' + esc(L.scan) + '" aria-label="' + esc(L.scan) + '"><i class="fas fa-barcode"></i></button>' : '');
        document.body.appendChild(dock);
        /* BATCH 11 FIX-UI: FAB Tanya Pustakawan (#sonicAskFab) ada di kiri-bawah.
           Dock diukur & dinaikkan ke atasnya; mengalah saat panel pustakawan terbuka. */
        function place() {
            if (dock.dataset.inFooter === '1') return;   /* BATCH 12: sudah di footer */
            var fab = document.getElementById('sonicAskFab') || document.querySelector('.sonic-ask-fab');
            var b = 16, open = false;
            if (fab) {
                var r = fab.getBoundingClientRect();
                if (r.width > 0 && r.height > 0) b = Math.max(16, window.innerHeight - r.top + 10);
                open = fab.getAttribute('aria-expanded') === 'true';
            }
            dock.style.bottom = b + 'px';
            dock.style.opacity = open ? '0' : '1';
            dock.style.pointerEvents = open ? 'none' : '';
        }
        place();
        window.addEventListener('resize', debounce(place, 120));
        window.addEventListener('load', place);
        document.addEventListener('click', function () { setTimeout(place, 60); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setTimeout(place, 60); });
        var sb = $('#sonicSchelfDock'); if (sb) sb.addEventListener('click', openShelf);
        var sc = $('#sonicScanDock'); if (sc) sc.addEventListener('click', openScan);
        paintBadge();
    }
    function paintDetailBtns() {
        var m = detailMeta(); if (!m) return;
        var b1 = $('#sonicSchelfAdd'); if (b1) { var on = shelfHas(m.id); b1.innerHTML = '<i class="fas ' + (on ? 'fa-bookmark' : 'fa-plus') + '" aria-hidden="true"></i> ' + esc(on ? L.saved : L.add); b1.classList.toggle('active', on); }
        var b2 = $('#sonicCmpAdd'); if (b2) { var on2 = cmpRead().some(function (x) { return String(x.id) === String(m.id); }); b2.innerHTML = '<i class="fas fa-balance-scale"></i> ' + esc(L.cmp) + (on2 ? ' <i class="fas fa-check" aria-hidden="true"></i> ' : ''); b2.classList.toggle('active', on2); }
    }
    function initDetail() {
        var m = detailMeta(); var acts = $('.sonic-detail-actions'); if (!m || !acts) return;
        if (S.shelf !== false) { var b1 = el('a', 'sonic-action-btn'); b1.href = 'javascript:void(0)'; b1.id = 'sonicSchelfAdd'; b1.addEventListener('click', function () { shelfToggle(m); paintDetailBtns(); }); acts.appendChild(b1); }
        if (S.compare !== false) { var b2 = el('a', 'sonic-action-btn'); b2.href = 'javascript:void(0)'; b2.id = 'sonicCmpAdd'; b2.addEventListener('click', function () { cmpToggle(m); }); acts.appendChild(b2); }
        paintDetailBtns();
    }
    function injectScanBtn() {
        if (S.scan === false) return;
        var wrap = $('.sonic-input-wrap'); if (!wrap || $('#sonicScanInline')) return;
        var b = el('button', 'sonic-scan-inline'); b.type = 'button'; b.id = 'sonicScanInline'; b.title = L.scan; b.setAttribute('aria-label', L.scan); b.innerHTML = '<i class="fas fa-barcode"></i>';
        var go = $('.sonic-search-go', wrap); if (go) wrap.insertBefore(b, go); else wrap.appendChild(b);
        b.addEventListener('click', openScan);
    }

    /* ===== init ===== */
    function typing(e) { return e.target && e.target.closest && e.target.closest('input,textarea,select,[contenteditable="true"]'); }
    document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && String(e.key).toLowerCase() === 'b' && !typing(e)) { e.preventDefault(); openShelf(); } });
    window.addEventListener('storage', function (e) { if (e.key === SHELF_KEY) { paintBadge(); if ($('#sonicSchelfModal.active')) openShelf(); } });
    function init() { try { buildDock(); } catch (e) {} try { initDetail(); } catch (e) {} try { initTts(); } catch (e) {} try { injectScanBtn(); } catch (e) {} try { importFromHash(); } catch (e) {} if (window.SONIC_DEBUG) console.log('%cSONIC Scholar Pack (Batch 11): ACTIVE', 'color:#2c83a0;font-weight:700;'); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
    window.SonicScholar = { version: '11.0.0', openShelf: openShelf, openCompare: openCompare, openScan: openScan };
})();

;/* --- sonic-plus.js --- */
/**
 * SONIC PLUS PACK — BATCH 13 (additif, tanpa dependensi baru)
 * 1) Access+ : disleksia, garis baca, kontras tinggi, mode fokus, sorot tautan
 * 2) Print Kit : label rak + kartu katalog (cetak mm), bulk label dari Rak Saya
 * 3) Kuis Literasi : 8 soal ID/EN, skor + badge + rekor + bagikan
 * Kontrak: window.SONIC_CFG.plus, #sonicCiteData, window.qrcode (lokal), modal .sonic-terminal.
 */
(function () {
    'use strict';
    if (window.__sonicPlus) return; window.__sonicPlus = true;
    var CFG = window.SONIC_CFG || {}, P = CFG.plus || {};
    var IS_ID = /^id/i.test(String(CFG.lang || document.documentElement.lang || 'en'));
    function $(s, c) { return (c || document).querySelector(s); }
    function $all(s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); }
    function el(t, c, h) { var n = document.createElement(t); if (c) n.className = c; if (h != null) n.innerHTML = h; return n; }
    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
    function toast(m, t) { if (window.toastr) toastr[t || 'success'](m); }
    function lsGet(k, f) { try { var v = localStorage.getItem(k); return v ? JSON.parse(v) : f; } catch (e) { return f; } }
    function lsSet(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
    function libName() { var t = $('.sonic-footer-title'); return (t && t.textContent.trim()) || (IS_ID ? 'Perpustakaan' : 'Library'); }
    function auArr(m) { var a = m.authors; if (Array.isArray(a)) return a.map(function (x) { return String(x).trim(); }).filter(Boolean); return String(a || '').split(/;|·/).map(function (x) { return x.trim(); }).filter(Boolean); }
    function modal(id, title) {
        var m = document.getElementById(id);
        if (!m) {
            m = el('div', 'sonic-modal'); m.id = id; m.setAttribute('data-plus', '1');
            m.innerHTML = '<div class="sonic-terminal sonic-terminal-wide"><div class="sonic-terminal-head"><span class="sonic-dot r"></span><span class="sonic-dot y"></span><span class="sonic-dot g"></span><span class="sonic-terminal-title"></span><button type="button" class="sonic-terminal-close" data-close>&times;</button></div><div class="sonic-terminal-body"></div></div>';
            document.body.appendChild(m);
            m.addEventListener('click', function (e) { if (e.target === m || e.target.hasAttribute('data-close')) m.classList.remove('active'); });
        }
        m.querySelector('.sonic-terminal-title').innerHTML = title;
        var body = m.querySelector('.sonic-terminal-body'); body.innerHTML = '';
        m.classList.add('active');
        return { body: body, root: m };
    }
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') $all('.sonic-modal[data-plus].active').forEach(function (m) { m.classList.remove('active'); }); });

    /* ===== 1) ACCESS+ ===== */
    var ACC_KEY = 'sonicAccess.v1';
    var acc = lsGet(ACC_KEY, { dys: 0, ruler: 0, hc: 0, focus: 0, links: 0 });
    var rT = null, rB = null, rOn = false;
    function rMove(y) { if (!rOn) return; var h = 46; rT.style.height = Math.max(0, y - h) + 'px'; rB.style.top = (y + h) + 'px'; }
    function rSet(on) {
        rOn = on;
        if (on && !rT) {
            rT = el('div', 'sonic-ruler-top'); rB = el('div', 'sonic-ruler-bot');
            document.body.appendChild(rT); document.body.appendChild(rB);
            document.addEventListener('mousemove', function (e) { rMove(e.clientY); });
            document.addEventListener('touchmove', function (e) { if (e.touches[0]) rMove(e.touches[0].clientY); }, { passive: true });
            rMove(window.innerHeight / 2);
        }
        if (rT) { rT.style.display = on ? 'block' : 'none'; rB.style.display = on ? 'block' : 'none'; }
    }
    function accApply() {
        var b = document.body;
        b.classList.toggle('sonic-acc-dys', !!acc.dys);
        b.classList.toggle('sonic-acc-hc', !!acc.hc);
        b.classList.toggle('sonic-acc-focus', !!acc.focus);
        b.classList.toggle('sonic-acc-links', !!acc.links);
        rSet(!!acc.ruler);
    }
    function openAccess() {
        var M = modal('sonicAccessModal', IS_ID ? '<i class="fas fa-wheelchair" aria-hidden="true"></i> Mode Baca Nyaman' : '<i class="fas fa-wheelchair" aria-hidden="true"></i> Comfort Reading');
        var rows = [
            ['dys', IS_ID ? 'Mode disleksia (renggang & mudah dibaca)' : 'Dyslexia-friendly spacing'],
            ['ruler', IS_ID ? 'Garis baca (ikuti kursor)' : 'Reading ruler (follows cursor)'],
            ['hc', IS_ID ? 'Kontras tinggi' : 'High contrast'],
            ['focus', IS_ID ? 'Mode fokus (sembunyikan dekorasi)' : 'Focus mode (hide decorations)'],
            ['links', IS_ID ? 'Garis bawahi semua tautan' : 'Underline all links']
        ];
        M.body.innerHTML = '<div class="sonic-acc-list">' + rows.map(function (r) { return '<label class="sonic-acc-row"><span>' + esc(r[1]) + '</span><span class="sonic-switch"><input type="checkbox" data-acc="' + r[0] + '" ' + (acc[r[0]] ? 'checked' : '') + '><i></i></span></label>'; }).join('') + '</div><div style="display:flex;justify-content:flex-end;margin-top:1rem"><button type="button" class="sonic-mini-btn" data-acc-reset><i class="fas fa-undo"></i> Reset</button></div>';
        M.body.addEventListener('change', function (e) { var c = e.target.closest('[data-acc]'); if (!c) return; acc[c.getAttribute('data-acc')] = c.checked ? 1 : 0; lsSet(ACC_KEY, acc); accApply(); });
        $('[data-acc-reset]', M.body).addEventListener('click', function () { acc = { dys: 0, ruler: 0, hc: 0, focus: 0, links: 0 }; lsSet(ACC_KEY, acc); accApply(); openAccess(); });
    }
    function initAccess() {
        if (P.access === false) return;
        accApply();
        var bar = $('.sonic-a11y-bar') || $('.sonic-nav-protected');
        if (!bar || $('#sonicAccessBtn')) return;
        var b = el('button', 'sonic-a11y-btn'); b.type = 'button'; b.id = 'sonicAccessBtn';
        b.title = IS_ID ? 'Mode Baca Nyaman' : 'Comfort reading'; b.setAttribute('aria-label', b.title);
        b.innerHTML = '<i class="fas fa-universal-access"></i>';
        b.addEventListener('click', openAccess); bar.appendChild(b);
    }

    /* ===== 2) PRINT KIT ===== */
    function detailMeta() {
        var src = $('#sonicCiteData'); if (!src) return null;
        var d; try { d = JSON.parse(src.textContent); } catch (e) { return null; }
        var img = $('.sonic-book-3d img'); var call = $('.sonic-call-number strong');
        return { id: d.id, title: d.title, authors: d.authors || [], year: d.year || '', publisher: d.publisher || '', place: d.place || '', edition: d.edition || '', isbn: d.isbn || '', url: d.url || ('index.php?p=show_detail&id=' + d.id), cover: img ? img.getAttribute('src') : '', call: call ? call.textContent.trim() : '' };
    }
    function qrSvg(url, cell) { if (typeof window.qrcode !== 'function') return ''; try { var q = window.qrcode(0, 'M'); q.addData(url); q.make(); return q.createSvgTag(cell || 2, 1); } catch (e) { return ''; } }
    function labelHtml(m) { return '<div class="pk-label"><div class="pk-call">' + esc(m.call || '—') + '</div><div class="pk-title">' + esc(m.title) + '</div><div class="pk-bottom"><span class="pk-qr">' + qrSvg(m.url, 2) + '</span><span class="pk-lib">' + esc(libName()) + '</span></div></div>'; }
    function cardHtml(m) { return '<div class="pk-card"><div class="pk-card-call">' + esc(m.call || '') + '</div><div class="pk-card-body"><b>' + esc(auArr(m).join('; ')) + '</b><br>' + esc(m.title) + (m.edition ? ' / ' + esc(m.edition) : '') + '. — ' + esc(m.place || '') + ' : ' + esc(m.publisher || '') + ', ' + esc(m.year || '') + '.<br>ISBN ' + esc(m.isbn || '—') + '</div></div>'; }
    var LABEL_BODY = '.pk-label{box-sizing:border-box;background:#fff;color:#000;border:1px solid #000;padding:3mm;font-family:Arial,sans-serif}.pk-call{font-size:16pt;font-weight:800}.pk-title{font-size:8pt;margin:1.5mm 0;max-height:10mm;overflow:hidden}.pk-bottom{display:flex;align-items:center;gap:2mm}.pk-qr svg{width:12mm;height:12mm}.pk-lib{font-size:6pt}';
    var LABEL_CSS = '@page{size:80mm 50mm;margin:3mm}body{margin:0}.pk-label{width:74mm;height:44mm}' + LABEL_BODY;
    var CARD_CSS = '@page{size:125mm 75mm;margin:4mm}body{margin:0}.pk-card{width:117mm;height:67mm;box-sizing:border-box;background:#fff;color:#000;border:1px solid #000;padding:4mm;font-family:Georgia,serif;font-size:9pt}.pk-card-call{font-weight:700;margin-bottom:2mm}';
    var SHEET_CSS = '@page{size:A4;margin:8mm}body{margin:0;display:grid;grid-template-columns:1fr 1fr;gap:4mm}.pk-label{width:100%;height:44mm;page-break-inside:avoid}' + LABEL_BODY;
    function printWin(title, inner, css) { var w = window.open('', '_blank'); if (!w) { toast(IS_ID ? 'Popup diblokir — izinkan popup.' : 'Popup blocked.', 'error'); return; } w.document.write('<!doctype html><html><head><title>' + esc(title) + '</title><style>' + css + '</style></head><body>' + inner + '</body></html>'); w.document.close(); setTimeout(function () { w.print(); }, 350); }
    function openPrintKit() {
        var m = detailMeta(); if (!m) return;
        var shelf = lsGet('sonicSchelf.v1', []);
        var M = modal('sonicPrintKitModal', IS_ID ? '<i class="fas fa-print" aria-hidden="true"></i> Label & Kartu' : '<i class="fas fa-print" aria-hidden="true"></i> Label & Card');
        M.body.innerHTML = '<div class="pk-grid"><div><h6>Label Rak</h6><div class="pk-preview">' + labelHtml(m) + '</div><button type="button" class="sonic-mini-btn" data-pk="label"><i class="fas fa-print"></i> ' + (IS_ID ? 'Cetak Label' : 'Print label') + '</button></div><div><h6>' + (IS_ID ? 'Kartu Katalog' : 'Catalog card') + '</h6><div class="pk-preview">' + cardHtml(m) + '</div><button type="button" class="sonic-mini-btn" data-pk="card"><i class="fas fa-print"></i> ' + (IS_ID ? 'Cetak Kartu' : 'Print card') + '</button></div></div>' + (shelf.length ? '<div style="margin-top:1rem"><button type="button" class="sonic-mini-btn" data-pk="all"><i class="fas fa-layer-group"></i> ' + (IS_ID ? 'Cetak Semua Label Rak (' + shelf.length + ')' : 'Print all shelf labels (' + shelf.length + ')') + '</button></div>' : '');
        M.body.addEventListener('click', function (e) {
            var b = e.target.closest('[data-pk]'); if (!b) return; var k = b.getAttribute('data-pk');
            if (k === 'label') printWin('Label', labelHtml(m), LABEL_CSS);
            else if (k === 'card') printWin('Kartu', cardHtml(m), CARD_CSS);
            else if (k === 'all') printWin('Labels', shelf.map(labelHtml).join(''), SHEET_CSS);
        });
    }
    function initPrintKit() {
        if (P.printkit === false) return;
        var acts = $('.sonic-detail-actions'); if (!acts || $('#sonicPrintKitBtn')) return;
        var b = el('a', 'sonic-action-btn'); b.href = 'javascript:void(0)'; b.id = 'sonicPrintKitBtn';
        b.innerHTML = '<i class="fas fa-tags"></i> ' + (IS_ID ? 'Label & Kartu' : 'Label & Card');
        b.addEventListener('click', openPrintKit); acts.appendChild(b);
    }

    /* ===== 3) KUIS LITERASI ===== */
    var QUIZ_KEY = 'sonicQuiz.v1';
    var QB = IS_ID ? [
        { q: 'Apa fungsi nomor panggil (call number) pada buku?', o: ['Harga buku', 'Alamat/lokasi buku di rak', 'Jumlah halaman', 'Kode kasir'], a: 1, x: 'Call number adalah alamat buku agar mudah ditemukan di rak.' },
        { q: 'ISBN adalah singkatan dari…', o: ['International Standard Book Number', 'Indonesian Serial Book Name', 'International Series Bibliography Node', 'Index Standar Buku Nasional'], a: 0, x: 'ISBN = identitas unik internasional untuk sebuah buku.' },
        { q: 'OPAC singkatan dari…', o: ['Online Public Access Catalog', 'Open Paper Archive Center', 'Online Paper Access Code', 'Official Public Article Catalog'], a: 0, x: 'OPAC = katalog publik yang diakses online.' },
        { q: 'Format sitasi APA umum dipakai di bidang…', o: ['Ilmu sosial & pendidikan', 'Kedokteran saja', 'Hukum saja', 'Teknik saja'], a: 0, x: 'APA lazim di ilmu sosial, psikologi, dan pendidikan.' },
        { q: 'Jika semua eksemplar dipinjam, Anda bisa…', o: ['Mereservasi (booking)', 'Membawa pulang paksa', 'Mengganti buku', 'Menunggu di rak'], a: 0, x: 'Reservasi membuat Anda antre resmi saat buku kembali.' },
        { q: 'Fitur "Virtual Shelf" menampilkan…', o: ['Buku tetangga di rak berdasarkan call number', 'Buku acak', 'Buku termahal', 'Buku rusak'], a: 0, x: 'Virtual Shelf meniru urutan rak fisik di sekitar buku.' },
        { q: 'Rak Saya berguna untuk…', o: ['Menyimpan koleksi & menyusun daftar pustaka', 'Menghapus katalog', 'Mengganti tema', 'Mencetak uang'], a: 0, x: 'Rak Saya = rak kurasi pribadi + ekspor RIS/BibTeX/CSV.' },
        { q: 'Denda keterlambatan dihitung berdasarkan…', o: ['Hari telat × tarif denda', 'Jumlah halaman', 'Warna sampul', 'Nama peminjam'], a: 0, x: 'Denda = hari terlambat (setelah grace) × tarif per hari.' }
    ] : [
        { q: 'What does a call number tell you?', o: ['Book price', 'The book\'s address on the shelf', 'Page count', 'Cashier code'], a: 1, x: 'A call number is the book\'s shelf address.' },
        { q: 'ISBN stands for…', o: ['International Standard Book Number', 'Indonesian Serial Book Name', 'International Series Bibliography Node', 'National Book Index'], a: 0, x: 'ISBN is a unique international book identifier.' },
        { q: 'OPAC stands for…', o: ['Online Public Access Catalog', 'Open Paper Archive Center', 'Online Paper Access Code', 'Official Public Article Catalog'], a: 0, x: 'OPAC = the public catalog accessed online.' },
        { q: 'APA citation style is common in…', o: ['Social sciences & education', 'Medicine only', 'Law only', 'Engineering only'], a: 0, x: 'APA is common in social sciences and education.' },
        { q: 'If all copies are loaned out, you can…', o: ['Place a reservation', 'Take it by force', 'Replace the book', 'Wait at the shelf'], a: 0, x: 'A reservation queues you officially for the next return.' },
        { q: 'The Virtual Shelf shows…', o: ['Neighbouring books by call number', 'Random books', 'Most expensive books', 'Damaged books'], a: 0, x: 'Virtual Shelf mimics the physical shelf order.' },
        { q: 'My Shelf is useful to…', o: ['Save items & build a bibliography', 'Delete the catalog', 'Change the theme', 'Print money'], a: 0, x: 'My Shelf = personal curation + RIS/BibTeX/CSV export.' },
        { q: 'Overdue fines are computed from…', o: ['Late days × fine rate', 'Page count', 'Cover colour', 'Borrower name'], a: 0, x: 'Fine = late days (after grace) × daily rate.' }
    ];
    function openQuiz() {
        var M = modal('sonicQuizModal', IS_ID ? '<i class="fas fa-graduation-cap" aria-hidden="true"></i> Kuis Literasi' : '<i class="fas fa-graduation-cap" aria-hidden="true"></i> InfoLit Quiz');
        var i = 0, score = 0, locked = false;
        function finish() {
            var best = lsGet(QUIZ_KEY, { best: 0, plays: 0 }); best.plays = (best.plays || 0) + 1; if (score > best.best) best.best = score; lsSet(QUIZ_KEY, best);
            var pct = Math.round(score / QB.length * 100);
            var badge = pct >= 90 ? (IS_ID ? 'Master Literasi' : 'Literacy Master') : pct >= 70 ? (IS_ID ? 'Penjelajah Andal' : 'Ace Explorer') : pct >= 50 ? (IS_ID ? 'Pembaca Aktif' : 'Active Reader') : (IS_ID ? 'Pemula Semangat' : 'Eager Beginner');
            M.body.innerHTML = '<div class="qz-done"><div class="qz-big">' + score + '/' + QB.length + '</div><div class="qz-badge"><i class="fas fa-award"></i> ' + esc(badge) + '</div><p class="qz-best">' + (IS_ID ? 'Rekor' : 'Best') + ': ' + best.best + '/' + QB.length + ' · ' + (IS_ID ? 'dimainkan' : 'plays') + ': ' + best.plays + '</p><div class="qz-actions"><button type="button" class="sonic-mini-btn" data-retry><i class="fas fa-redo"></i> ' + (IS_ID ? 'Ulangi' : 'Retry') + '</button><button type="button" class="sonic-mini-btn" data-share><i class="fab fa-whatsapp"></i> ' + (IS_ID ? 'Bagikan' : 'Share') + '</button></div></div>';
        }
        function render() {
            locked = false;
            if (i >= QB.length) return finish();
            var q = QB[i];
            M.body.innerHTML = '<div class="qz-head"><span>' + (IS_ID ? 'Soal ' : 'Q ') + (i + 1) + '/' + QB.length + '</span><span class="qz-score">' + (IS_ID ? 'Skor: ' : 'Score: ') + score + '</span></div><div class="qz-q">' + esc(q.q) + '</div><div class="qz-opts">' + q.o.map(function (o, k) { return '<button type="button" class="qz-opt" data-k="' + k + '">' + esc(o) + '</button>'; }).join('') + '</div><div class="qz-x" hidden></div><div class="qz-next" hidden><button type="button" class="sonic-btn" data-next>' + (IS_ID ? 'Lanjut' : 'Next') + ' →</button></div>';
        }
        M.body.addEventListener('click', function (e) {
            if (e.target.closest('[data-next]')) { i++; render(); return; }
            if (e.target.closest('[data-retry]')) { i = 0; score = 0; render(); return; }
            if (e.target.closest('[data-share]')) { var txt = (IS_ID ? 'Saya skor ' : 'I scored ') + score + '/' + QB.length + (IS_ID ? ' di Kuis Literasi SONIC OPAC! ' : ' on SONIC OPAC InfoLit Quiz! ') + location.href; window.open('https://wa.me/?text=' + encodeURIComponent(txt), '_blank', 'noopener'); return; }
            var o = e.target.closest('.qz-opt'); if (!o || locked) return; locked = true;
            var k = +o.getAttribute('data-k'), q = QB[i];
            $all('.qz-opt', M.body).forEach(function (b, j) { if (j === q.a) b.classList.add('ok'); else if (j === k) b.classList.add('no'); b.disabled = true; });
            if (k === q.a) score++;
            var x = $('.qz-x', M.body); x.hidden = false; x.innerHTML = (k === q.a ? '<i class="fas fa-check" aria-hidden="true"></i> ' : '<i class="fas fa-times" aria-hidden="true"></i> ') + esc(q.x);
            $('.qz-next', M.body).hidden = false;
            $('.qz-score', M.body).textContent = (IS_ID ? 'Skor: ' : 'Score: ') + score;
        });
        render();
    }
    function initQuiz() {
        if (P.quiz === false) return;
        var host = $('.sonic-scholar-dock') || $('#sonicFooterWidgets');
        if (!host || $('#sonicQuizDock')) return;
        var b = el('button', 'sonic-scholar-dock-btn'); b.type = 'button'; b.id = 'sonicQuizDock';
        b.title = IS_ID ? 'Kuis Literasi' : 'InfoLit Quiz'; b.setAttribute('aria-label', b.title);
        b.innerHTML = '<i class="fas fa-graduation-cap"></i>';
        b.addEventListener('click', openQuiz); host.appendChild(b);
    }

    function init() { try { initAccess(); } catch (e) {} try { initPrintKit(); } catch (e) {} try { initQuiz(); } catch (e) {} if (window.SONIC_DEBUG) console.log('%cSONIC Plus Pack (Batch 13): ACTIVE', 'color:#2c83a0;font-weight:700;'); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
    window.addEventListener('load', function () { try { initQuiz(); } catch (e) {} });
    window.SonicPlus = { version: '13.0.0', openAccess: openAccess, openPrintKit: openPrintKit, openQuiz: openQuiz };
})();

;/* --- sonic-guide.js --- */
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

;/* --- sonic-luxe.js --- */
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

;/* --- sonic-pocket.js --- */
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
