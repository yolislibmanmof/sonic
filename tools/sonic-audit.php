<?php
declare(strict_types=1);
/* ============================================================
   SONIC AUDIT v2026.11.16 — Pembaca seluruh file & struktur template
   Lokal-only (localhost). Independen: tidak butuh hotfix terpasang.
   Aksi: ?action=scan | file&rel=... | report&scope=inti|semua
   ============================================================ */
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('SONIC Audit terkunci: hanya untuk akses localhost (pengembangan).');
}
$BASE = realpath(dirname(__DIR__));
$TEXT_EXT = ['php','css','js','html','htm','json','md','txt','svg','xml','ini','htaccess','map'];
$IMG_EXT  = ['jpg','jpeg','png','webp','gif','bmp','avif'];
$SKIP_DIRS = ['.git','node_modules','vendor','.idea','.vscode'];
$SKIP_REL  = ['tools/sonic-audit.php','tools/slider-prep.php'];
$MAX_TEXT = 1500000;

function jout(array $d): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($d, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}
function utf8safe(string $s): string {
    if (!mb_check_encoding($s, 'UTF-8')) $s = mb_convert_encoding($s, 'UTF-8', 'UTF-8,ISO-8859-1,Windows-1252');
    return $s;
}
function lineOf(string $s, int $off): int { return substr_count(substr($s, 0, $off), "\n") + 1; }
function clip(string $s, int $max): string {
    if (strlen($s) <= $max) return $s;
    return substr($s, 0, $max) . "\n…[dipotong " . (strlen($s) - $max) . " byte — lihat preview file]…\n";
}
function fmtKB(int $b): string { return $b >= 1048576 ? round($b/1048576, 2).' MB' : round($b/1024, 1).' KB'; }

