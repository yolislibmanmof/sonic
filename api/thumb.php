<?php
/** SONIC B9 — proxy thumbnail (hardened).
 *  - Kunci cache memakai filemtime SERVER, bukan parameter v dari user
 *    (menutup vektor disk-fill via ?v=acak).
 *  - Rate-limit ringan bila _platform.php tersedia.
 *  - GC probabilistik: buang cache > 14 hari, batasi 4000 berkas.
 *  - Whitelist folder tetap: docs|persons|default; fallback createthumb core. */
define('INDEX_AUTH', '1');
require_once '../../../sysconfig.inc.php';
if (is_file(__DIR__ . '/../parts/_platform.php')) {
    require_once __DIR__ . '/../parts/_platform.php';
    if (function_exists('sonic_api_rate')) sonic_api_rate('thumb', 240, 60);
}
$f = isset($_GET['f']) ? (string)$_GET['f'] : '';
$w = max(16, min(1200, (int)($_GET['w'] ?? 240)));
$f = str_replace('\\', '/', $f);
while (strpos($f, './') === 0) $f = substr($f, 2);
while (stripos($f, 'images/') === 0) $f = substr($f, 7);
if ($f === '') $f = 'default/image.png';
if (!preg_match('#^(docs|persons|default)/#', $f)) $f = 'docs/' . $f;
if (strpos($f, "\0") !== false || strpos($f, '..') !== false) $f = 'default/image.png';
$src = IMGBS . str_replace('/', DS, $f);
if (!is_file($src)) { $f = 'default/image.png'; $src = IMGBS . 'default' . DS . 'image.png'; }
if (!is_file($src)) { http_response_code(404); exit; }
$mtime = (int)filemtime($src);
$size  = (int)filesize($src);
$key   = md5($f . '|' . $w . '|' . $mtime . '|' . $size);
$etag  = '"' . $key . '"';
$inm   = trim((string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
if ($inm === $etag) {
    header('Cache-Control: public, max-age=31536000, immutable');
    header('ETag: ' . $etag);
    http_response_code(304); exit;
}
$cacheDir = SB . 'files' . DS . 'sonic_thumb';
if (!is_dir($cacheDir)) @mkdir($cacheDir, 0755, true);
$cacheFile = $cacheDir . DS . $key . '.jpg';
if (!is_file($cacheFile)) {
    $core = SWB . 'lib/minigalnano/createthumb.php?filename=' . urlencode('images/' . $f) . '&width=' . $w;
    if (!function_exists('imagecreatetruecolor')) { header('Location: ' . $core); exit; }
    $info = @getimagesize($src); $im = null;
    if ($info) {
        switch ($info[2]) {
            case IMAGETYPE_JPEG: $im = @imagecreatefromjpeg($src); break;
            case IMAGETYPE_PNG:  $im = @imagecreatefrompng($src);  break;
            case IMAGETYPE_GIF:  $im = @imagecreatefromgif($src);  break;
            case IMAGETYPE_WEBP: $im = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($src) : null; break;
        }
    }
    if (!$im) { header('Location: ' . $core); exit; }
    $sw = imagesx($im); $sh = imagesy($im);
    $nw = min($w, $sw); $nh = max(1, (int)round($sh * $nw / $sw));
    $dst = imagecreatetruecolor($nw, $nh);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $im, 0, 0, 0, 0, $nw, $nh, $sw, $sh);
    imagejpeg($dst, $cacheFile, 82);
    imagedestroy($im); imagedestroy($dst);
}
if (random_int(1, 50) === 1 && is_dir($cacheDir)) {
    $files = glob($cacheDir . DS . '*.jpg') ?: [];
    $cut = time() - 14 * 86400;
    foreach ($files as $cf) { if ((int)@filemtime($cf) < $cut) @unlink($cf); }
    $files = glob($cacheDir . DS . '*.jpg') ?: [];
    if (count($files) > 4000) {
        usort($files, function ($a, $b) { return (int)filemtime($a) <=> (int)filemtime($b); });
        foreach (array_slice($files, 0, count($files) - 4000) as $cf) @unlink($cf);
    }
}
header('Content-Type: image/jpeg');
header('Cache-Control: public, max-age=31536000, immutable');
header('ETag: ' . $etag);
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . filesize($cacheFile));
readfile($cacheFile);
exit;