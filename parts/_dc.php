<?php
# @Filename: _dc.php (SONIC — pembangun Dublin Core / OAI identifier bersama)
if (!defined('INDEX_AUTH')) { die('can not access this file directly'); }
if (!function_exists('sonic_dc_host')) {
    function sonic_dc_host() { return preg_replace('/[^A-Za-z0-9.\-:]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost'); }
}
if (!function_exists('sonic_dc_scheme')) {
    function sonic_dc_scheme() { return (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http'; }
}
if (!function_exists('sonic_oai_id')) {
    function sonic_oai_id($id) { return 'oai:' . sonic_dc_host() . ':biblio-' . (int)$id; }
}
if (!function_exists('sonic_dc_fetch')) {
    function sonic_dc_fetch($dbs, $id) {
        $id = (int)$id;
        $r = null;
        try {
            $q = $dbs->query("SELECT b.biblio_id, b.title, b.isbn_issn, b.publish_year, b.language, b.notes, b.call_number, b.classification, b.last_update,
                                      p.publisher_name, pl.place_name
                               FROM biblio b
                               LEFT JOIN mst_publisher p ON b.publisher_id=p.publisher_id
                               LEFT JOIN mst_place pl ON b.publish_place_id=pl.place_id
                               WHERE b.biblio_id={$id} AND b.opac_hide=0");
            if ($q && ($x = $q->fetch_assoc())) $r = $x;
            if ($r) {
                $r['creators'] = []; $r['subjects'] = [];
                $q = $dbs->query("SELECT ma.author_name FROM biblio_author ba JOIN mst_author ma ON ba.author_id=ma.author_id WHERE ba.biblio_id={$id}");
                if ($q) while ($x = $q->fetch_assoc()) $r['creators'][] = $x['author_name'];
                $q = $dbs->query("SELECT mt.topic FROM biblio_topic bt JOIN mst_topic mt ON bt.topic_id=mt.topic_id WHERE bt.biblio_id={$id}");
                if ($q) while ($x = $q->fetch_assoc()) $r['subjects'][] = $x['topic'];
            }
        } catch (Throwable $e) {}
        return $r;
    }
}
if (!function_exists('sonic_dc_xml')) {
    function sonic_dc_xml($r) {
        $e = function ($s) { return htmlspecialchars((string)$s, ENT_XML1 | ENT_QUOTES, 'UTF-8'); };
        $base = sonic_dc_scheme() . '://' . sonic_dc_host() . rtrim(SWB, '/') . '/index.php?p=show_detail&id=' . (int)$r['biblio_id'];
        $x = '<oai_dc:dc xmlns:oai_dc="http://www.openarchives.org/OAI/2.0/oai_dc/" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:schemaLocation="http://www.openarchives.org/OAI/2.0/oai_dc/ http://www.openarchives.org/OAI/2.0/oai_dc.xsd">';
        $x .= '<dc:title>' . $e($r['title']) . '</dc:title>';
        foreach ($r['creators'] as $c) $x .= '<dc:creator>' . $e($c) . '</dc:creator>';
        foreach ($r['subjects'] as $s) $x .= '<dc:subject>' . $e($s) . '</dc:subject>';
        if (!empty($r['notes'])) $x .= '<dc:description>' . $e(mb_substr(strip_tags((string)$r['notes']), 0, 500)) . '</dc:description>';
        if (!empty($r['publisher_name'])) $x .= '<dc:publisher>' . $e($r['publisher_name']) . '</dc:publisher>';
        if (!empty($r['publish_year'])) $x .= '<dc:date>' . $e($r['publish_year']) . '</dc:date>';
        $x .= '<dc:type>Text</dc:type>';
        $x .= '<dc:identifier>' . $e($base) . '</dc:identifier>';
        if (!empty($r['isbn_issn'])) $x .= '<dc:identifier>ISBN:' . $e($r['isbn_issn']) . '</dc:identifier>';
        if (!empty($r['language'])) $x .= '<dc:language>' . $e($r['language']) . '</dc:language>';
        if (!empty($r['call_number'])) $x .= '<dc:subject>DDC:' . $e($r['call_number']) . '</dc:subject>';
        $x .= '</oai_dc:dc>';
        return $x;
    }
}