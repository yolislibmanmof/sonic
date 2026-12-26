<?php
/** SONIC BATCH 9 — SELF-AUDIT CLI (read-only). Pakai: php tools/check_batch9.php */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only.\n"); }
$root = dirname(__DIR__);
$read = function ($rel) use ($root) { $p = $root . '/' . $rel; return is_file($p) ? (string)file_get_contents($p) : null; };
$pass = 0; $fail = 0; $info = 0;
function row($ok, $label, $hint = '') { global $pass, $fail; if ($ok) { $pass++; echo "  [OK]     $label\n"; } else { $fail++; echo "  [KURANG] $label" . ($hint ? "  -> $hint" : '') . "\n"; } }
function inforow($label) { global $info; $info++; echo "  [INFO]   $label\n"; }
echo "== SONIC BATCH 9 SELF-AUDIT ==\n";

$t = $read('tinfo.inc.php');
echo "\n-- tinfo.inc.php\n";
foreach (['sonic_video_slide','sonic_video_max','sonic_video_saver','sonic_book_of_day'] as $k) row($t && strpos($t, "'$k'") !== false, "default $k");
foreach (['videoslide','videomax','videosaver','bookofday'] as $k) row($t && strpos($t, "'$k'") !== false, "skema $k");

$s = $read('parts/_search-form.php');
echo "\n-- parts/_search-form.php\n";
row($s && strpos($s, 'data-saver=') !== false, 'B2 data-saver');
row($s && strpos($s, 'sonic_video_on') !== false, 'B1 toggle video');
row($s && strpos($s, 'disableRemotePlayback') !== false, 'B3 disableRemotePlayback');
row($s && strpos($s, "sonic_video_saver ? 'none'") !== false, 'B3 preload adaptif');

$j = $read('assets/js/sonic.js');
echo "\n-- assets/js/sonic.js (C1-C7)\n";
row($j && strpos($j, 'function slowNet') !== false, 'C1 slowNet');
row($j && strpos($j, 'if (slowNet()) return 6') !== false, 'C2 ritme poster');
row($j && strpos($j, 'if (!v || slowNet()) return') !== false, 'C3 playActive guard', 'tempel C3');
row($j && strpos($j, 'videos[current] && !slowNet()') !== false, 'C4 badge guard', 'tempel C4');
row($j && strpos($j, 'v.__buf') !== false, 'C5 tick buffering', 'tempel C5');
row($j && strpos($j, "addEventListener('waiting'") !== false, 'C6 listener media', 'tempel C6');
row($j && strpos($j, '!slowNet() && nv.preload') !== false && strpos($j, '!slowNet() && nv0.preload') !== false, 'C7 prefetch guard', 'tempel C7');

echo "\n-- Palette & Book of the Day\n";
row(is_file($root.'/assets/js/sonic-palette.js'), 'file sonic-palette.js');
$f = $read('parts/footer.php'); $b = $read('tools/build_bundles.php');
row($f && strpos($f, 'sonic-palette.js') !== false, 'registrasi footer');
row($b && strpos($b, "'sonic-palette'") !== false, 'registrasi build');
$c = $read('assets/css/sonic-components.css');
row($c && strpos($c, '.sonic-pal2-box') !== false, 'CSS palette');
$cl = $read('classic.php');
row($cl && strpos($cl, 'function getBookOfDay') !== false, 'getBookOfDay');
row($cl && strpos($cl, "'Book of the Day'") !== false, 'i18n BoD');
row(is_file($root.'/parts/_book-of-day.php'), 'file _book-of-day.php');
$h = $read('parts/_home.php');
row($h && strpos($h, '_book-of-day.php') !== false, 'include di _home');
$cc = $read('assets/css/sonic-cards.css');
row($cc && strpos($cc, '.sonic-bod-card') !== false, 'CSS BoD');

echo "\n-- SEO & Fix\n";
$hd = $read('parts/header.php');
row($hd && strpos($hd, 'rel="canonical"') !== false, 'canonical');
row($hd && strpos($hd, 'SearchAction') !== false, 'SearchAction JSON-LD');
$m = $read('parts/_member.php'); $mj = $read('assets/js/sonic-member.js');
row($m && strpos($m, "setAttribute('data-qr-init', '1')") !== false, 'H1 _member.php', 'tempel H1');
row($mj && strpos($mj, "getAttribute('data-qr-init') === '1'") !== false, 'H2 sonic-member.js');
$st = $read('parts/_stats.php');
row($st && strpos($st, 'SHOW COLUMNS FROM') !== false, 'H3 kolom dinamis');

echo "\n-- Bundle\n";
$jb = $read('assets/js/sonic.bundle.js'); $cb = $read('assets/css/sonic.bundle.css');
row($jb && strpos($jb, 'function slowNet') !== false && strpos($jb, 'v.__buf') !== false, 'slider MASUK bundle JS', 'rebuild');
row($jb && strpos($jb, 'sonic-pal2') !== false, 'palette MASUK bundle JS', 'rebuild');
row($jb && strpos($jb, "data-qr-init') === '1'") !== false, 'guard QR MASUK bundle JS', 'rebuild');
row($cb && strpos($cb, '.sonic-pal2-box') !== false && strpos($cb, '.sonic-bod-card') !== false, 'CSS baru MASUK bundle CSS', 'rebuild');
$stale = [];
if ($jb) foreach (glob($root.'/assets/js/*.js') as $p) { $bn = basename($p); if (in_array($bn, ['sonic.bundle.js','sonic-visitor.js','app.js'])) continue; if (filemtime($p) > filemtime($root.'/assets/js/sonic.bundle.js')) $stale[] = $bn; }
if ($cb) foreach (glob($root.'/assets/css/*.css') as $p) { $bn = basename($p); if (in_array($bn, ['sonic.bundle.css','flag-icon.min.css'])) continue; if (filemtime($p) > filemtime($root.'/assets/css/sonic.bundle.css')) $stale[] = $bn; }
row(!$stale, 'bundle lebih baru dari modular', $stale ? 'BASI: '.implode(', ', $stale).' -> rebuild' : '');

echo "\n-- Video\n";
$ffv = trim((string)@shell_exec('ffmpeg -version 2>&1'));
row(stripos($ffv, 'ffmpeg version') !== false, 'ffmpeg di PATH', 'buka ulang terminal / pakai --ffmpeg=');
$big = [];
foreach (['assets/video','assets/images/slider','assets/images'] as $d) {
    if (!is_dir($root.'/'.$d)) continue;
    foreach (scandir($root.'/'.$d) as $x) {
        if (!preg_match('/\.(mp4|m4v|webm|ogv)$/i', $x) || preg_match('/\.sonic\.tmp\./i', $x)) continue;
        if (basename($d) === 'images' && !preg_match('/^slide/i', $x)) continue;
        $mb = filesize($root.'/'.$d.'/'.$x)/1048576;
        if ($mb > 10) $big[] = $x.' ('.round($mb,1).' MB)';
    }
}
if ($big) inforow('video besar: '.implode(', ', $big).' -> php tools/build_videos.php');
else row(true, 'semua video <= 10 MB');
echo "\n== HASIL: $pass OK / $fail KURANG / $info INFO ==\n";
exit($fail ? 1 : 0);