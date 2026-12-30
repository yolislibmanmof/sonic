<?php
/** SONIC BATCH 13 — SELF-AUDIT CLI (read-only). Pakai: php tools/check_batch13.php */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only.\n"); }
$root = dirname(__DIR__);
$read = function ($rel) use ($root) { $p = $root . '/' . $rel; return is_file($p) ? (string)file_get_contents($p) : null; };
$pass = 0; $fail = 0;
function row($ok, $label, $hint = '') { global $pass, $fail; if ($ok) { $pass++; echo "  [OK]     $label\n"; } else { $fail++; echo "  [KURANG] $label" . ($hint ? "  -> $hint" : '') . "\n"; } }
echo "== SONIC BATCH 13 (PLUS PACK) SELF-AUDIT ==\n";
row(is_file($root . '/assets/js/sonic-plus.js'), 'file sonic-plus.js');
row(is_file($root . '/assets/css/sonic-plus.css'), 'file sonic-plus.css');
$f = $read('parts/footer.php'); row($f && strpos($f, 'sonic-plus.js') !== false, 'registrasi footer');
$h = $read('parts/header.php'); row($h && strpos($h, "'sonic-plus'") !== false, 'registrasi CSS header');
row($h && strpos($h, "'plus'") !== false, 'SONIC_CFG.plus');
$b = $read('tools/build_bundles.php'); row($b && strpos($b, "'sonic-plus'") !== false, 'registrasi build (css+js)');
$t = $read('tinfo.inc.php'); foreach (['sonic_plus_access','sonic_plus_printkit','sonic_plus_quiz'] as $k) row($t && strpos($t, "'$k'") !== false, "tinfo $k");
$jb = $read('assets/js/sonic.bundle.js'); $cb = $read('assets/css/sonic.bundle.css');
if ($jb) row(strpos($jb, '__sonicPlus') !== false, 'plus MASUK bundle JS', 'php tools/build_bundles.php --js');
if ($cb) row(strpos($cb, 'sonic-ruler-top') !== false, 'plus MASUK bundle CSS', 'php tools/build_bundles.php --css');
echo "\n== HASIL: $pass OK / $fail KURANG ==\n";
exit($fail ? 1 : 0);