function scanAll(string $BASE, array $TEXT_EXT, array $IMG_EXT, array $SKIP_DIRS, array $SKIP_REL, int $MAX_TEXT): array {
    $files = []; $findings = []; $images = []; $cssEx = []; $jsEx = []; $key = [];
    $contents = []; $engines = []; $delays = []; $libHits = [];
    $dirIt = new RecursiveDirectoryIterator($BASE, FilesystemIterator::SKIP_DOTS);
    $filter = new RecursiveCallbackFilterIterator($dirIt, function ($cur) use ($SKIP_DIRS) {
        return !($cur->isDir() && in_array($cur->getFilename(), $SKIP_DIRS, true));
    });
    foreach (new RecursiveIteratorIterator($filter) as $f) {
        if (!$f->isFile()) continue;
        $rel = ltrim(str_replace('\\', '/', substr($f->getPathname(), strlen($BASE))), '/');
        $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
        $size = (int)$f->getSize();
        $type = in_array($ext, ['php']) ? 'php' : (in_array($ext, ['css']) ? 'css' : (in_array($ext, ['js']) ? 'js' :
                (in_array($ext, $IMG_EXT) ? 'img' : (in_array($ext, ['woff','woff2','ttf','otf','eot']) ? 'font' :
                (in_array($ext, ['json','md','txt','xml','ini']) ? 'doc' : 'other')))));
        $entry = ['rel'=>$rel, 'size'=>$size, 'ext'=>$ext, 'type'=>$type, 'mtime'=>(int)$f->getMTime(), 'lines'=>0, 'w'=>0, 'h'=>0, 'findings'=>0];
        if (in_array($ext, $IMG_EXT)) {
            $gi = @getimagesize($f->getPathname());
            if ($gi) { $entry['w'] = $gi[0]; $entry['h'] = $gi[1];
                $ratio = round($gi[0]/max(1,$gi[1]), 2);
                $images[] = ['rel'=>$rel, 'w'=>$gi[0], 'h'=>$gi[1], 'ratio'=>$ratio];
                if ($gi[0] >= 1200 && ($ratio < 2.1 || $ratio > 2.7)) {
                    $findings[] = ['sev'=>'PERIKSA', 'type'=>'img-ratio', 'file'=>$rel, 'line'=>0,
                        'msg'=>"Foto {$gi[0]}×{$gi[1]} (rasio {$ratio}:1) akan terpotong di hero 2.4:1. Ekspor 1920×800 via slider-prep.php atau aktifkan mode UTUH.", 'snip'=>''];
                }
            }
        }
        $isText = in_array($ext, $TEXT_EXT) && $size <= $MAX_TEXT;
        if ($isText) {
            $c = utf8safe((string)file_get_contents($f->getPathname()));
            $entry['lines'] = substr_count($c, "\n") + 1;
            $contents[$rel] = $c;
        }
        $files[] = $entry;
        if (!$isText || in_array($rel, $SKIP_REL, true) || strpos($rel, 'sonic-hotfix') !== false || strpos($rel, 'sonic.bundle.') !== false
            || preg_match('/\.min\.(js|css)$/i', $rel) || strpos($rel, 'assets/plugin/') === 0 || strpos($rel, 'assets/vendor/') === 0) continue;
        $c = $contents[$rel];

        if ($ext === 'css') {
            if (preg_match_all('/([^{}]+)\{([^{}]*)\}/', $c, $m, PREG_OFFSET_CAPTURE)) {
                $buf = '';
                foreach ($m[1] as $i => $selCap) {
                    $sel = trim(preg_replace('/\s+/', ' ', $selCap[0]));
                    $sel = trim(preg_replace('/^.*\{/', '', $sel));
                    $body = trim(preg_replace('/\s+/', ' ', $m[2][$i][0]));
                    $line = lineOf($c, (int)$selCap[1]);
                    $rule = "$sel { $body }";
                    $isBrand  = (bool)preg_match('/brand|logo|site-?title|library|navbar|header|\bnav\b/i', $sel);
                    $isSearch = (bool)preg_match('/search|cari|keyword/i', $sel);
                    $isHero   = (bool)preg_match('/hero|slider|swiper|carousel|banner|slide/i', $sel);
                    $trunc = preg_match('/text-overflow\s*:\s*ellipsis|-webkit-line-clamp/i', $body)
                          || (preg_match('/white-space\s*:\s*nowrap/i', $body) && preg_match('/overflow\s*:\s*hidden/i', $body));
                    if ($isBrand && $trunc) {
                        $inMedia = stripos($selCap[0], '@media') !== false;
                        $isSub   = (bool)preg_match('/h2|sub-?name|sub-?title|tagline/i', $sel);
                        $isLabel = (bool)preg_match('/nav-label|nav a|menu|dropdown/i', $sel);
                        $isH1    = (bool)preg_match('/h1/i', $sel);
                        $mw = 0; if (preg_match('/max-width\s*:\s*(\d+)px/i', $body, $mm)) $mw = (int)$mm[1];
                        if ($isSub) $findings[] = ['sev'=>'KRITIS','type'=>'brand-truncate','file'=>$rel,'line'=>$line,'msg'=>'Sub-nama perpustakaan terpotong (ellipsis/clamp/nowrap+hidden) — bug tampil.','snip'=>$rule];
                        elseif ($isLabel) $findings[] = ['sev'=>'INFO','type'=>'label-ellipsis','file'=>$rel,'line'=>$line,'msg'=>'Ellipsis label menu — by design (menu panjang), bukan bug.','snip'=>$rule];
                        elseif ($isH1 && !$inMedia && $mw > 0 && $mw <= 200) $findings[] = ['sev'=>'PERIKSA','type'=>'brand-narrow','file'=>$rel,'line'=>$line,'msg'=>'Nama utama dipersempit ≤200px di luar media query — berisiko terpotong.','snip'=>$rule];
                        elseif ($isH1) $findings[] = ['sev'=>'INFO','type'=>'brand-ellipsis','file'=>$rel,'line'=>$line,'msg'=>'Ellipsis pengaman nama utama — by design (nama pendek tidak terpotong).','snip'=>$rule];
                        else $findings[] = ['sev'=>'PERIKSA','type'=>'brand-truncate','file'=>$rel,'line'=>$line,'msg'=>'Aturan pemotongan teks area merek — periksa manual.','snip'=>$rule];
                    }
                    if ($isSearch && preg_match('/position\s*:\s*absolute/i', $body)) $findings[] = ['sev'=>'PERIKSA','type'=>'search-pos','file'=>$rel,'line'=>$line,'msg'=>'Ikon/elemen search diposisikan absolut — periksa presisi vertikal (top/transform).','snip'=>$rule];
                    if ($isHero && preg_match('/height|aspect-ratio|object-fit/i', $body)) $findings[] = ['sev'=>'INFO','type'=>'hero-css','file'=>$rel,'line'=>$line,'msg'=>'Aturan ukuran/fit slider.','snip'=>$rule];
                    if (($isBrand || $isSearch || $isHero) && strlen($buf) < 20000) $buf .= "/* $rel:$line */ $rule\n";
                }
                if ($buf !== '') $cssEx[$rel] = $buf;
            }
        }
        if ($ext === 'js') {
            if (preg_match('/new\s+Swiper/i', $c)) $engines['Swiper'] = true;
            if (preg_match('/\.slick\(/i', $c)) $engines['Slick'] = true;
            if (preg_match('/bootstrap.*[Cc]arousel|new\s+bootstrap\.Carousel/i', $c)) $engines['Bootstrap'] = true;
            if (preg_match_all('/delay\s*:\s*(\d{3,5})/', $c, $dm)) foreach ($dm[1] as $d) $delays[] = (int)$d;
            if (preg_match_all('/setInterval\s*\([^,]+,\s*(\d{3,5})\)/', $c, $dm)) foreach ($dm[1] as $d) $delays[] = (int)$d;
            $lines = explode("\n", $c); $hits = [];
            foreach ($lines as $n => $l) if (preg_match('/new\s+Swiper|\.swiper\(|slick\(|carousel\(|setInterval|setTimeout|autoplay|delay\s*:|slidesPerView|loop\s*:|hero|slider|navbar|brand/i', $l)) $hits[] = $n;
            $ranges = [];
            foreach ($hits as $n) { $a = max(0, $n-2); $b = min(count($lines)-1, $n+2);
                if ($ranges && $a <= $ranges[count($ranges)-1][1]+1) $ranges[count($ranges)-1][1] = $b; else $ranges[] = [$a,$b]; }
            $buf = '';
            foreach ($ranges as [$a,$b]) { for ($n=$a; $n<=$b; $n++) { $buf .= ($n+1).': '.$lines[$n]."\n"; if (strlen($buf) > 18000) break 2; } $buf .= "----\n"; }
            if ($buf !== '') $jsEx[$rel] = $buf;
        }
        if (in_array($ext, ['php','html','htm'])) {
            $score = 0;
            $score += preg_match_all('/navbar|brand|logo|<header|<nav/i', $c) * 2;
            $score += preg_match_all('/slider|hero|swiper|carousel|slide/i', $c) * 2;
            $score += preg_match_all('/name=["\']title["\']|kata kunci|type=["\']search|pencarian/i', $c) * 3;
            $score += preg_match_all('/Kurnia|library_name|header_title|Universitas/i', $c) * 2;
            if (strpos($rel, 'citation/') === 0) $score += 60;
            $score += preg_match_all('/bibtex|endnote|\bris\b|citation|cite|apa|mla|chicago/i', $c);
            if (basename($rel) === 'index_template.inc.php') $score += 100;
            if ($score > 0) $key[] = ['rel'=>$rel, 'score'=>$score, 'size'=>$size];
            if (preg_match('/(mb_)?substr\s*\([^)]{0,80}(name|title|library)/i', $c, $sm, PREG_OFFSET_CAPTURE)) {
                $findings[] = ['sev'=>'PERIKSA','type'=>'server-truncate','file'=>$rel,'line'=>lineOf($c,(int)$sm[0][1]),'msg'=>'Pemotongan teks sisi server (substr) pada nama/judul — kemungkinan sumber nama terpotong.','snip'=>trim($sm[0][0])];
            }
            if (preg_match_all('/Kurnia|library_name|header_title/i', $c, $lm, PREG_OFFSET_CAPTURE)) {
                foreach (array_slice($lm[0], 0, 3) as $hit) {
                    $ln = lineOf($c, (int)$hit[1]);
                    $libHits[] = "$rel:$ln";
                    $findings[] = ['sev'=>'INFO','type'=>'lib-name','file'=>$rel,'line'=>$ln,'msg'=>'Lokasi sumber nama perpustakaan.','snip'=>trim(explode("\n", $c)[$ln-1] ?? '')];
                }
            }
        }
    }
    /* Aset hero: video wajib punya poster bernama sama (mode hemat kuota) */
    foreach (['assets/video', 'assets/images/slider', 'assets/images'] as $vd) {
        $abs = $BASE . '/' . $vd;
        if (!is_dir($abs)) continue;
        foreach (scandir($abs) as $vf) {
            if (!preg_match('/\.(mp4|m4v|webm|ogv)$/i', $vf)) continue;
            $stem = preg_replace('/\.[^.]+$/', '', $vf);
            $hasPoster = false;
            foreach (['assets/video', 'assets/images/slider', 'assets/images'] as $pd) {
                foreach (['webp','jpg','jpeg','png','gif'] as $pe) {
                    if (is_file($BASE . '/' . $pd . '/' . $stem . '.' . $pe)) { $hasPoster = true; break 2; }
                }
            }
            if (!$hasPoster) $findings[] = ['sev'=>'PERIKSA','type'=>'video-poster','file'=>$vd.'/'.$vf,'line'=>0,
                'msg'=>'Video tanpa poster bernama sama — slide tampil hitam saat mode hemat kuota aktif. Buat '.$stem.'.jpg/.webp.','snip'=>''];
        }
    }
    /* Bahasa publik dibatasi id_ID & en_US → bendera id & us wajib ada */
    foreach (['id','us'] as $fc) {
        if (!is_file($BASE . '/assets/flags/4x3/' . $fc . '.svg'))
            $findings[] = ['sev'=>'PERIKSA','type'=>'flag-missing','file'=>'assets/flags/4x3/'.$fc.'.svg','line'=>0,
                'msg'=>'Bendera '.$fc.' tidak ada — ikon bahasa di navbar kosong. Salin SVG atau jalankan --flags.','snip'=>''];
    }
    /* Cakupan: setiap folder tingkat atas dilaporkan, tak ada yang tak terlihat */
    $cover = [];
    foreach ($files as $fe) { $top = strpos($fe['rel'], '/') !== false ? explode('/', $fe['rel'])[0] : '(root)';
        $cover[$top] = ($cover[$top] ?? 0) + 1; }
    ksort($cover);

    /* Bundle = file generated: tidak diaudit dobel, tapi cek kedaluwarsa vs modular */
    $newestCss = 0; $newestJs = 0;
    foreach ($files as $fe) {
        if ($fe['type'] === 'css' && strpos($fe['rel'], 'assets/css/sonic-') === 0 && strpos($fe['rel'], 'bundle') === false && strpos($fe['rel'], 'hotfix') === false) $newestCss = max($newestCss, $fe['mtime']);
        if ($fe['type'] === 'js'  && strpos($fe['rel'], 'assets/js/sonic-') === 0  && strpos($fe['rel'], 'bundle') === false && strpos($fe['rel'], 'hotfix') === false) $newestJs  = max($newestJs,  $fe['mtime']);
    }
    if (is_file($BASE . '/assets/css/sonic.bundle.css') && $newestCss > (int)filemtime($BASE . '/assets/css/sonic.bundle.css'))
        $findings[] = ['sev'=>'PERIKSA','type'=>'bundle-stale','file'=>'assets/css/sonic.bundle.css','line'=>0,'msg'=>'Bundle CSS lebih lama dari modular — jalankan: php tools/build_bundles.php --css','snip'=>''];
    if (is_file($BASE . '/assets/js/sonic.bundle.js') && $newestJs > (int)filemtime($BASE . '/assets/js/sonic.bundle.js'))
        $findings[] = ['sev'=>'PERIKSA','type'=>'bundle-stale','file'=>'assets/js/sonic.bundle.js','line'=>0,'msg'=>'Bundle JS lebih lama dari modular — jalankan: php tools/build_bundles.php --js','snip'=>''];

    usort($files, fn($a,$b) => strcmp($a['rel'],$b['rel']));
    $fcount = [];
    foreach ($findings as $fd) $fcount[$fd['file']] = ($fcount[$fd['file']] ?? 0) + 1;
    foreach ($files as &$fe) $fe['findings'] = $fcount[$fe['rel']] ?? 0;
    unset($fe);
    usort($key, fn($a,$b) => $b['score'] <=> $a['score']);
    $hotfix = [
        'css' => is_file($BASE.'/assets/css/sonic-hotfix.css'),
        'js'  => is_file($BASE.'/assets/js/sonic-hotfix.js'),
        'prep'=> is_file($BASE.'/tools/slider-prep.php'),
        'loaded' => (isset($contents['parts/header.php']) && strpos($contents['parts/header.php'], 'sonic-hotfix') !== false)
                 && (isset($contents['parts/footer.php']) && strpos($contents['parts/footer.php'], 'sonic-hotfix') !== false),
    ];
    $stats = ['files'=>count($files), 'bytes'=>array_sum(array_column($files,'size')), 'findings'=>count($findings)];
    foreach ($files as $fe) $stats['byType'][$fe['type']] = ($stats['byType'][$fe['type']] ?? 0) + 1;
    return compact('files','findings','images','cssEx','jsEx','key','contents','engines','delays','libHits','hotfix','stats','cover');
}

