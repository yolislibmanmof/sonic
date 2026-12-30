<?php
/**
 * SONIC OPAC — MARC21 (ISO 2709) exporter (BATCH 2 + BATCH 8: rate-limit + ETag)
 * Read-only, output application/marc. Leader/directory terverifikasi benar.
 */
define('INDEX_AUTH', '1');
require_once '../../../sysconfig.inc.php';

header('Content-Type: application/marc; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

/* BATCH 8: rate-limit + ETag (graceful) */
if (is_file(__DIR__ . '/../parts/_platform.php')) {
    require_once __DIR__ . '/../parts/_platform.php';
    if (function_exists('sonic_api_rate')) sonic_api_rate('marc', 30, 60);
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0 || !isset($dbs) || !is_object($dbs)) { http_response_code(400); exit('bad id'); }

$FT = chr(30); $RT = chr(29); $SF = chr(31);
$clean = function ($s) {
    $s = (string)$s;
    $s = str_replace([chr(29), chr(30), chr(31)], '', $s);
    return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s);
};

$b = null;
try {
    // T2 FIX: publisher & place ada di tabel master (bukan kolom biblio).
    $q = $dbs->query('SELECT b.*, p.publisher_name, pl.place_name
                      FROM biblio b
                      LEFT JOIN mst_publisher p ON b.publisher_id = p.publisher_id
                      LEFT JOIN mst_place pl ON b.publish_place_id = pl.place_id
                      WHERE b.biblio_id=' . $id . ' AND b.opac_hide=0');
    if ($q) $b = $q->fetch_assoc();
} catch (Throwable $e) {}
if (!$b) { http_response_code(404); exit('not found'); }

$authors = []; $topics = []; $locs = []; $urls = [];
try {
    $q = $dbs->query('SELECT a.author_name FROM biblio_author ba JOIN mst_author a ON ba.author_id=a.author_id WHERE ba.biblio_id=' . $id . ' ORDER BY ba.level ASC');
    if ($q) while ($r = $q->fetch_row()) $authors[] = $r[0];
    $q = $dbs->query('SELECT t.topic FROM biblio_topic bt JOIN mst_topic t ON bt.topic_id=t.topic_id WHERE bt.biblio_id=' . $id);
    if ($q) while ($r = $q->fetch_row()) $topics[] = $r[0];
    $q = $dbs->query('SELECT l.location_name FROM item i JOIN mst_location l ON i.location_id=l.location_id WHERE i.biblio_id=' . $id . ' LIMIT 3');
    if ($q) while ($r = $q->fetch_row()) $locs[] = $r[0];
    // T2 FIX: judul/URL file ada di tabel `files`; hanya lampiran PUBLIC yang boleh diekspor.
    $q = $dbs->query('SELECT f.file_title, f.file_url
                      FROM biblio_attachment ba
                      JOIN files f ON f.file_id = ba.file_id
                      WHERE ba.biblio_id=' . $id . ' AND ba.access_type=\'public\' LIMIT 3');
    if ($q) while ($r = $q->fetch_assoc()) { if (trim((string)$r['file_url']) !== '') $urls[] = $r; }
} catch (Throwable $e) {}

$fields = [];
$ctl = function ($tag, $val) use (&$fields, $FT, $clean) { $fields[] = ['tag' => $tag, 'data' => $clean($val) . $FT]; };
$fld = function ($tag, $i1, $i2, $subs) use (&$fields, $FT, $SF, $clean) {
    $d = $i1 . $i2;
    foreach ($subs as $s) { if ($s[1] === '' || $s[1] === null) continue; $d .= $SF . $s[0] . $clean($s[1]); }
    $fields[] = ['tag' => $tag, 'data' => $d . $FT];
};

$year = substr(preg_replace('/\D/', '', $b['publish_year'] ?? ''), 0, 4);
$year = str_pad($year, 4, ' ');
$tsIn = !empty($b['input_date']) ? strtotime($b['input_date']) : false;
$entered = $tsIn ? date('ymd', $tsIn) : date('ymd');
// T2 FIX: bahasa dari language_id SLiMS (2-huruf) → kode MARC 3-huruf.
$langMap = ['id'=>'ind','en'=>'eng','ms'=>'may','ar'=>'ara','jv'=>'jav','su'=>'sun','zh'=>'chi','ja'=>'jpn','ko'=>'kor','fr'=>'fre','de'=>'ger','es'=>'spa','nl'=>'dut','ru'=>'rus'];
$langId = strtolower(trim((string)($b['language_id'] ?? '')));
$lang = $langMap[$langId] ?? (preg_match('/^[a-z]{3}$/', $langId) ? $langId : '   ');
$lang = str_pad(substr($lang, 0, 3), 3, ' ');
$tsUp = !empty($b['last_update']) ? strtotime($b['last_update']) : false;
$upd = ($tsUp ? date('YmdHis', $tsUp) : date('YmdHis')) . '.0';

$ctl('001', (string)$id);
$ctl('003', 'SLiMS');
$ctl('005', $upd);
$ctl('008', $entered . 's' . $year . '    xx ' . str_repeat('|', 17) . $lang . '||');
if (!empty($b['isbn_issn'])) $fld('020', ' ', ' ', [['a', $b['isbn_issn']]]);
if (trim($lang) !== '') $fld('041', ' ', ' ', [['a', trim($lang)]]);
$fld('040', ' ', ' ', [['a', 'SLiMS'], ['c', 'SLiMS']]);
if (!empty($b['call_number'])) $fld('082', '0', '4', [['a', $b['call_number']]]);
if (!empty($authors[0])) $fld('100', '1', ' ', [['a', $authors[0]]]);
$fld('245', '1', '0', [['a', $b['title'] ?? ''], ['c', $b['sor'] ?? '']]);
if (!empty($b['edition'])) $fld('250', ' ', ' ', [['a', $b['edition']]]);
$fld('260', ' ', ' ', [['a', $b['place_name'] ?? ''], ['b', $b['publisher_name'] ?? ''], ['c', $year]]);   // T2 FIX
if (!empty($b['collation'])) $fld('300', ' ', ' ', [['a', $b['collation']]]);
if (!empty($b['series_title'])) $fld('490', '0', ' ', [['a', $b['series_title']]]);
if (!empty($b['notes'])) $fld('520', ' ', ' ', [['a', mb_substr(trim(strip_tags($b['notes'])), 0, 1500)]]);
foreach ($topics as $t) $fld('650', ' ', '4', [['a', $t]]);
for ($i = 1; $i < count($authors); $i++) $fld('700', '1', ' ', [['a', $authors[$i]]]);
foreach ($locs as $l) $fld('852', ' ', ' ', [['a', $l], ['j', $b['call_number'] ?? '']]);
foreach ($urls as $u) $fld('856', '4', ' ', [['u', $u['file_url']], ['y', $u['file_title'] ?? '']]);

$dir = ''; $data = ''; $offset = 0;
foreach ($fields as $f) {
    $len = strlen($f['data']);
    $dir .= $f['tag'] . sprintf('%04d', $len) . sprintf('%05d', $offset);
    $data .= $f['data'];
    $offset += $len;
}
$dir .= $FT;
$base = 24 + strlen($dir);
$total = $base + strlen($data) + 1;
$leader = sprintf('%05d', $total) . 'nam a22' . sprintf('%05d', $base) . ' a 4500';

header('Content-Disposition: attachment; filename=biblio-' . $id . '.mrc');
$marc = $leader . $dir . $data . $RT;
if (function_exists('sonic_etag_send')) { sonic_etag_send($marc, 'application/marc; charset=utf-8', 300); } else { echo $marc; exit; }