<?php
/** SONIC B9 — Service Worker jalur root (PWA benar-benar hidup).
 *  sw.js lama berada di assets/ sehingga scope-nya hanya /template/sonic/assets/
 *  dan tidak pernah mengontrol index.php. Berkas ini menyajikan isi assets/sw.js
 *  dengan header Service-Worker-Allowed agar scope mencakup seluruh OPAC.
 *  Tanpa sysconfig/DB — murni wrapper statis, aman di semua host. */
$script = (string)($_SERVER['SCRIPT_NAME'] ?? '');
$pos    = strpos($script, '/template/');
$root   = ($pos !== false) ? substr($script, 0, $pos + 1) : '/';
$file   = __DIR__ . '/assets/sw.js';
if (!is_file($file)) { http_response_code(404); exit('sw missing'); }
header('Content-Type: application/javascript; charset=utf-8');
header('Service-Worker-Allowed: ' . $root);
header('Cache-Control: no-cache');
header('X-Content-Type-Options: nosniff');
readfile($file);