<?php
/**
 * SONIC · Presisi Pack v2.6
 * OPAC SLiMS 9.x Bulian — Yolis Libman
 * Pasang: satu baris di baris teratas index_template.inc.php
 *   require_once __DIR__ . '/parts/sonic_patch.php';
 * v2.6: embed pb memakai feature-ID tempat asli (kartu alamat loads benar);
 *       koordinat polos -> peta polos + pin overlay; zoom awal dibatasi 18.
 */

if (defined('SONIC_PATCH')) return;
define('SONIC_PATCH', '2.6');

/* ---------------- cache ringan ---------------- */
function sonic_cache_dir() {
    static $dir = null;
    if ($dir !== null) return $dir;
    $c = dirname(__DIR__) . '/cache/sonic';
    if (!is_dir($c)) @mkdir($c, 0775, true);
    $dir = (is_dir($c) && is_writable($c)) ? $c : sys_get_temp_dir() . '/sonic_cache';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    return $dir;
}
function sonic_cache_get($key, $ttl) {
    $f = sonic_cache_dir() . '/' . md5($key) . '.json';
    if (is_file($f) && (time() - filemtime($f)) < $ttl) {
        $j = json_decode((string)@file_get_contents($f), true);
        if (is_array($j)) return $j;
    }
    return null;
}
function sonic_cache_put($key, $val) {
    @file_put_contents(sonic_cache_dir() . '/' . md5($key) . '.json', json_encode($val));
}

/* ---------------- lapisan database ---------------- */
function sonic_db() {
    static $db = false;
    if ($db !== false) return $db;
    $db = null;
    if (class_exists('\SLiMS\DB')) { try { $db = \SLiMS\DB::getInstance(); } catch (\Throwable $e) { $db = null; } }
    if (!$db) foreach (['dbc', 'dbs'] as $g) {
        if (isset($GLOBALS[$g]) && $GLOBALS[$g] instanceof mysqli) { $db = $GLOBALS[$g]; break; }
    }
    if (!$db && defined('DB_HOST') && defined('DB_NAME')) {
        try {
            $db = new PDO('mysql:host=' . DB_HOST . ';port=' . (defined('DB_PORT') ? DB_PORT : 3306) . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USERNAME, DB_PASSWORD, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        } catch (\Throwable $e) { $db = null; }
    }
    return $db;
}
function sonic_rows($sql) {
    $db = sonic_db(); if (!$db) return [];
    try {
        if ($db instanceof PDO)    return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if ($db instanceof mysqli) { $r = $db->query($sql); $o = []; if ($r) while ($w = $r->fetch_assoc()) $o[] = $w; return $o; }
        if (method_exists($db, 'fetchAllAssociative')) return $db->fetchAllAssociative($sql) ?: [];
    } catch (\Throwable $e) {}
    return [];
}
function sonic_val($sql) { $r = sonic_rows($sql); if (!$r) return 0; $v = reset($r); return isset($v['c']) ? (int)$v['c'] : 0; }

/* ---------------- penyelesai tautan pendek ---------------- */
function sonic_resolve_url($url) {
    $ck = 'resolve:' . $url;
    if (empty($GLOBALS['SONIC_FRESH']) && ($c = sonic_cache_get($ck, 2592000))) return $c['u'];
    $final = $url;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 7, CURLOPT_TIMEOUT => 9, CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_USERAGENT => 'Mozilla/5.0 SONIC-OPAC', CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => 0]);
        curl_exec($ch);
        $eff = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        curl_close($ch);
        if ($eff) $final = $eff;
    } else {
        for ($i = 0; $i < 7; $i++) {
            $h = @get_headers($final, true);
            if (!$h || !isset($h['Location'])) break;
            $loc = is_array($h['Location']) ? end($h['Location']) : $h['Location'];
            if ($loc === $final) break;
            $final = $loc;
        }
    }
    sonic_cache_put($ck, ['u' => $final]);
    return $final;
}

