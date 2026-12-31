<?php
# @Filename: _hours.php (SONIC BATCH 14 — SONIC Hours: jam layanan + status Buka/Tutup live)
# Additif: pola B12 (self-contained, inline style+script, toggle Kustomisasi, API wrapper).
if (!defined('INDEX_AUTH')) { die('can not access this file directly'); }
require_once __DIR__ . '/_security.php';

if (!function_exists('sonic_hours_parse_range')) {
    /** "08:00-16:00" -> [480,960] menit; "24jam"/"24h" -> [0,1440]; tidak valid -> null. */
    function sonic_hours_parse_range($s) {
        $s = strtolower(trim((string)$s));
        if ($s === '') return null;
        if (in_array($s, ['24jam', '24h', '24', '00:00-24:00'], true)) return [0, 1440];
        if (in_array($s, ['tutup', 'closed', 'libur', '-', 'x'], true)) return null;
        if (!preg_match('/^(\d{1,2})[:.](\d{2})\s*[-–]\s*(\d{1,2})[:.](\d{2})$/u', $s, $m)) return null;
        $a = (int)$m[1] * 60 + (int)$m[2];
        $b = (int)$m[3] * 60 + (int)$m[4];
        if ($a < 0 || $a > 1439 || $b < 1 || $b > 1440 || $b <= $a) return null;
        return [$a, $b];
    }
}
if (!function_exists('sonic_hours_data')) {
    /** Sumber tunggal jam layanan: Kustomisasi sonic_hours_* (Senin..Minggu, libur, catatan). */
    function sonic_hours_data() {
        global $sysconf;
        $is_id = substr((string)($sysconf['default_lang'] ?? 'id'), 0, 2) === 'id';
        $labels = $is_id
            ? ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu']
            : ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $def = '08:00-16:00||08:00-16:00||08:00-16:00||08:00-16:00||08:00-16:00||09:00-13:00||tutup';
        $raw = trim((string)($sysconf['template']['sonic_hours_week'] ?? ''));
        $lines = $raw !== '' ? array_values(array_filter(array_map('trim', preg_split('/\|\||[\r\n]+/', $raw)))) : explode('||', $def);
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $line = (string)($lines[$i] ?? 'tutup');
            if (strpos($line, '|') !== false) { $p = explode('|', $line); $line = trim(end($p)); }
            elseif (preg_match('/^[A-Za-z][A-Za-z .]*:\s*(.+)$/u', $line, $m)) { $line = trim($m[1]); }
            $ranges = [];
            foreach (explode(',', $line) as $chunk) {
                $r = sonic_hours_parse_range($chunk);
                if ($r) $ranges[] = $r;
            }
            usort($ranges, fn($a, $b) => $a[0] <=> $b[0]);
            $days[] = ['label' => $labels[$i], 'ranges' => $ranges, 'raw' => $line];
        }
        $hraw = trim((string)($sysconf['template']['sonic_hours_holidays'] ?? ''));
        $holidays = [];
        if ($hraw !== '') {
            foreach (preg_split('/\|\||[\r\n]+/', $hraw) as $h) {
                $h = trim($h);
                if ($h === '') continue;
                $label = '';
                if (strpos($h, '|') !== false) { [$h, $label] = array_map('trim', explode('|', $h, 2)); }
                if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $h, $m)) {
                    $holidays[] = ['date' => $h, 'md' => $m[2] . '-' . $m[3], 'recurring' => false, 'label' => $label];
                } elseif (preg_match('/^(\d{2})-(\d{2})$/', $h, $m)) {
                    $holidays[] = ['date' => '', 'md' => $m[1] . '-' . $m[2], 'recurring' => true, 'label' => $label];
                }
            }
        }
        $now = time();
        $dow = (int)date('N', $now) - 1;
        $mins = (int)date('G', $now) * 60 + (int)date('i', $now);
        $ymd = date('Y-m-d', $now); $md = date('m-d', $now);
        $isHoliday = false; $holidayLabel = '';
        foreach ($holidays as $h) {
            if ((!$h['recurring'] && $h['date'] === $ymd) || ($h['recurring'] && $h['md'] === $md)) {
                $isHoliday = true; $holidayLabel = $h['label']; break;
            }
        }
        $open = false; $until = null;
        if (!$isHoliday) {
            foreach ($days[$dow]['ranges'] as $r) {
                if ($mins >= $r[0] && $mins < $r[1]) {
                    $open = true;
                    $until = strtotime(date('Y-m-d', $now)) + $r[1] * 60;
                    break;
                }
            }
        }
        $next = null;
        if (!$open) {
            for ($off = 0; $off < 8; $off++) {
                $ts = strtotime('+' . $off . ' day', $now);
                $di = (int)date('N', $ts) - 1;
                $dYmd = date('Y-m-d', $ts); $dMd = date('m-d', $ts);
                $hol = false;
                foreach ($holidays as $h) {
                    if ((!$h['recurring'] && $h['date'] === $dYmd) || ($h['recurring'] && $h['md'] === $dMd)) { $hol = true; break; }
                }
                if ($hol) continue;
                $dayStart = strtotime($dYmd);
                foreach ($days[$di]['ranges'] as $r) {
                    $startTs = $dayStart + $r[0] * 60;
                    if ($startTs > $now) { $next = $startTs; break 2; }
                }
            }
        }
        return [
            'days' => $days,
            'holidays' => $holidays,
            'note' => trim((string)($sysconf['template']['sonic_hours_note'] ?? '')),
            'now' => $now, 'today' => $dow,
            'status' => ['open' => $open, 'holiday' => $isHoliday, 'holiday_label' => $holidayLabel, 'until' => $until, 'next' => $next],
            'is_id' => $is_id,
        ];
    }
}
if (defined('SONIC_HOURS_API')) return;
if ((int)($sysconf['template']['sonic_hours'] ?? 1) !== 1) return;

