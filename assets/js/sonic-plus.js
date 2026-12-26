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