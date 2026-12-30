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