function buildReport(array $S, string $scope, int $maxKB, bool $inc, array $folders): string {
    $maxB = $maxKB * 1024;
    $inFolder = function (string $rel) use ($folders): bool {
        if (!$folders) return true;
        $top = strpos($rel, '/') !== false ? explode('/', $rel)[0] : '(root)';
        return in_array($top, $folders, true);
    };
    $out = "########## SONIC AUDIT • " . strtoupper($scope) . " • " . date('Y-m-d H:i') . " ##########\n";
    $out .= "BASE: {$GLOBALS['BASE']}\nPHP: " . PHP_VERSION . "\n";
    $out .= "Mesin slider terdeteksi: " . (implode(', ', array_keys($S['engines'])) ?: 'tidak terdeteksi (kemungkinan custom)') . "\n";
    $out .= "Delay autoplay terdeteksi (ms): " . (implode(', ', array_unique($S['delays'])) ?: '-') . "\n\n";
    $out .= "=== [1] STRUKTUR FOLDER & FILE ===\n";
    foreach ($S['files'] as $fe) {
        if (!$inFolder($fe['rel'])) continue;
        $depth = substr_count($fe['rel'], '/');
        $dims = $fe['w'] ? "  [{$fe['w']}×{$fe['h']}]" : '';
        $out .= str_repeat('  ', $depth) . $fe['rel'] . '  (' . fmtKB($fe['size']) . ', ' . $fe['lines'] . ' baris)' . $dims . "\n";
    }
    $out .= "\n=== [1b] CAKUPAN PER FOLDER ===\n";
    foreach (($S['cover'] ?? []) as $top => $n) $out .= str_pad($top, 24) . $n . " file\n";
    $out .= "\n=== [2] TEMUAN ===\n";
    foreach ($S['findings'] as $fd) {
        if (!$inFolder($fd['file'])) continue;
        $out .= "[{$fd['sev']}] {$fd['file']}:{$fd['line']} — {$fd['msg']}\n";
        if ($fd['snip'] !== '') $out .= "    " . str_replace("\n", "\n    ", $fd['snip']) . "\n";
    }
    $out .= "\n=== [3] STATUS HOTFIX ===\n";
    $out .= "sonic-hotfix.css: " . ($S['hotfix']['css'] ? 'ADA' : 'BELUM ADA') . "\n";
    $out .= "sonic-hotfix.js: " . ($S['hotfix']['js'] ? 'ADA' : 'BELUM ADA') . "\n";
    $out .= "slider-prep.php: " . ($S['hotfix']['prep'] ? 'ADA' : 'BELUM ADA') . "\n";
    $out .= "Dimuat di header+footer: " . ($S['hotfix']['loaded'] ? 'YA' : 'BELUM') . "\n";
    $out .= "\n=== [4] GAMBAR (dimensi & rasio) ===\n";
    foreach ($S['images'] as $im) { if ($inFolder($im['rel'])) $out .= "{$im['rel']}  {$im['w']}×{$im['h']}  rasio {$im['ratio']}:1\n"; }
    if (!$inc) { $out .= "\n=== AKHIR (isi file tidak disertakan) ===\n"; return $out; }
    $out .= "\n=== [5] FILE KUNCI (markup navbar / hero / search) ===\n";
    $budget = $scope === 'inti' ? 90000 : 400000;
    foreach ($S['key'] as $k) {
        $rel = $k['rel'];
        if (!$inFolder($rel) || !isset($S['contents'][$rel])) continue;
        if ($budget <= 0) break;
        $c = clip($S['contents'][$rel], min($maxB, $budget));
        $budget -= strlen($c);
        $out .= "\n----- FILE: $rel (skor {$k['score']}) -----\n" . $c . "\n";
    }
    $out .= "\n=== [6] CSS ===\n";
    foreach ($S['contents'] as $rel => $c) {
        if (substr($rel, -4) !== '.css' || !$inFolder($rel) || strpos($rel, 'sonic-hotfix') !== false) continue;
        if ($scope === 'semua' || strlen($c) <= 40000) $out .= "\n----- CSS: $rel -----\n" . clip($c, $maxB) . "\n";
        elseif (isset($S['cssEx'][$rel])) $out .= "\n----- CSS EKSTRAK: $rel -----\n" . $S['cssEx'][$rel] . "\n";
    }
    $out .= "\n=== [7] JS (inisialisasi slider & timer) ===\n";
    foreach ($S['jsEx'] as $rel => $ex) {
        if (!$inFolder($rel)) continue;
        if ($scope === 'semua' && isset($S['contents'][$rel]) && strlen($S['contents'][$rel]) <= 30000)
            $out .= "\n----- JS: $rel -----\n" . clip($S['contents'][$rel], $maxB) . "\n";
        else $out .= "\n----- JS EKSTRAK: $rel -----\n" . $ex . "\n";
    }
    $out .= "\n=== AKHIR LAPORAN ===\n";
    return $out;
}