$H = sonic_hours_data();
$fmt = function ($m) { return sprintf('%02d:%02d', intdiv((int)$m, 60), (int)$m % 60); };
$dayText = function ($d) use ($fmt) {
    if (!$d['ranges']) return 'Tutup';
    return implode(', ', array_map(fn($r) => $fmt($r[0]) . '–' . $fmt($r[1]), $d['ranges']));
};
$st = $H['status'];
$kind = $st['holiday'] ? 'holiday' : ($st['open'] ? 'open' : 'closed');
$badge = $st['holiday'] ? 'LIBUR' : ($st['open'] ? 'BUKA' : 'TUTUP');
$todayTxt = $dayText($H['days'][$H['today']]);
$scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$ldDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$spec = [];
foreach ($H['days'] as $i => $d) {
    foreach ($d['ranges'] as $r) {
        $spec[] = ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => 'https://schema.org/' . $ldDays[$i],
                   'opens' => $fmt($r[0]), 'closes' => $fmt(min(1439, $r[1]))];
    }
}
$ld = ['@context' => 'https://schema.org', '@type' => 'Library',
       'name' => (string)($sysconf['library_name'] ?? 'Perpustakaan'),
       'url' => $scheme . '://' . sonic_host() . (defined('SWB') ? SWB : '/')];
