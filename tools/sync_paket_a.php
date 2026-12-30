<?php
# tools/sync_paket_a.php — CLI only. Menyelaraskan repo dengan perbaikan Paket A (idempoten).
if (PHP_SAPI !== 'cli') { die("CLI only\n"); }
$root = dirname(__DIR__);
$report = [];

function apply_pairs($root, $rel, $pairs, &$report) {
    $p = $root . '/' . $rel;
    if (!is_file($p)) { $report[] = "LEWAT (tidak ada): $rel"; return; }
    $c = file_get_contents($p); $orig = $c;
    foreach ($pairs as $old => $new) {
        if (strpos($c, $old) !== false) { $c = str_replace($old, $new, $c); }
        elseif (strpos($c, $new) !== false) { /* sudah diterapkan */ }
        else { $report[] = "POLA TIDAK KETEMU: $rel :: " . substr($old, 0, 50); }
    }
    if ($c !== $orig) { file_put_contents($p, $c); $report[] = "DIPERBARUI: $rel"; }
    else { $report[] = "SUDAH OK: $rel"; }
}

apply_pairs($root, 'parts/sonic_patch.php', [
    'is_lend'      => 'is_lent',
    'visitor_log'  => 'visitor_count',
], $report);

apply_pairs($root, 'parts/header.php', [
    '<title><?php echo $sonic_pt; ?> | UKJP PALOPO</title>'
    => '<title><?php echo $sonic_pt; ?><?php if ($sonic_lib !== \'\' && stripos($sonic_pt, $sonic_lib) === false) echo \' | \' . $sonic_lib; ?></title>',
], $report);

apply_pairs($root, 'parts/footer.php', [
    "\$sonic_libname = htmlspecialchars(\$sysconf['library_name'] ?? '', ENT_QUOTES);"
    => "\$sonic_libname = htmlspecialchars(\$sysconf['library_name'] ?? '', ENT_QUOTES);\n"
     . "/* SONIC: nama kredit penulis — SATU-SATUNYA tempat mengubahnya (baris & penjaga DOM ikut otomatis). */\n"
     . "\$sonic_credit_name = 'YOLIS LIBMAN';\n"
     . "\$sonic_credit_html = 'Template SONIC &copy; ' . date('Y') . ' <a href=\"https://github.com/yolislibmanmof\" target=\"_blank\" rel=\"noopener\">' . htmlspecialchars(\$sonic_credit_name, ENT_QUOTES) . '</a>. All rights reserved.';",
    '<span>Dibuat oleh <strong class="sonic-author">UKJP PALOPO</strong></span>'
    => '<span>Dibuat oleh <strong class="sonic-author"><?= htmlspecialchars($sonic_credit_name, ENT_QUOTES) ?></strong></span>',
    '<p id="sonicAuthorCredit" class="sonic-author-credit" data-locked="1">Template SONIC &copy; <?= date(\'Y\') ?> <a href="https://github.com/yolislibmanmof" target="_blank" rel="noopener">UKJP PALOPO</a>. All rights reserved.</p>'
    => '<p id="sonicAuthorCredit" class="sonic-author-credit" data-locked="1"><?= $sonic_credit_html ?></p>',
    "  var HTML='Template SONIC &copy; '+new Date().getFullYear()+' <a href=\"https://github.com/yolislibmanmof\" target=\"_blank\" rel=\"noopener\">UKJP PALOPO</a>. All rights reserved.';"
    => "  var HTML=<?= json_encode(\$sonic_credit_html, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;\n  var T=document.createElement('template'); T.innerHTML=HTML; var EXPECT=T.innerHTML;",
    '    if(el.innerHTML!==HTML) el.innerHTML=HTML;'
    => '    if(el.innerHTML!==EXPECT) el.innerHTML=EXPECT;',
], $report);

file_put_contents($root . '/parts/sonic_map.config.php',
"<?php\n/**\n * SONIC · sumber kebenaran peta (OPSIONAL).\n * Kosong ('') = ikuti setelan admin: Kustomisasi Tema → Map Link / Address.\n * Isi HANYA bila ingin memaksa satu peta untuk semua halaman (menimpa setelan admin).\n */\nreturn '';\n");
$report[] = 'DITULIS: parts/sonic_map.config.php (return kosong → ikut admin)';

$build = $root . '/assets/plugin/pdfjs/build';
foreach (['pdf.js', 'pdf.worker.js'] as $old) {
    if (is_file($build . '/' . $old)) { unlink($build . '/' . $old); $report[] = 'DIHAPUS: assets/plugin/pdfjs/build/' . $old; }
}
if (!is_file($build . '/.htaccess')) {
    file_put_contents($build . '/.htaccess', "<IfModule mod_mime.c>\n  AddType application/javascript .mjs\n</IfModule>\n");
    $report[] = 'DIBUAT: assets/plugin/pdfjs/build/.htaccess';
}

foreach (['b10_install.php', 'manifest.php.bak-ukjp'] as $junk) {
    if (is_file($root . '/' . $junk)) { unlink($root . '/' . $junk); $report[] = 'DIHAPUS: ' . $junk; }
}
$cache = $root . '/cache/sonic';
if (is_dir($cache)) { foreach (glob($cache . '/*.json') as $j) { unlink($j); } $report[] = 'DIKOSONGKAN: cache/sonic/'; }

echo implode("\n", $report) . "\nSELESAI.\n";