$action = $_GET['action'] ?? '';
if ($action === 'scan') {
    $S = scanAll($BASE, $TEXT_EXT, $IMG_EXT, $SKIP_DIRS, $SKIP_REL, $MAX_TEXT);
    unset($S['contents']);
    $S['base'] = $BASE;
    jout($S);
}
if ($action === 'file') {
    $rel = (string)($_GET['rel'] ?? '');
    $path = realpath($BASE . '/' . $rel);
    if ($path === false || strpos($path, $BASE) !== 0 || !is_file($path)) jout(['error' => 'File tidak ditemukan.']);
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    if (!in_array($ext, $TEXT_EXT) || filesize($path) > $MAX_TEXT) jout(['error' => 'Bukan file teks atau terlalu besar.']);
    jout(['rel' => $rel, 'content' => utf8safe((string)file_get_contents($path))]);
}
if ($action === 'report') {
    $scope = ($_GET['scope'] ?? 'inti') === 'semua' ? 'semua' : 'inti';
    $maxKB = min(200, max(5, (int)($_GET['max'] ?? 40)));
    $inc = ($_GET['inc'] ?? '1') !== '0';
    $folders = array_values(array_filter(explode(',', (string)($_GET['folders'] ?? ''))));
    $S = scanAll($BASE, $TEXT_EXT, $IMG_EXT, $SKIP_DIRS, $SKIP_REL, $MAX_TEXT);
    $txt = buildReport($S, $scope, $maxKB, $inc, $folders);
    if (($_GET['dl'] ?? '') === '1') {
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="sonic-audit-' . $scope . '-' . date('Ymd-Hi') . '.txt"');
        echo $txt; exit;
    }
    header('Content-Type: text/plain; charset=utf-8');
    echo $txt; exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SONIC AUDIT — Pembaca Struktur & File Template</title>
<style>
:root{
  --cyan:#22d3ee; --cyan2:#7dd3fc; --blue:#3b82f6; --violet:#8b5cf6; --magenta:#ff3db8;
  --amber:#ffd166; --green:#34d399; --red:#fb7185;
  --bg:#050b14; --panel:rgba(9,20,34,.8); --line:rgba(34,211,238,.22);
  --ink:#eaf9ff; --dim:#8fb3c7; --mono:ui-monospace,Consolas,'Courier New',monospace;
}
*{box-sizing:border-box;margin:0;padding:0}
html{scrollbar-color:#155e75 #06121e;scrollbar-width:thin}
::-webkit-scrollbar{width:10px;height:10px}
::-webkit-scrollbar-track{background:#06121e}
::-webkit-scrollbar-thumb{background:linear-gradient(180deg,#0891b2,#1d4ed8);border-radius:8px;border:2px solid #06121e}
::-webkit-scrollbar-thumb:hover{background:linear-gradient(180deg,#22d3ee,#3b82f6)}
::selection{background:var(--cyan);color:#04222b}
body{font-family:'Segoe UI',system-ui,sans-serif;color:var(--ink);min-height:100vh;
  background:radial-gradient(80rem 46rem at 88% -12%,rgba(139,92,246,.15),transparent 55%),
  radial-gradient(64rem 40rem at -12% 18%,rgba(34,211,238,.12),transparent 55%),
  radial-gradient(56rem 36rem at 55% 112%,rgba(255,61,184,.08),transparent 55%),var(--bg)}
body::before{content:"";position:fixed;inset:0;pointer-events:none;z-index:0;opacity:.5;
  background-image:linear-gradient(rgba(34,211,238,.045) 1px,transparent 1px),linear-gradient(90deg,rgba(34,211,238,.045) 1px,transparent 1px);
  background-size:44px 44px;mask-image:radial-gradient(80% 70% at 50% 28%,#000 30%,transparent 100%)}
@keyframes rise{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}
@keyframes spin{to{transform:rotate(360deg)}}
@keyframes flash{0%{background:rgba(255,209,102,.35)}100%{background:transparent}}
header{position:sticky;top:0;z-index:20;display:flex;align-items:center;gap:14px;flex-wrap:wrap;
  padding:13px clamp(14px,2.6vw,32px);background:rgba(5,11,20,.85);backdrop-filter:blur(12px);border-bottom:1px solid var(--line)}
.logo{display:flex;align-items:center;gap:11px}
.logo .bolt{width:38px;height:38px;border-radius:11px;display:grid;place-items:center;color:#fff;
  background:linear-gradient(135deg,var(--cyan),var(--blue) 60%,var(--violet));box-shadow:0 0 22px rgba(34,211,238,.45)}
.logo .bolt svg{width:20px;height:20px}
.logo h1{font-size:17px;letter-spacing:.14em;font-weight:800}
.logo h1 b{background:linear-gradient(90deg,var(--cyan2),var(--cyan),#a78bfa);-webkit-background-clip:text;background-clip:text;color:transparent}
.logo small{display:block;font-size:10.5px;letter-spacing:.2em;color:var(--dim);font-weight:600}
header .sp{flex:1}
.pill{font-family:var(--mono);font-size:11px;padding:6px 11px;border-radius:99px;border:1px solid var(--line);color:var(--cyan2);background:rgba(4,14,24,.6)}
.pill.ok{color:var(--green);border-color:rgba(52,211,153,.4)}
.pill.warn{color:var(--amber);border-color:rgba(255,209,102,.4)}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:9px 15px;border-radius:11px;
  border:1px solid var(--line);background:rgba(4,14,26,.85);color:var(--cyan2);font-size:13px;font-weight:700;cursor:pointer;transition:.2s;font-family:inherit}
.btn:hover{border-color:var(--cyan);box-shadow:0 0 14px rgba(34,211,238,.3);transform:translateY(-1px)}
.btn svg{width:15px;height:15px}
.btn.primary{background:linear-gradient(120deg,var(--cyan),var(--blue) 55%,var(--violet));color:#fff;border:0;
  box-shadow:0 8px 22px rgba(59,130,246,.4),inset 0 0 0 1px rgba(255,255,255,.2);text-shadow:0 1px 2px rgba(0,0,0,.4)}
.btn.primary:hover{filter:brightness(1.12)}
.btn.magenta{color:var(--magenta);border-color:rgba(255,61,184,.4)}
.btn.magenta:hover{border-color:var(--magenta);box-shadow:0 0 14px rgba(255,61,184,.3)}
.btn:disabled{opacity:.45;cursor:not-allowed;transform:none;box-shadow:none}
main{position:relative;z-index:1;display:grid;grid-template-columns:318px minmax(0,1fr);gap:18px;
  padding:20px clamp(14px,2.6vw,32px) 56px;max-width:1620px;margin:0 auto}
.side{animation:rise .5s .05s ease-out both;display:flex;flex-direction:column;gap:14px;position:sticky;top:82px;align-self:start;max-height:calc(100vh - 100px);overflow-y:auto;padding-right:2px}
.work{animation:rise .5s .14s ease-out both;display:flex;flex-direction:column;gap:16px;min-width:0}
.grp{border:1px solid var(--line);border-radius:16px;background:var(--panel);padding:14px 15px 16px}
.grp h4{font-size:11px;letter-spacing:.22em;color:var(--dim);font-weight:700;margin-bottom:11px;display:flex;align-items:center;gap:8px}
.grp h4 i{width:7px;height:7px;border-radius:99px;background:var(--cyan);box-shadow:0 0 8px var(--cyan)}
.grp h4 .n{margin-left:auto;font-family:var(--mono);color:var(--cyan2);letter-spacing:0}
input[type=text],input[type=number],select{width:100%;padding:9px 12px;border-radius:10px;border:1px solid var(--line);
  background:rgba(4,14,26,.85);color:var(--ink);font-size:13px;font-family:inherit;outline:none;transition:.2s}
input:focus,select:focus{border-color:var(--cyan);box-shadow:0 0 0 3px rgba(34,211,238,.15)}
input[type=number]{font-family:var(--mono)}
label.f{display:block;font-size:11.5px;color:var(--dim);margin:9px 0 5px;font-weight:600}
.two{display:grid;grid-template-columns:1fr 1fr;gap:9px}
.checks{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
.checks label{display:inline-flex;align-items:center;gap:6px;font-size:11.5px;font-weight:600;color:#c6e2f0;
  padding:5px 10px;border-radius:99px;border:1px solid var(--line);cursor:pointer;transition:.2s;background:rgba(4,14,26,.6)}
.checks label:hover{border-color:var(--cyan)}
.checks input{accent-color:var(--cyan)}
.switch{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:11px;font-size:12px;color:#c6e2f0;font-weight:600;cursor:pointer}
.switch input{display:none}
.switch .tk{width:40px;height:22px;border-radius:99px;background:rgba(4,14,26,.9);border:1px solid var(--line);position:relative;transition:.2s;flex:0 0 auto}
.switch .tk::after{content:"";position:absolute;top:2px;left:2px;width:16px;height:16px;border-radius:99px;background:var(--dim);transition:.2s}
.switch input:checked + .tk{background:linear-gradient(90deg,#0891b2,#2563eb);border-color:transparent}
.switch input:checked + .tk::after{left:20px;background:#fff;box-shadow:0 0 8px rgba(34,211,238,.9)}
.tree{font-family:var(--mono);font-size:12px;line-height:1.5;max-height:44vh;overflow:auto;margin-top:4px}
.tfolder{margin:2px 0}
.tfolder > summary{cursor:pointer;list-style:none;display:flex;align-items:center;gap:7px;padding:4px 6px;border-radius:8px;color:var(--cyan2);font-weight:700}
.tfolder > summary::-webkit-details-marker{display:none}
.tfolder > summary:hover{background:rgba(34,211,238,.08)}
.tfolder > summary .car{transition:transform .2s;font-size:10px}
.tfolder[open] > summary .car{transform:rotate(90deg)}
.tfolder .kids{padding-left:14px;border-left:1px dashed rgba(34,211,238,.2);margin-left:8px}
.tfile{display:flex;align-items:center;gap:7px;padding:3px 6px;border-radius:8px;cursor:pointer;color:#c6e2f0;transition:.15s;white-space:nowrap}
.tfile:hover{background:rgba(34,211,238,.1);color:#fff}
.tfile.sel{background:linear-gradient(90deg,rgba(34,211,238,.22),rgba(59,130,246,.14));color:#fff;box-shadow:inset 0 0 0 1px rgba(34,211,238,.4)}
.tfile .ic{width:15px;text-align:center;flex:0 0 auto}
.tfile .sz{margin-left:auto;color:#557a8e;font-size:10.5px}
.tfile .bdg{background:rgba(251,113,133,.2);color:var(--red);border:1px solid rgba(251,113,133,.4);border-radius:99px;font-size:9.5px;padding:0 6px}
.tfile .star{color:var(--amber)}
.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
.stat{border:1px solid var(--line);border-radius:12px;padding:9px 6px;text-align:center;background:rgba(4,14,26,.6)}
.stat b{display:block;font-family:var(--mono);font-size:17px;color:var(--cyan)}
.stat span{font-size:9.5px;letter-spacing:.14em;color:var(--dim)}
.findings{max-height:34vh;overflow:auto;display:flex;flex-direction:column;gap:8px}
.fd{border:1px solid var(--line);border-left-width:4px;border-radius:12px;padding:10px 12px;background:rgba(4,14,26,.6);cursor:pointer;transition:.2s}
.fd:hover{transform:translateX(3px);box-shadow:0 6px 18px rgba(0,0,0,.35)}
.fd.KRITIS{border-left-color:var(--red)} .fd.PERIKSA{border-left-color:var(--amber)} .fd.INFO{border-left-color:var(--cyan)}
.fd .top{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.fd .sev{font-size:9.5px;font-weight:800;letter-spacing:.14em;padding:2px 8px;border-radius:99px}
.fd.KRITIS .sev{background:rgba(251,113,133,.16);color:var(--red)}
.fd.PERIKSA .sev{background:rgba(255,209,102,.14);color:var(--amber)}
.fd.INFO .sev{background:rgba(34,211,238,.14);color:var(--cyan)}
.fd .loc{font-family:var(--mono);font-size:11px;color:var(--cyan2)}
.fd .msg{font-size:12.5px;color:#c6e2f0;margin-top:5px;line-height:1.5}
.fd pre{font-family:var(--mono);font-size:11px;color:#9fc9dd;background:rgba(2,8,16,.7);border-radius:8px;padding:7px 9px;margin-top:7px;overflow:auto;max-height:110px;white-space:pre-wrap;word-break:break-word}
.chips{display:flex;gap:6px;flex-wrap:wrap}
.chips button{padding:5px 12px;border-radius:99px;font-size:11px;font-weight:800;letter-spacing:.06em;cursor:pointer;
  border:1px solid var(--line);background:rgba(4,14,26,.7);color:var(--dim);transition:.2s}
.chips button.on{background:linear-gradient(120deg,var(--cyan),var(--blue));color:#04121e;border-color:transparent}
.preview{border:1px solid var(--line);border-radius:16px;background:rgba(3,10,18,.85);overflow:hidden}
.preview .bar{display:flex;align-items:center;gap:10px;padding:10px 14px;border-bottom:1px solid var(--line);background:rgba(5,16,28,.8)}
.preview .bar .path{font-family:var(--mono);font-size:12px;color:var(--cyan2);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.preview .bar .sp{flex:1}
.code{font-family:var(--mono);font-size:12px;line-height:1.6;max-height:52vh;overflow:auto;padding:10px 0}
.code .ln{display:flex;padding:0 12px 0 0;white-space:pre}
.code .ln:hover{background:rgba(34,211,238,.06)}
.code .ln .no{flex:0 0 52px;text-align:right;padding-right:12px;color:#3d6275;user-select:none}
.code .ln.hl{animation:flash 1.6s ease-out}
.code .empty{padding:34px;text-align:center;color:var(--dim);font-family:'Segoe UI',sans-serif;font-size:13px}
.reportbar{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.reportbar .info{font-family:var(--mono);font-size:11.5px;color:var(--dim)}
.parts{display:flex;gap:6px;flex-wrap:wrap}
.parts .btn{padding:7px 12px;font-size:12px}
#loader{position:fixed;inset:0;z-index:40;display:none;place-items:center;background:rgba(3,8,15,.6);backdrop-filter:blur(4px)}
#loader.on{display:grid}
#loader .ring{width:58px;height:58px;border-radius:50%;border:3px solid rgba(34,211,238,.2);border-top-color:var(--cyan);animation:spin .8s linear infinite;box-shadow:0 0 30px rgba(34,211,238,.3)}
#loader p{margin-top:14px;font-size:12px;letter-spacing:.2em;color:var(--cyan2);font-family:var(--mono)}
#toasts{position:fixed;bottom:20px;left:50%;transform:translateX(-50%);z-index:50;display:flex;flex-direction:column;gap:8px;align-items:center}
.toast{padding:11px 20px;border-radius:12px;font-size:13px;font-weight:600;backdrop-filter:blur(10px);
  background:rgba(4,16,28,.92);border:1px solid rgba(52,211,153,.5);color:var(--green);box-shadow:0 10px 30px rgba(0,0,0,.5);animation:rise .3s ease-out}
.toast.err{border-color:rgba(251,113,133,.5);color:var(--red)}
.toast.info{border-color:var(--line);color:var(--cyan2)}
.hf{display:grid;grid-template-columns:1fr 1fr;gap:7px;font-size:11.5px}
.hf div{display:flex;align-items:center;gap:7px;padding:7px 10px;border-radius:10px;border:1px solid var(--line);background:rgba(4,14,26,.6);color:#c6e2f0}
.hf .dot{width:8px;height:8px;border-radius:99px;flex:0 0 auto}
.hf .dot.y{background:var(--green);box-shadow:0 0 8px var(--green)} .hf .dot.n{background:var(--red);box-shadow:0 0 8px var(--red)}
footer{position:relative;z-index:1;text-align:center;padding:0 20px 32px;color:#557a8e;font-size:11px;letter-spacing:.1em;font-family:var(--mono)}
@media (max-width:1024px){main{grid-template-columns:1fr}.side{position:static;max-height:none}}
@media (prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}}
</style>
</head>
<body>
<header>
  <div class="logo">
    <span class="bolt"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M13 2 4.5 13.5H11L9.5 22 19 10h-6.5L13 2z"/></svg></span>
    <h1><b>SONIC</b> AUDIT<small>PEMBACA SELURUH FILE & STRUKTUR TEMPLATE</small></h1>
  </div>
  <div class="sp"></div>
  <span class="pill" id="pillFiles">— file</span>
  <span class="pill" id="pillFind">— temuan</span>
  <button class="btn" id="btnProbe" title="Buka OPAC dengan outline deteksi hotfix"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>Probe OPAC</button>
  <button class="btn primary" id="btnScan"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/></svg>Scan Ulang</button>
</header>

<main>
  <aside class="side">
    <div class="grp">
      <h4><i></i>RINGKASAN</h4>
      <div class="stats">
        <div class="stat"><b id="stFiles">0</b><span>FILE</span></div>
        <div class="stat"><b id="stSize">0</b><span>UKURAN</span></div>
        <div class="stat"><b id="stFind">0</b><span>TEMUAN</span></div>
      </div>
      <div class="hf" style="margin-top:10px" id="hfBox"></div>
    </div>
    <div class="grp">
      <h4><i></i>KONTROL LAPORAN</h4>
      <label class="f">Cakupan</label>
      <select id="ctlScope"><option value="inti" selected>INTI — navbar, search, slider (untuk chat)</option><option value="semua">SEMUA — seluruh isi file teks</option></select>
      <div class="two">
        <div><label class="f">Maks KB / file</label><input type="number" id="ctlMax" min="5" max="200" step="5" value="40"></div>
        <div><label class="f">Urutkan file</label><select id="ctlSort"><option value="name">Nama</option><option value="size">Ukuran</option><option value="find">Temuan</option></select></div>
      </div>
      <label class="switch"><span>Sertakan isi file</span><input type="checkbox" id="ctlInc" checked><span class="tk"></span></label>
      <label class="f">Folder disertakan</label>
      <div class="checks" id="ctlFolders"></div>
      <div class="reportbar" style="margin-top:12px">
        <button class="btn primary" id="btnDl" disabled><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 4v12m0 0 4-4m-4 4-4-4"/><path d="M4 18v1a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-1"/></svg>Unduh .txt</button>
        <span class="info" id="repInfo">laporan: —</span>
      </div>
      <div class="parts" id="repParts" style="margin-top:9px"></div>
    </div>
    <div class="grp">
      <h4><i></i>JELAJAH FILE <span class="n" id="treeCount"></span></h4>
      <input type="text" id="ctlSearch" placeholder="Cari path file… ( / )" spellcheck="false">
      <div class="two" style="margin-top:9px">
        <select id="ctlType"><option value="">Semua tipe</option><option value="php">PHP</option><option value="css">CSS</option><option value="js">JS</option><option value="img">Gambar</option><option value="font">Font</option><option value="doc">Dokumen</option><option value="other">Lain</option></select>
        <select id="ctlFind"><option value="">Semua temuan</option><option value="1">Ada temuan</option><option value="0">Bersih</option></select>
      </div>
      <div class="tree" id="tree"></div>
    </div>
  </aside>

  <section class="work">
    <div class="grp">
      <h4><i></i>TEMUAN AUDIT <span class="n" id="findCount"></span></h4>
      <div class="chips" id="sevChips" style="margin-bottom:10px">
        <button data-sev="" class="on">SEMUA</button><button data-sev="KRITIS">KRITIS</button><button data-sev="PERIKSA">PERIKSA</button><button data-sev="INFO">INFO</button>
      </div>
      <div class="findings" id="findings"></div>
    </div>
    <div class="preview">
      <div class="bar">
        <span class="path" id="pvPath">Pilih file di pohon untuk membaca isinya…</span>
        <span class="sp"></span>
        <button class="btn" id="btnCopyFile" disabled><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/></svg>Salin File</button>
      </div>
      <div class="code" id="code"><div class="empty">Klik file mana pun — seluruh isinya dibaca langsung dari server Laragon Anda, tanpa GitHub.</div></div>
    </div>
  </section>
</main>

<footer>SONIC TEMPLATE • SLiMS 9 BULIAN • UNIVERSITAS KURNIA JAYA PERSADA — AUDIT LOKAL, TIDAK ADA DATA KELUAR</footer>
<div id="loader"><div style="text-align:center"><div class="ring"></div><p>MEMINDAI TEMPLATE…</p></div></div>
<div id="toasts"></div>

<script>
(() => {
'use strict';
const $ = s => document.querySelector(s), $$ = s => [...document.querySelectorAll(s)];
const API = location.pathname;
let DATA = null, REPORT = '', PARTS = [], selFile = '', selContent = '', sevFilter = '', openDirs = new Set(['assets','parts','assets/css','assets/js']);
const esc = s => s.replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const kb = b => b >= 1048576 ? (b/1048576).toFixed(1)+' MB' : Math.max(1, Math.round(b/1024))+' KB';
const toast = (m, t='') => { const d = document.createElement('div'); d.className = 'toast '+t; d.textContent = m;
  const box = $('#toasts'); box.appendChild(d); while (box.children.length > 3) box.firstChild.remove(); setTimeout(() => d.remove(), 3400); };
const load = on => $('#loader').classList.toggle('on', on);
const ICON = { php:'🐘', css:'🎨', js:'⚡', img:'🖼️', font:'🔤', doc:'📄', other:'📦' };

const foldersChecked = () => $$('#ctlFolders input:checked').map(i => i.value);
const reportURL = dl => API + '?action=report&scope=' + $('#ctlScope').value + '&max=' + $('#ctlMax').value +
  '&inc=' + ($('#ctlInc').checked ? '1' : '0') + '&folders=' + encodeURIComponent(foldersChecked().join(',')) + (dl ? '&dl=1' : '');

async function fetchReport(){
  try {
    const r = await fetch(reportURL(false)); REPORT = await r.text();
    PARTS = []; const LIM = 55000; let cur = '';
    for (const line of REPORT.split('\n')) {
      if (cur.length + line.length + 1 > LIM && cur) { PARTS.push(cur); cur = ''; }
      cur += line + '\n';
    }
    if (cur) PARTS.push(cur);
    $('#repInfo').textContent = 'laporan: ' + kb(REPORT.length) + ' • ' + PARTS.length + ' bagian';
    const box = $('#repParts'); box.innerHTML = '';
    PARTS.forEach((p, i) => {
      const b = document.createElement('button'); b.className = 'btn magenta';
      b.innerHTML = 'Salin Bagian ' + (i+1) + '/' + PARTS.length;
      b.title = 'Tempel bagian ini ke chat secara berurutan';
      b.addEventListener('click', async () => { try { await navigator.clipboard.writeText(p); toast('Bagian ' + (i+1) + ' disalin (' + kb(p.length) + '). Tempel ke chat.'); } catch(e){ toast('Clipboard diblokir — gunakan Unduh .txt.', 'err'); } });
      box.appendChild(b);
    });
    $('#btnDl').disabled = false;
  } catch(e){ $('#repInfo').textContent = 'laporan: gagal'; }
}

function renderStats(){
  $('#stFiles').textContent = DATA.stats.files;
  $('#stSize').textContent = kb(DATA.stats.bytes);
  $('#stFind').textContent = DATA.stats.findings;
  $('#pillFiles').textContent = DATA.stats.files + ' file • ' + kb(DATA.stats.bytes);
  const k = DATA.findings.filter(f => f.sev === 'KRITIS').length;
  const pf = $('#pillFind'); pf.textContent = DATA.stats.findings + ' temuan' + (k ? ' • ' + k + ' kritis' : '');
  pf.className = 'pill ' + (k ? 'warn' : 'ok');
  const hf = DATA.hotfix;
  $('#hfBox').innerHTML = [
    ['hotfix.css', hf.css], ['hotfix.js', hf.js], ['slider-prep', hf.prep], ['dimuat di header+footer', hf.loaded]
  ].map(([n, v]) => '<div><span class="dot ' + (v?'y':'n') + '"></span>' + n + '</div>').join('');
}

function renderFolders(){
  const tops = [...new Set(DATA.files.map(f => f.rel.includes('/') ? f.rel.split('/')[0] : '(root)'))].sort();
  const box = $('#ctlFolders'); const prev = new Set(foldersChecked());
  box.innerHTML = '';
  tops.forEach(t => {
    const l = document.createElement('label');
    const i = document.createElement('input'); i.type = 'checkbox'; i.value = t; i.checked = prev.size ? prev.has(t) : true;
    i.addEventListener('change', fetchReport);
    l.append(i, document.createTextNode(t)); box.appendChild(l);
  });
}

function filteredFiles(){
  const q = $('#ctlSearch').value.trim().toLowerCase(), ty = $('#ctlType').value, fd = $('#ctlFind').value;
  let list = DATA.files.filter(f => (!q || f.rel.toLowerCase().includes(q)) && (!ty || f.type === ty) &&
    (fd === '' || (fd === '1' ? f.findings > 0 : f.findings === 0)));
  const s = $('#ctlSort').value;
  list.sort((a,b) => s === 'size' ? b.size - a.size : s === 'find' ? b.findings - a.findings : a.rel.localeCompare(b.rel));
  return list;
}

function renderTree(){
  const list = filteredFiles();
  $('#treeCount').textContent = list.length + '/' + DATA.files.length;
  const root = {};
  list.forEach(f => {
    const seg = f.rel.split('/'); let node = root;
    seg.slice(0, -1).forEach(s => { node[s] = node[s] || { _kids:{} }; node = node[s]._kids; });
    (node._files = node._files || []).push(f);
  });
  const keySet = new Set(DATA.key.slice(0, 8).map(k => k.rel));
  const build = (node, path) => {
    const frag = document.createDocumentFragment();
    Object.keys(node).filter(k => k !== '_files' && k !== '_kids').sort().forEach(name => {
      const full = path ? path + '/' + name : name;
      const det = document.createElement('details'); det.className = 'tfolder'; det.open = openDirs.has(full) || !!$('#ctlSearch').value;
      det.addEventListener('toggle', () => { det.open ? openDirs.add(full) : openDirs.delete(full); });
      const sum = document.createElement('summary');
      sum.innerHTML = '<span class="car">▶</span>📁 ' + esc(name);
      const kids = document.createElement('div'); kids.className = 'kids';
      kids.appendChild(build(node[name]._kids || {}, full));
      det.append(sum, kids); frag.appendChild(det);
    });
    (node._files || []).forEach(f => {
      const d = document.createElement('div'); d.className = 'tfile' + (f.rel === selFile ? ' sel' : '');
      d.innerHTML = '<span class="ic">' + (ICON[f.type]||'📦') + '</span><span>' + esc(f.rel.split('/').pop()) + '</span>' +
        (keySet.has(f.rel) ? '<span class="star" title="File kunci">★</span>' : '') +
        (f.findings ? '<span class="bdg">' + f.findings + '</span>' : '') +
        '<span class="sz">' + (f.w ? f.w + '×' + f.h + ' • ' : '') + kb(f.size) + '</span>';
      d.addEventListener('click', () => openFile(f.rel));
      frag.appendChild(d);
    });
    return frag;
  };
  const tree = $('#tree'); tree.innerHTML = ''; tree.appendChild(build(root, ''));
}

function renderFindings(){
  const list = DATA.findings.filter(f => !sevFilter || f.sev === sevFilter);
  $('#findCount').textContent = list.length + ' ditampilkan';
  const box = $('#findings'); box.innerHTML = '';
  if (!list.length) { box.innerHTML = '<div class="empty" style="padding:20px;text-align:center;color:var(--dim);font-size:13px">Tidak ada temuan pada filter ini.</div>'; return; }
  list.forEach(f => {
    const d = document.createElement('div'); d.className = 'fd ' + f.sev;
    d.innerHTML = '<div class="top"><span class="sev">' + f.sev + '</span><span class="loc">' + esc(f.file) + (f.line ? ':' + f.line : '') + '</span></div>' +
      '<div class="msg">' + esc(f.msg) + '</div>' + (f.snip ? '<pre>' + esc(f.snip) + '</pre>' : '');
    d.addEventListener('click', () => openFile(f.file, f.line));
    box.appendChild(d);
  });
}

async function openFile(rel, line){
  selFile = rel; renderTree();
  $('#pvPath').textContent = rel;
  const code = $('#code'); code.innerHTML = '<div class="empty">Membaca…</div>';
  try {
    const r = await fetch(API + '?action=file&rel=' + encodeURIComponent(rel));
    const j = await r.json();
    if (j.error) { code.innerHTML = '<div class="empty">' + esc(j.error) + '</div>'; $('#btnCopyFile').disabled = true; return; }
    selContent = j.content; $('#btnCopyFile').disabled = false;
    const lines = j.content.split('\n'); const cap = 6000;
    const frag = document.createDocumentFragment();
    lines.slice(0, cap).forEach((l, i) => {
      const d = document.createElement('div'); d.className = 'ln'; d.dataset.line = i + 1;
      d.innerHTML = '<span class="no">' + (i+1) + '</span><span>' + esc(l) + '</span>';
      frag.appendChild(d);
    });
    code.innerHTML = ''; code.appendChild(frag);
    if (lines.length > cap) { const n = document.createElement('div'); n.className = 'empty'; n.textContent = '…' + (lines.length - cap) + ' baris lagi (gunakan Salin File untuk isi penuh).'; code.appendChild(n); }
    if (line) { const t = code.querySelector('[data-line="' + line + '"]'); if (t) { t.classList.add('hl'); t.scrollIntoView({ block:'center' }); } }
    else code.scrollTop = 0;
  } catch(e){ code.innerHTML = '<div class="empty">Gagal membaca file.</div>'; }
}

async function scan(){
  load(true);
  try {
    const r = await fetch(API + '?action=scan');
    DATA = await r.json();
    renderStats(); renderFolders(); renderTree(); renderFindings();
    await fetchReport();
    toast('Scan selesai: ' + DATA.stats.files + ' file, ' + DATA.stats.findings + ' temuan.');
  } catch(e){ toast('Scan gagal — periksa Apache Laragon.', 'err'); }
  load(false);
}

$('#btnScan').addEventListener('click', scan);
$('#btnDl').addEventListener('click', () => { location.href = reportURL(true); toast('Mengunduh laporan .txt…', 'info'); });
$('#btnProbe').addEventListener('click', () => window.open('../../../index.php?shf-debug=1', '_blank'));
$('#btnCopyFile').addEventListener('click', async () => { try { await navigator.clipboard.writeText(selContent); toast('Isi file disalin: ' + selFile); } catch(e){ toast('Clipboard diblokir browser.', 'err'); } });
['ctlScope','ctlMax','ctlInc'].forEach(id => $('#' + id).addEventListener('change', fetchReport));
['ctlSearch','ctlType','ctlSort','ctlFind'].forEach(id => $('#' + id).addEventListener('input', renderTree));
$$('#sevChips button').forEach(b => b.addEventListener('click', () => {
  sevFilter = b.dataset.sev; $$('#sevChips button').forEach(x => x.classList.toggle('on', x === b)); renderFindings();
}));
addEventListener('keydown', e => {
  if (e.key === '/' && !/INPUT|SELECT|TEXTAREA/.test(document.activeElement.tagName)) { e.preventDefault(); $('#ctlSearch').focus(); }
});
scan();
})();
</script>
</body>
</html>