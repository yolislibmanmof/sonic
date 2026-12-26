<?php
/**
 * SONIC · Uji Presisi Peta — tempel tautan apa pun, lihat pin yang sebenarnya.
 * Akses: /template/sonic/tools/sonic_map_test.php  (mandiri, tanpa memuat SLiMS)
 */
define('SONIC_PATCH_STANDALONE', 1);
require_once dirname(__DIR__) . '/parts/sonic_patch.php';
if (!empty($_GET['fresh'])) $GLOBALS['SONIC_FRESH'] = 1;

$u = isset($_REQUEST['u']) ? trim((string)$_REQUEST['u']) : '';
$x = $u !== '' ? sonic_maps_extract($u) : null;
$embed = ($x && $x['ok']) ? sonic_map_embed($x) : '';
$grade = $x && $x['ok'] ? $x['grade'] : '';
$badge = ['pin' => ['PRESISI', '#1fbf7f'], 'place' => ['SESUAI NAMA', '#ffb020'], 'center' => ['PERKIRAAN', '#ff5d47']][$grade] ?? null;
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>SONIC · Uji Presisi Peta</title>
<style>
:root{--t9:#06333a;--t7:#0b4f55;--t5:#0e6b72;--t3:#2fa3ad;--am:#ffb020;--am6:#e08900;--bg:#eef4f5;--sf:#fff;--ink:#123138;--mut:#48656d;--ln:#d8e5e8}
*{box-sizing:border-box}body{margin:0;font:15px/1.55 system-ui,Segoe UI,sans-serif;background:linear-gradient(160deg,var(--bg),#dfecee);color:var(--ink);min-height:100vh}
::selection{background:var(--am);color:#241a00}
::-webkit-scrollbar{width:10px}::-webkit-scrollbar-thumb{background:linear-gradient(var(--t5),var(--t7));border-radius:8px;border:2px solid var(--bg)}
header{background:linear-gradient(135deg,var(--t9),var(--t5) 70%,#128089);color:#ecf7f8;padding:1.4rem 1.2rem;border-bottom:3px solid var(--am)}
header h1{margin:0;font-size:1.2rem}header p{margin:.3rem 0 0;font-size:.8rem;color:#bfe0e4}
main{max-width:880px;margin:0 auto;padding:1.4rem 1rem 3rem}
.card{background:var(--sf);border:1px solid var(--ln);border-radius:16px;padding:1.2rem;box-shadow:0 10px 30px -12px rgba(6,51,58,.25);margin-bottom:1.1rem}
textarea{width:100%;min-height:96px;font:13px/1.5 ui-monospace,Consolas,monospace;padding:.7rem;border:1px solid var(--ln);border-radius:11px;background:var(--bg);color:var(--ink);resize:vertical}
textarea:focus{outline:2px solid var(--am)}
.row{display:flex;gap:.6rem;flex-wrap:wrap;align-items:center;margin-top:.8rem}
button,.btn{display:inline-flex;align-items:center;gap:.45rem;font:600 .84rem system-ui;padding:.6rem 1rem;border-radius:11px;border:1px solid transparent;cursor:pointer;text-decoration:none;transition:transform .15s}
button:hover,.btn:hover{transform:translateY(-1px)}
.b-am{background:linear-gradient(135deg,var(--am),var(--am6));color:#241a00}
.b-gh{background:rgba(14,107,114,.08);color:var(--t7);border-color:rgba(14,107,114,.28)}
.badge{font:700 .68rem system-ui;letter-spacing:.1em;color:#04262b;padding:.35rem .6rem;border-radius:999px}
.kv{display:grid;grid-template-columns:150px 1fr;gap:.35rem .8rem;font-size:.86rem;margin:.8rem 0}
.kv b{color:var(--mut);font-weight:600;font-size:.72rem;letter-spacing:.08em;text-transform:uppercase;padding-top:.15rem}
.mono{font-family:ui-monospace,Consolas,monospace}
iframe{width:100%;height:380px;border:0;border-radius:12px}
.frame{padding:6px;border-radius:16px;background:linear-gradient(135deg,var(--t7),var(--t3) 45%,var(--am))}
input[readonly]{width:100%;font:12px ui-monospace,monospace;padding:.55rem;border:1px solid var(--ln);border-radius:9px;background:var(--bg);color:var(--ink)}
small{color:var(--mut)}.ex{font-size:.74rem;color:var(--t5);cursor:pointer;text-decoration:underline dotted}
label{font-size:.8rem;color:var(--mut);display:inline-flex;gap:.4rem;align-items:center}
</style></head><body>
<header><h1>SONIC · Uji Presisi Peta</h1><p>Tempel tautan pendek, URL panjang, iframe embed, koordinat, atau nama tempat — parser memilih pin tempat, bukan pusat kamera.</p></header>
<main>
<div class="card">
<form method="get">
<textarea name="u" placeholder="Contoh: https://maps.app.goo.gl/…  ·  https://www.google.com/maps/place/…!3d-8.80311!4d121.65772…  ·  -8.80311, 121.65772  ·  <iframe src=…>"><?= h($u) ?></textarea>
<div class="row">
<button class="b-am" type="submit">Periksa titik</button>
<label><input type="checkbox" name="fresh" value="1" <?= !empty($_GET['fresh']) ? 'checked' : '' ?>> Segarkan (abaikan cache)</label>
<span class="ex" onclick="document.querySelector('textarea').value='https://www.google.com/maps/place/Perpustakaan/@-8.80350,121.65520,17z/data=!4m6!3m5!1s0x2db4b1:0x99!8m2!3d-8.80311!4d121.65772'">contoh: kamera ≠ pin</span>
<span class="ex" onclick="document.querySelector('textarea').value='-8.80311, 121.65772'">contoh: koordinat</span>
</div>
</form>
</div>
<?php if ($x): ?>
<div class="card">
<?php if ($x['ok']): ?>
<div class="row" style="margin:0 0 .4rem"><span class="badge" style="background:<?= $badge[1] ?>"><?= $badge[0] ?></span><small><?= h($x['source']) ?></small></div>
<div class="kv">
<b>Latitude</b><span class="mono"><?= $x['lat'] !== null ? h($x['lat']) : '— (mengikuti nama tempat)' ?></span>
<b>Longitude</b><span class="mono"><?= $x['lng'] !== null ? h($x['lng']) : '—' ?></span>
<b>Zoom</b><span class="mono"><?= (int)$x['zoom'] ?></span>
<b>Label</b><span><?= h($x['label'] ?: '—') ?></span>
<b>Embed final</b><span><input readonly value="<?= h($embed) ?>" onclick="this.select();navigator.clipboard&&navigator.clipboard.writeText(this.value)"></span>
</div>
<div class="row" style="margin-bottom:.9rem">
<a class="btn b-am" target="_blank" rel="noopener" href="<?= h(sonic_map_dir($x)) ?>">Petunjuk Arah</a>
<a class="btn b-gh" target="_blank" rel="noopener" href="<?= h(sonic_map_open($x)) ?>">Buka di Google Maps</a>
</div>
<div class="frame"><iframe src="<?= h($embed) ?>" loading="lazy" title="Pratinjau titik"></iframe></div>
<?php else: ?>
<p><span class="badge" style="background:#ff5d47">BELUM TERBACA</span> <small>Tempel tautan Google Maps yang lengkap, atau koordinat "lat, lng".</small></p>
<?php endif; ?>
</div>
<?php endif; ?>
<div class="card"><small><b>Urutan prioritas parser:</b> pin tempat <span class="mono">!3d/!4d</span> → koordinat di jalur/parameter → nama tempat (<span class="mono">q</span> / <span class="mono">!2s</span>) → pusat kamera <span class="mono">@</span> (perkiraan). Tautan pendek ditelusuri sampai URL penuh, hasilnya dicache 30 hari.</small></div>
</main></body></html>