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