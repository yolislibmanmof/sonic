<?php
/** SONIC BATCH 9 — build_videos v2: kompres video slider + poster otomatis (CLI).
 *  v2: auto-deteksi ffmpeg + opsi --ffmpeg="path" + progress live + anti proses ganda.
 *  File asli dipindah ke <folder>/originals/ (tidak dipindai slider) — tidak ada yang dihapus.
 *  Pakai: php tools/build_videos.php [--max=30] [--crf=26] [--dry] [--ffmpeg="C:\ffmpeg\bin\ffmpeg.exe"] */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only.\n"); }
$root = dirname(__DIR__);
$argvv = $argv ?? [];
$opt = function ($k, $d) use ($argvv) { foreach ($argvv as $a) if (strpos($a, "--$k=") === 0) return substr($a, strlen($k) + 3); return $d; };
$max = max(5, (int)$opt('max', 30));
$crf = max(18, min(32, (int)$opt('crf', 26)));
$dry = in_array('--dry', $argvv, true);

/* ---- Deteksi ffmpeg: opsi manual → PATH → lokasi umum Windows ---- */
function ff_ok($bin) {
    $out = (string)@shell_exec(escapeshellarg($bin) . ' -version 2>&1');
    return stripos($out, 'ffmpeg version') !== false;
}
$ff = trim((string)$opt('ffmpeg', ''));
if ($ff !== '' && !ff_ok($ff)) exit("ffmpeg di --ffmpeg tidak valid: $ff\n");
if ($ff === '') {
    $cands = ['ffmpeg'];
    foreach ([
        'C:/ffmpeg/bin/ffmpeg.exe',
        'C:/tools/ffmpeg/bin/ffmpeg.exe',
        getenv('LOCALAPPDATA') . '/Microsoft/WinGet/Links/ffmpeg.exe',
        getenv('ProgramData') . '/chocolatey/bin/ffmpeg.exe',
    ] as $c) if ($c && is_file($c)) $cands[] = $c;
    foreach (glob('C:/laragon/bin/ffmpeg*/bin/ffmpeg.exe') ?: [] as $c) $cands[] = $c;
    foreach (preg_split('/\r\n|\r|\n/', trim((string)@shell_exec('where ffmpeg 2>&1'))) as $line) {
        $line = trim($line); if ($line !== '' && is_file($line)) $cands[] = $line;
    }
    foreach ($cands as $c) { if (ff_ok($c)) { $ff = $c; break; } }
}
if ($ff === '') exit("ffmpeg tidak ditemukan. Solusi:\n  1) tutup & buka ulang terminal, atau\n  2) php tools/build_videos.php --ffmpeg=\"C:\\path\\ffmpeg.exe\"\n");
echo "FFMPEG: $ff\n";

$done = 0;
foreach ([$root.'/assets/video', $root.'/assets/images/slider', $root.'/assets/images'] as $dir) {
    if (!is_dir($dir)) continue;
    foreach (scandir($dir) as $f) {
        if (!preg_match('/\.(mp4|m4v|webm|ogv)$/i', $f)) continue;
        if (preg_match('/\.sonic\.tmp\./i', $f)) continue;                 // sisa proses gagal
        if (basename($dir) === 'images' && !preg_match('/^slide/i', $f)) continue;
        $src = $dir.'/'.$f; $base = preg_replace('/\.[^.]+$/', '', $f);
        $origDir = $dir.'/originals';
        echo "- $f (" . round(filesize($src)/1048576, 1) . " MB)\n";
        if (is_file($origDir.'/'.$f)) { echo "  (sudah pernah dikompres — lewati)\n"; continue; }
        if ($dry) { echo "  [dry] -> {$base}.mp4 (maks {$max}s, CRF $crf, <=1080p) + poster {$base}.jpg\n"; continue; }
        if (!is_dir($origDir)) @mkdir($origDir, 0755, true);
        $tmp = $dir.'/'.$base.'.sonic.tmp.mp4';
        $cmd = escapeshellarg($ff).' -hide_banner -y -i '.escapeshellarg($src).' -t '.$max
            .' -vf "scale=\'min(1920,iw)\':-2" -r 30 -c:v libx264 -crf '.$crf.' -preset veryfast -pix_fmt yuv420p'
            .' -c:a aac -b:a 96k -movflags +faststart '.escapeshellarg($tmp);
        passthru($cmd.' 2>&1', $rc);                                       // progress LIVE di layar
        if ($rc !== 0 || !is_file($tmp) || filesize($tmp) < 10000) { echo "  ! gagal kompres (lewati)\n"; @unlink($tmp); continue; }
        $poster = $dir.'/'.$base.'.jpg';
        if (!is_file($poster)) passthru(escapeshellarg($ff).' -hide_banner -y -ss 0.5 -i '.escapeshellarg($tmp).' -frames:v 1 -q:v 3 '.escapeshellarg($poster).' 2>&1');
        @rename($src, $origDir.'/'.$f);
        @rename($tmp, $dir.'/'.$base.'.mp4');
        echo '  + '.$base.'.mp4 ('.round(filesize($dir.'/'.$base.'.mp4')/1048576, 1).' MB) + poster'.(is_file($poster) ? ' OK' : ' gagal')."\n";
        $done++;
    }
}
echo $dry ? "Dry-run selesai.\n" : "Selesai: $done video dioptimalkan. Lalu: php tools/build_bundles.php --webp + php tools/build_bundles.php + Ctrl+F5.\n";