if ($spec) $ld['openingHoursSpecification'] = $spec;
?>
<section class="sonic-hours" id="sonicHours" aria-label="<?= $H['is_id'] ? 'Jam layanan perpustakaan' : 'Library service hours' ?>">
  <div class="sonic-container sh-inner">
    <div class="sh-now">
      <span class="sh-pill sh-<?= $kind ?>" id="shPill"><i class="fas <?= $kind === 'open' ? 'fa-door-open' : ($kind === 'holiday' ? 'fa-calendar-times' : 'fa-door-closed') ?>" aria-hidden="true"></i> <b id="shBadge"><?= $badge ?></b></span>
      <div class="sh-now-txt">
        <strong id="shHeadline"><?= $st['holiday'] ? ($H['is_id'] ? 'Hari ini libur' : 'Closed today (holiday)') . ($st['holiday_label'] !== '' ? ' — ' . htmlspecialchars($st['holiday_label']) : '') : ($st['open'] ? ($H['is_id'] ? 'Sedang melayani' : 'Now serving') : ($H['is_id'] ? 'Di luar jam layanan' : 'Outside service hours')) ?></strong>
        <span id="shCountdown" class="sh-count"></span>
      </div>
      <span class="sh-today"><i class="far fa-clock" aria-hidden="true"></i> <?= htmlspecialchars($H['days'][$H['today']]['label']) ?>: <b id="shToday"><?= htmlspecialchars($todayTxt) ?></b></span>
      <button type="button" class="sh-toggle" id="shToggle" aria-expanded="false" aria-controls="shWeek"><i class="fas fa-calendar-week" aria-hidden="true"></i> <?= $H['is_id'] ? 'Jam minggu ini' : 'This week' ?> <i class="fas fa-chevron-down sh-caret" aria-hidden="true"></i></button>
    </div>
    <div class="sh-week" id="shWeek" hidden>
      <div class="sh-grid">
        <?php foreach ($H['days'] as $i => $d): ?>
        <div class="sh-day<?= $i === $H['today'] ? ' today' : '' ?>">
          <span class="sh-day-name"><?= htmlspecialchars($d['label']) ?></span>
          <span class="sh-day-time"><?= htmlspecialchars($dayText($d)) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <?php if ($H['holidays']): ?>
      <div class="sh-holidays">
        <span class="sh-hol-title"><i class="fas fa-calendar-times" aria-hidden="true"></i> <?= $H['is_id'] ? 'Tanggal libur' : 'Holidays' ?>:</span>
        <?php foreach (array_slice($H['holidays'], 0, 12) as $h): ?>
        <span class="sh-hol"><?= htmlspecialchars($h['recurring'] ? $h['md'] : $h['date']) ?><?= $h['label'] !== '' ? ' · ' . htmlspecialchars($h['label']) : '' ?></span>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <?php if ($H['note'] !== ''): ?><p class="sh-note"><i class="fas fa-info-circle" aria-hidden="true"></i> <?= htmlspecialchars($H['note']) ?></p><?php endif; ?>
    </div>
  </div>
