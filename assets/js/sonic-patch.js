/* SONIC · Presisi Pack v2.5 — lapisan interaksi. Vanilla, tanpa dependensi. */
(function () {
  'use strict';
  if (window.__sonicPatch) return; window.__sonicPatch = 1;
  var CFG = window.SONIC_PATCH || { ajax: 'index.php?sonic_ajax=', detail: false, id: 0, map: null };

  function $(s, r) { return (r || document).querySelector(s); }
  function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function debounce(fn, ms) { var t; return function () { clearTimeout(t); var a = arguments, self = this; t = setTimeout(function () { fn.apply(self, a); }, ms); }; }
  function store(key, val) { try { if (val === undefined) { var v = localStorage.getItem(key); return v ? JSON.parse(v) : null; } localStorage.setItem(key, JSON.stringify(val)); } catch (e) { return null; } }
  function ajax(action, extra) {
    var ctl = ('AbortController' in window) ? new AbortController() : null;
    var to = ctl ? setTimeout(function () { ctl.abort(); }, 7000) : null;
    return fetch(CFG.ajax + action + (extra || ''), { signal: ctl ? ctl.signal : undefined, headers: { Accept: 'application/json' } })
      .then(function (r) { return r.json(); }).catch(function () { return null; })
      .finally(function () { if (to) clearTimeout(to); });
  }
  function copyText(t) {
    if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(t).then(function () { return true; }, function () { return legacyCopy(t); });
    return Promise.resolve(legacyCopy(t));
  }
  function legacyCopy(t) { var ta = document.createElement('textarea'); ta.value = t; ta.style.cssText = 'position:fixed;opacity:0'; document.body.appendChild(ta); ta.select(); var ok = false; try { ok = document.execCommand('copy'); } catch (e) {} ta.remove(); return ok; }
  function download(name, blob) { var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = name; document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 800); }
  var anims = new WeakMap();
  function countUp(el, to) {
    to = parseInt(to, 10) || 0;
    if (anims.has(el)) cancelAnimationFrame(anims.get(el));
    var from = parseInt(String(el.textContent).replace(/\D/g, ''), 10) || 0, t0 = performance.now(), dur = 900;
    function step(t) { var p = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - p, 3); el.textContent = Math.round(from + (to - from) * e).toLocaleString('id-ID'); if (p < 1) anims.set(el, requestAnimationFrame(step)); }
    anims.set(el, requestAnimationFrame(step));
  }

  /* ---------- ikon SVG ---------- */
  var P = {
    'map-pin': '<path d="M12 21s-7-5.1-7-11a7 7 0 0 1 14 0c0 5.9-7 11-7 11z"/><circle cx="12" cy="10" r="2.6"/>',
    map: '<path d="M9 4L3 6v14l6-2 6 2 6-2V4l-6 2-6-2z"/><path d="M9 4v14M15 6v14"/>',
    navigation: '<path d="M3 11l18-8-8 18-2-8-8-2z"/>',
    copy: '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/>',
    check: '<path d="M4 12.5l5 5L20 6.5"/>',
    x: '<path d="M6 6l12 12M18 6L6 18"/>',
    maximize: '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
    minimize: '<path d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5"/>',
    plus: '<path d="M12 5v14M5 12h14"/>',
    minus: '<path d="M5 12h14"/>',
    bookmark: '<path d="M6 3h12v18l-6-4.5L6 21z"/>',
    'bookmark-plus': '<path d="M6 3h12v18l-6-4.5L6 21z"/><path d="M12 7v6M9 10h6"/>',
    'bookmark-check': '<path d="M6 3h12v18l-6-4.5L6 21z"/><path d="M9.3 9.8l2 2 3.4-3.4"/>',
    qr: '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM21 14v3M14 21h3M20 20h1"/>',
    share: '<circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="M8.2 10.8l7.6-3.6M8.2 13.2l7.6 3.6"/>',
    download: '<path d="M12 3v12m0 0l-4.5-4.5M12 15l4.5-4.5"/><path d="M4 20h16"/>',
    external: '<path d="M14 4h6v6M20 4L10 14"/><path d="M20 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h5"/>',
    trash: '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/><path d="M10 11v6M14 11v6"/>',
    search: '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l5 5"/>',
    grip: '<path d="M9 5h.01M9 12h.01M9 19h.01M15 5h.01M15 12h.01M15 19h.01"/>',
    'book-open': '<path d="M12 6c-1.8-1.6-4.2-2-8-2v14c3.8 0 6.2.4 8 2 1.8-1.6 4.2-2 8-2V4c-3.8 0-6.2.4-8 2z"/><path d="M12 6v14"/>',
    books: '<path d="M4 4h4v16H4zM10 4h4v16h-4z"/><path d="M16.5 4.5l3.8 1-3.6 14.6-3.8-1z"/>',
    clock: '<circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l3.5 2"/>',
    users: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.5 3.4-5 6.5-5s5.7 1.5 6.5 5"/><circle cx="17" cy="9" r="2.6"/><path d="M16.5 15.2c2.4.3 4.2 1.7 5 4.3"/>',
    message: '<path d="M4 5h16v11H8l-4 4z"/>',
    info: '<circle cx="12" cy="12" r="8.5"/><path d="M12 11v5M12 8v.01"/>',
    star: '<path d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8-5.2-2.8-5.2 2.8 1-5.8L3.5 9.7l5.9-.8z"/>',
    quote: '<path d="M7.5 6C5 7.5 4 9.5 4 12v6h6v-6H6.8c0-2 .8-3.4 2.7-4.4zM17.5 6C15 7.5 14 9.5 14 12v6h6v-6h-3.2c0-2 .8-3.4 2.7-4.4z"/>',
    layers: '<path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/>',
    link: '<path d="M10 14a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1.5 1.5"/><path d="M14 10a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7L12.5 19"/>',
    printer: '<path d="M7 8V3h10v5"/><rect x="4" y="8" width="16" height="8" rx="1.5"/><path d="M7 13h10v8H7z"/>',
    sparkles: '<path d="M12 4l1.6 4.4L18 10l-4.4 1.6L12 16l-1.6-4.4L6 10l4.4-1.6z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z"/>',
    sun: '<circle cx="12" cy="12" r="4"/><path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22M4.6 4.6l1.8 1.8M17.6 17.6l1.8 1.8M19.4 4.6l-1.8 1.8M6.4 17.6l-1.8 1.8"/>',
    moon: '<path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5z"/>',
    alert: '<path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18v.01"/>',
    'check-circle': '<circle cx="12" cy="12" r="8.5"/><path d="M8.5 12.5l2.5 2.5 4.5-5"/>',
    'x-circle': '<circle cx="12" cy="12" r="8.5"/><path d="M9 9l6 6M15 9l-6 6"/>',
    refresh: '<path d="M20 12a8 8 0 1 1-2.3-5.6"/><path d="M20 3v4h-4"/>',
    home: '<path d="M4 11l8-7 8 7"/><path d="M6 9.5V20h12V9.5"/>',
    globe: '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c2.5 2.3 3.8 5.2 3.8 8.5s-1.3 6.2-3.8 8.5c-2.5-2.3-3.8-5.2-3.8-8.5s1.3-6.2 3.8-8.5z"/>',
    heart: '<path d="M12 20s-8-4.8-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 9c0 6.2-8 11-8 11z"/>',
    pin: '<path d="M9 4h6l-1 7 3 2v2H7v-2l3-2z"/><path d="M12 15v6"/>',
    clipboard: '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4a3 3 0 0 1 6 0"/><path d="M9 11h6M9 15h4"/>',
    target: '<circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="4.5"/><circle cx="12" cy="12" r="1"/>',
    compass: '<circle cx="12" cy="12" r="8.5"/><path d="M15.5 8.5l-2 5-5 2 2-5z"/>',
    settings: '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M19.1 4.9L17 7M7 17l-2.1 2.1"/>',
    'file-text': '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/>',
    save: '<path d="M5 3h11l3 3v15H5z"/><path d="M8 3v5h7V3M8 21v-7h8v7"/>',
    mail: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
    phone: '<path d="M5 3h4l2 5-2.5 1.5a12 12 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2z"/>',
    user: '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4.5-6 8-6s7 2 8 6"/>',
    bell: '<path d="M6 9a6 6 0 0 1 12 0c0 5 2 6 2 6H4s2-1 2-6"/><path d="M10 19a2 2 0 0 0 4 0"/>',
    camera: '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7l2-3h4l2 3"/><circle cx="12" cy="13" r="3.5"/>',
    film: '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 4v16M17 4v16M3 9h4M3 15h4M17 9h4M17 15h4"/>',
    music: '<path d="M9 18V5l11-2v13"/><circle cx="6.5" cy="18" r="2.5"/><circle cx="17.5" cy="16" r="2.5"/>',
    play: '<path d="M7 4l13 8-13 8z"/>',
    upload: '<path d="M12 15V3m0 0L7.5 7.5M12 3l4.5 4.5"/><path d="M4 20h16"/>',
    list: '<path d="M8 6h13M8 12h13M8 18h13M3.5 6h.01M3.5 12h.01M3.5 18h.01"/>',
    'chevron-right': '<path d="M9 5l7 7-7 7"/>',
    filter: '<path d="M4 5h16l-6 7v6l-4 2v-8z"/>',
    sort: '<path d="M7 4v13m0 0l-3-3m3 3l3-3M17 20V7m0 0l-3 3m3-3l3 3"/>'
  };
  function icon(n, cls) {
    return '<svg class="' + (cls || '') + '" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + (P[n] || P.info) + '</svg>';
  }
  var EMO = { '📍': 'map-pin', '🗺': 'map', '🧭': 'compass', '❤': 'heart', '♥': 'heart', '🔖': 'bookmark', '📚': 'books', '📖': 'book-open', '📘': 'book-open', '🔍': 'search', '🔎': 'search', '⭐': 'star', '🌟': 'sparkles', '✨': 'sparkles', '☀': 'sun', '🌙': 'moon', '🌓': 'moon', '📋': 'clipboard', '📤': 'share', '📥': 'download', '🕒': 'clock', '🕐': 'clock', '👥': 'users', '💬': 'message', '❝': 'quote', '🏛': 'books', '⚙': 'settings', '🔗': 'link', '📌': 'pin', '🎯': 'target', '🖨': 'printer', '📑': 'layers', '✉': 'mail', '📞': 'phone', '🏠': 'home', '👤': 'user', '🔔': 'bell', '✅': 'check-circle', '❌': 'x-circle', '⚠': 'alert', 'ℹ': 'info', '➕': 'plus', '➖': 'minus', '🗑': 'trash', '📷': 'camera', '🎬': 'film', '🎵': 'music', '💾': 'save', '🔄': 'refresh', '⬇': 'download', '⬆': 'upload', '▶': 'play', '🌐': 'globe', '📄': 'file-text', '📃': 'file-text', '🧾': 'file-text', '📊': 'layers' };
  var emoRe = new RegExp('(' + Object.keys(EMO).sort(function (a, b) { return b.length - a.length; }).map(function (k) { return k.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }).join('|') + ')\\uFE0F?', 'g');
  function replaceEmoji() {
    var walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, {
      acceptNode: function (n) {
        if (!n.nodeValue || !emoRe.test(n.nodeValue)) { emoRe.lastIndex = 0; return NodeFilter.FILTER_REJECT; }
        emoRe.lastIndex = 0;
        var p = n.parentElement;
        if (!p || p.closest('.sp-ui,script,style,textarea,input,code,pre,[contenteditable]')) return NodeFilter.FILTER_REJECT;
        return NodeFilter.FILTER_ACCEPT;
      }
    });
    var nodes = [], n;
    while ((n = walker.nextNode())) nodes.push(n);
    nodes.forEach(function (node) {
      var frag = document.createDocumentFragment(), last = 0, s = node.nodeValue, m;
      emoRe.lastIndex = 0;
      while ((m = emoRe.exec(s))) {
        if (m.index > last) frag.appendChild(document.createTextNode(s.slice(last, m.index)));
        var sp = document.createElement('span'); sp.className = 'sp-ico'; sp.innerHTML = icon(EMO[m[1]]);
        frag.appendChild(sp); last = m.index + m[0].length;
      }
      if (!last) return;
      if (last < s.length) frag.appendChild(document.createTextNode(s.slice(last)));
      node.parentNode.replaceChild(frag, node);
    });
  }

  /* ---------- tema & penjaga kontras ---------- */
  function parseRGB(c) { var m = String(c).match(/rgba?\(([^)]+)\)/); if (!m) return null; var p = m[1].split(',').map(parseFloat); return { r: p[0], g: p[1], b: p[2], a: p.length > 3 ? p[3] : 1 }; }
  function effBg(el) { var n = el; while (n && n.nodeType === 1) { var c = parseRGB(getComputedStyle(n).backgroundColor); if (c && c.a > 0.6) return c; n = n.parentElement; } return { r: 255, g: 255, b: 255, a: 1 }; }
  function lum(c) { function f(v) { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); } return 0.2126 * f(c.r) + 0.7152 * f(c.g) + 0.0722 * f(c.b); }
  function ratio(a, b) { var l1 = lum(a), l2 = lum(b); return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05); }
  var theme = 'light', contrastCache = new WeakMap();
  function detectTheme() {
    var t = lum(effBg(document.body)) > 0.4 ? 'light' : 'dark';
    if (t !== theme || !document.documentElement.classList.contains('sonic-' + t)) {
      theme = t;
      document.documentElement.classList.toggle('sonic-light', t === 'light');
      document.documentElement.classList.toggle('sonic-dark', t === 'dark');
      contrastCache = new WeakMap(); guardContrast();
    }
  }
  function guardContrast() {
    var ink = theme === 'light' ? '#123138' : '#eaf6f7';
    $$('td,th,dd,dt,p,span,li,a,h1,h2,h3,h4,h5,h6,label,small,strong,em,b,div').slice(0, 4000).forEach(function (el) {
      if (el.closest('.sp-ui')) return;
      var own = false;
      for (var i = 0; i < el.childNodes.length; i++) { var c = el.childNodes[i]; if (c.nodeType === 3 && c.nodeValue.trim()) { own = true; break; } }
      if (!own) return;
      if (!el.offsetParent && getComputedStyle(el).position !== 'fixed') { el.classList.remove('sp-ink'); return; }
      var cs = getComputedStyle(el);
      if (cs.webkitTextFillColor === 'rgba(0, 0, 0, 0)' || cs.visibility === 'hidden') return;
      var fg = parseRGB(cs.color); if (!fg) return;
      var bg = effBg(el), sig = cs.color + '|' + bg.r + ',' + bg.g + ',' + bg.b + '|' + theme;
      if (contrastCache.get(el) === sig) return;
      contrastCache.set(el, sig);
      var size = parseFloat(cs.fontSize), bold = parseInt(cs.fontWeight, 10) >= 600;
      var need = (size >= 24 || (size >= 18.5 && bold)) ? 3 : 4.5;
      if (ratio(fg, bg) < need) { el.style.setProperty('--sp-fix', ink); el.classList.add('sp-ink'); }
      else el.classList.remove('sp-ink');
    });
    $$('table').forEach(function (t) { if (/NO\.?\s*PANGGIL|KLASIFIKASI|PENERBIT/i.test(t.textContent)) t.classList.add('sp-infotable'); });
  }
  var guardSoon = debounce(guardContrast, 250);

  /* ---------- toast & esc ---------- */
  var toastBox;
  function toast(msg, type, opts) {
    if (!toastBox) { toastBox = document.createElement('div'); toastBox.className = 'sp-toasts sp-ui'; document.body.appendChild(toastBox); }
    while (toastBox.children.length >= 3) toastBox.firstChild.remove();
    var t = document.createElement('div'); t.className = 'sp-toast ' + (type || 'info');
    t.innerHTML = icon({ ok: 'check-circle', warn: 'alert', err: 'x-circle', info: 'info' }[type || 'info']) + '<span>' + esc(msg) + '</span>';
    if (opts && opts.action) { var b = document.createElement('button'); b.textContent = opts.action.label; b.addEventListener('click', function () { opts.action.fn(); t.remove(); }); t.appendChild(b); }
    toastBox.appendChild(t);
    setTimeout(function () { t.style.opacity = '0'; t.style.transition = 'opacity .3s'; setTimeout(function () { t.remove(); }, 320); }, opts && opts.action ? 6000 : 3600);
  }
  var escStack = [];
  function pushEsc(fn) { escStack.push(fn); }
  function popEsc() { var f = escStack.pop(); if (f) f(); }

  /* ---------- Rak Saya ---------- */
  var RAK_KEY = 'sonic.rak.v1', PREF_KEY = 'sonic.rak.prefs';
  var rak = store(RAK_KEY) || [], prefs = store(PREF_KEY) || { sort: 'manual', q: '' };
  var selected = new Set(), drawer, drawerScrim, bulkBar, listEl, searchEl, sortEl, dragId = null;
  function rakSave() { store(RAK_KEY, rak); rakBadge(); }
  function rakBadge() { $$('.sp-rakcount').forEach(function (b) { b.textContent = rak.length; b.style.display = rak.length ? '' : 'none'; }); }
  function rakHas(id) { return rak.some(function (r) { return String(r.id) === String(id); }); }
  function rakAdd(d) {
    if (rakHas(d.id)) { toast('Sudah ada di rak kamu', 'info', { action: { label: 'Buka rak', fn: openRak } }); return; }
    rak.unshift(d); rakSave(); renderRak(); syncRakBtn();
    toast('Tersimpan di Rak Saya', 'ok', { action: { label: 'Buka rak', fn: openRak } });
  }
  function rakRemove(ids) {
    var removed = [];
    ids.forEach(function (id) { var i = rak.findIndex(function (r) { return String(r.id) === String(id); }); if (i > -1) removed.push({ item: rak[i], index: i }); });
    removed.sort(function (a, b) { return b.index - a.index; }).forEach(function (r) { rak.splice(r.index, 1); });
    selected.clear(); rakSave(); renderRak(); syncRakBtn();
    toast(removed.length + ' judul dihapus dari rak', 'warn', { action: { label: 'Urungkan', fn: function () { removed.sort(function (a, b) { return a.index - b.index; }).forEach(function (r) { rak.splice(Math.min(r.index, rak.length), 0, r.item); }); rakSave(); renderRak(); syncRakBtn(); } } });
  }
  function relTime(ts) { var m = Math.floor(Math.max(0, Date.now() - ts) / 60000); if (m < 1) return 'baru saja'; if (m < 60) return m + ' mnt lalu'; var h = Math.floor(m / 60); if (h < 24) return h + ' jam lalu'; return Math.floor(h / 24) + ' hari lalu'; }
  function visibleRak() {
    var q = (prefs.q || '').toLowerCase();
    var arr = rak.filter(function (r) { return !q || (r.title + ' ' + (r.author || '') + ' ' + (r.call || '')).toLowerCase().indexOf(q) > -1; });
    if (prefs.sort === 'title') arr = arr.slice().sort(function (a, b) { return a.title.localeCompare(b.title, 'id'); });
    else if (prefs.sort === 'new') arr = arr.slice().sort(function (a, b) { return b.ts - a.ts; });
    return arr;
  }
  function renderRak() {
    if (!listEl) return;
    var arr = visibleRak();
    if (!arr.length) listEl.innerHTML = '<div class="sp-empty">' + icon('books') + '<p>' + (rak.length ? 'Tidak ada yang cocok dengan pencarianmu.' : 'Rak masih kosong. Simpan judul menarik dari halaman detail — nanti muncul di sini.') + '</p></div>';
    else listEl.innerHTML = arr.map(function (r) {
      var cover = r.cover ? '<img class="sp-cover" src="' + esc(r.cover) + '" alt="" loading="lazy">' : '<div class="sp-cover">' + esc(r.call || 'SONIC') + '</div>';
      return '<div class="sp-item" data-id="' + esc(r.id) + '" draggable="' + (prefs.sort === 'manual' && !prefs.q) + '">' +
        '<input type="checkbox" data-act="sel" ' + (selected.has(String(r.id)) ? 'checked' : '') + ' aria-label="Pilih judul">' +
        '<span class="sp-grip" title="Seret untuk mengurutkan">' + icon('grip') + '</span>' + cover +
        '<div><h4>' + esc(r.title) + '</h4><div class="sp-meta">' + esc(r.author || 'Tanpa pengarang') + ' · ' + relTime(r.ts) + '</div></div>' +
        '<div class="sp-iacts"><a href="' + esc(r.url) + '" title="Buka halaman">' + icon('external') + '</a><button data-act="del" title="Hapus dari rak">' + icon('trash') + '</button></div></div>';
    }).join('');
    bulkBar.classList.toggle('on', selected.size > 0);
    bulkBar.querySelector('span').textContent = selected.size + ' dipilih';
    rakBadge();
  }
  function buildDrawer() {
    drawerScrim = document.createElement('div'); drawerScrim.className = 'sp-scrim sp-ui';
    drawer = document.createElement('aside'); drawer.className = 'sp-drawer sp-ui'; drawer.setAttribute('role', 'dialog'); drawer.setAttribute('aria-label', 'Rak Saya');
    drawer.innerHTML =
      '<div class="sp-dhead"><div class="sp-dtitle">' + icon('bookmark') + '<h3>Rak Saya</h3><span class="sp-chip-prem">Premium</span></div>' +
      '<p class="sp-dsub">Simpanan pribadimu di perangkat ini — tanpa perlu login.</p><button class="sp-dclose" aria-label="Tutup">' + icon('x') + '</button></div>' +
      '<div class="sp-dtools"><input type="search" placeholder="Cari judul, pengarang, no. panggil…" aria-label="Cari di rak">' +
      '<select aria-label="Urutkan"><option value="manual">Urutan saya</option><option value="new">Terbaru</option><option value="title">Judul A–Z</option></select></div>' +
      '<div class="sp-bulk"><span></span><button class="sp-btn sp-btn-danger" data-act="bulkdel">' + icon('trash') + 'Hapus terpilih</button></div>' +
      '<div class="sp-dlist"></div>' +
      '<div class="sp-dfoot"><button class="sp-btn sp-btn-ghost" data-act="json">' + icon('download') + 'JSON</button>' +
      '<button class="sp-btn sp-btn-ghost" data-act="csv">' + icon('file-text') + 'CSV</button>' +
      '<button class="sp-btn sp-btn-danger" data-act="clear">' + icon('trash') + 'Bersihkan</button>' +
      '<div class="sp-hint">Pintasan: <kbd>B</kbd> rak · <kbd>/</kbd> cari · <kbd>Q</kbd> QR · <kbd>?</kbd> bantuan</div></div>';
    document.body.appendChild(drawerScrim); document.body.appendChild(drawer);
    listEl = $('.sp-dlist', drawer); bulkBar = $('.sp-bulk', drawer); searchEl = $('input', drawer); sortEl = $('select', drawer);
    searchEl.value = prefs.q || ''; sortEl.value = prefs.sort;
    $('.sp-dclose', drawer).addEventListener('click', closeRak);
    drawerScrim.addEventListener('click', closeRak);
    searchEl.addEventListener('input', debounce(function () { prefs.q = searchEl.value; store(PREF_KEY, prefs); renderRak(); }, 140));
    sortEl.addEventListener('change', function () { prefs.sort = sortEl.value; store(PREF_KEY, prefs); renderRak(); });
    drawer.addEventListener('click', function (e) {
      var act = e.target.closest('[data-act]'); if (!act) return;
      var a = act.dataset.act, item = e.target.closest('.sp-item');
      if (a === 'del' && item) rakRemove([item.dataset.id]);
      else if (a === 'bulkdel') rakRemove(Array.from(selected));
      else if (a === 'clear') { if (!rak.length) return; var all = rak.slice(); rak = []; selected.clear(); rakSave(); renderRak(); syncRakBtn(); toast('Rak dikosongkan', 'warn', { action: { label: 'Urungkan', fn: function () { rak = all; rakSave(); renderRak(); syncRakBtn(); } } }); }
      else if (a === 'json') download('rak-saya.json', new Blob([JSON.stringify(rak, null, 2)], { type: 'application/json' }));
      else if (a === 'csv') {
        var rows = [['id', 'judul', 'pengarang', 'no_panggil', 'url', 'tersimpan']].concat(rak.map(function (r) { return [r.id, r.title, r.author || '', r.call || '', r.url, new Date(r.ts).toISOString()]; }));
        download('rak-saya.csv', new Blob(['\uFEFF' + rows.map(function (row) { return row.map(function (c) { return '"' + String(c).replace(/"/g, '""') + '"'; }).join(','); }).join('\r\n')], { type: 'text/csv;charset=utf-8' }));
      }
    });
    listEl.addEventListener('change', function (e) {
      var item = e.target.closest('.sp-item'); if (!item || e.target.dataset.act !== 'sel') return;
      var id = String(item.dataset.id);
      if (e.target.checked) selected.add(id); else selected.delete(id);
      bulkBar.classList.toggle('on', selected.size > 0); bulkBar.querySelector('span').textContent = selected.size + ' dipilih';
    });
    listEl.addEventListener('dragstart', function (e) { var item = e.target.closest('.sp-item'); if (!item) return; dragId = item.dataset.id; item.classList.add('drag'); e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', dragId); } catch (err) {} });
    listEl.addEventListener('dragend', function () { dragId = null; $$('.sp-item', listEl).forEach(function (i) { i.classList.remove('drag', 'over'); }); });
    listEl.addEventListener('dragover', function (e) { var item = e.target.closest('.sp-item'); if (!item || !dragId || item.dataset.id === dragId) return; e.preventDefault(); item.classList.add('over'); });
    listEl.addEventListener('dragleave', function (e) { var item = e.target.closest('.sp-item'); if (item) item.classList.remove('over'); });
    listEl.addEventListener('drop', function (e) {
      var item = e.target.closest('.sp-item'); if (!item || !dragId) return; e.preventDefault();
      var from = rak.findIndex(function (r) { return String(r.id) === String(dragId); });
      var to = rak.findIndex(function (r) { return String(r.id) === String(item.dataset.id); });
      if (from > -1 && to > -1 && from !== to) { var m = rak.splice(from, 1)[0]; rak.splice(to, 0, m); rakSave(); renderRak(); }
      dragId = null;
    });
    renderRak();
  }
  function openRak() { if (!drawer) buildDrawer(); renderRak(); drawerScrim.classList.add('on'); drawer.classList.add('on'); document.documentElement.classList.add('sp-noscroll'); pushEsc(closeRak); setTimeout(function () { searchEl.focus(); }, 320); }
  function closeRak() { if (!drawer) return; drawerScrim.classList.remove('on'); drawer.classList.remove('on'); document.documentElement.classList.remove('sp-noscroll'); }
  function mountRakButton() {
    var btn = document.createElement('button');
    btn.className = 'sp-navbtn sp-ui sp-pop'; btn.title = 'Rak Saya (B)'; btn.setAttribute('aria-label', 'Rak Saya');
    btn.innerHTML = icon('bookmark') + '<span class="sp-badge sp-rakcount" style="display:none">0</span>';
    btn.addEventListener('click', function () { drawer && drawer.classList.contains('on') ? closeRak() : openRak(); });
    var anchor = $$('button,a,[role=button]').find(function (b) { var t = (b.title || '') + ' ' + (b.getAttribute('aria-label') || '') + ' ' + (b.id || '') + ' ' + b.className; return /tema|theme|mode|gelap|terang|dark|light/i.test(t) && b.offsetParent; });
    if (anchor && anchor.parentElement) anchor.parentElement.insertBefore(btn, anchor);
    else { var nav = $('.navbar, header nav, header, nav'); if (nav) { btn.style.marginLeft = '.5rem'; nav.appendChild(btn); } else { btn.className = 'sp-fab sp-ui sp-pop'; document.body.appendChild(btn); } }
    rakBadge();
  }

  /* ---------- data biblio ---------- */
  function readField(labels) {
    var up = labels.map(function (l) { return l.toUpperCase(); });
    var cells = $$('td,th,dt,div,span,label,p');
    for (var i = 0; i < cells.length; i++) {
      var el = cells[i]; if (el.children.length) continue;
      var t = (el.textContent || '').trim().toUpperCase().replace(/\s*:\s*$/, '');
      if (up.indexOf(t) === -1) continue;
      var v = '';
      if (el.nextElementSibling) v = el.nextElementSibling.textContent.trim();
      if (!v) { var tr = el.closest('tr'); if (tr && tr.cells.length > 1) v = tr.cells[tr.cells.length - 1].textContent.trim(); }
      if (!v) { var dd = el.parentElement && el.parentElement.querySelector('dd'); if (dd) v = dd.textContent.trim(); }
      if (v) return v.replace(/\s+/g, ' ');
    }
    return '';
  }
  function biblioData() {
    var title = (document.title || '').split('|')[0].trim();
    var h = $('h1, h2'); if (h && h.textContent.trim().length > 3 && h.textContent.trim().length < 200) title = h.textContent.trim();
    var cover = $('[class*=cover] img, img[class*=cover]');
    if (!cover) { var imgs = $$('img').filter(function (i) { return i.naturalHeight > 120 && i.offsetParent; }); cover = imgs[0]; }
    var year = readField(['TAHUN TERBIT', 'TAHUN', 'YEAR']);
    if (!year) { var m = (readField(['EDISI', 'DESKRIPSI FISIK', 'IMPRESUM']) || document.body.textContent.slice(0, 4000)).match(/\b(19|20)\d{2}\b/); if (m) year = m[0]; }
    return { id: CFG.id || new URLSearchParams(location.search).get('id') || '0', title: title, author: readField(['PENGARANG', 'PENULIS', 'AUTHOR', 'PENGARANG UTAMA', 'PERNYATAAN TANGGUNG JAWAB']), publisher: readField(['PENERBIT', 'PUBLISHER']), year: year, isbn: readField(['ISBN/ISSN', 'ISBN', 'ISSN']), call: readField(['NO. PANGGIL', 'CALL NUMBER', 'NOMOR PANGGIL']), subject: readField(['SUBJEK', 'SUBJECT', 'TOPIK']), cover: cover ? cover.src : '', url: location.href.split('#')[0], ts: Date.now() };
  }

  /* ---------- QR mandiri ---------- */
  var QR = (function () {
    var EXP = new Uint8Array(512), LOG = new Uint8Array(256), x = 1;
    for (var i = 0; i < 255; i++) { EXP[i] = x; LOG[x] = i; x <<= 1; if (x & 256) x ^= 0x11d; }
    for (i = 255; i < 512; i++) EXP[i] = EXP[i - 255];
    function mul(a, b) { return a && b ? EXP[LOG[a] + LOG[b]] : 0; }
    function pmul(a, b) { var r = new Array(a.length + b.length - 1).fill(0); for (var i = 0; i < a.length; i++) for (var j = 0; j < b.length; j++) r[i + j] ^= mul(a[i], b[j]); return r; }
    function ecc(data, n) { var g = [1]; for (var i = 0; i < n; i++) g = pmul(g, [1, EXP[i]]); var res = data.concat(new Array(n).fill(0)); for (i = 0; i < data.length; i++) { var f = res[i]; if (!f) continue; for (var j = 0; j < g.length; j++) res[i + j] ^= mul(g[j], f); } return res.slice(data.length); }
    var V = [[19, 7], [34, 10], [55, 15], [80, 20], [108, 26]], AL = [0, 18, 22, 26, 30];
    return function (text) {
      var bytes = Array.from(new TextEncoder().encode(text)), vi = -1;
      for (var v = 0; v < 5; v++) if (bytes.length <= V[v][0] - 2) { vi = v; break; }
      if (vi < 0) return null;
      var dc = V[vi][0], ec = V[vi][1], bits = [];
      function push(val, len) { for (var i = len - 1; i >= 0; i--) bits.push((val >> i) & 1); }
      push(4, 4); push(bytes.length, 8); bytes.forEach(function (b) { push(b, 8); });
      push(0, Math.min(4, dc * 8 - bits.length));
      while (bits.length % 8) bits.push(0);
      var data = [];
      for (var i = 0; i < bits.length; i += 8) { var b = 0; for (var j = 0; j < 8; j++) b = (b << 1) | bits[i + j]; data.push(b); }
      var pads = [0xEC, 0x11], pi = 0; while (data.length < dc) data.push(pads[pi++ % 2]);
      var all = data.concat(ecc(data, ec)), N = 17 + 4 * (vi + 1), m = [], res = [];
      for (i = 0; i < N; i++) { m.push(new Uint8Array(N)); res.push(new Uint8Array(N)); }
      function set(r, c, v) { m[r][c] = v ? 1 : 0; res[r][c] = 1; }
      function finder(r0, c0) { for (var dr = -1; dr <= 7; dr++) for (var dc2 = -1; dc2 <= 7; dc2++) { var r = r0 + dr, c = c0 + dc2; if (r < 0 || c < 0 || r >= N || c >= N) continue; set(r, c, dr >= 0 && dr <= 6 && dc2 >= 0 && dc2 <= 6 && (dr === 0 || dr === 6 || dc2 === 0 || dc2 === 6 || (dr >= 2 && dr <= 4 && dc2 >= 2 && dc2 <= 4))); } }
      finder(0, 0); finder(0, N - 7); finder(N - 7, 0);
      for (i = 8; i < N - 8; i++) { set(6, i, i % 2 === 0); set(i, 6, i % 2 === 0); }
      if (AL[vi]) { var a = AL[vi]; for (var dr = -2; dr <= 2; dr++) for (var dc3 = -2; dc3 <= 2; dc3++) set(a + dr, a + dc3, Math.max(Math.abs(dr), Math.abs(dc3)) !== 1); }
      var fmtCells = [];
      for (i = 0; i <= 5; i++) fmtCells.push([i, 8]);
      fmtCells.push([7, 8], [8, 8], [8, 7]);
      for (i = 9; i < 15; i++) fmtCells.push([8, 14 - i]);
      for (i = 0; i < 8; i++) fmtCells.push([8, N - 1 - i]);
      for (i = 8; i < 15; i++) fmtCells.push([N - 15 + i, 8]);
      fmtCells.forEach(function (p) { set(p[0], p[1], 0); });
      set(N - 8, 8, 1);
      var bi = 0, total = all.length * 8;
      for (var right = N - 1; right >= 1; right -= 2) {
        if (right === 6) right = 5;
        for (var vert = 0; vert < N; vert++) for (var j = 0; j < 2; j++) {
          var c = right - j, up = ((right + 1) & 2) === 0, r = up ? N - 1 - vert : vert;
          if (res[r][c]) continue;
          var bit = bi < total ? (all[bi >> 3] >> (7 - (bi & 7))) & 1 : 0; bi++;
          if ((r + c) % 2 === 0) bit ^= 1;
          m[r][c] = bit;
        }
      }
      var d = 8, rr = d << 10;
      for (i = 14; i >= 10; i--) if ((rr >> i) & 1) rr ^= 0x537 << (i - 10);
      var fmt = ((d << 10) | rr) ^ 0x5412;
      function fbit(i) { return (fmt >> i) & 1; }
      for (i = 0; i <= 5; i++) m[i][8] = fbit(i);
      m[7][8] = fbit(6); m[8][8] = fbit(7); m[8][7] = fbit(8);
      for (i = 9; i < 15; i++) m[8][14 - i] = fbit(i);
      for (i = 0; i < 8; i++) m[8][N - 1 - i] = fbit(i);
      for (i = 8; i < 15; i++) m[N - 15 + i][8] = fbit(i);
      m[N - 8][8] = 1;
      return { size: N, get: function (r, c) { return m[r][c]; } };
    };
  })();
  var qrModal, qrCanvas, qrTitleEl, qrUrlEl, qrUrl = '';
  function buildQrModal() {
    qrModal = document.createElement('div'); qrModal.className = 'sp-modal sp-ui';
    qrModal.innerHTML = '<div class="sp-mcard"><div class="sp-mhead">' + icon('qr') + '<h3>Bawa ke ponsel</h3><button class="sp-dclose" aria-label="Tutup">' + icon('x') + '</button></div>' +
      '<div class="sp-mbody"><div class="sp-qrbox"><span class="sp-corner tl"></span><span class="sp-corner tr"></span><span class="sp-corner bl"></span><span class="sp-corner br"></span><canvas></canvas></div>' +
      '<p class="sp-qrtitle"></p><p class="sp-qrurl sp-mono"></p><div class="sp-macts">' +
      '<button class="sp-btn sp-btn-amber" data-act="png">' + icon('download') + 'Unduh PNG</button>' +
      '<button class="sp-btn sp-btn-ghost" data-act="copy">' + icon('copy') + 'Salin tautan</button>' +
      (navigator.share ? '<button class="sp-btn sp-btn-ghost" data-act="share">' + icon('share') + 'Bagikan</button>' : '') + '</div></div></div>';
    document.body.appendChild(qrModal);
    qrCanvas = $('canvas', qrModal); qrTitleEl = $('.sp-qrtitle', qrModal); qrUrlEl = $('.sp-qrurl', qrModal);
    $('.sp-dclose', qrModal).addEventListener('click', closeQr);
    qrModal.addEventListener('click', function (e) { if (e.target === qrModal) closeQr(); });
    qrModal.addEventListener('click', function (e) {
      var act = e.target.closest('[data-act]'); if (!act) return;
      if (act.dataset.act === 'png') qrCanvas.toBlob(function (b) { if (b) download('sonic-qr-' + (CFG.id || 'opac') + '.png', b); });
      else if (act.dataset.act === 'copy') copyText(qrUrl).then(function (ok) { toast(ok ? 'Tautan disalin' : 'Salin manual dari alamat halaman', ok ? 'ok' : 'warn'); });
      else if (act.dataset.act === 'share') navigator.share({ title: document.title, url: qrUrl }).catch(function () {});
    });
  }
  function openQr() {
    if (!qrModal) buildQrModal();
    qrUrl = location.href.split('#')[0];
    var q = QR(qrUrl); if (!q) { toast('Tautan terlalu panjang untuk QR', 'warn'); return; }
    var scale = 4, quiet = 4, S = (q.size + quiet * 2) * scale;
    qrCanvas.width = S; qrCanvas.height = S;
    var ctx = qrCanvas.getContext('2d');
    ctx.fillStyle = '#ffffff'; ctx.fillRect(0, 0, S, S); ctx.fillStyle = '#0a3138';
    for (var r = 0; r < q.size; r++) for (var c = 0; c < q.size; c++) if (q.get(r, c)) ctx.fillRect((c + quiet) * scale, (r + quiet) * scale, scale, scale);
    qrTitleEl.textContent = CFG.detail ? biblioData().title : 'Katalog SONIC';
    qrUrlEl.textContent = qrUrl.replace(/^https?:\/\//, '');
    qrModal.classList.add('on'); pushEsc(closeQr);
  }
  function closeQr() { if (qrModal) qrModal.classList.remove('on'); }

  var helpModal;
  function openHelp() {
    if (!helpModal) {
      helpModal = document.createElement('div'); helpModal.className = 'sp-modal sp-ui';
      helpModal.innerHTML = '<div class="sp-mcard"><div class="sp-mhead">' + icon('sparkles') + '<h3>Pintasan keyboard</h3><button class="sp-dclose" aria-label="Tutup">' + icon('x') + '</button></div><div class="sp-mbody"><ul class="sp-keys">' +
        '<li><span>Fokus ke pencarian</span><kbd>/</kbd></li><li><span>Buka / tutup Rak Saya</span><kbd>B</kbd></li><li><span>QR halaman ini</span><kbd>Q</kbd></li><li><span>Tutup jendela melayang</span><kbd>Esc</kbd></li><li><span>Bantuan ini</span><kbd>?</kbd></li></ul></div></div>';
      document.body.appendChild(helpModal);
      $('.sp-dclose', helpModal).addEventListener('click', closeHelp);
      helpModal.addEventListener('click', function (e) { if (e.target === helpModal) closeHelp(); });
    }
    helpModal.classList.add('on'); pushEsc(closeHelp);
  }
  function closeHelp() { if (helpModal) helpModal.classList.remove('on'); }

  /* ---------- peta presisi ---------- */
  function dms(lat, lng) {
    function f(v, pos, neg) { var h = v >= 0 ? pos : neg; v = Math.abs(v); var d = Math.floor(v), mf = (v - d) * 60, m = Math.floor(mf), s = Math.round((mf - m) * 60 * 10) / 10; if (s >= 60) { s = 0; m++; } if (m >= 60) { m = 0; d++; } return d + '°' + String(m).padStart(2, '0') + "'" + s.toFixed(1).padStart(4, '0') + '"' + h; }
    return f(lat, 'N', 'S') + ' ' + f(lng, 'E', 'W');
  }
  function pbTail() { return '!5e0!3m2!1sid!2sid!4v' + Date.now() + '!5m2!1sid!2sid'; }
  function pbScale(lat, zz) { return Math.round(522700000 * Math.cos(lat * Math.PI / 180) / Math.pow(2, zz)); }
  function pbPlace(fid, name, lat, lng, zz) {
    return 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d' + pbScale(lat, zz) + '!2d' + lng + '!3d' + lat +
      '!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s' + encodeURIComponent(fid) + '!2s' + encodeURIComponent(name) + pbTail();
  }
  function pbView(lat, lng, zz) {
    return 'https://www.google.com/maps/embed?pb=!1m14!1m12!1m3!1d' + pbScale(lat, zz) + '!2d' + lng + '!3d' + lat +
      '!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1' + pbTail();
  }
  function mapTarget() {
    var f = $('iframe[data-sonic-map]') || $$('iframe').find(function (i) { return /google\.[a-z.]+\/(maps|embed)|maps\.google\./i.test(i.src || ''); });
    if (!f) return null;
    var lat = f.dataset.lat ? parseFloat(f.dataset.lat) : (CFG.map && CFG.map.lat);
    var lng = f.dataset.lng ? parseFloat(f.dataset.lng) : (CFG.map && CFG.map.lng);
    var q = f.dataset.q || (CFG.map && CFG.map.query) || '';
    var grade = f.dataset.grade || (CFG.map && CFG.map.grade) || 'center';
    var z = parseInt(f.dataset.z, 10) || (CFG.map && CFG.map.z) || 17;
    var fid = f.dataset.fid || (CFG.map && CFG.map.fid) || '';
    var label = f.dataset.label || (CFG.map && CFG.map.label) || '';
    return { f: f, lat: lat, lng: lng, q: q, grade: grade, z: z, fid: fid, label: label, dest: (lat != null && lng != null && !isNaN(lat)) ? lat + ',' + lng : q };
  }
  function enhanceMap() {
    var t = mapTarget(); if (!t || !t.dest) return;
    var f = t.f; if (f.closest('.sp-mapwrap')) return;
    var wrap = document.createElement('div'); wrap.className = 'sp-mapwrap sp-ui';
    f.parentNode.insertBefore(wrap, f); wrap.appendChild(f);
    var precise = t.grade === 'pin';
    var chipTxt = (t.lat != null && !isNaN(t.lat)) ? (precise ? 'Titik presisi · ' : 'Perkiraan · ') + t.lat.toFixed(6) + ', ' + t.lng.toFixed(6) : 'Sesuai nama tempat · ' + t.q;
    var chip = document.createElement('button'); chip.className = 'sp-mapchip'; chip.type = 'button'; chip.title = 'Klik untuk menyalin';
    chip.innerHTML = '<span class="sp-dot' + (precise ? '' : ' warn') + '"></span>' + esc(chipTxt);
    chip.addEventListener('click', function () { copyText(t.dest).then(function (ok) { toast(ok ? 'Koordinat disalin: ' + t.dest : 'Koordinat: ' + t.dest, ok ? 'ok' : 'info'); }); });
    wrap.appendChild(chip);
    // pin overlay untuk peta polos (tanpa feature-ID) — tidak ada kartu error
    var pinEl = null;
    function ensurePin(on) {
      if (on && !pinEl) {
        pinEl = document.createElement('div');
        pinEl.style.cssText = 'position:absolute;left:50%;top:50%;transform:translate(-50%,-100%);z-index:4;pointer-events:none;filter:drop-shadow(0 3px 4px rgba(0,0,0,.45))';
        pinEl.innerHTML = '<svg width="34" height="34" viewBox="0 0 24 24" aria-hidden="true"><path fill="#ea4335" stroke="#b31412" stroke-width="1" d="M12 22s-7-5.2-7-11a7 7 0 0 1 14 0c0 5.8-7 11-7 11z"/><circle cx="12" cy="11" r="2.6" fill="#fff"/></svg>';
        wrap.appendChild(pinEl);
      } else if (!on && pinEl) { pinEl.remove(); pinEl = null; }
    }
    ensurePin(f.dataset.overlay === '1');
    var bar = document.createElement('div'); bar.className = 'sp-mapbar sp-ui';
    var dirURL = 'https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(t.dest);
    var openURL = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(t.dest);
    bar.innerHTML =
      '<a class="sp-btn sp-btn-amber" href="' + esc(dirURL) + '" target="_blank" rel="noopener">' + icon('navigation') + 'Petunjuk Arah</a>' +
      '<a class="sp-btn sp-btn-ghost" href="' + esc(openURL) + '" target="_blank" rel="noopener">' + icon('external') + 'Buka di Maps</a>' +
      '<button class="sp-btn sp-btn-ghost" data-m="copy">' + icon('copy') + 'Salin koordinat</button>' +
      '<span class="sp-zoom"><button data-m="zo" aria-label="Perkecil">' + icon('minus') + '</button><span>' + t.z + '</span><button data-m="zi" aria-label="Perbesar">' + icon('plus') + '</button></span>' +
      '<button class="sp-btn sp-btn-ghost sp-btn-icon" data-m="full" title="Layar penuh">' + icon('maximize') + '</button>';
    wrap.parentNode.insertBefore(bar, wrap.nextSibling);
    var zEl = $('span', $('.sp-zoom', bar)), z = t.z;
    function rebuild() {
      zEl.textContent = z;
      var hasCoord = (t.lat != null && !isNaN(t.lat) && t.lng != null && !isNaN(t.lng));
      if (hasCoord) {
        if (t.fid) { f.src = pbPlace(t.fid, t.label || dms(t.lat, t.lng), t.lat, t.lng, z); ensurePin(false); }
        else { f.src = pbView(t.lat, t.lng, z); ensurePin(true); }
        return;
      }
      f.src = 'https://maps.google.com/maps?q=' + encodeURIComponent(t.dest) + '&z=' + z + '&hl=id&iwloc=near&output=embed';
      ensurePin(false);
    }
    bar.addEventListener('click', function (e) {
      var b = e.target.closest('[data-m]'); if (!b) return;
      var a = b.dataset.m;
      if (a === 'zi') { z = Math.min(21, z + 1); rebuild(); }
      else if (a === 'zo') { z = Math.max(3, z - 1); rebuild(); }
      else if (a === 'copy') copyText(t.dest).then(function (ok) { toast(ok ? 'Koordinat disalin' : 'Koordinat: ' + t.dest, ok ? 'ok' : 'info'); });
      else if (a === 'full') {
        var on = wrap.classList.toggle('sp-full');
        document.documentElement.classList.toggle('sp-noscroll', on);
        b.innerHTML = icon(on ? 'minimize' : 'maximize');
        if (on) pushEsc(function () { wrap.classList.remove('sp-full'); document.documentElement.classList.remove('sp-noscroll'); b.innerHTML = icon('maximize'); });
      }
    });
    $$('a').forEach(function (a) { if (/get\s*directions|petunjuk\s*arah|maps\/dir/i.test(a.textContent + ' ' + a.href)) a.href = dirURL; });
  }

  /* ---------- statistik & ketersediaan ---------- */
  function statKey(label) {
    label = label.toLowerCase();
    if (/koleksi|judul|buku|biblio/.test(label)) return 'titles';
    if (/anggota|member/.test(label)) return 'members';
    if (/unduh|digital|file|lampiran|dokumen/.test(label)) return 'files';
    if (/kunjung|visit/.test(label)) return 'visits';
    if (/pinjam|loan|sirkulasi/.test(label)) return 'loans';
    if (/eksemplar|copy/.test(label)) return 'copies';
    return null;
  }
  function fixStats() {
    var pending = [];
    $$('[class*=stat], [class*=count], footer [class*=card], [class*=footer] [class*=card], [data-target], [data-count]').forEach(function (card) {
      var numEl = /^\d[\d.,]*$/.test(card.textContent.trim()) ? card : $$('h1,h2,h3,h4,strong,b,span,div', card).find(function (n) { return /^\d[\d.,]*$/.test(n.textContent.trim()) && n.children.length === 0; });
      if (!numEl) return;
      var key = statKey(card.textContent); if (!key) return;
      if (parseInt(numEl.textContent.replace(/\D/g, ''), 10) === 0) pending.push({ el: numEl, key: key });
    });
    if (!pending.length) return;
    setTimeout(function () {
      var still = pending.filter(function (p) { return parseInt(p.el.textContent.replace(/\D/g, ''), 10) === 0; });
      if (!still.length) return;
      ajax('stats').then(function (s) { if (!s) return; still.forEach(function (p) { if (s[p.key] > 0) countUp(p.el, s[p.key]); }); });
    }, 1400);
  }
  function fixAvailability() {
    if (!CFG.detail) return;
    var labels = { available: /tersedia/i, loaned: /dipinjam/i, total: /^total$/i }, found = [];
    $$('div,li,td,span,p,small').forEach(function (el) {
      if (el.children.length) return;
      var t = el.textContent.trim();
      Object.keys(labels).forEach(function (k) {
        if (!labels[k].test(t)) return;
        var box = el.closest('div,li,td'); if (!box) return;
        var num = $$('h1,h2,h3,h4,strong,b,span,div,p', box).find(function (n) { return /^\d+$/.test(n.textContent.trim()) && n.children.length === 0; });
        if (num) { box.classList.add('sp-avail'); num.classList.add(k === 'available' ? 'sp-n-ok' : k === 'loaned' ? 'sp-n-warn' : 'sp-n-total'); found.push({ el: num, key: k }); }
      });
    });
    if (!found.length) return;
    ajax('biblio', '&id=' + (CFG.id || new URLSearchParams(location.search).get('id') || 0)).then(function (s) { if (!s) return; found.forEach(function (p) { countUp(p.el, s[p.key]); }); });
  }

  /* ---------- aksi detail & sitasi ---------- */
  var rakBtnEl = null;
  function syncRakBtn() {
    if (!rakBtnEl) return;
    var has = rakHas(CFG.id || new URLSearchParams(location.search).get('id') || '0');
    rakBtnEl.innerHTML = icon(has ? 'bookmark-check' : 'bookmark-plus') + (has ? 'Di rak' : 'Simpan ke Rak');
    rakBtnEl.classList.toggle('sp-btn-amber', !has); rakBtnEl.classList.toggle('sp-btn-ghost', has);
  }
  function mountDetailActions() {
    if (!CFG.detail) return;
    var row = document.createElement('div'); row.className = 'sp-ui'; row.style.cssText = 'display:flex;flex-direction:column;gap:.5rem;margin-top:.6rem';
    rakBtnEl = document.createElement('button'); rakBtnEl.className = 'sp-btn sp-btn-amber sp-pop'; rakBtnEl.style.justifyContent = 'center';
    rakBtnEl.addEventListener('click', function () { var data = biblioData(); if (rakHas(data.id)) { openRak(); return; } rakAdd(data); });
    var qrBtn = document.createElement('button'); qrBtn.className = 'sp-btn sp-btn-ghost sp-pop'; qrBtn.style.justifyContent = 'center';
    qrBtn.innerHTML = icon('qr') + 'QR & Bagikan'; qrBtn.addEventListener('click', openQr);
    row.appendChild(rakBtnEl); row.appendChild(qrBtn);
    var anchor = $$('button,a').find(function (b) { return /penanda|bookmark/i.test(b.textContent) && b.offsetParent && !b.closest('.sp-ui'); });
    var host = anchor ? (anchor.closest('div,li') || anchor).parentElement : ($('[class*=cover]') ? $('[class*=cover]').parentElement : null);
    if (host) host.appendChild(row); else { var main = $('main, #main, .content, body'); main.appendChild(row); row.style.cssText += ';position:fixed;left:16px;bottom:80px;z-index:9989'; }
    syncRakBtn();
    document.addEventListener('click', function (e) { var tab = e.target.closest('a,button,[role=tab]'); if (!tab || !/sitasi|citation/i.test(tab.textContent)) return; setTimeout(enhanceCitation, 300); });
    setTimeout(enhanceCitation, 800);
  }
  function bibExport() {
    var d = biblioData();
    var surname = (d.author || 'anon').split(/[;,]/)[0].trim().split(/\s+/).pop().toLowerCase().replace(/[^a-z0-9]/g, '');
    var f = ['  title     = {' + d.title + '}'];
    if (d.author) f.push('  author    = {' + d.author.replace(/;\s*/g, ' and ') + '}');
    if (d.publisher) f.push('  publisher = {' + d.publisher + '}');
    if (d.year) f.push('  year      = {' + d.year + '}');
    if (d.isbn) f.push('  isbn      = {' + d.isbn + '}');
    if (d.call) f.push('  note      = {Nomor panggil: ' + d.call + '}');
    f.push('  url       = {' + d.url + '}');
    return '@book{' + surname + (d.year || '') + '_' + d.id + ',\n' + f.join(',\n') + '\n}\n';
  }
  function risExport() {
    var d = biblioData(), r = ['TY  - BOOK', 'TI  - ' + d.title];
    (d.author || '').split(/;|\bdan\b/i).forEach(function (a) { a = a.trim(); if (a) r.push('AU  - ' + a); });
    if (d.publisher) r.push('PB  - ' + d.publisher);
    if (d.year) r.push('PY  - ' + d.year);
    if (d.isbn) r.push('SN  - ' + d.isbn);
    if (d.subject) d.subject.split(/[,;]/).forEach(function (s) { s = s.trim(); if (s) r.push('KW  - ' + s); });
    r.push('UR  - ' + d.url, 'ER  - ');
    return r.join('\n') + '\n';
  }
  function enhanceCitation() {
    var panel = $$('[role=tabpanel], [id*=sitasi], [class*=sitasi], [class*=citation], section, div').find(function (p) { return p.offsetParent && /\bAPA\b|\bMLA\b|Chicago|Turabian/i.test(p.textContent) && p.textContent.length < 6000 && !p.dataset.spCite; });
    if (!panel) return;
    panel.dataset.spCite = '1';
    var bar = document.createElement('div'); bar.className = 'sp-citebar sp-ui';
    bar.innerHTML = '<span class="sp-lbl">Ekspor sitasi</span><button class="sp-btn sp-btn-ghost" data-c="bib">' + icon('download') + 'BibTeX</button><button class="sp-btn sp-btn-ghost" data-c="ris">' + icon('download') + 'RIS</button><button class="sp-btn sp-btn-ghost" data-c="copy">' + icon('copy') + 'Salin semua</button>';
    panel.insertBefore(bar, panel.firstChild);
    bar.addEventListener('click', function (e) {
      var b = e.target.closest('[data-c]'); if (!b) return;
      if (b.dataset.c === 'bib') download('sonic-' + (CFG.id || 'biblio') + '.bib', new Blob([bibExport()], { type: 'application/x-bibtex' }));
      else if (b.dataset.c === 'ris') download('sonic-' + (CFG.id || 'biblio') + '.ris', new Blob([risExport()], { type: 'application/x-research-info-systems' }));
      else copyText(panel.textContent.replace(/^Ekspor sitasi[\s\S]*?Salin semua/, '').trim()).then(function (ok) { toast(ok ? 'Sitasi disalin' : 'Blok teks lalu salin manual', ok ? 'ok' : 'warn'); });
    });
    $$('pre, blockquote, p, .citation', panel).forEach(function (blk) {
      if (blk.textContent.trim().length < 40 || blk.closest('.sp-citebar')) return;
      var wrap = document.createElement('div'); wrap.className = 'sp-copywrap sp-ui';
      blk.parentNode.insertBefore(wrap, blk); wrap.appendChild(blk);
      var btn = document.createElement('button'); btn.className = 'sp-copybtn'; btn.title = 'Salin format ini'; btn.innerHTML = icon('copy');
      btn.addEventListener('click', function () { copyText(blk.textContent.trim()).then(function (ok) { if (!ok) { toast('Blok teks lalu salin manual', 'warn'); return; } btn.innerHTML = icon('check'); btn.classList.add('ok'); setTimeout(function () { btn.innerHTML = icon('copy'); btn.classList.remove('ok'); }, 1600); }); });
      wrap.appendChild(btn);
    });
  }

  /* ---------- pintasan & observer ---------- */
  function shortcuts() {
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { popEsc(); return; }
      var t = e.target;
      if (/INPUT|TEXTAREA|SELECT/.test(t.tagName) || t.isContentEditable) return;
      if (e.key === '/') { var s = $('input[name=title], input[type=search], #search, input[placeholder*=cari i], input[placeholder*=search i]'); if (s) { e.preventDefault(); s.focus(); s.select(); } }
      else if (e.key === 'b' || e.key === 'B') { drawer && drawer.classList.contains('on') ? closeRak() : openRak(); }
      else if (e.key === 'q' || e.key === 'Q') { qrModal && qrModal.classList.contains('on') ? closeQr() : openQr(); }
      else if (e.key === '?') { helpModal && helpModal.classList.contains('on') ? closeHelp() : openHelp(); }
    });
  }
  var replaceEmojiSoon = debounce(replaceEmoji, 400);
  function observers() {
    var mo = new MutationObserver(function (muts) {
      var ours = muts.every(function (m) { return Array.prototype.every.call(m.addedNodes, function (n) { return n.nodeType === 1 && (n.classList.contains('sp-ui') || n.classList.contains('sp-ico') || (n.querySelector && n.querySelector('.sp-ico'))); }); });
      if (!ours) { replaceEmojiSoon(); guardSoon(); }
    });
    mo.observe(document.body, { childList: true, subtree: true });
    var to = new MutationObserver(debounce(detectTheme, 120));
    to.observe(document.documentElement, { attributes: true, attributeFilter: ['class', 'style', 'data-theme'] });
    to.observe(document.body, { attributes: true, attributeFilter: ['class', 'style', 'data-theme'] });
    document.addEventListener('click', guardSoon, true);
  }

  function init() {
    [detectTheme, replaceEmoji, mountRakButton, enhanceMap, guardContrast, fixStats, fixAvailability, mountDetailActions, shortcuts, observers].forEach(function (fn) { try { fn(); } catch (e) { if (window.console && window.SONIC_DEBUG) console.info('[sonic]', e && e.message); } });
    setTimeout(guardContrast, 700); setTimeout(detectTheme, 900);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();