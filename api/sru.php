<?php
define('INDEX_AUTH', '1');
require_once '../../../sysconfig.inc.php';
require_once __DIR__ . '/../parts/_dc.php';
header('Content-Type: text/xml; charset=utf-8');
header('X-Content-Type-Options: nosniff');
$e = function ($s) { return htmlspecialchars((string)$s, ENT_XML1 | ENT_QUOTES, 'UTF-8'); };
$op = (string)($_GET['operation'] ?? 'explain');
$ver = (string)($_GET['version'] ?? '1.2');
$SRW = 'http://www.loc.gov/zing/srw/';
if ($op === 'explain' || $op === '') {
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" .
        '<srw:explainResponse xmlns:srw="' . $SRW . '"><srw:version>' . $e($ver) . '</srw:version>' .
        '<srw:record><srw:recordSchema>http://explain.z3950.org/dtd/2.0/</srw:recordSchema><srw:recordPacking>xml</srw:recordPacking><srw:recordData>' .
        '<explain xmlns="http://explain.z3950.org/dtd/2.0/"><serverInfo protocol="SRU"><host>' . $e(sonic_dc_host()) . '</host><port>80</port><database>opac</database></serverInfo>' .
        '<databaseInfo><title lang="en">' . $e($sysconf['library_name'] ?? 'OPAC') . '</title></databaseInfo>' .
        '<schemaInfo><schema name="dc" identifier="info:srw/schema/1/dc-v1.1"><title lang="en">Dublin Core</title></schema></schemaInfo>' .
        '<configInfo><default type="numberOfRecords">10</default><setting type="maximumRecords">50</setting></configInfo>' .
        '</explain></srw:recordData></srw:record></srw:explainResponse>';
    exit;
}
if ($op !== 'searchRetrieve') {
    echo '<?xml version="1.0" encoding="UTF-8"?><srw:searchRetrieveResponse xmlns:srw="' . $SRW . '"><srw:version>1.2</srw:version><srw:numberOfRecords>0</srw:numberOfRecords><srw:diagnostics><diagnostic xmlns="http://www.loc.gov/zing/srw/diagnostic/"><uri>info:srw/diagnostic/1/1</uri><message>unsupported operation</message></diagnostic></srw:diagnostics></srw:searchRetrieveResponse>';
    exit;
}
$query = trim((string)($_GET['query'] ?? ''));
$max = min(50, max(1, (int)($_GET['maximumRecords'] ?? 10)));
$start = max(1, (int)($_GET['startRecord'] ?? 1));
$offset = $start - 1;
$field = 'keywords'; $term = $query;
if (preg_match('/^\s*(title|creator|subject)\s+any\s+"?([^"]+)"?\s*$/i', $query, $m)) { $field = strtolower($m[1]); $term = trim($m[2]); }
$esc = $dbs->real_escape_string($term);
$like = "'%" . $esc . "%'";
switch ($field) {
    case 'title':   $cond = "b.title LIKE {$like}"; break;
    case 'creator': $cond = "EXISTS(SELECT 1 FROM biblio_author ba JOIN mst_author ma ON ba.author_id=ma.author_id WHERE ba.biblio_id=b.biblio_id AND ma.author_name LIKE {$like})"; break;
    case 'subject': $cond = "EXISTS(SELECT 1 FROM biblio_topic bt JOIN mst_topic mt ON bt.topic_id=mt.topic_id WHERE bt.biblio_id=b.biblio_id AND mt.topic LIKE {$like})"; break;
    default:        $cond = "(b.title LIKE {$like} OR EXISTS(SELECT 1 FROM biblio_author ba JOIN mst_author ma ON ba.author_id=ma.author_id WHERE ba.biblio_id=b.biblio_id AND ma.author_name LIKE {$like}) OR EXISTS(SELECT 1 FROM biblio_topic bt JOIN mst_topic mt ON bt.topic_id=mt.topic_id WHERE bt.biblio_id=b.biblio_id AND mt.topic LIKE {$like}))";
}
if ($term === '' || $term === '*') $cond = '1=1';
$total = 0; $ids = [];
try {
    $q = $dbs->query("SELECT COUNT(*) FROM biblio b WHERE b.opac_hide=0 AND ({$cond})"); if ($q) $total = (int)$q->fetch_row()[0];
    $q = $dbs->query("SELECT b.biblio_id FROM biblio b WHERE b.opac_hide=0 AND ({$cond}) ORDER BY b.biblio_id ASC LIMIT {$offset},{$max}");
    if ($q) while ($x = $q->fetch_assoc()) $ids[] = (int)$x['biblio_id'];
} catch (Throwable $e2) {}
$out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" .
    '<srw:searchRetrieveResponse xmlns:srw="' . $SRW . '"><srw:version>1.2</srw:version>' .
    '<srw:numberOfRecords>' . $total . '</srw:numberOfRecords><srw:records>';
foreach ($ids as $id) {
    $r = sonic_dc_fetch($dbs, $id); if (!$r) continue;
    $out .= '<srw:record><srw:recordSchema>info:srw/schema/1/dc-v1.1</srw:recordSchema><srw:recordPacking>xml</srw:recordPacking>' .
            '<srw:recordData>' . sonic_dc_xml($r) . '</srw:recordData>' .
            '<srw:recordPosition>' . ($offset + 1) . '</srw:recordPosition></srw:record>';
    $offset++;
}
$out .= '</srw:records>';
if ($start + $max <= $total) $out .= '<srw:nextRecordPosition>' . ($start + $max) . '</srw:nextRecordPosition>';
$out .= '</srw:searchRetrieveResponse>';
echo $out;