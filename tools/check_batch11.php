<?php
/** SONIC BATCH 11 — SELF-AUDIT CLI (read-only). Pakai: php tools/check_batch11.php */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only.\n"); }
$root = dirname(__DIR__);
$read = function ($rel) use ($root) { $p = $root . '/' . $rel; return is_file($p) ? (string)file_get_contents($p) : null; };
$pass = 0; $fail = 0;
function row($ok, $label, $hint = '') { global $pass, $fail; if ($ok) { $pass++; echo "  [OK]     $label\n"; } else { $fail++; echo "  [KURANG] $label" . ($hint ? "  -> $hint" : '') . "\n"; } }
echo "== SONIC BATCH 11 (SCHOLAR PACK) SELF-AUDIT ==\n";
row(is_file($root . '/assets/js/sonic-scholar.js'), 'file sonic-scholar.js');
row(is_file($root . '/assets/css/sonic-scholar.css'), 'file sonic-scholar.css');
$f = $read('parts/footer.php'); row($f && strpos($f, 'sonic-scholar.js') !== false, 'registrasi footer');
$h = $read('parts/header.php'); row($h && strpos($h, "'sonic-scholar'") !== false, 'registrasi CSS header');
row($h && strpos($h, "'scholar'") !== false, 'SONIC_CFG.scholar');
$b = $read('tools/build_bundles.php'); row($b && strpos($b, "'sonic-scholar'") !== false, 'registrasi build (css+js)', 'tambahkan ke $cssFiles & $jsFiles');
$t = $read('tinfo.inc.php'); foreach (['sonic_scholar','sonic_scholar_compare','sonic_scholar_tts','sonic_scholar_scan'] as $k) row($t && strpos($t, "'$k'") !== false, "tinfo $k");
row(is_file($root . '/assets/plugin/html5-qrcode/html5-qrcode.min.js'), 'lib html5-qrcode lokal', 'php tools/fetch_html5qrcode.php');
$jb = $read('assets/js/sonic.bundle.js'); $cb = $read('assets/css/sonic.bundle.css');
if ($jb) row(strpos($jb, '__sonicScholar') !== false, 'scholar MASUK bundle JS', 'php tools/build_bundles.php --js');
if ($cb) row(strpos($cb, 'sonic-scholar-dock') !== false, 'scholar MASUK bundle CSS', 'php tools/build_bundles.php --css');
$s = $read('api/suggest.php'); row($s && strpos($s, "['\\\\%', '\\\\_']") !== false, 'FIX T1 wildcard LIKE suggest', 'patch 1 baris di api/suggest.php');
echo "\n== HASIL: $pass OK / $fail KURANG ==\n";
exit($fail ? 1 : 0);