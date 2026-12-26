<?php
/** SONIC F10 — RSS 2.0 koleksi baru. Publik, cache 10 menit + ETag + rate-limit.
 *  Hanya koleksi tampil (opac_hide=0). Tidak menyentuh core. */
define('INDEX_AUTH', '1');
require_once '../../../sysconfig.inc.php';
require_once __DIR__ . '/../parts/_security.php';
require_once __DIR__ . '/../parts/_platform.php';
sonic_api_rate('feed', 30, 60);

$base = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . sonic_host() . sonic_api_swb();

$xml = sonic_cache('sonic_rss_v2', 600, function () use ($dbs, $base) {
    $items = '';
    try {
        $r = $dbs->query("SELECT biblio_id, title, notes, last_update FROM biblio WHERE opac_hide=0 ORDER BY last_update DESC LIMIT 30");
        while ($x = $r->fetch_assoc()) {
            $link = $base . 'index.php?p=show_detail&id=' . (int)$x['biblio_id'];
            $ts = strtotime((string)$x['last_update']);
            if ($ts === false || $ts <= 0) $ts = time(); // guard: last_update kosong → jangan 1970
            $excerpt = trim(strip_tags((string)$x['notes']));
            if (mb_strlen($excerpt) > 300) {
                $excerpt = mb_substr($excerpt, 0, 300);
                $cut = mb_strrpos($excerpt, ' ');
                if ($cut !== false && $cut > 200) $excerpt = mb_substr($excerpt, 0, $cut); // potong di batas kata
                $excerpt .= '…';
            }
            $items .= '<item><title>' . htmlspecialchars($x['title'], ENT_XML1) . '</title>'
                . '<link>' . htmlspecialchars($link, ENT_XML1) . '</link>'
                . '<guid isPermaLink="true">' . htmlspecialchars($link, ENT_XML1) . '</guid>'
                . '<pubDate>' . date(DATE_RSS, $ts) . '</pubDate>'
                . '<description>' . htmlspecialchars($excerpt, ENT_XML1) . '</description></item>';
        }
    } catch (Throwable $e) {}
    $title = htmlspecialchars($GLOBALS['sysconf']['library_name'] ?? 'OPAC', ENT_XML1);
    $lang = htmlspecialchars(substr((string)($GLOBALS['sysconf']['default_lang'] ?? 'id'), 0, 2), ENT_XML1);
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . '<rss version="2.0"><channel><title>' . $title . ' — Koleksi Baru</title>'
        . '<link>' . htmlspecialchars($base, ENT_XML1) . '</link>'
        . '<language>' . $lang . '</language>'
        . '<lastBuildDate>' . date(DATE_RSS) . '</lastBuildDate>'
        . '<ttl>10</ttl>'
        . '<description>Update koleksi terbaru perpustakaan</description>' . $items . '</channel></rss>';
});
sonic_etag_send($xml, 'application/rss+xml; charset=utf-8', 600);