/* ---------------- parser koordinat + feature-ID ---------------- */
function sonic_pair($a, $b) {
    $a = (float)$a; $b = (float)$b;
    if (abs($a) > 90 && abs($b) <= 90) { $t = $a; $a = $b; $b = $t; }
    if (abs($a) > 90 || abs($b) > 180 || ($a == 0.0 && $b == 0.0)) return null;
    return [round($a, 7), round($b, 7)];
}
function sonic_zoom($s) {
    if (preg_match('~[?&]z=(\d+)~', $s, $m)) return max(3, min(21, (int)$m[1]));
    if (preg_match('~@-?\d+(?:\.\d+)?,-?\d+(?:\.\d+)?,(\d+(?:\.\d+)?)z~', $s, $m)) return max(3, min(21, (int)round((float)$m[1])));
    return 17;
}
function sonic_maps_extract($input, $depth = 0) {
    $miss = ['ok' => false, 'lat' => null, 'lng' => null, 'zoom' => 17, 'label' => '', 'grade' => '', 'query' => null, 'source' => '', 'fid' => '', 'embed' => ''];
    $s = trim((string)$input);
    if ($s === '') return $miss;
    $s = html_entity_decode($s, ENT_QUOTES, 'UTF-8');
    if (stripos($s, '<iframe') !== false && preg_match('~src\s*=\s*["\']([^"\']+)["\']~i', $s, $m)) $s = $m[1];
    $s = trim($s, " \t\n\r\0\x0B\"'");
    if (preg_match('~^(-?\d{1,3}(?:\.\d+)?)\s*[,;]\s*(-?\d{1,3}(?:\.\d+)?)$~', $s, $m)) {
        $p = sonic_pair($m[1], $m[2]);
        if ($p) return ['ok' => true, 'lat' => $p[0], 'lng' => $p[1], 'zoom' => 17, 'label' => '', 'grade' => 'pin', 'query' => null, 'source' => 'koordinat langsung', 'fid' => '', 'embed' => ''];
    }
    if (!preg_match('~^https?://~i', $s)) return ['ok' => true, 'lat' => null, 'lng' => null, 'zoom' => 17, 'label' => $s, 'grade' => 'place', 'query' => $s, 'source' => 'nama tempat', 'fid' => '', 'embed' => ''];
    if (preg_match('~//(maps\.app\.goo\.gl|goo\.gl|g\.co)/~i', $s) && $depth < 2) {
        $r = sonic_resolve_url($s);
        if ($r && $r !== $s) { $x = sonic_maps_extract($r, $depth + 1); if ($x['ok']) { $x['source'] = 'tautan pendek → ' . $x['source']; return $x; } }
    }
    $label = '';
    if (preg_match('~/place/([^/@?]+)~i', $s, $m)) $label = trim(urldecode(str_replace('+', ' ', $m[1])));
    $fid = '';
    if (preg_match('~!1s(0x[0-9a-f]+:0x[0-9a-f]+)~i', $s, $m)) $fid = $m[1];
    if ($fid === '0x0:0x0') $fid = ''; // penanda kosong, bukan tempat asli
    $embedName = '';
    if (preg_match('~!2s([^!&]+)~', $s, $m)) $embedName = trim(urldecode(str_replace('+', ' ', $m[1])));
    $z = sonic_zoom($s);
    // 1) pin tempat dari tautan berbagi
    if (preg_match_all('~!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)~', $s, $m) && count($m[1])) {
        $i = count($m[1]) - 1; $p = sonic_pair($m[1][$i], $m[2][$i]);
        if ($p) return ['ok' => true, 'lat' => $p[0], 'lng' => $p[1], 'zoom' => $z, 'label' => $label, 'grade' => 'pin', 'query' => null, 'source' => 'pin tempat (!3d/!4d)', 'fid' => $fid, 'embed' => ''];
    }
    // 2) embed resmi ber-feature-ID: pakai apa adanya, pin = pusat embed
    if ($fid !== '' && preg_match('~!2d(-?\d+(?:\.\d+)?)!3d(-?\d+(?:\.\d+)?)~', $s, $m)) {
        $p = sonic_pair($m[2], $m[1]);
        if ($p) {
            $isEmbed = (stripos($s, '/maps/embed') !== false || strpos($s, 'pb=') !== false);
            return ['ok' => true, 'lat' => $p[0], 'lng' => $p[1], 'zoom' => $z, 'label' => $label !== '' ? $label : $embedName, 'grade' => 'pin', 'query' => null, 'source' => 'embed resmi (feature-ID)', 'fid' => $fid, 'embed' => $isEmbed ? $s : ''];
        }
    }
    if (preg_match('~/(?:place|search)/(-?\d{1,3}\.\d+),\s*(-?\d{1,3}\.\d+)~', $s, $m)) {
        $p = sonic_pair($m[1], $m[2]);
        if ($p) return ['ok' => true, 'lat' => $p[0], 'lng' => $p[1], 'zoom' => $z, 'label' => $label, 'grade' => 'pin', 'query' => null, 'source' => 'koordinat di jalur URL', 'fid' => $fid, 'embed' => ''];
    }
    $qs = parse_url($s, PHP_URL_QUERY); $par = [];
    if ($qs) parse_str($qs, $par);
    foreach (['q', 'query', 'll', 'center', 'destination', 'daddr'] as $k) {
        if (!isset($par[$k]) || !is_string($par[$k])) continue;
        $v = trim(str_replace('loc:', '', $par[$k]));
        if (preg_match('~^(-?\d{1,3}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)$~', $v, $m)) {
            $p = sonic_pair($m[1], $m[2]);
            if ($p) return ['ok' => true, 'lat' => $p[0], 'lng' => $p[1], 'zoom' => $z, 'label' => $label, 'grade' => 'pin', 'query' => null, 'source' => 'parameter ' . $k, 'fid' => $fid, 'embed' => ''];
        }
    }
    if (isset($par['q']) && is_string($par['q']) && trim($par['q']) !== '') {
        $q = trim($par['q']);
        return ['ok' => true, 'lat' => null, 'lng' => null, 'zoom' => $z, 'label' => $label ?: $q, 'grade' => 'place', 'query' => $q, 'source' => 'nama tempat di parameter q', 'fid' => $fid, 'embed' => ''];
    }
    if ($embedName !== '') return ['ok' => true, 'lat' => null, 'lng' => null, 'zoom' => $z, 'label' => $label ?: $embedName, 'grade' => 'place', 'query' => $embedName, 'source' => 'nama tempat pada embed (!2s)', 'fid' => $fid, 'embed' => ''];
    if (preg_match('~@(-?\d{1,3}(?:\.\d+)?),(-?\d{1,3}(?:\.\d+)?),(\d+(?:\.\d+)?)z~', $s, $m)) {
        $p = sonic_pair($m[1], $m[2]);
        if ($p) return ['ok' => true, 'lat' => $p[0], 'lng' => $p[1], 'zoom' => max(3, min(21, (int)round((float)$m[3]))), 'label' => $label, 'grade' => 'center', 'query' => null, 'source' => 'pusat kamera (@) — perkiraan', 'fid' => $fid, 'embed' => ''];
    }
    if (preg_match('~!2d(-?\d+(?:\.\d+)?)!3d(-?\d+(?:\.\d+)?)~', $s, $m)) {
        $p = sonic_pair($m[2], $m[1]);
        if ($p) return ['ok' => true, 'lat' => $p[0], 'lng' => $p[1], 'zoom' => $z, 'label' => $label, 'grade' => 'center', 'query' => null, 'source' => 'pusat embed (!2d/!3d)', 'fid' => $fid, 'embed' => ''];
    }
    if ($label !== '') return ['ok' => true, 'lat' => null, 'lng' => null, 'zoom' => $z, 'label' => $label, 'grade' => 'place', 'query' => $label, 'source' => 'nama tempat di URL', 'fid' => $fid, 'embed' => ''];
    return $miss;
}
function sonic_map_norm($x) {
    if (is_string($x) || is_numeric($x)) $x = sonic_maps_extract((string)$x);
    if (is_array($x) && isset($x['x']) && is_array($x['x'])) $x = $x['x'];
    if (!is_array($x)) $x = [];
    $x += ['ok' => false, 'lat' => null, 'lng' => null, 'zoom' => 17, 'label' => '', 'grade' => '', 'query' => null, 'source' => '', 'fid' => '', 'embed' => ''];
    if ($x['lat'] !== null) $x['lat'] = (float)$x['lat'];
    if ($x['lng'] !== null) $x['lng'] = (float)$x['lng'];
    $x['zoom'] = max(3, min(18, (int)($x['zoom'] ?: 17)));
    if ($x['lat'] !== null && $x['lng'] !== null && $x['grade'] === '') $x['grade'] = 'pin';
    if (empty($x['ok']) && ($x['lat'] !== null || !empty($x['query']))) $x['ok'] = true;
    return $x;
}
function sonic_dms($lat, $lng) {
    $f = function ($v, $pos, $neg) {
        $h = $v >= 0 ? $pos : $neg; $v = abs($v);
        $d = (int)$v; $mf = ($v - $d) * 60; $m = (int)$mf; $s = round(($mf - $m) * 60, 1);
        if ($s >= 60) { $s = 0.0; $m++; } if ($m >= 60) { $m = 0; $d++; }
        return $d . '°' . sprintf('%02d', $m) . "'" . sprintf('%04.1f', $s) . '"' . $h;
    };
    return $f($lat, 'N', 'S') . ' ' . $f($lng, 'E', 'W');
}
function sonic_map_embed($x, $z = null) {
    $x = sonic_map_norm($x);
    if (empty($x['ok'])) return '';
    // embed resmi yang sudah terbukti benar: pakai apa adanya, jangan diturunkan
    if (!empty($x['embed'])) return $x['embed'];
    $z = $z ? max(3, min(21, (int)$z)) : $x['zoom'];
    if ($x['lat'] !== null && $x['lng'] !== null) {
        $scale = (int)round(522700000 * cos(deg2rad($x['lat'])) / pow(2, $z));
        $tail = '!5e0!3m2!1sid!2sid!4v' . time() . '!5m2!1sid!2sid';
        $head = '!1m18!1m12!1m3!1d' . $scale . '!2d' . $x['lng'] . '!3d' . $x['lat'] . '!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1';
        if (!empty($x['fid'])) {
            $name = $x['label'] !== '' ? $x['label'] : sonic_dms($x['lat'], $x['lng']);
            return 'https://www.google.com/maps/embed?pb=' . $head . '!3m3!1m2!1s' . rawurlencode($x['fid']) . '!2s' . rawurlencode($name) . $tail;
        }
        return 'https://www.google.com/maps/embed?pb=!1m14!1m12!1m3!1d' . $scale . '!2d' . $x['lng'] . '!3d' . $x['lat'] . '!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1' . $tail;
    }
    $q = $x['query'] ?: $x['label'];
    if ($q === '') return '';
    return 'https://maps.google.com/maps?q=' . rawurlencode($q) . '&z=' . $z . '&hl=id&iwloc=near&output=embed';
}
function sonic_map_dir($x) {
    $x = sonic_map_norm($x);
    $d = ($x['lat'] !== null && $x['lng'] !== null) ? $x['lat'] . ',' . $x['lng'] : (string)($x['query'] ?: '');
    return $d === '' ? '' : 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($d);
}
function sonic_map_open($x) {
    $x = sonic_map_norm($x);
    $q = ($x['lat'] !== null && $x['lng'] !== null) ? $x['lat'] . ',' . $x['lng'] : (string)($x['query'] ?: '');
    return $q === '' ? '' : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($q);
}

