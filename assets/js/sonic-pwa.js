/** SONIC PWA (BATCH 10) — register SW + install prompt + banner offline. Additif. */
(function () {
    'use strict';
    var CFG = window.SONIC_CFG || {};
    if (CFG.platform && CFG.platform.pwa === false) return;
    function base() { if (CFG.base) return CFG.base; var l = document.querySelector('link[href*="sonic-base.css"]'); return l ? l.href.replace(/assets\/css\/sonic-base\.css.*$/, '') : 'template/sonic/'; }

    /* Register service worker (scope assets/). Gagal = diam (http non-localhost). */
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register(base() + 'assets/sw.js').catch(function () {});
        });
    }

    /* Banner offline / online */
    var bar = document.createElement('div');
    bar.className = 'sonic-netbar'; bar.hidden = true;
    bar.innerHTML = '<i class="fas fa-wifi"></i> <span></span>';
    document.body.appendChild(bar);
    function net() {
        var on = navigator.onLine;
        bar.hidden = on;
        bar.classList.toggle('off', !on);
        bar.querySelector('span').textContent = on ? '' : 'Anda offline — beberapa fitur terbatas';
    }
    window.addEventListener('online', net); window.addEventListener('offline', net); net();

    /* Install prompt */
    var deferred = null;
    var btn = document.createElement('button');
    btn.type = 'button'; btn.className = 'sonic-install'; btn.hidden = true;
    btn.innerHTML = '<i class="fas fa-download"></i> Pasang Aplikasi';
    document.body.appendChild(btn);
    window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); deferred = e; btn.hidden = false; });
    btn.addEventListener('click', function () {
        if (!deferred) return;
        deferred.prompt();
        deferred.userChoice.then(function () { deferred = null; btn.hidden = true; });
    });
    window.addEventListener('appinstalled', function () { btn.hidden = true; deferred = null; });
})();