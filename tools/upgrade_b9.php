<?php
/** tools/upgrade_b9.php — SONIC B9 foundation patcher (CLI, idempoten).
 *  Default DRY-RUN (hanya laporan). Tambahkan --apply untuk menulis.
 *  Backup otomatis: cache/sonic/_backup/b9/<path>. Tidak menghapus apa pun.
 *  Sesudah apply: php tools/fetch_vendor.php && php tools/build_bundles.php */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only.\n"); }
$root  = dirname(__DIR__);
$apply = in_array('--apply', $argv ?? [], true);
$ops = json_decode(<<<'JSON'
[
 ["biblio_list_template.php",">⬇️ ","><i class=\"fas fa-chevron-down\" aria-hidden=\"true\"></i> ",1],
 ["biblio_list_template.php",">➕ ","><i class=\"fas fa-plus\" aria-hidden=\"true\"></i> ",1],
 ["biblio_list_template.php",">💾 MARC","><i class=\"fas fa-file-download\" aria-hidden=\"true\"></i> MARC",1],
 ["biblio_list_template.php",">📋 ","><i class=\"fas fa-quote-right\" aria-hidden=\"true\"></i> ",1],
 ["biblio_list_template.php",">⚡ ","><i class=\"fas fa-bolt\" aria-hidden=\"true\"></i> ",2],
 ["biblio_list_template.php",">💬 ","><i class=\"fas fa-comment\" aria-hidden=\"true\"></i> ",1],
 ["biblio_list_template.php",">🔖 ","><i class=\"fas fa-bookmark\" aria-hidden=\"true\"></i> ",1],
 ["biblio_list_template.php",">📤 ","><i class=\"fas fa-share-alt\" aria-hidden=\"true\"></i> ",1],
 ["news_template.php","🕐 ","<i class=\"far fa-clock\" aria-hidden=\"true\"></i> ",1],
 ["news_template.php",">⚡ ","><i class=\"fas fa-bolt\" aria-hidden=\"true\"></i> ",1],
 ["parts/_modal_advanced.php",">⚡ ","><i class=\"fas fa-bolt\" aria-hidden=\"true\"></i> ",2],
 ["parts/_modal_topic.php",">📚 ","><i class=\"fas fa-book\" aria-hidden=\"true\"></i> ",1],
 ["visitor_template.php",">⚡ ","><i class=\"fas fa-bolt\" aria-hidden=\"true\"></i> ",2],
 ["parts/_vtour.php","aria-label=\"Tutup\">✕</button>","aria-label=\"Tutup\"><i class=\"fas fa-times\" aria-hidden=\"true\"></i> </button>",1],
 ["assets/js/sonic-scholar.js","add: '＋ Rak', saved: '✓ Di Rak'","add: 'Rak', saved: 'Di Rak'",1],
 ["assets/js/sonic-scholar.js","add: '＋ Shelf', saved: '✓ Saved'","add: 'Shelf', saved: 'Saved'",1],
 ["assets/js/sonic-scholar.js","klik \"＋ Rak\"","klik \"Rak\"",1],
 ["assets/js/sonic-scholar.js","click \"＋ Shelf\"","click \"Shelf\"",1],
 ["assets/js/sonic-scholar.js","b1.innerHTML = '<i class=\"fas fa-bookmark\"></i> ' + esc(on ? L.saved : L.add);","b1.innerHTML = '<i class=\"fas ' + (on ? 'fa-bookmark' : 'fa-plus') + '\" aria-hidden=\"true\"></i> ' + esc(on ? L.saved : L.add);",1],
 ["assets/js/sonic-scholar.js","'Tersimpan ke Rak Saya 📚' : 'Saved to My Shelf 📚'","'<i class=\"fas fa-book\" aria-hidden=\"true\"></i> Tersimpan ke Rak Saya' : '<i class=\"fas fa-book\" aria-hidden=\"true\"></i> Saved to My Shelf'",1],
 ["assets/js/sonic-scholar.js","<h1>📚 Rak Saya — Daftar Pustaka</h1>","<h1>Rak Saya — Daftar Pustaka</h1>",1],
 ["assets/js/sonic-scholar.js","kind.toUpperCase() + ' ✓ ('","kind.toUpperCase() + ' <i class=\"fas fa-check\" aria-hidden=\"true\"></i> ('",1],
 ["assets/js/sonic-scholar.js","toast(L.link + ' ✓')","toast(L.link + ' <i class=\"fas fa-check\" aria-hidden=\"true\"></i> ')",1],
 ["assets/js/sonic-scholar.js","data-no>✕</button>","data-no><i class=\"fas fa-times\" aria-hidden=\"true\"></i> </button>",1],
 ["assets/js/sonic-scholar.js","data-yes>⚡ '","data-yes><i class=\"fas fa-file-import\" aria-hidden=\"true\"></i>  '",1],
 ["assets/js/sonic-scholar.js","modal('sonicSchelfModal', '📚 ' + L.shelf)","modal('sonicSchelfModal', '<i class=\"fas fa-book\" aria-hidden=\"true\"></i> ' + L.shelf)",1],
 ["assets/js/sonic-scholar.js","data-bnone>✕</button>","data-bnone><i class=\"fas fa-times\" aria-hidden=\"true\"></i> </button>",1],
 ["assets/js/sonic-scholar.js","(m.note ? '✎ ' + esc(m.note) : '')","(m.note ? '<i class=\"fas fa-pen\" aria-hidden=\"true\"></i> ' + esc(m.note) : '')",1],
 ["assets/js/sonic-scholar.js","toast(L.cmp + ': ' + m.title + ' ✓')","toast(L.cmp + ': ' + esc(m.title) + ' <i class=\"fas fa-check\" aria-hidden=\"true\"></i> ')",1],
 ["assets/js/sonic-scholar.js","modal('sonicCompareModal', '⚖ ' + L.cmpTitle)","modal('sonicCompareModal', '<i class=\"fas fa-balance-scale\" aria-hidden=\"true\"></i> ' + L.cmpTitle)",1],
 ["assets/js/sonic-scholar.js","d.count ? '★ ' + esc(d.avg)","d.count ? '<i class=\"fas fa-star\" aria-hidden=\"true\"></i> ' + esc(d.avg)",1],
 ["assets/js/sonic-scholar.js","modal('sonicScanModal', '📷 ' + L.scanTitle, stop)","modal('sonicScanModal', '<i class=\"fas fa-camera\" aria-hidden=\"true\"></i> ' + L.scanTitle, stop)",1],
 ["assets/js/sonic-scholar.js","(on2 ? ' ✓' : '')","(on2 ? ' <i class=\"fas fa-check\" aria-hidden=\"true\"></i> ' : '')",1],
 ["assets/js/sonic-scholar.js","'%c🎓 SONIC Scholar Pack (Batch 11): ACTIVE'","'%cSONIC Scholar Pack (Batch 11): ACTIVE'",1],
 ["assets/js/sonic-scholar.js","m.querySelector('.sonic-terminal-title').textContent = title;","m.querySelector('.sonic-terminal-title').innerHTML = title;",1],
 ["assets/js/sonic-plus.js","'♿ Mode Baca Nyaman' : '♿ Comfort Reading'","'<i class=\"fas fa-wheelchair\" aria-hidden=\"true\"></i> Mode Baca Nyaman' : '<i class=\"fas fa-wheelchair\" aria-hidden=\"true\"></i> Comfort Reading'",1],
 ["assets/js/sonic-plus.js","'🖨 Label & Kartu' : '🖨 Label & Card'","'<i class=\"fas fa-print\" aria-hidden=\"true\"></i> Label & Kartu' : '<i class=\"fas fa-print\" aria-hidden=\"true\"></i> Label & Card'",1],
 ["assets/js/sonic-plus.js","'🎓 Kuis Literasi' : '🎓 InfoLit Quiz'","'<i class=\"fas fa-graduation-cap\" aria-hidden=\"true\"></i> Kuis Literasi' : '<i class=\"fas fa-graduation-cap\" aria-hidden=\"true\"></i> InfoLit Quiz'",1],
 ["assets/js/sonic-plus.js","(k === q.a ? '✔ ' : '✘ ')","(k === q.a ? '<i class=\"fas fa-check\" aria-hidden=\"true\"></i> ' : '<i class=\"fas fa-times\" aria-hidden=\"true\"></i> ')",1],
 ["assets/js/sonic-plus.js","'%c✨ SONIC Plus Pack (Batch 13): ACTIVE'","'%cSONIC Plus Pack (Batch 13): ACTIVE'",1],
 ["assets/js/sonic-plus.js","m.querySelector('.sonic-terminal-title').textContent = title;","m.querySelector('.sonic-terminal-title').innerHTML = title;",1],
 ["assets/js/sonic-detail.js","h.textContent = '❤️';","h.innerHTML = '<svg viewBox=\"0 0 24 24\" width=\"14\" height=\"14\" fill=\"currentColor\" aria-hidden=\"true\"><path d=\"M12 21s-7.5-4.9-9.5-9C1 8.5 3 5 6.5 5c2 0 3.5 1 5.5 3 2-2 3.5-3 5.5-3C21 5 23 8.5 21.5 12c-2 4.1-9.5 9-9.5 9z\"/></svg>';",1],
 ["assets/js/sonic.js","    console.log('%c⚡ SONIC OPAC v2 ⚡', 'color:#2c83a0;font-size:28px;font-weight:900;text-shadow:0 0 20px #2c83a0;');","    if (window.SONIC_DEBUG) console.log('%cSONIC OPAC v2', 'color:#2c83a0;font-size:28px;font-weight:900;text-shadow:0 0 20px #2c83a0;');",1],
 ["assets/js/sonic-info.js","    console.log('%c SONIC Info Deck Enhanced', 'color: #2c83a0; font-size: 14px; font-weight: bold;');","    if (window.SONIC_DEBUG) console.log('%c SONIC Info Deck Enhanced', 'color: #2c83a0; font-size: 14px; font-weight: bold;');",1],
 ["assets/js/sonic-hotfix.js","    console.info('[SONIC Hotfix v2] aktif — diagnosa: SONIC_HOTFIX.report() • visual: ?shf-debug=1');","    if (window.SONIC_DEBUG) console.info('[SONIC Hotfix v2] aktif — diagnosa: SONIC_HOTFIX.report() • visual: ?shf-debug=1');",1],
 ["assets/js/sonic-detail.js","try { console.warn(","try { if (window.SONIC_DEBUG) console.warn(",1],
 ["assets/js/sonic-detail.js","try { console.error(","try { if (window.SONIC_DEBUG) console.error(",1],
 ["assets/js/sonic-patch.js","if (window.console) console.info","if (window.console && window.SONIC_DEBUG) console.info",1],
 ["parts/sonic_patch.php","    $sw = '<script>(function(){try{var v=\"' . SONIC_PATCH . '\",k=\"sonic_sw_v\";if(localStorage.getItem(k)===v)return;localStorage.setItem(k,v);var done=function(){location.reload();};if(\"serviceWorker\" in navigator){navigator.serviceWorker.getRegistrations().then(function(rs){return Promise.all(rs.map(function(r){return r.unregister();}));}).then(function(){return caches.keys();}).then(function(ks){return Promise.all(ks.map(function(c){return caches.delete(c);}));}).then(done,done);}else{done();}}catch(e){}})();</script>';","    $sw = ''; // B9: SW-killer dihapus — PWA root-scope dikelola sonic-pwa.js + sw.php",1],
 ["parts/sonic_patch.php","$out = ['root' => $root, 'files' => [],","$out = ['files' => [],",1],
 ["api/facet-counts.php","LEFT JOIN biblio b ON b.gmd_id=g.gmd_id GROUP BY","LEFT JOIN biblio b ON b.gmd_id=g.gmd_id AND b.opac_hide=0 GROUP BY",1],
 ["api/facet-counts.php","LEFT JOIN item i ON i.location_id=l.location_id GROUP BY","LEFT JOIN item i ON i.location_id=l.location_id AND EXISTS(SELECT 1 FROM biblio b WHERE b.biblio_id=i.biblio_id AND b.opac_hide=0) GROUP BY",1],
 ["api/facet-counts.php","LEFT JOIN item i ON i.coll_type_id=ct.coll_type_id GROUP BY","LEFT JOIN item i ON i.coll_type_id=ct.coll_type_id AND EXISTS(SELECT 1 FROM biblio b WHERE b.biblio_id=i.biblio_id AND b.opac_hide=0) GROUP BY",1],
 ["api/marc.php","WHERE b.biblio_id=' . $id);","WHERE b.biblio_id=' . $id . ' AND b.opac_hide=0');",1],
 ["api/review.php","    while ($row = $q->fetch_assoc()) {\n        $own = ($mid !== '' && (string)$row['member_id'] === $mid);\n        unset($row['member_id']); // jangan bocorkan ID anggota ke publik","    $anon = (int)($sysconf['template']['sonic_anonymize_people'] ?? 0) === 1;\n    while ($row = $q->fetch_assoc()) {\n        $own = ($mid !== '' && (string)$row['member_id'] === $mid);\n        if ($anon && !$own) { $row['member_name'] = trim(mb_substr((string)($row['member_name'] ?? ''), 0, 1)) . '***'; }\n        unset($row['member_id']); // jangan bocorkan ID anggota ke publik",1],
 ["tinfo.inc.php","https://garuda.kemdikbud.go.id/","https://garuda.kemdiktisaintek.go.id/",2],
 ["tinfo.inc.php","Garuda Kemdikbud|","Garuda Kemdiktisaintek|",2],
 ["parts/header.php","    <link rel=\"preconnect\" href=\"https://fonts.googleapis.com\">\n    <link rel=\"preconnect\" href=\"https://fonts.gstatic.com\" crossorigin>\n    <link href=\"https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700;800&family=Roboto:wght@400;500;700&display=swap\" rel=\"stylesheet\">","    <?php if (is_file(__DIR__ . '/../assets/css/sonic-fonts.css')): ?>\n    <link rel=\"stylesheet\" href=\"<?= assets('css/sonic-fonts.css') ?>\">\n    <?php else: ?>\n    <link rel=\"preconnect\" href=\"https://fonts.googleapis.com\">\n    <link rel=\"preconnect\" href=\"https://fonts.gstatic.com\" crossorigin>\n    <link href=\"https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700;800&family=Roboto:wght@400;500;700&display=swap\" rel=\"stylesheet\">\n    <?php endif; ?>",1]
]
JSON
, true);
if (!is_array($ops)) { fwrite(STDERR, "Ops JSON rusak.\n"); exit(1); }
$backup = $root . '/cache/sonic/_backup/b9';
$ok = $sudah = $gagal = 0; $fail = [];
foreach ($ops as $i => $op) {
    [$rel, $old, $new, $want] = $op;
    $path = $root . '/' . $rel;
    if (!is_file($path)) { $gagal++; $fail[] = "#$i $rel: file tidak ada"; continue; }
    $t = (string)file_get_contents($path);
    if (strpos($t, $new) !== false) { $sudah++; continue; } // idempoten: sudah terpasang
    $cnt = substr_count($t, $old);
    if ($cnt !== $want) { $gagal++; $fail[] = "#$i $rel: cocok $cnt, harapan $want"; continue; }
    if ($apply) {
        $bp = $backup . '/' . $rel;
        if (!is_file($bp)) { if (!is_dir(dirname($bp))) mkdir(dirname($bp), 0755, true); copy($path, $bp); }
        file_put_contents($path, str_replace($old, $new, $t));
    }
    $ok++;
    echo ($apply ? 'APPLIED' : 'DRY-RUN') . " #$i $rel\n";
}
$gi = $root . '/.gitignore';
$lines = is_file($gi) ? file($gi, FILE_IGNORE_NEW_LINES) : [];
$add = [];
foreach (['cache/', '*.bak-*'] as $want) if (!in_array($want, $lines, true)) $add[] = $want;
if ($add && $apply) file_put_contents($gi, trim(implode("\n", $lines)) . "\n" . implode("\n", $add) . "\n");
$targets = ['biblio_list_template.php','news_template.php','parts/_modal_advanced.php','parts/_modal_topic.php','visitor_template.php','parts/_vtour.php','assets/js/sonic-plus.js','assets/js/sonic-scholar.js','assets/js/sonic.js','assets/js/sonic-detail.js','assets/offline.html'];
$emo = 0;
if ($apply) foreach ($targets as $rel) {
    if (!is_file($root . '/' . $rel)) continue;
    $n = preg_match_all('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}\x{FF0B}]/u', (string)file_get_contents($root . '/' . $rel));
    if ($n) { $emo += $n; $fail[] = "emoji tersisa $n di $rel"; }
}
echo "\n=== B9 " . ($apply ? 'APPLIED' : 'DRY-RUN') . ": $ok op siap/terpasang, $sudah sudah, $gagal gagal, emoji tersisa: $emo ===\n";
foreach ($fail as $f) echo "  ! $f\n";
if ($gagal || $emo) exit(1);
echo $apply ? "Lanjut: php tools/fetch_vendor.php && php tools/build_bundles.php\n" : "Tidak ada yang ditulis. Ulangi dengan --apply.\n";