/* ---------------- sumber tautan peta ---------------- */
function sonic_map_raw() {
    static $raw = null;
    if ($raw !== null) return $raw;
    $cfg = __DIR__ . '/sonic_map.config.php';
    if (is_file($cfg)) { $v = include $cfg; if (is_string($v) && trim($v) !== '') return $raw = trim($v); }
    if (empty($GLOBALS['SONIC_FRESH']) && ($c = sonic_cache_get('mapraw', 60))) return $raw = $c['v'];
    $best = ''; $score = -1;
    foreach (sonic_rows('SELECT setting_name, setting_value FROM setting') as $r) {
        $n = (string)$r['setting_name']; $v = trim((string)$r['setting_value']);
        if ($v === '' || strlen($v) > 2000) continue;
        $s = 0;
        if (preg_match('~(maps\.app\.goo\.gl|goo\.gl/maps|g\.co/kgs|google\.[a-z.]+/maps|maps\.google\.)~i', $v)) $s += 5;
        if (preg_match('~(map|lokasi|location|geo|koordinat|alamat)~i', $n)) $s += 3;
        if ($s >= 5 || ($s >= 3 && preg_match('~^-?\d{1,3}\.\d+\s*,\s*-?\d{1,3}\.\d+$~', $v))) { if ($s > $score) { $score = $s; $best = $v; } }
    }
    sonic_cache_put('mapraw', ['v' => $best]);
    return $raw = $best;
}
function sonic_map_data() {
    static $d = null;
    if ($d !== null) return $d;
    $raw = sonic_map_raw();
    if ($raw === '') return $d = ['raw' => '', 'x' => ['ok' => false]];
    if ($c = sonic_cache_get('mapx:' . $raw, 86400)) return $d = ['raw' => $raw, 'x' => $c];
    $x = sonic_maps_extract($raw);
    if ($x['ok']) sonic_cache_put('mapx:' . $raw, $x);
    return $d = ['raw' => $raw, 'x' => $x];
}
function sonic_map_html($input = null, $z = 17) {
    $x = sonic_map_norm(($input === null || $input === '') ? sonic_map_data()['x'] : $input);
    if (empty($x['ok'])) return '';
    $src = sonic_map_embed($x, $z);
    $overlay = ($x['lat'] !== null && empty($x['fid'])) ? '1' : '0';
    $at = ' data-sonic-map="1" class="sp-mapframe" data-grade="' . $x['grade'] . '" data-z="' . (int)$x['zoom'] . '" data-overlay="' . $overlay . '"';
    if ($x['lat'] !== null) $at .= ' data-lat="' . $x['lat'] . '" data-lng="' . $x['lng'] . '"';
    if (!empty($x['fid'])) $at .= ' data-fid="' . htmlspecialchars($x['fid'], ENT_QUOTES) . '"';
    if (!empty($x['query'])) $at .= ' data-q="' . htmlspecialchars($x['query'], ENT_QUOTES) . '"';
    if (!empty($x['label'])) $at .= ' data-label="' . htmlspecialchars($x['label'], ENT_QUOTES) . '"';
    return '<iframe' . $at . ' src="' . htmlspecialchars($src, ENT_QUOTES) . '" loading="lazy" title="Peta lokasi perpustakaan" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>';
}

