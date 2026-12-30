<?php
define('INDEX_AUTH', '1');
require_once '../../../sysconfig.inc.php';
require_once __DIR__ . '/../parts/_dc.php';
header('Content-Type: text/xml; charset=utf-8');
header('X-Content-Type-Options: nosniff');
$base = sonic_dc_scheme() . '://' . sonic_dc_host() . $_SERVER['SCRIPT_NAME'];
$verb = (string)($_GET['verb'] ?? '');
$e = function ($s) { return htmlspecialchars((string)$s, ENT_XML1 | ENT_QUOTES, 'UTF-8'); };
function oai_err($code, $msg, $base) {
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" .
         '<OAI-PMH xmlns="http://www.openarchives.org/OAI/2.0/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:schemaLocation="http://www.openarchives.org/OAI/2.0/ http://www.openarchives.org/OAI/2.0/OAI-PMH.xsd">' .
         '<responseDate>' . gmdate('Y-m-d\TH:i:s\Z') . '</responseDate><request>' . htmlspecialchars($base, ENT_XML1) . '</request>' .
         '<error code="' . $code . '">' . htmlspecialchars($msg, ENT_XML1) . '</error></OAI-PMH>';
    exit;
}
function oai_open($base, $verb, $attrs = []) {
    $esc = function ($s) { return htmlspecialchars((string)$s, ENT_XML1 | ENT_QUOTES, 'UTF-8'); };
    $a = '';
    foreach ($attrs as $k => $v) $a .= ' ' . $k . '="' . $esc($v) . '"';
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n" .
        '<OAI-PMH xmlns="http://www.openarchives.org/OAI/2.0/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:schemaLocation="http://www.openarchives.org/OAI/2.0/ http://www.openarchives.org/OAI/2.0/OAI-PMH.xsd">' .
        '<responseDate>' . gmdate('Y-m-d\TH:i:s\Z') . '</responseDate>' .
        '<request verb="' . $esc($verb) . '"' . $a . '>' . $esc($base) . '</request>';
}
function oai_stamp($s) { $t = strtotime((string)$s); return $t ? gmdate('Y-m-d\TH:i:s\Z', $t) : gmdate('Y-m-d\TH:i:s\Z'); }
if ($verb === 'Identify') {
    $earliest = '1970-01-01T00:00:00Z';
    try { $q = $dbs->query("SELECT MIN(last_update) FROM biblio"); if ($q && ($x = $q->fetch_row())) $earliest = oai_stamp($x[0]); } catch (Throwable $e2) {}
    echo oai_open($base, 'Identify') . '<Identify>' .
        '<repositoryName>' . $e($sysconf['library_name'] ?? 'OPAC') . '</repositoryName>' .
        '<baseURL>' . $e($base) . '</baseURL>' .
        '<protocolVersion>2.0</protocolVersion>' .
        '<adminEmail>library@' . $e(sonic_dc_host()) . '</adminEmail>' .
        '<earliestDatestamp>' . $earliest . '</earliestDatestamp>' .
        '<deletedRecord>no</deletedRecord>' .
        '<granularity>YYYY-MM-DDThh:mm:ssZ</granularity>' .
        '<description><oai-identifier xmlns="http://www.openarchives.org/OAI/2.0/oai-identifier" xsi:schemaLocation="http://www.openarchives.org/OAI/2.0/oai-identifier http://www.openarchives.org/OAI/2.0/oai-identifier.xsd">' .
        '<scheme>oai</scheme><repositoryIdentifier>' . $e(sonic_dc_host()) . '</repositoryIdentifier><delimiter>:</delimiter><sampleIdentifier>' . $e(sonic_oai_id(1)) . '</sampleIdentifier>' .
        '</oai-identifier></description>' .
        '</Identify></OAI-PMH>';
    exit;
}
if ($verb === 'ListMetadataFormats') {
    echo oai_open($base, 'ListMetadataFormats') . '<ListMetadataFormats>' .
        '<metadataFormat><metadataPrefix>oai_dc</metadataPrefix><schema>http://www.openarchives.org/OAI/2.0/oai_dc.xsd</schema><metadataNamespace>http://www.openarchives.org/OAI/2.0/oai_dc/</metadataNamespace></metadataFormat>' .
        '</ListMetadataFormats></OAI-PMH>';
    exit;
}
if ($verb === 'GetRecord') {
    $idp = (string)($_GET['identifier'] ?? ''); $mp = (string)($_GET['metadataPrefix'] ?? '');
    if ($mp !== 'oai_dc') oai_err('cannotDisseminateFormat', 'metadataPrefix must be oai_dc', $base);
    if (!preg_match('/biblio-(\d+)$/', $idp, $m)) oai_err('idDoesNotExist', 'identifier not found', $base);
    $r = sonic_dc_fetch($dbs, (int)$m[1]);
    if (!$r) oai_err('idDoesNotExist', 'record not found', $base);
    echo oai_open($base, 'GetRecord', ['identifier'=>$idp, 'metadataPrefix'=>$mp]) . '<GetRecord><record>' .
        '<header><identifier>' . $e(sonic_oai_id($r['biblio_id'])) . '</identifier><datestamp>' . oai_stamp($r['last_update']) . '</datestamp></header>' .
        '<metadata>' . sonic_dc_xml($r) . '</metadata></record></GetRecord></OAI-PMH>';
    exit;
}
if ($verb === 'ListRecords' || $verb === 'ListIdentifiers') {
    $mp = (string)($_GET['metadataPrefix'] ?? '');
    $token = (string)($_GET['resumptionToken'] ?? '');
    if ($token !== '') { $offset = (int)$token; $mp = 'oai_dc'; }
    else { $offset = 0; if ($mp !== 'oai_dc') oai_err('cannotDisseminateFormat', 'metadataPrefix must be oai_dc', $base); }
    $from = (string)($_GET['from'] ?? ''); $until = (string)($_GET['until'] ?? '');
    $where = 'opac_hide=0';
    if ($from !== '') $where .= " AND last_update>='" . $dbs->real_escape_string($from) . "'";
    if ($until !== '') $where .= " AND last_update<='" . $dbs->real_escape_string($until) . " 23:59:59'";
    $total = 0; $rows = [];
    try {
        $q = $dbs->query("SELECT COUNT(*) FROM biblio WHERE {$where}"); if ($q) $total = (int)$q->fetch_row()[0];
        $q = $dbs->query("SELECT biblio_id, last_update FROM biblio WHERE {$where} ORDER BY biblio_id ASC LIMIT {$offset},101");
        if ($q) while ($x = $q->fetch_assoc()) $rows[] = $x;
    } catch (Throwable $e2) {}
    $more = count($rows) > 100; if ($more) array_pop($rows);
    $tag = $verb === 'ListRecords' ? 'ListRecords' : 'ListIdentifiers';
    $out = oai_open($base, $verb, $token !== '' ? ['resumptionToken'=>$token] : ['metadataPrefix'=>'oai_dc']);
    $out .= '<' . $tag . '>';
    foreach ($rows as $x) {
        $out .= '<record><header><identifier>' . $e(sonic_oai_id($x['biblio_id'])) . '</identifier><datestamp>' . oai_stamp($x['last_update']) . '</datestamp></header>';
        if ($verb === 'ListRecords') { $r = sonic_dc_fetch($dbs, (int)$x['biblio_id']); if ($r) $out .= '<metadata>' . sonic_dc_xml($r) . '</metadata>'; }
        $out .= '</record>';
    }
    if ($more) $out .= '<resumptionToken completeListSize="' . $total . '" cursor="' . $offset . '">' . ($offset + 100) . '</resumptionToken>';
    elseif ($token !== '') $out .= '<resumptionToken completeListSize="' . $total . '" cursor="' . $offset . '"/>';
    $out .= '</' . $tag . '></OAI-PMH>';
    echo $out;
    exit;
}
oai_err('badVerb', 'Illegal or missing verb', $base);