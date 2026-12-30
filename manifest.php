<?php
/** SONIC B9 — Web App Manifest (warna tunggal teal UKJP, shortcuts, share target).
 *  Root OPAC dihitung dari SCRIPT_NAME agar benar di subfolder maupun domain root. */
define('INDEX_AUTH', '1');
ob_start();
$sys = dirname(__DIR__, 2) . '/sysconfig.inc.php';
if (!is_file($sys)) $sys = dirname(__DIR__, 3) . '/sysconfig.inc.php';
if (is_file($sys)) require_once $sys;
ob_end_clean();
header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: public, max-age=86400');
header('X-Content-Type-Options: nosniff');
$script = (string)($_SERVER['SCRIPT_NAME'] ?? '');
$pos = strpos($script, '/template/');
$root = ($pos !== false) ? substr($script, 0, $pos + 1) : '/';
$tpl  = $root . 'template/' . basename(__DIR__) . '/';
$name = (string)($sysconf['library_name'] ?? 'OPAC');
$icon = $tpl . 'assets/images/pwa-192.png';
echo json_encode([
    'name' => $name . ' — SONIC OPAC',
    'short_name' => mb_substr($name, 0, 12),
    'description' => (string)($sysconf['library_subname'] ?? 'Katalog perpustakaan digital'),
    'id' => $root,
    'start_url' => $root . 'index.php?source=pwa',
    'scope' => $root,
    'display' => 'standalone',
    'background_color' => '#f3f6f8',
    'theme_color' => '#015b66',
    'lang' => substr((string)($sysconf['default_lang'] ?? 'id'), 0, 2),
    'icons' => [
        ['src' => $icon, 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
        ['src' => $tpl . 'assets/images/pwa-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable'],
    ],
    'shortcuts' => [
        ['name' => 'Cari Koleksi', 'short_name' => 'Cari', 'url' => $root . 'index.php?search=search&keywords=', 'icons' => [['src' => $icon, 'sizes' => '192x192']]],
        ['name' => 'Statistik', 'short_name' => 'Statistik', 'url' => $root . 'index.php?stats=1', 'icons' => [['src' => $icon, 'sizes' => '192x192']]],
        ['name' => 'Area Anggota', 'short_name' => 'Anggota', 'url' => $root . 'index.php?p=member', 'icons' => [['src' => $icon, 'sizes' => '192x192']]],
    ],
    'share_target' => [
        'action' => $root . 'index.php',
        'method' => 'GET',
        'enctype' => 'application/x-www-form-urlencoded',
        'params' => ['title' => 'title', 'text' => 'text', 'url' => 'url'],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);