/* ---------------- probe aset + CSS penjaga ---------------- */
function sonic_asset_probe($rel) {
    $root = dirname(__DIR__); $pi = pathinfo($rel);
    $cands = [$rel,
        $pi['dirname'] . '/' . $pi['filename'] . '.' . $pi['extension'] . '.' . $pi['extension'],
        $pi['dirname'] . '/' . $pi['filename'] . '.' . $pi['extension'] . '.txt',
        'assets/' . $pi['basename'], 'css/' . $pi['basename'], 'js/' . $pi['basename']];
    foreach ($cands as $c) if (is_file($root . '/' . $c)) return $c;
    return null;
}
function sonic_guard_css() {
    return <<<'CSS'
body.sonic-patch-on{--sp-teal-950:#04262b;--sp-teal-900:#06333a;--sp-teal-700:#0b4f55;--sp-teal-500:#0e6b72;--sp-teal-300:#2fa3ad;--sp-amber:#ffb020;--sp-amber-600:#e08900;--sp-coral:#ff5d47;--sp-green:#1fbf7f;--sp-blue:#2f9dff;--sp-surface:#fff;--sp-ink:#123138;--sp-muted:#48656d;--sp-line:#d8e5e8;--sp-bg:#eef4f5;--sp-ghost:rgba(14,107,114,.08);--sp-ghost-line:rgba(14,107,114,.28);--sp-scrim:rgba(4,32,37,.55);--sp-shadow:0 10px 30px -12px rgba(6,51,58,.35);--sp-r:16px}
html.sonic-dark body.sonic-patch-on{--sp-surface:#0d2b31;--sp-ink:#e9f5f6;--sp-muted:#9fc2c7;--sp-line:#1b454d;--sp-bg:#071e23;--sp-ghost:rgba(47,163,173,.12);--sp-ghost-line:rgba(47,163,173,.35)}
.sp-ink{color:var(--sp-fix,#123138)!important}
.sp-ico{display:inline-flex;width:1em;height:1em;vertical-align:-.125em}.sp-ico svg{width:100%;height:100%}
.sp-btn svg{width:16px;height:16px}.sp-iacts svg{width:13px;height:13px}.sp-empty svg{width:64px;height:64px}
.sp-btn{display:inline-flex;align-items:center;gap:.5rem;font-family:inherit;font-size:.84rem;font-weight:600;line-height:1;padding:.58rem .95rem;border-radius:11px;border:1px solid transparent;cursor:pointer;text-decoration:none;transition:transform .15s}
.sp-btn:hover{transform:translateY(-1px)}
.sp-btn-amber{background:linear-gradient(135deg,var(--sp-amber),var(--sp-amber-600));color:#241a00}
.sp-btn-ghost{background:var(--sp-ghost);color:var(--sp-teal-700);border-color:var(--sp-ghost-line)}
html.sonic-dark .sp-btn-ghost{color:var(--sp-teal-300)}
.sp-btn-danger{background:rgba(255,93,71,.1);color:var(--sp-coral);border-color:rgba(255,93,71,.35)}
.sp-btn-icon{padding:0;width:36px;height:36px;justify-content:center}
.sp-mapwrap{position:relative;border-radius:var(--sp-r);padding:6px;background:linear-gradient(135deg,var(--sp-teal-700),var(--sp-teal-300) 45%,var(--sp-amber));box-shadow:var(--sp-shadow)}
.sp-mapwrap iframe{display:block;width:100%;min-height:320px;border:0;border-radius:12px}
.sp-mapchip{position:absolute;top:16px;left:16px;z-index:5;display:flex;gap:.45rem;align-items:center;cursor:pointer;background:rgba(4,38,43,.84);color:#eaf6f7;padding:.42rem .7rem;border-radius:999px;font-family:ui-monospace,Consolas,monospace;font-size:.72rem;font-weight:600;border:1px solid rgba(255,255,255,.14)}
.sp-dot{width:8px;height:8px;border-radius:50%;background:var(--sp-green)}.sp-dot.warn{background:var(--sp-amber)}
.sp-mapbar{display:flex;flex-wrap:wrap;gap:.5rem;align-items:center;margin-top:.7rem}
.sp-zoom{display:inline-flex;border:1px solid var(--sp-line);border-radius:11px;overflow:hidden;background:var(--sp-surface)}
.sp-zoom button{width:34px;height:34px;border:0;background:none;color:var(--sp-teal-700);cursor:pointer;display:flex;align-items:center;justify-content:center}
.sp-zoom span{min-width:44px;display:flex;align-items:center;justify-content:center;font:700 .74rem ui-monospace,monospace;color:var(--sp-muted);border-inline:1px solid var(--sp-line)}
.sp-mapwrap.sp-full{position:fixed;inset:10px;z-index:9990;display:flex;flex-direction:column}
.sp-mapwrap.sp-full iframe{flex:1;min-height:0}
html.sp-noscroll,html.sp-noscroll body{overflow:hidden}
.sp-navbtn{position:relative;width:38px;height:38px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.22);color:#fff;cursor:pointer}
.sp-navbtn svg{width:18px;height:18px}
.sp-badge{position:absolute;top:-5px;right:-5px;min-width:17px;height:17px;border-radius:999px;background:var(--sp-coral);color:#fff;font:700 .62rem/17px system-ui;text-align:center;padding:0 4px}
.sp-fab{position:fixed;left:16px;bottom:16px;z-index:9989;width:52px;height:52px;border-radius:16px;border:0;cursor:pointer;background:linear-gradient(135deg,var(--sp-amber),var(--sp-amber-600));color:#241a00;display:flex;align-items:center;justify-content:center}
.sp-fab svg{width:22px;height:22px}
.sp-scrim{position:fixed;inset:0;background:var(--sp-scrim);opacity:0;pointer-events:none;transition:opacity .25s;z-index:9991}.sp-scrim.on{opacity:1;pointer-events:auto}
.sp-drawer{position:fixed;top:0;right:0;height:100dvh;width:min(430px,96vw);background:var(--sp-surface);z-index:9992;transform:translateX(105%);transition:transform .3s;display:flex;flex-direction:column;border-left:1px solid var(--sp-line)}
.sp-drawer.on{transform:none}
.sp-dhead{padding:1.1rem 1.2rem;background:linear-gradient(135deg,var(--sp-teal-900),var(--sp-teal-500));color:#ecf7f8;position:relative}
.sp-dtitle{display:flex;align-items:center;gap:.6rem}.sp-dtitle h3{margin:0;font-size:1.05rem}
.sp-chip-prem{margin-left:auto;font:700 .6rem/1 system-ui;letter-spacing:.12em;color:#ffd57a;border:1px solid rgba(255,213,122,.5);padding:.3rem .5rem;border-radius:999px}
.sp-dsub{margin:.4rem 0 0;font-size:.76rem;color:#bfe0e4}
.sp-dclose{position:absolute;top:.8rem;right:.8rem;width:32px;height:32px;border-radius:9px;border:1px solid rgba(255,255,255,.25);background:rgba(255,255,255,.08);color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center}
.sp-dtools{display:flex;gap:.5rem;padding:.8rem 1rem;border-bottom:1px solid var(--sp-line)}
.sp-dtools input{flex:1;min-width:0;font-size:.84rem;padding:.5rem .7rem;border:1px solid var(--sp-line);border-radius:10px;background:var(--sp-bg);color:var(--sp-ink)}
.sp-dtools select{font-size:.8rem;padding:.5rem;border:1px solid var(--sp-line);border-radius:10px;background:var(--sp-bg);color:var(--sp-ink)}
.sp-bulk{display:none;align-items:center;gap:.6rem;padding:.5rem 1rem;border-bottom:1px solid var(--sp-line);font-size:.78rem;color:var(--sp-muted)}.sp-bulk.on{display:flex}
.sp-dlist{flex:1;overflow:auto;padding:.7rem .8rem}
.sp-item{display:grid;grid-template-columns:auto auto 44px 1fr auto;gap:.6rem;align-items:center;padding:.6rem;border:1px solid var(--sp-line);border-radius:13px;margin-bottom:.55rem;background:var(--sp-surface)}
.sp-cover{width:44px;height:60px;border-radius:6px;object-fit:cover;display:flex;align-items:flex-end;justify-content:center;background:linear-gradient(160deg,var(--sp-teal-500),var(--sp-teal-900));color:#ffe9bd;font:700 .5rem/1.15 ui-monospace,monospace;padding:4px;text-align:center;overflow:hidden}
.sp-item h4{margin:0;font-size:.85rem;color:var(--sp-ink)}.sp-item .sp-meta{font-size:.71rem;color:var(--sp-muted)}
.sp-iacts{display:flex;flex-direction:column;gap:.3rem}
.sp-iacts button,.sp-iacts a{width:28px;height:28px;border-radius:8px;border:1px solid var(--sp-line);background:none;color:var(--sp-muted);cursor:pointer;display:flex;align-items:center;justify-content:center}
.sp-empty{text-align:center;padding:2.6rem 1rem;color:var(--sp-muted)}
.sp-dfoot{padding:.8rem 1rem;border-top:1px solid var(--sp-line);display:flex;gap:.5rem;flex-wrap:wrap}
.sp-hint{width:100%;font-size:.68rem;color:var(--sp-muted)}
.sp-modal{position:fixed;inset:0;z-index:9993;display:flex;align-items:center;justify-content:center;padding:1rem;background:var(--sp-scrim);opacity:0;pointer-events:none;transition:opacity .22s}
.sp-modal.on{opacity:1;pointer-events:auto}
.sp-mcard{width:min(400px,94vw);max-height:92dvh;overflow:auto;background:var(--sp-surface);border-radius:20px;border:1px solid var(--sp-line)}
.sp-mhead{padding:1rem 1.2rem;background:linear-gradient(135deg,var(--sp-teal-900),var(--sp-teal-500));color:#ecf7f8;display:flex;align-items:center;gap:.6rem;position:relative}
.sp-mhead h3{margin:0;font-size:.98rem}.sp-mbody{padding:1.2rem}
.sp-qrbox{position:relative;width:max-content;margin:0 auto;padding:14px;background:#fff;border-radius:14px;border:1px solid var(--sp-line)}
.sp-qrbox canvas{display:block;image-rendering:pixelated;width:200px;height:200px}
.sp-corner{position:absolute;width:18px;height:18px;border:2.5px solid var(--sp-amber)}
.sp-corner.tl{top:-6px;left:-6px;border-right:0;border-bottom:0}.sp-corner.tr{top:-6px;right:-6px;border-left:0;border-bottom:0}
.sp-corner.bl{bottom:-6px;left:-6px;border-right:0;border-top:0}.sp-corner.br{bottom:-6px;right:-6px;border-left:0;border-top:0}
.sp-qrtitle{text-align:center;font-size:.84rem;font-weight:600;color:var(--sp-ink);margin:1rem 0 .2rem}
.sp-qrurl{text-align:center;font-size:.68rem;color:var(--sp-muted);word-break:break-all;margin:0 0 1rem}
.sp-macts{display:flex;gap:.5rem;justify-content:center;flex-wrap:wrap}
.sp-keys{list-style:none;margin:0;padding:0;font-size:.84rem;color:var(--sp-ink)}
.sp-keys li{display:flex;justify-content:space-between;padding:.5rem 0;border-bottom:1px dashed var(--sp-line)}
.sp-toasts{position:fixed;bottom:18px;left:50%;transform:translateX(-50%);z-index:9995;display:flex;flex-direction:column;gap:.5rem;align-items:center;pointer-events:none}
.sp-toast{pointer-events:auto;display:flex;gap:.6rem;align-items:center;background:var(--sp-teal-950);color:#eaf6f7;padding:.65rem .95rem;border-radius:12px;border:1px solid rgba(255,255,255,.12);font-size:.84rem}
.sp-toast svg{width:16px;height:16px}.sp-toast.ok svg{color:var(--sp-green)}.sp-toast.warn svg{color:var(--sp-amber)}.sp-toast.err svg{color:var(--sp-coral)}.sp-toast.info svg{color:var(--sp-blue)}
.sp-toast button{background:none;border:0;color:var(--sp-amber);font-weight:700;cursor:pointer}
.sp-citebar{display:flex;gap:.5rem;flex-wrap:wrap;margin:.6rem 0;align-items:center}
.sp-copywrap{position:relative}.sp-copybtn{position:absolute;top:6px;right:6px;width:30px;height:30px;border-radius:8px;border:1px solid var(--sp-line);background:var(--sp-surface);color:var(--sp-muted);cursor:pointer;display:flex;align-items:center;justify-content:center}
.sp-copybtn svg{width:14px;height:14px}
body.sonic-patch-on *{scrollbar-width:thin;scrollbar-color:var(--sp-teal-500) transparent}
body.sonic-patch-on ::-webkit-scrollbar{width:10px}body.sonic-patch-on ::-webkit-scrollbar-thumb{background:linear-gradient(var(--sp-teal-500),var(--sp-teal-700));border-radius:8px}
@media print{.sp-ui,.sp-fab,.sp-navbtn,.sp-toasts{display:none!important}}
CSS;
}

/* ---------------- kanal AJAX ---------------- */
if (!defined('SONIC_PATCH_STANDALONE') && isset($_GET['sonic_ajax'])) {
    while (ob_get_level() > 0) ob_end_clean();
    $act = $_GET['sonic_ajax']; $out = [];
    if ($act === 'css') {
        if (!headers_sent()) { header('Content-Type: text/css; charset=utf-8'); header('Cache-Control: public, max-age=86400'); }
        $rel = sonic_asset_probe('assets/css/sonic-patch.css');
        echo $rel ? (string)@file_get_contents(dirname(__DIR__) . '/' . $rel) : sonic_guard_css();
        exit;
    } elseif ($act === 'js') {
        if (!headers_sent()) { header('Content-Type: application/javascript; charset=utf-8'); header('Cache-Control: public, max-age=86400'); }
        $rel = sonic_asset_probe('assets/js/sonic-patch.js');
        echo $rel ? (string)@file_get_contents(dirname(__DIR__) . '/' . $rel) : '';
        exit;
    }
    if (!headers_sent()) { header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: public, max-age=120'); }
    if ($act === 'stats') {
        if ($c = sonic_cache_get('stats', 120)) $out = $c;
        else {
            $out = [
                'titles' => sonic_val('SELECT COUNT(*) c FROM biblio'),
                'copies' => sonic_val('SELECT COUNT(*) c FROM item'),
                'members' => sonic_val('SELECT COUNT(*) c FROM member'),
                'files' => sonic_val('SELECT COUNT(*) c FROM biblio_attachment'),
                'loans' => sonic_val('SELECT COUNT(*) c FROM loan WHERE is_lend=1 AND is_return=0'),
                'visits' => sonic_val('SELECT COUNT(*) c FROM visitor_log WHERE checkin_date >= CURDATE()'),
                'visits_total' => sonic_val('SELECT COUNT(*) c FROM visitor_log'),
            ];
            sonic_cache_put('stats', $out);
        }
    } elseif ($act === 'biblio') {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $total = sonic_val('SELECT COUNT(*) c FROM item WHERE biblio_id=' . $id);
        $lend = sonic_val('SELECT COUNT(*) c FROM loan l INNER JOIN item i ON l.item_code=i.item_code WHERE i.biblio_id=' . $id . ' AND l.is_lend=1 AND l.is_return=0');
        $out = ['total' => $total, 'loaned' => $lend, 'available' => max(0, $total - $lend)];
    } elseif ($act === 'map') {
        $d = sonic_map_data(); $x = $d['x'];
        $out = ['raw' => $d['raw'], 'parsed' => $x, 'embed' => !empty($x['ok']) ? sonic_map_embed($x) : '', 'dir' => !empty($x['ok']) ? sonic_map_dir($x) : ''];
    } elseif ($act === 'pack') {
        $root = dirname(__DIR__);
        $files = ['parts/sonic_patch.php', 'parts/sonic_map.config.php', 'assets/css/sonic-patch.css', 'assets/js/sonic-patch.js', 'tools/sonic_map_test.php'];
        $out = ['root' => $root, 'files' => [], 'css_probe' => sonic_asset_probe('assets/css/sonic-patch.css'), 'js_probe' => sonic_asset_probe('assets/js/sonic-patch.js')];
        foreach ($files as $f) $out['files'][$f] = is_file($root . '/' . $f);
    }
    echo json_encode($out);
    exit;
}

/* ---------------- tambal HTML keluaran ---------------- */
function sonic_asset_base($html) {
    if (preg_match('~(?:href|src)=["\']([^"\']*?/template/[^/"\']+/)assets/~i', $html, $m)) return $m[1];
    if (preg_match('~["\']([^"\']*?/template/[^/"\']+/)~i', $html, $m)) return $m[1];
    $tpl = basename(dirname(__DIR__));
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
    return $base . '/template/' . $tpl . '/';
}
function sonic_tag_attrs($tag, $x) {
    if (stripos($tag, 'data-sonic-map') !== false) return $tag;
    $add = ' data-sonic-map="1"';
    if ($x && !empty($x['ok'])) {
        if ($x['lat'] !== null) $add .= ' data-lat="' . $x['lat'] . '" data-lng="' . $x['lng'] . '"';
        if (!empty($x['fid'])) $add .= ' data-fid="' . htmlspecialchars($x['fid'], ENT_QUOTES) . '"';
        if (!empty($x['query'])) $add .= ' data-q="' . htmlspecialchars($x['query'], ENT_QUOTES) . '"';
        $add .= ' data-grade="' . $x['grade'] . '" data-z="' . $x['zoom'] . '"';
        $add .= ' data-overlay="' . (($x['lat'] !== null && empty($x['fid'])) ? '1' : '0') . '"';
        if (!empty($x['label'])) $add .= ' data-label="' . htmlspecialchars($x['label'], ENT_QUOTES) . '"';
    }
    if (stripos($tag, 'loading=') === false) $add .= ' loading="lazy"';
    if (stripos($tag, 'title=') === false) $add .= ' title="Peta lokasi perpustakaan"';
    if (preg_match('~class=["\']([^"\']*)["\']~i', $tag)) $tag = preg_replace('~class=["\']([^"\']*)["\']~i', 'class="$1 sp-mapframe"', $tag, 1);
    else $add .= ' class="sp-mapframe"';
    return preg_replace('~^<iframe~i', '<iframe' . $add, $tag, 1);
}
function sonic_patch_html($buf) {
    static $done = false;
    if ($done) return $buf;
    if (stripos($buf, '</body>') === false && stripos($buf, '</html>') === false) return $buf;
    if (stripos($buf, '<html') === false && stripos($buf, '<body') === false) return $buf;
    if (strpos($buf, 'sonic-patch-on') !== false) { $done = true; return $buf; }
    $done = true;

    $base = sonic_asset_base($buf);
    $ajax = ($_SERVER['SCRIPT_NAME'] ?? '/index.php') . '?sonic_ajax=';

    // SUMBER KEBENARAN: config dulu, apa adanya; baru setelan admin.
    $force = '';
    $cfgFile = __DIR__ . '/sonic_map.config.php';
    if (is_file($cfgFile)) { $v = include $cfgFile; if (is_string($v)) $force = trim($v); }
    $mapX = null; $exact = '';
    if ($force !== '' && preg_match('~^https?://~i', $force)) {
        if (preg_match('~!2d(-?\d+(?:\.\d+)?)!3d(-?\d+(?:\.\d+)?)~', $force, $mm)) {
            $mapX = ['ok' => true, 'lat' => (float)$mm[2], 'lng' => (float)$mm[1], 'zoom' => 17, 'grade' => 'pin', 'label' => '', 'query' => null, 'fid' => '', 'embed' => $force];
            if (preg_match('~!2s([^!&]+)~', $force, $nm)) $mapX['label'] = trim(urldecode(str_replace('+', ' ', $nm[1])));
            if (preg_match('~!1s(0x[0-9a-f]+:0x[0-9a-f]+)~i', $force, $fm)) $mapX['fid'] = $fm[1];
            $exact = $force; // embed dipakai apa adanya, tidak diturunkan
        } else {
            $mapX = sonic_map_norm($force);
            $exact = sonic_map_embed($mapX);
        }
    }
    if ($exact === '' || !$mapX) {
        $d = sonic_map_data(); $mapX = $d['x'];
        $exact = (!empty($mapX['ok']) && $mapX['grade'] === 'pin') ? sonic_map_embed($mapX) : '';
    }

    $buf = preg_replace_callback('~<iframe\b[^>]*>~i', function ($m) use ($mapX, $exact) {
        $tag = $m[0];
        if (!preg_match('~src=["\']([^"\']+)["\']~i', $tag, $sm)) return $tag;
        $src = html_entity_decode($sm[1], ENT_QUOTES, 'UTF-8');
        if (!preg_match('~google\.[a-z.]+/(maps|embed)|maps\.google\.~i', $src)) return $tag;
        if ($exact !== '') {
            $tag = preg_replace('~src=["\'][^"\']+["\']~i', 'src="' . htmlspecialchars($exact, ENT_QUOTES) . '"', $tag, 1);
            return sonic_tag_attrs($tag, $mapX);
        }
        $ix = sonic_maps_extract($src);
        if (!empty($ix['ok']) && $ix['grade'] !== 'center') {
            $tag = preg_replace('~src=["\'][^"\']+["\']~i', 'src="' . htmlspecialchars(sonic_map_embed($ix), ENT_QUOTES) . '"', $tag, 1);
            return sonic_tag_attrs($tag, $ix);
        }
        return sonic_tag_attrs($tag, $ix);
    }, $buf);

    $cfg = [
        'v' => SONIC_PATCH, 'base' => $base, 'ajax' => $ajax,
        'detail' => (isset($_GET['p']) && $_GET['p'] === 'show_detail'),
        'id' => isset($_GET['id']) ? (int)$_GET['id'] : 0,
        'map' => !empty($mapX['ok']) ? ['lat' => $mapX['lat'], 'lng' => $mapX['lng'], 'z' => isset($mapX['zoom']) ? $mapX['zoom'] : 17, 'grade' => $mapX['grade'], 'label' => isset($mapX['label']) ? $mapX['label'] : '', 'query' => isset($mapX['query']) ? $mapX['query'] : null, 'fid' => isset($mapX['fid']) ? $mapX['fid'] : ''] : null,
    ];
    $json = json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    $cssRel = sonic_asset_probe('assets/css/sonic-patch.css');
    $jsRel = sonic_asset_probe('assets/js/sonic-patch.js');
    $cssHref = $cssRel ? $base . $cssRel . '?v=' . SONIC_PATCH : $ajax . 'css';
    $jsHref = $jsRel ? $base . $jsRel . '?v=' . SONIC_PATCH : $ajax . 'js';
    $css = '<link rel="stylesheet" href="' . htmlspecialchars($cssHref, ENT_QUOTES) . '">';
    $sw = '<script>(function(){try{var v="' . SONIC_PATCH . '",k="sonic_sw_v";if(localStorage.getItem(k)===v)return;localStorage.setItem(k,v);var done=function(){location.reload();};if("serviceWorker" in navigator){navigator.serviceWorker.getRegistrations().then(function(rs){return Promise.all(rs.map(function(r){return r.unregister();}));}).then(function(){return caches.keys();}).then(function(ks){return Promise.all(ks.map(function(c){return caches.delete(c);}));}).then(done,done);}else{done();}}catch(e){}})();</script>';
    $js = '<script>window.SONIC_PATCH=' . $json . ';</script>' . $sw . '<script defer src="' . htmlspecialchars($jsHref, ENT_QUOTES) . '"></script>';

    if (stripos($buf, '</head>') !== false) $buf = preg_replace_callback('~</head>~i', function () use ($css) { return $css . '</head>'; }, $buf, 1);
    else $buf = $css . $buf;
    if (stripos($buf, '</body>') !== false) $buf = preg_replace_callback('~</body>~i', function () use ($js) { return $js . '</body>'; }, $buf, 1);
    else $buf .= $js;

    $buf = preg_replace_callback('~<body\b([^>]*)>~i', function ($m) {
        $a = $m[1];
        if (preg_match('~class=["\']([^"\']*)["\']~i', $a)) $a = preg_replace('~class=["\']([^"\']*)["\']~i', 'class="$1 sonic-patch-on"', $a, 1);
        else $a .= ' class="sonic-patch-on"';
        return '<body' . $a . '>';
    }, $buf, 1);
    return $buf;
}
if (!defined('SONIC_PATCH_STANDALONE') && PHP_SAPI !== 'cli' && !isset($_GET['sonic_ajax'])) {
    ob_start('sonic_patch_html');
}