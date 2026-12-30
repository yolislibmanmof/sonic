<?php
# @Filename: _reading-year.php (SONIC — Tahun Membaca Saya: heatmap pinjaman/kunjungan per hari)
if (!defined('INDEX_AUTH')) { die('can not access this file directly'); }
require_once __DIR__ . '/_security.php';
if ((int)($sysconf['template']['sonic_reading_year'] ?? 1) !== 1) return;
if (!class_exists('utility') || !utility::isMemberLogin()) return;
global $dbs, $sysconf;
$mid = $dbs->real_escape_string((string)$_SESSION['mid']);
$curY = (int)date('Y');
$minY = $curY - 2;
$start = $minY . '-01-01';
$HY = sonic_cache('sonic_reading_year_' . md5($mid), 300, function () use ($dbs, $mid, $start) {
    $loans = []; $visits = [];
    try {
        $q = $dbs->query("SELECT DATE(loan_date) d, COUNT(*) c FROM loan WHERE member_id='{$mid}' AND loan_date>='{$start}' GROUP BY DATE(loan_date)");
        if ($q) while ($r = $q->fetch_assoc()) $loans[(string)$r['d']] = (int)$r['c'];
        $q = $dbs->query("SELECT DATE(checkin_date) d, COUNT(*) c FROM visitor_count WHERE member_id='{$mid}' AND checkin_date>='{$start}' GROUP BY DATE(checkin_date)");
        if ($q) while ($r = $q->fetch_assoc()) $visits[(string)$r['d']] = (int)$r['c'];
    } catch (Throwable $e) {}
    return ['loans' => $loans, 'visits' => $visits];
});
$HY['years'] = range($minY, $curY);
$HY['current'] = $curY;
$HY['name'] = (string)($_SESSION['m_name'] ?? 'Pembaca');
?>
<section class="sonic-hy" id="sonicReadingYear" aria-label="Tahun membaca saya">
  <div class="sonic-container hy-inner">
    <div class="hy-head">
      <div>
        <span class="hy-eyebrow"><i class="fas fa-calendar-check" aria-hidden="true"></i> Rekap pribadi</span>
        <h3 class="hy-title">Tahun Membaca <?= htmlspecialchars($HY['name'], ENT_QUOTES) ?></h3>
        <p class="hy-sub">Setiap kotak = satu hari. Semakin hangat warnanya, semakin banyak aktivitas.</p>
      </div>
      <div class="hy-controls" role="group" aria-label="Kontrol heatmap">
        <button type="button" class="hy-btn" id="hyPrev" aria-label="Tahun sebelumnya"><i class="fas fa-chevron-left"></i></button>
        <span class="hy-year" id="hyYear"><?= $curY ?></span>
        <button type="button" class="hy-btn" id="hyNext" aria-label="Tahun berikutnya"><i class="fas fa-chevron-right"></i></button>
        <select class="hy-select" id="hyMetric" aria-label="Jenis aktivitas">
          <option value="loans">Pinjaman</option>
          <option value="visits">Kunjungan</option>
        </select>
        <button type="button" class="hy-btn hy-wide" id="hyNow">Tahun ini</button>
        <button type="button" class="hy-btn hy-wide hy-amber" id="hyPng"><i class="fas fa-download"></i> PNG</button>
      </div>
    </div>
    <div class="hy-stats" id="hyStats"></div>
    <div class="hy-scroll">
      <div class="hy-months" id="hyMonths"></div>
      <div class="hy-body">
        <div class="hy-days"><span>Sen</span><span>Rab</span><span>Jum</span></div>
        <div class="hy-grid" id="hyGrid"></div>
      </div>
    </div>
    <div class="hy-legend"><span>Sedikit</span><i data-l="0"></i><i data-l="1"></i><i data-l="2"></i><i data-l="3"></i><i data-l="4"></i><span>Banyak</span></div>
  </div>
  <div class="hy-tip" id="hyTip" role="tooltip" hidden></div>
