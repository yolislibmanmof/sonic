<?php
/** SONIC BATCH 10 — generate ikon PWA persegi dari logo (CLI, GD). File asli tidak diubah. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only.\n"); }
$root = dirname(__DIR__);
$src = $root . '/assets/images/logo-big.png';
if (!is_file($src)) exit("logo-big.png tidak ditemukan.\n");
if (!function_exists('imagecreatetruecolor')) exit("GD tidak tersedia.\n");
$im = @imagecreatefrompng($src);
if (!$im) exit("gagal baca logo.\n");
$w = imagesx($im); $h = imagesy($im);
$side = max($w, $h);
$sq = imagecreatetruecolor($side, $side);
imagesavealpha($sq, true); imagealphablending($sq, false);
$trans = imagecolorallocatealpha($sq, 0, 0, 0, 127);
imagefill($sq, 0, 0, $trans);
imagealphablending($sq, true);
imagecopy($sq, $im, (int)(($side - $w) / 2), (int)(($side - $h) / 2), 0, 0, $w, $h);
foreach ([192, 512] as $size) {
    $out = imagecreatetruecolor($size, $size);
    imagesavealpha($out, true); imagealphablending($out, false);
    $t2 = imagecolorallocatealpha($out, 0, 0, 0, 127); imagefill($out, 0, 0, $t2);
    imagealphablending($out, true);
    imagecopyresampled($out, $sq, 0, 0, 0, 0, $size, $size, $side, $side);
    $dst = $root . '/assets/images/pwa-' . $size . '.png';
    imagepng($out, $dst, 9);
    imagedestroy($out);
    echo "+ pwa-$size.png (" . round(filesize($dst) / 1024, 1) . " KB)\n";
}
imagedestroy($im); imagedestroy($sq);
echo "Selesai. Manifest siap dipakai.\n";