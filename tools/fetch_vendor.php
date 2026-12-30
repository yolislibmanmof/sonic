<?php
/** tools/fetch_vendor.php — SONIC B9 (CLI). Vendorkan aset pihak ketiga ke sonic
 *  agar template mandiri (tidak meminjam template lain via sonic_vendor()).
 *  Strategi: salin dari template tetangga bila ada (versi persis sama),
 *  baru unduh CDN bila tidak ada. Plus: self-host Poppins/Roboto (woff2).
 *  Pakai: php tools/fetch_vendor.php  [--fonts-only] [--vendor-only] */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only.\n"); }
$root = dirname(__DIR__);
$opt = $argv ?? [];
$fontsOnly = in_array('--fonts-only', $opt, true);
$vendorOnly = in_array('--vendor-only', $opt, true);
function grab($url) {
    $ctx = stream_context_create(['http' => ['timeout' => 30, 'user_agent' => 'Mozilla/5.0 SONIC-build'], 'ssl' => ['verify_peer' => true]]);
    return @file_get_contents($url, false, $ctx);
}
function put($path, $data) {
    if (!is_dir(dirname($path))) mkdir(dirname($path), 0755, true);
    file_put_contents($path, $data);
    echo '  OK ' . basename($path) . ' (' . number_format(strlen($data)) . " bytes)\n";
}
if (!$fontsOnly) {
    $vendor = [
        'css/bootstrap.min.css'      => 'https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.6.2/css/bootstrap.min.css',
        'js/bootstrap.bundle.min.js' => 'https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.6.2/js/bootstrap.bundle.min.js',
        'js/jquery.min.js'           => 'https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js',
        'css/tailwind.min.css'       => 'https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css',
    ];
    echo "VENDOR:\n";
    foreach ($vendor as $rel => $cdn) {
        $dst = $root . '/assets/' . $rel;
        if (is_file($dst)) { echo "  = $rel sudah ada\n"; continue; }
        $src = null;
        foreach (glob(dirname($root) . '/*/assets/' . $rel) ?: [] as $cand) {
            if (strpos(realpath($cand), realpath($root)) === 0) continue;
            $src = $cand; break;
        }
        if ($src) { put($dst, (string)file_get_contents($src)); echo "    (salin dari template tetangga)\n"; continue; }
        $data = grab($cdn);
        if ($data === false || strlen($data) < 1000) { fwrite(STDERR, "  GAGAL $rel — cek koneksi\n"); continue; }
        put($dst, $data);
    }
}
if (!$vendorOnly) {
    echo "FONTS:\n";
    $cssUrl = 'https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700;800&family=Roboto:wght@400;500;700&display=swap';
    $ctx = stream_context_create(['http' => ['timeout' => 30, 'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36']]);
    $css = @file_get_contents($cssUrl, false, $ctx);
    if ($css === false) { fwrite(STDERR, "  GAGAL ambil CSS Google Fonts\n"); exit(1); }
    $n = 0;
    $css = preg_replace_callback('/url\((https:\/\/fonts\.gstatic\.com\/[^)]+\.woff2)\)/', function ($m) use ($root, &$n) {
        $name = 'gf-' . substr(md5($m[1]), 0, 12) . '.woff2';
        $dst = $root . '/assets/fonts/' . $name;
        if (!is_file($dst)) {
            $data = grab($m[1]);
            if ($data === false || strlen($data) < 500) return $m[0];
            put($dst, $data);
        }
        $n++;
        return 'url(../fonts/' . $name . ')';
    }, $css);
    if ($n === 0) { fwrite(STDERR, "  Tidak ada woff2 terunduh — CSS tidak ditulis\n"); exit(1); }
    put($root . '/assets/css/sonic-fonts.css', "/* SONIC B9 — font self-host (hasil tools/fetch_vendor.php). Jangan edit manual. */\n" . $css);
    echo "  font-face: $n berkas woff2 lokal. Header otomatis memakai sonic-fonts.css bila ada.\n";
}
echo "Selesai. Jalankan: php tools/build_bundles.php\n";