</section>
<style>
.sonic-hy{--hy-ink:var(--sonic-text,#eaf6f7);--hy-mut:var(--sonic-muted,#9fc2c7);--hy-surf:rgba(255,255,255,.05);--hy-line:rgba(255,255,255,.12);--hy-l0:rgba(255,255,255,.07);--hy-l1:hsl(190 60% 78%);--hy-l2:hsl(190 72% 58%);--hy-l3:hsl(172 76% 42%);--hy-l4:hsl(38 96% 55%);position:relative;padding:2.4rem 0;border-block:1px solid var(--hy-line);background:var(--hy-surf)}
html[data-theme="light"] .sonic-hy{--hy-surf:#ffffff;--hy-line:rgba(10,60,70,.12);--hy-l0:rgba(10,60,70,.08);--hy-l1:hsl(190 62% 82%);--hy-l2:hsl(190 72% 60%);--hy-l3:hsl(172 76% 40%);--hy-l4:hsl(38 96% 52%)}
.hy-inner{position:relative}
.hy-head{display:flex;flex-wrap:wrap;gap:1rem;align-items:flex-end;justify-content:space-between;margin-bottom:1.1rem}
.hy-eyebrow{display:inline-flex;gap:.4rem;align-items:center;font-size:.66rem;font-weight:800;letter-spacing:.16em;text-transform:uppercase;color:hsl(190 75% 45%)}
.hy-title{font-size:1.35rem;font-weight:800;color:var(--hy-ink);margin:.35rem 0 .2rem}
.hy-sub{font-size:.8rem;color:var(--hy-mut)}
.hy-controls{display:flex;align-items:center;gap:.45rem;flex-wrap:wrap}
.hy-btn{display:inline-flex;align-items:center;justify-content:center;gap:.4rem;min-width:34px;height:34px;padding:0 .6rem;border-radius:9px;border:1px solid var(--hy-line);background:transparent;color:var(--hy-ink);cursor:pointer;font-size:.8rem;font-weight:700;transition:transform .2s,border-color .2s,background .2s}
.hy-btn:hover{transform:translateY(-2px);border-color:hsl(190 80% 50% / .7)}
.hy-btn:disabled{opacity:.35;cursor:not-allowed;transform:none}
.hy-amber{background:linear-gradient(135deg,hsl(38 96% 55%),hsl(25 96% 52%));color:#241a00;border-color:transparent}
.hy-year{font:800 1rem/1 ui-monospace,Consolas,monospace;color:var(--hy-ink);min-width:52px;text-align:center}
.hy-select{height:34px;border-radius:9px;border:1px solid var(--hy-line);background:var(--hy-surf);color:var(--hy-ink);font-size:.8rem;padding:0 .5rem;cursor:pointer}
.hy-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:.7rem;margin-bottom:1.1rem}
.hy-stat{background:var(--hy-surf);border:1px solid var(--hy-line);border-radius:12px;padding:.7rem .9rem}
.hy-stat b{display:block;font-size:1.25rem;font-weight:800;color:var(--hy-ink)}
.hy-stat span{font-size:.7rem;color:var(--hy-mut)}
.hy-stat i{color:hsl(38 96% 55%);margin-right:.3rem}
.hy-scroll{overflow-x:auto;padding-bottom:.5rem;scrollbar-width:thin;scrollbar-color:hsl(190 70% 45%) rgba(120,140,150,.18)}
.hy-scroll::-webkit-scrollbar{height:8px}
.hy-scroll::-webkit-scrollbar-track{background:rgba(120,140,150,.18);border-radius:99px}
.hy-scroll::-webkit-scrollbar-thumb{background:linear-gradient(90deg,#2fa3ad,#ffb020);border-radius:99px}
.hy-months{display:grid;grid-auto-flow:column;grid-auto-columns:15px;gap:3px;margin-left:34px;margin-bottom:4px;font-size:.62rem;color:var(--hy-mut);height:14px}
.hy-body{display:flex;gap:6px}
.hy-days{display:grid;grid-template-rows:repeat(7,12px);gap:3px;font-size:.6rem;color:var(--hy-mut);width:28px}
.hy-days span:nth-child(1){grid-row:2}.hy-days span:nth-child(2){grid-row:4}.hy-days span:nth-child(3){grid-row:6}
.hy-grid{display:grid;grid-auto-flow:column;grid-template-rows:repeat(7,12px);grid-auto-columns:12px;gap:3px}
.hy-cell{width:12px;height:12px;border-radius:3px;background:var(--hy-l0);transition:transform .15s,outline-color .15s;outline:1px solid transparent}
.hy-cell[data-l="1"]{background:var(--hy-l1)}.hy-cell[data-l="2"]{background:var(--hy-l2)}
.hy-cell[data-l="3"]{background:var(--hy-l3)}.hy-cell[data-l="4"]{background:var(--hy-l4)}
.hy-cell:hover{transform:scale(1.35);outline-color:var(--hy-ink)}
.hy-cell.future{opacity:.25}
.hy-legend{display:flex;align-items:center;gap:4px;justify-content:flex-end;margin-top:.6rem;font-size:.66rem;color:var(--hy-mut)}
.hy-legend i{width:12px;height:12px;border-radius:3px;background:var(--hy-l0)}
.hy-legend i[data-l="1"]{background:var(--hy-l1)}.hy-legend i[data-l="2"]{background:var(--hy-l2)}
.hy-legend i[data-l="3"]{background:var(--hy-l3)}.hy-legend i[data-l="4"]{background:var(--hy-l4)}
.hy-tip{position:fixed;z-index:9999;pointer-events:none;background:hsl(190 60% 12%);color:#eaf6f7;border:1px solid hsl(190 70% 40% / .6);padding:.4rem .6rem;border-radius:8px;font-size:.72rem;box-shadow:0 8px 20px -8px rgba(0,0,0,.6);max-width:220px}
html[data-theme="light"] .hy-tip{background:#123138}
@media (max-width:760px){.hy-stats{grid-template-columns:repeat(2,1fr)}}
@media (prefers-reduced-motion:reduce){.hy-cell,.hy-btn{transition:none}}
</style>
<script>
(function(){
  var DATA=<?= json_encode($HY, JSON_UNESCAPED_UNICODE) ?>;
  var sec=document.getElementById('sonicReadingYear'); if(!sec) return;
  var year=DATA.current, metric='loans';
  var grid=document.getElementById('hyGrid'), months=document.getElementById('hyMonths'),
      stats=document.getElementById('hyStats'), tip=document.getElementById('hyTip'),
      yEl=document.getElementById('hyYear'), prev=document.getElementById('hyPrev'), next=document.getElementById('hyNext');
  var MONTHS=['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
  var MFULL=['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
  function iso(d){return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0');}
  function level(n){return n<=0?0:n===1?1:n===2?2:n<=4?3:4;}
  function map(){return DATA[metric]||{};}
  function render(){
    yEl.textContent=year;
    prev.disabled=year<=DATA.years[0]; next.disabled=year>=DATA.current;
    var m=map(), first=new Date(year,0,1), offset=(first.getDay()+6)%7;
    var start=new Date(year,0,1-offset);
    var daysInYear=Math.round((new Date(year+1,0,1)-first)/864e5);
    var cells=Math.ceil((offset+daysInYear)/7)*7;
    var today=iso(new Date()), html='', mh='', lastMonth=-1, col=0;
    var total=0, active=0, streak=0, best=0, perMonth=new Array(12).fill(0), run=0;
    for(var i=0;i<cells;i++){
      var d=new Date(start.getFullYear(),start.getMonth(),start.getDate()+i);
      var key=iso(d), inYear=d.getFullYear()===year, n=inYear?(m[key]||0):0;
      if(inYear){ total+=n; if(n>0){active++;run++;if(run>streak)streak=run;}else run=0; perMonth[d.getMonth()]+=n; }
      var fut=key>today;
      html+='<span class="hy-cell'+(fut?' future':'')+'" data-l="'+(inYear?level(n):0)+'" data-d="'+key+'" data-n="'+n+'" data-in="'+(inYear?1:0)+'"></span>';
      if(i%7===0){ var mo=d.getMonth(); if(inYear&&mo!==lastMonth){ mh+='<span style="grid-column:'+(col+1)+'">'+MONTHS[mo]+'</span>'; lastMonth=mo; } col++; }
    }
    grid.innerHTML=html; months.innerHTML=mh;
    var bm=perMonth.indexOf(Math.max.apply(null,perMonth));
    stats.innerHTML=
      '<div class="hy-stat"><b>'+total.toLocaleString('id-ID')+'</b><span><i class="fas fa-book-reader"></i>total '+(metric==='loans'?'pinjaman':'kunjungan')+'</span></div>'+
      '<div class="hy-stat"><b>'+active+'</b><span><i class="fas fa-calendar-day"></i>hari aktif</span></div>'+
      '<div class="hy-stat"><b>'+streak+'</b><span><i class="fas fa-fire"></i>streak terpanjang (hari)</span></div>'+
      '<div class="hy-stat"><b>'+(total>0?MFULL[bm]:'—')+'</b><span><i class="fas fa-trophy"></i>bulan terbaik</span></div>';
  }
  grid.addEventListener('mouseover',function(e){
    var c=e.target.closest('.hy-cell'); if(!c||c.dataset.in!=='1'){tip.hidden=true;return;}
    var d=new Date(c.dataset.d+'T00:00:00');
    tip.textContent=d.getDate()+' '+MFULL[d.getMonth()]+' '+d.getFullYear()+' — '+c.dataset.n+' '+(metric==='loans'?'pinjaman':'kunjungan');
    tip.hidden=false;
    var r=c.getBoundingClientRect();
    tip.style.left=Math.min(window.innerWidth-230,Math.max(8,r.left-40))+'px';
    tip.style.top=(r.top-44)+'px';
  });
  grid.addEventListener('mouseleave',function(){tip.hidden=true;});
  prev.onclick=function(){if(year>DATA.years[0]){year--;render();}};
  next.onclick=function(){if(year<DATA.current){year++;render();}};
  document.getElementById('hyNow').onclick=function(){year=DATA.current;render();};
  document.getElementById('hyMetric').onchange=function(e){metric=e.target.value;render();};
  document.getElementById('hyPng').onclick=function(){
    var cs=getComputedStyle(sec), cols=grid.children.length/7, cell=16, pad=24, top=52;
    var cv=document.createElement('canvas'); cv.width=pad*2+cols*cell; cv.height=top+7*cell+pad;
    var x=cv.getContext('2d');
    x.fillStyle=cs.getPropertyValue('--hy-surf').trim()||'#fff'; x.fillRect(0,0,cv.width,cv.height);
    x.fillStyle=cs.getPropertyValue('--hy-ink').trim()||'#123138'; x.font='700 20px system-ui';
    x.fillText('Tahun Membaca '+DATA.name+' — '+year+' ('+(metric==='loans'?'Pinjaman':'Kunjungan')+')',pad,32);
    var lv=[cs.getPropertyValue('--hy-l0'),cs.getPropertyValue('--hy-l1'),cs.getPropertyValue('--hy-l2'),cs.getPropertyValue('--hy-l3'),cs.getPropertyValue('--hy-l4')];
    for(var i=0;i<grid.children.length;i++){
      var c=grid.children[i], col=Math.floor(i/7), row=i%7;
      x.fillStyle=(lv[+c.dataset.l]||lv[0]).trim();
      x.beginPath(); x.roundRect(pad+col*cell,top+row*cell,13,13,3); x.fill();
    }
    var a=document.createElement('a'); a.download='tahun-membaca-'+year+'.png'; a.href=cv.toDataURL('image/png'); a.click();
  };
  render();
})();
</script>