</section>
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) ?></script>
<style>
.sonic-hours{--sh-line:rgba(255,255,255,.12);--sh-surf:rgba(255,255,255,.05);position:relative;border-bottom:1px solid var(--sh-line);background:var(--sh-surf)}
html[data-theme="light"] .sonic-hours{--sh-surf:#ffffff;--sh-line:rgba(10,60,70,.12)}
.sh-inner{padding:.65rem 1.5rem}
.sh-now{display:flex;flex-wrap:wrap;align-items:center;gap:.6rem 1.1rem}
.sh-pill{display:inline-flex;align-items:center;gap:.4rem;font-size:.72rem;font-weight:800;letter-spacing:.12em;padding:.34rem .8rem;border-radius:999px;border:1px solid}
.sh-pill.sh-open{color:var(--sonic-success);border-color:var(--sonic-success);background:rgba(36,113,45,.1)}
.sh-pill.sh-closed{color:var(--sonic-danger);border-color:var(--sonic-danger);background:rgba(194,42,74,.08)}
.sh-pill.sh-holiday{color:var(--sonic-plasma);border-color:var(--sonic-plasma);background:rgba(255,150,0,.1)}
.sh-now-txt{display:flex;flex-direction:column;gap:.1rem;min-width:150px}
.sh-now-txt strong{font-size:.86rem;color:var(--sonic-text)}
.sh-count{font-size:.74rem;color:var(--sonic-muted)}
.sh-today{font-size:.78rem;color:var(--sonic-muted)}
.sh-today b{color:var(--sonic-text)}
.sh-today i{color:var(--sonic-neon)}
.sh-toggle{margin-left:auto;display:inline-flex;align-items:center;gap:.45rem;font-size:.74rem;font-weight:700;color:var(--sonic-neon);background:transparent;border:1px solid var(--glass-border);border-radius:999px;padding:.36rem .85rem;cursor:pointer;transition:background .2s}
.sh-toggle:hover{background:rgba(44,131,160,.1)}
.sh-caret{transition:transform .25s}
.sh-toggle[aria-expanded="true"] .sh-caret{transform:rotate(180deg)}
.sh-week{margin-top:.7rem}
.sh-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:.5rem}
.sh-day{border:1px solid var(--sh-line);border-radius:10px;padding:.5rem .6rem;display:flex;flex-direction:column;gap:.2rem;background:var(--sh-surf)}
.sh-day.today{border-color:var(--sonic-neon);box-shadow:0 0 0 1px var(--sonic-neon) inset}
.sh-day-name{font-size:.68rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--sonic-muted)}
.sh-day.today .sh-day-name{color:var(--sonic-neon)}
.sh-day-time{font-size:.78rem;color:var(--sonic-text)}
.sh-holidays{display:flex;flex-wrap:wrap;align-items:center;gap:.4rem;margin-top:.6rem}
.sh-hol-title{font-size:.72rem;font-weight:700;color:var(--sonic-muted)}
.sh-hol{font-size:.7rem;color:var(--sonic-plasma);border:1px solid rgba(255,150,0,.4);border-radius:999px;padding:.18rem .6rem}
.sh-note{margin:.55rem 0 0;font-size:.74rem;color:var(--sonic-muted)}
.sh-note i{color:var(--sonic-neon)}
.sh-mini{display:inline-flex;align-items:center;gap:.35rem;font-size:.66rem;font-weight:800;letter-spacing:.1em;padding:.22rem .6rem;border-radius:999px;border:1px solid;white-space:nowrap}
.sh-mini.sh-open{color:var(--sonic-success);border-color:var(--sonic-success)}
.sh-mini.sh-closed{color:var(--sonic-danger);border-color:var(--sonic-danger)}
.sh-mini.sh-holiday{color:var(--sonic-plasma);border-color:var(--sonic-plasma)}
@media (max-width:900px){.sh-grid{grid-template-columns:repeat(4,1fr)}}
@media (max-width:560px){.sh-grid{grid-template-columns:repeat(2,1fr)}.sh-toggle{margin-left:0}.sh-mini-nav-li{display:none}}
@media (prefers-reduced-motion:reduce){.sh-caret{transition:none}}
</style>
<script>
(function(){
  var sec=document.getElementById('sonicHours'); if(!sec) return;
  var D=<?= json_encode($H, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
  var IS_ID=D.is_id, drift=(D.now*1000)-Date.now();
  var L=IS_ID?{open:'BUKA',closed:'TUTUP',holiday:'LIBUR',serving:'Sedang melayani',out:'Di luar jam layanan',hol:'Hari ini libur',closesIn:'tutup dalam',opensIn:'buka dalam',at:'pukul',tomorrow:'besok',week:'Jam minggu ini'}
             :{open:'OPEN',closed:'CLOSED',holiday:'HOLIDAY',serving:'Now serving',out:'Outside service hours',hol:'Closed today (holiday)',closesIn:'closes in',opensIn:'opens in',at:'at',tomorrow:'tomorrow',week:'This week'};
  function now(){return new Date(Date.now()+drift);}
  function fmtDur(ms){var m=Math.max(0,Math.round(ms/60000)),h=Math.floor(m/60);m=m%60;
    return h>0?(h+(IS_ID?' j ':' h ')+m+(IS_ID?' mnt':' min')):(m+(IS_ID?' mnt':' min'));}
  function fmtTs(ts){var d=new Date(ts*1000),p=function(n){return String(n).padStart(2,'0')};return p(d.getHours())+':'+p(d.getMinutes());}
  function holidayOn(d){var ymd=d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0');
    var md=ymd.slice(5);
    for(var i=0;i<D.holidays.length;i++){var h=D.holidays[i];
      if((!h.recurring&&h.date===ymd)||(h.recurring&&h.md===md))return h;}
    return null;}
  function status(){
    var d=now(),di=(d.getDay()+6)%7,mins=d.getHours()*60+d.getMinutes(),hol=holidayOn(d);
    if(hol)return{kind:'holiday',label:hol.label||'',next:nextOpen(d)};
    var rs=D.days[di].ranges;
    for(var i=0;i<rs.length;i++){if(mins>=rs[i][0]&&mins<rs[i][1]){
      var until=new Date(d);until.setHours(0,rs[i][1],0,0);
      return{kind:'open',until:until.getTime()};}}
    return{kind:'closed',next:nextOpen(d)};}
  function nextOpen(d){
    for(var off=0;off<8;off++){
      var t=new Date(d);t.setDate(t.getDate()+off);
      var idx=(t.getDay()+6)%7;
      if(holidayOn(t))continue;
      var rs=D.days[idx].ranges;
      for(var i=0;i<rs.length;i++){
        var s=new Date(t);s.setHours(0,rs[i][0],0,0);
        if(s.getTime()>d.getTime())return s.getTime();}}
    return null;}
  var pill=document.getElementById('shPill'),
      head=document.getElementById('shHeadline'),count=document.getElementById('shCountdown');
  var minis=[];
  function paint(){
    var s=status(),d=now();
    var txt=s.kind==='open'?L.open:(s.kind==='holiday'?L.holiday:L.closed);
    var icon=s.kind==='open'?'fa-door-open':(s.kind==='holiday'?'fa-calendar-times':'fa-door-closed');
    if(pill){pill.className='sh-pill sh-'+s.kind;pill.innerHTML='<i class="fas '+icon+'" aria-hidden="true"></i> <b>'+txt+'</b>';}
    if(head)head.textContent=s.kind==='open'?L.serving:(s.kind==='holiday'?(L.hol+(s.label?' — '+s.label:'')):L.out);
    if(count){
      if(s.kind==='open'&&s.until){count.textContent=L.closesIn+' '+fmtDur(s.until-d.getTime())+' ('+L.at+' '+fmtTs(s.until/1000)+')';}
      else if(s.next){var nd=new Date(s.next),sameDay=nd.toDateString()===d.toDateString();
        count.textContent=L.opensIn+' '+fmtDur(s.next-d.getTime())+' — '+(sameDay?L.at+' '+fmtTs(s.next/1000):L.tomorrow+' '+fmtTs(s.next/1000));}
      else count.textContent='';}
    minis.forEach(function(m){if(m&&m.el){m.el.className=m.base+' sh-'+s.kind;m.el.innerHTML='<i class="fas '+icon+'" aria-hidden="true"></i> '+txt;}});
  }
  var tg=document.getElementById('shToggle'),wk=document.getElementById('shWeek');
  if(tg&&wk)tg.addEventListener('click',function(){var open=wk.hidden;wk.hidden=!open;tg.setAttribute('aria-expanded',String(open));});
  var spLeft=document.querySelector('#sonicPulse .sp-left');
  if(spLeft){var mp=document.createElement('span');mp.className='sh-mini';spLeft.appendChild(mp);minis.push({el:mp,base:'sh-mini'});}
  var a11y=document.querySelector('.sonic-a11y-bar');
  if(a11y&&a11y.parentNode){var li=document.createElement('li');li.className='sonic-nav-protected sh-mini-nav-li';
    var mn=document.createElement('span');mn.className='sh-mini';li.appendChild(mn);a11y.parentNode.insertBefore(li,a11y);minis.push({el:mn,base:'sh-mini'});}
  paint();setInterval(paint,30000);
  document.addEventListener('visibilitychange',function(){if(!document.hidden)paint();});
  window.SONIC_CMD_EXT=window.SONIC_CMD_EXT||[];
  window.SONIC_CMD_EXT.push({kind:'cmd',icon:'fa-clock',label:IS_ID?'Jam Layanan Perpustakaan':'Library Service Hours',run:function(){
    var t=document.getElementById('sonicHours');
    if(t){t.scrollIntoView({behavior:'smooth',block:'center'});}else{location.href='index.php#sonicHours';}
  }});
})();
</script>