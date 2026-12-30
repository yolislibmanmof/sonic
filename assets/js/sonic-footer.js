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