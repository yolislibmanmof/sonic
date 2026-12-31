<?php
/** SONIC BATCH 14 — SELF-AUDIT CLI (read-only). Pakai: php tools/check_batch14.php */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only.\n"); }
$root = dirname(__DIR__);
$read = function ($rel) use ($root) { $p = $root . '/' . $rel; return is_file($p) ? (string)file_get_contents($p) : null; };
$pass = 0; $fail = 0;
function row($ok, $label, $hint = '') { global $pass, $fail; if ($ok) { $pass++; echo "  [OK]     $label\n"; } else { $fail++; echo "  [KURANG] $label" . ($hint ? "  -> $hint" : '') . "\n"; } }
echo "== SONIC BATCH 14 (HOURS + GUIDE + CITATION PACK) SELF-AUDIT ==\n";

echo "-- A. SONIC Hours --\n";
row(is_file($root . '/parts/_hours.php'), 'file parts/_hours.php');
row(is_file($root . '/api/hours.php'), 'file api/hours.php');
$home = $read('parts/_home.php'); row($home && strpos($home, "_hours.php") !== false, 'include _hours di _home.php');
$t = $read('tinfo.inc.php');
foreach (['sonic_hours', 'sonic_hours_week', 'sonic_hours_holidays', 'sonic_hours_note'] as $k) row($t && strpos($t, "'$k'") !== false, "tinfo $k");
$hp = $read('parts/_hours.php');
row($hp && strpos($hp, 'SONIC_HOURS_API') !== false, 'guard API di _hours.php');
row($hp && strpos($hp, 'openingHoursSpecification') !== false, 'JSON-LD jam buka (SEO)');

echo "-- B. SONIC Guide --\n";
row(is_file($root . '/assets/js/sonic-guide.js'), 'file sonic-guide.js');
row(is_file($root . '/assets/css/sonic-guide.css'), 'file sonic-guide.css');
$f = $read('parts/footer.php'); row($f && strpos($f, 'sonic-guide.js') !== false, 'registrasi footer');
$h = $read('parts/header.php'); row($h && strpos($h, "'sonic-guide'") !== false, 'registrasi CSS header');
row($h && strpos($h, "'guide'") !== false, 'SONIC_CFG.guide');
$b = $read('tools/build_bundles.php'); row($b && strpos($b, "'sonic-guide'") !== false, 'registrasi build (css+js)');
foreach (['sonic_guide', 'sonic_guide_auto'] as $k) row($t && strpos($t, "'$k'") !== false, "tinfo $k");
$p = $read('assets/js/sonic-palette.js'); row($p && strpos($p, 'SONIC_CMD_EXT') !== false, 'hook palette SONIC_CMD_EXT');

echo "-- C. Citation Pack --\n";
$d = $read('detail_template.php');
foreach (['IEEE', 'Harvard', 'Vancouver'] as $k) row($d && strpos($d, "\$sonic_citations['$k']") !== false, "sitasi $k di detail_template.php");

echo "-- D. Konsistensi defaults B12 --\n";
if ($t) {
    $defBlock = '';
    if (preg_match('/\$sonic_defaults\s*=\s*\[(.*?)\];/s', $t, $m)) $defBlock = $m[1];
    foreach (['sonic_dewey_explorer','sonic_pulse','sonic_reading_year','sonic_insights','sonic_foryou','sonic_coverflow','sonic_constellation','sonic_agora','sonic_agora_capacity','sonic_agora_roomcap','sonic_interop','sonic_exhibit'] as $k) {
        row(strpos($defBlock, "'$k'") !== false, "defaults $k", 'tambahkan ke $sonic_defaults');
    }
}

echo "-- E. Bundle segar --\n";
$jb = $read('assets/js/sonic.bundle.js'); $cb = $read('assets/css/sonic.bundle.css');
if ($jb) { row(strpos($jb, '__sonicGuide') !== false, 'guide MASUK bundle JS', 'php tools/build_bundles.php --js');
           row(strpos($jb, 'SONIC_CMD_EXT') !== false, 'hook palette MASUK bundle JS', 'php tools/build_bundles.php --js'); }
if ($cb) row(strpos($cb, 'sonic-guide-ring') !== false, 'guide MASUK bundle CSS', 'php tools/build_bundles.php --css');
if (!$jb && !$cb) echo "  (mode modular — bundle belum dibangun, dilewati)\n";

echo "\n== HASIL: $pass OK / $fail KURANG ==\n";
exit($fail ? 1 : 0);