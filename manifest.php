<?php
/** SONIC BATCH 10 — Web App Manifest dinamis (base path selalu benar, JSON dijamin bersih). */
define('INDEX_AUTH', '1');
ob_start();
$sys = dirname(__DIR__, 2) . '/sysconfig.inc.php';
if (!is_file($sys)) $sys = dirname(__DIR__, 3) . '/sysconfig.inc.php';
if (is_file($sys)) require_once $sys;
ob_end_clean();
header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: public, max-age=86400');

/* Root web OPAC dihitung dari SCRIPT_NAME, BUKAN dari SWB.
   (SWB bisa relatif-skrip saat manifest diakses langsung → path template dobel.) */
$script = (string)($_SERVER['SCRIPT_NAME'] ?? '');
$pos = strpos($script, '/template/');
$root = ($pos !== false) ? substr($script, 0, $pos + 1) : '/';
$tpl  = $root . 'template/' . basename(__DIR__) . '/';
$name = (string)($sysconf['library_name'] ?? 'OPAC');

echo json_encode([
    'name' => $name . ' — SONIC OPAC',
    'short_name' => mb_substr($name, 0, 12),
    'description' => (string)($sysconf['library_subname'] ?? 'Katalog perpustakaan digital'),
    'id' => $root,
    'start_url' => $root . 'index.php',
    'scope' => $root,
    'display' => 'standalone',
    'orientation' => 'portrait-primary',
    'background_color' => '#f3f6f8',
    'theme_color' => '#2c83a0',
    'lang' => substr((string)($sysconf['default_lang'] ?? 'id'), 0, 2),
    'icons' => [
        ['src' => $tpl . 'assets/images/pwa-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
        ['src' => $tpl . 'assets/images/pwa-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable'],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);