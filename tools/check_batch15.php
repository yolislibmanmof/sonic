<?php
/** SONIC BATCH 15 — SELF-AUDIT CLI (read-only). Pakai: php tools/check_batch15.php */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only.\n"); }
$root = dirname(__DIR__);
$read = function ($rel) use ($root) { $p = $root . '/' . $rel; return is_file($p) ? (string)file_get_contents($p) : null; };
$pass = 0; $fail = 0;
function row($ok, $label, $hint = '') { global $pass, $fail; if ($ok) { $pass++; echo "  [OK]     $label\n"; } else { $fail++; echo "  [KURANG] $label" . ($hint ? "  -> $hint" : '') . "\n"; } }
echo "== SONIC BATCH 15 (LUXE + AUTOBUNDLE + SAKU) SELF-AUDIT ==\n";

echo "-- A. AutoBundle (tanpa terminal) --\n";
row(is_file($root . '/parts/_autobundle.php'), 'file parts/_autobundle.php');
$h = $read('parts/header.php');
row($h && strpos($h, '_autobundle.php') !== false, 'hook require di header.php');
row($h && strpos($h, 'sonic_autobundle()') !== false, 'panggil sonic_autobundle() sebelum cek bundle');
$t = $read('tinfo.inc.php');
row($t && strpos($t, "'sonic_autobundle'") !== false, 'tinfo sonic_autobundle');
$ab = $read('parts/_autobundle.php');
row($ab && strpos($ab, 'build_bundles.php') !== false, 'daftar dibaca dari build_bundles (satu sumber)');
row($ab && strpos($ab, 'LOCK_EX | LOCK_NB') !== false, 'flock anti-balapan');
row($ab && strpos($ab, 'sonic-ab:') !== false, 'marker签名 signature');

echo "-- B. Luxe --\n";
row(is_file($root . '/assets/css/sonic-luxe.css'), 'file sonic-luxe.css');
row(is_file($root . '/assets/js/sonic-luxe.js'), 'file sonic-luxe.js');
row($h && strpos($h, "'sonic-luxe'") !== false, 'CSS header terdaftar');
$f = $read('parts/footer.php'); row($f && strpos($f, 'sonic-luxe.js') !== false, 'JS footer terdaftar');
$b = $read('tools/build_bundles.php'); row($b && strpos($b, "'sonic-luxe'") !== false, 'build terdaftar');
row($h && strpos($h, "'luxe'") !== false, 'SONIC_CFG.luxe');
foreach (['sonic_luxe', 'sonic_luxe_motion'] as $k) row($t && strpos($t, "'$k'") !== false, "tinfo $k");

echo "-- C. Saku Luring --\n";
row(is_file($root . '/assets/css/sonic-pocket.css'), 'file sonic-pocket.css');
row(is_file($root . '/assets/js/sonic-pocket.js'), 'file sonic-pocket.js');
row($h && strpos($h, "'sonic-pocket'") !== false, 'CSS header terdaftar');
row($f && strpos($f, 'sonic-pocket.js') !== false, 'JS footer terdaftar');
row($b && strpos($b, "'sonic-pocket'") !== false, 'build terdaftar');
row($h && strpos($h, "'pocket'") !== false, 'SONIC_CFG.pocket');
foreach (['sonic_pocket', 'sonic_pocket_max'] as $k) row($t && strpos($t, "'$k'") !== false, "tinfo $k");
$sw = $read('assets/sw.js');
row($sw && strpos($sw, 'sonic-pwa-v4') !== false, 'SW naik v4');
row($sw && strpos($sw, "k !== 'sonic-pocket-v1'") !== false, 'SW mempertahankan cache Saku saat activate');
row($sw && strpos($sw, "caches.open('sonic-pocket-v1')") !== false, 'SW fallback navigasi ke Saku');
$pk = $read('assets/js/sonic-pocket.js');
row($pk && strpos($pk, 'sonicPocket.v1') !== false, 'kunci localStorage sonicPocket.v1');
row($pk && strpos($pk, 'sonicViewedSection') !== false, 'rail beda dari viewed (sisip sebelum viewed)');

echo "-- D. Anti-dobel & bundle otomatis --\n";
row($pk && strpos($pk, 'sonicViewedGrid') === false, 'Saku tidak memakai grid viewed');
$lj = $read('assets/js/sonic-luxe.js');
row($lj && strpos($lj, 'animationName') !== false, 'reveal melewati seksi beranimasi bawaan');
row($lj && strpos($lj, '__sonicLuxe') !== false, 'guard IIFE luxe');
row($pk && strpos($pk, '__sonicPocket') !== false, 'guard IIFE pocket');
$jb = $read('assets/js/sonic.bundle.js'); $cb = $read('assets/css/sonic.bundle.css');
if ($jb) { row(strpos($jb, '__sonicLuxe') !== false, 'luxe masuk bundle JS (otomatis)', 'buka beranda sekali — autobundle membangun sendiri');
           row(strpos($jb, '__sonicPocket') !== false, 'saku masuk bundle JS (otomatis)'); }
if ($cb) row(strpos($cb, 'sl-aurora') !== false, 'luxe masuk bundle CSS (otomatis)');
if ($jb && strpos($jb, 'sonic-ab:') === 0) row(true, 'bundle ditandai autobundle');
echo "\n== HASIL: $pass OK / $fail KURANG ==\n";
exit($fail ? 1 : 0);