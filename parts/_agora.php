<?php
# @Filename: _agora.php (SONIC Agora — peta ruang baca live: denah SVG okupansi + drawer detail + auto-refresh)
if (!defined('INDEX_AUTH')) { die('can not access this file directly'); }
require_once __DIR__ . '/_security.php';
if ((int)($sysconf['template']['sonic_agora'] ?? 1) !== 1) return;
global $dbs, $sysconf;
if (!function_exists('sonic_agora_data')) {
    function sonic_agora_data() {
        global $dbs, $sysconf;
        $capDefault = max(1, (int)($sysconf['template']['sonic_agora_capacity'] ?? 40));
        $capMap = [];
        foreach (preg_split('/\r\n|\r|\n|\|\|/', (string)($sysconf['template']['sonic_agora_roomcap'] ?? '')) as $line) {
            $line = trim($line); if ($line === '') continue;
            $p = array_map('trim', explode('|', $line));
            if (count($p) >= 2 && $p[0] !== '') $capMap[strtoupper($p[0])] = max(1, (int)$p[1]);
        }
        $anon = (int)($sysconf['template']['sonic_anonymize_people'] ?? 0) === 1;
        return sonic_cache('sonic_agora_v1_' . md5(json_encode([$capDefault, $capMap, $anon])), 60, function () use ($dbs, $capDefault, $capMap, $anon) {
            $byCode = [];
            try {
                $q = $dbs->query("SELECT room_code, room_name FROM mst_visitor_room ORDER BY room_name");
                if ($q) while ($r = $q->fetch_assoc()) { $c = trim((string)$r['room_code']); if ($c !== '') $byCode[$c] = ['code'=>$c, 'name'=>(string)$r['room_name']]; }
            } catch (Throwable $e) {}
            if (!$byCode) { try { $q = $dbs->query("SELECT DISTINCT room_code FROM visitor_count WHERE room_code<>''"); if ($q) while ($r = $q->fetch_assoc()) { $c = trim((string)$r['room_code']); $byCode[$c] = ['code'=>$c, 'name'=>$c]; } } catch (Throwable $e) {} }
            if (!$byCode) $byCode['UMUM'] = ['code'=>'UMUM', 'name'=>'Ruang Baca Umum'];
            $today = []; $hour = []; $week = []; $last = [];
            try {
                $q = $dbs->query("SELECT room_code, COUNT(*) c FROM visitor_count WHERE checkin_date>=CURDATE() GROUP BY room_code"); if ($q) while ($r = $q->fetch_assoc()) $today[trim($r['room_code'])] = (int)$r['c'];
                $q = $dbs->query("SELECT room_code, COUNT(*) c FROM visitor_count WHERE checkin_date>=DATE_SUB(NOW(), INTERVAL 1 HOUR) GROUP BY room_code"); if ($q) while ($r = $q->fetch_assoc()) $hour[trim($r['room_code'])] = (int)$r['c'];
                $q = $dbs->query("SELECT room_code, COUNT(*) c FROM visitor_count WHERE checkin_date>=DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY room_code"); if ($q) while ($r = $q->fetch_assoc()) $week[trim($r['room_code'])] = (int)$r['c'];
                $q = $dbs->query("SELECT room_code, MAX(checkin_date) t FROM visitor_count GROUP BY room_code"); if ($q) while ($r = $q->fetch_assoc()) $last[trim($r['room_code'])] = (string)$r['t'];
            } catch (Throwable $e) {}
            $rooms = [];
            foreach ($byCode as $c => $r) {
                $series = array_fill(0, 24, 0); $recent = [];
                try {
                    $ec = $dbs->real_escape_string($c);
                    $q = $dbs->query("SELECT HOUR(checkin_date) h, COUNT(*) n FROM visitor_count WHERE room_code='{$ec}' AND checkin_date>=CURDATE() GROUP BY HOUR(checkin_date)");
                    if ($q) while ($x = $q->fetch_assoc()) $series[(int)$x['h']] = (int)$x['n'];
                    $q = $dbs->query("SELECT member_name, institution, checkin_date FROM visitor_count WHERE room_code='{$ec}' AND checkin_date>=CURDATE() ORDER BY checkin_date DESC LIMIT 6");
                    if ($q) while ($x = $q->fetch_assoc()) { $n = trim((string)$x['member_name']); if ($n === '') $n = trim((string)$x['institution']); if ($n === '') $n = 'Pengunjung'; $recent[] = ['n'=>$anon ? mb_substr($n,0,1).'***' : $n, 't'=>strtotime((string)$x['checkin_date'])]; }
                } catch (Throwable $e) {}
                $rooms[] = ['code'=>$c, 'name'=>$r['name'], 'cap'=>$capMap[strtoupper($c)] ?? $capDefault,
                            'today'=>$today[$c] ?? 0, 'hour'=>$hour[$c] ?? 0, 'week'=>$week[$c] ?? 0,
                            'last'=>isset($last[$c]) ? strtotime($last[$c]) : 0, 'series'=>$series, 'recent'=>$recent];
            }
            usort($rooms, fn($a,$b) => $b['today'] <=> $a['today']);
            $busiest = $rooms[0] ?? null;
            return ['rooms'=>$rooms,
                    'totals'=>['today'=>array_sum(array_column($rooms,'today')), 'active'=>count(array_filter($rooms, fn($r)=>$r['today']>0)), 'rooms'=>count($rooms), 'busiest'=>$busiest ? $busiest['name'] : '—', 'busiest_c'=>$busiest ? $busiest['today'] : 0],
                    'now'=>time()];
        });
    }
}
if (defined('SONIC_AGORA_API')) return;
$AG = sonic_agora_data();
?>
<section class="sonic-ag" id="sonicAgora" aria-label="Peta ruang baca live">
  <div class="ag-aurora" aria-hidden="true"></div>
  <div class="sonic-container ag-inner">
    <div class="ag-head">
      <div>
        <span class="ag-eyebrow"><i class="fas fa-map-marked-alt" aria-hidden="true"></i> Okupansi live</span>
        <h3 class="ag-title">Peta Ruang Baca</h3>
        <p class="ag-sub">Denah hidup perpustakaan — warna ruang menunjukkan kepadatan pengunjung. Klik ruang untuk detail per jam.</p>
      </div>
      <div class="ag-controls" role="group" aria-label="Kontrol peta ruang">
        <select class="ag-select" id="agMetric" aria-label="Rentang okupansi">
          <option value="today">Hari ini</option>
          <option value="hour">1 jam terakhir</option>
          <option value="week">7 hari</option>
        </select>
        <select class="ag-select" id="agLayout" aria-label="Tata letak denah">
          <option value="koridor">Koridor</option>
          <option value="grid">Grid</option>
          <option value="ring">Atrium</option>
        </select>
        <button type="button" class="ag-btn on" id="agHeat" aria-pressed="true" title="Overlay kepadatan"><i class="fas fa-fire"></i></button>
        <button type="button" class="ag-btn on" id="agLabels" aria-pressed="true" title="Label ruang"><i class="fas fa-tag"></i></button>
        <button type="button" class="ag-btn on" id="agPulse" aria-pressed="true" title="Denyut check-in baru"><i class="fas fa-heartbeat"></i></button>
        <button type="button" class="ag-btn on" id="agAuto" aria-pressed="true" title="Auto-refresh"><i class="fas fa-sync"></i></button>
        <select class="ag-select" id="agInterval" aria-label="Interval refresh">
          <option value="15">15d</option>
          <option value="30" selected>30d</option>
          <option value="60">60d</option>
        </select>
        <button type="button" class="ag-btn" id="agZoomOut" aria-label="Perkecil"><i class="fas fa-minus"></i></button>
        <button type="button" class="ag-btn" id="agZoomIn" aria-label="Perbesar"><i class="fas fa-plus"></i></button>
        <button type="button" class="ag-btn" id="agFit" aria-label="Pas-kan"><i class="fas fa-expand"></i></button>
        <button type="button" class="ag-btn ag-wide" id="agReset">Reset</button>
        <button type="button" class="ag-btn ag-wide ag-amber" id="agPng"><i class="fas fa-image"></i> PNG</button>
      </div>
    </div>
    <div class="ag-chips" id="agChips"></div>
    <div class="ag-stage" id="agStage">
      <svg id="agSvg" viewBox="0 0 1000 560" role="img" aria-label="Denah ruang baca"></svg>
      <aside class="ag-drawer" id="agDrawer" aria-label="Detail ruang" hidden></aside>
    </div>
    <div class="ag-legend" id="agLegend"></div>
    <div class="ag-ticker" aria-label="Check-in terbaru"><div class="ag-track" id="agTrack"></div></div>
  </div>
  <div class="ag-tip" id="agTip" role="tooltip" hidden></div>
</section>
<style>
.sonic-ag{--a-ink:var(--sonic-text,#eaf6f7);--a-mut:var(--sonic-muted,#9fc2c7);--a-surf:rgba(255,255,255,.05);--a-line:rgba(255,255,255,.12);position:relative;overflow:hidden;padding:2.6rem 0;border-block:1px solid var(--a-line);background:var(--a-surf)}
html[data-theme="light"] .sonic-ag{--a-surf:#ffffff;--a-line:rgba(10,60,70,.12)}
.ag-aurora{position:absolute;inset:0;pointer-events:none;background:radial-gradient(45% 110% at 12% 0%,hsl(190 85% 50% / .12),transparent 60%),radial-gradient(45% 110% at 88% 100%,hsl(150 70% 45% / .10),transparent 60%)}
.ag-inner{position:relative}
.ag-head{display:flex;flex-wrap:wrap;gap:1rem;align-items:flex-end;justify-content:space-between;margin-bottom:.9rem}
.ag-eyebrow{display:inline-flex;gap:.4rem;align-items:center;font-size:.66rem;font-weight:800;letter-spacing:.16em;text-transform:uppercase;color:hsl(150 70% 42%)}
.ag-title{font-size:1.4rem;font-weight:800;color:var(--a-ink);margin:.35rem 0 .2rem}
.ag-sub{font-size:.8rem;color:var(--a-mut);max-width:600px}
.ag-controls{display:flex;align-items:center;gap:.4rem;flex-wrap:wrap}
.ag-select{height:34px;border-radius:9px;border:1px solid var(--a-line);background:var(--a-surf);color:var(--a-ink);font-size:.8rem;padding:0 .5rem;cursor:pointer}
.ag-btn{display:inline-flex;align-items:center;justify-content:center;gap:.4rem;min-width:34px;height:34px;padding:0 .6rem;border-radius:9px;border:1px solid var(--a-line);background:transparent;color:var(--a-ink);cursor:pointer;font-size:.85rem;font-weight:700;transition:transform .2s,border-color .2s,color .2s}
.ag-btn:hover{transform:translateY(-2px);border-color:hsl(150 70% 45% / .7)}
.ag-btn.on{border-color:hsl(150 70% 45%);color:hsl(150 70% 40%);background:hsl(150 70% 45% / .12)}
.ag-amber{background:linear-gradient(135deg,hsl(38 96% 55%),hsl(25 96% 52%));color:#241a00;border-color:transparent}
.ag-chips{display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:.8rem}
.ag-chip{display:inline-flex;gap:.4rem;align-items:center;font-size:.74rem;color:var(--a-mut);background:var(--a-surf);border:1px solid var(--a-line);padding:.32rem .7rem;border-radius:999px}
.ag-chip b{color:var(--a-ink)}
.ag-chip i{color:hsl(150 70% 42%)}
.ag-stage{position:relative;height:520px;border:1px solid var(--a-line);border-radius:16px;background:var(--a-surf);overflow:hidden;cursor:grab;touch-action:none}
.ag-stage:active{cursor:grabbing}
#agSvg{position:absolute;inset:0;width:100%;height:100%;display:block}
.ag-room{cursor:pointer;outline:none}
.ag-room:focus-visible rect.ag-r{stroke-width:3}
.ag-pulse{transform-box:fill-box;transform-origin:center;animation:ag-ping 1.6s ease-out infinite}
@keyframes ag-ping{0%{transform:scale(.6);opacity:.8}100%{transform:scale(1.8);opacity:0}}
.ag-drawer{position:absolute;top:0;right:0;bottom:0;width:min(340px,92%);background:var(--a-surf);backdrop-filter:blur(10px);border-left:1px solid var(--a-line);padding:1.1rem;overflow-y:auto;transform:translateX(105%);transition:transform .35s cubic-bezier(.2,.8,.2,1);scrollbar-width:thin;scrollbar-color:hsl(150 70% 45%) rgba(120,140,150,.18)}
.ag-drawer.open{transform:none}
.ag-drawer::-webkit-scrollbar{width:8px}
.ag-drawer::-webkit-scrollbar-track{background:rgba(120,140,150,.18)}
.ag-drawer::-webkit-scrollbar-thumb{background:linear-gradient(180deg,#1fbf7f,#ffb020);border-radius:99px}
.ag-dhead{display:flex;align-items:flex-start;justify-content:space-between;gap:.6rem;margin-bottom:.7rem}
.ag-dtitle{font-size:1.05rem;font-weight:800;color:var(--a-ink)}
.ag-dcode{font-size:.68rem;color:var(--a-mut);font-family:ui-monospace,monospace}
.ag-dclose{min-width:30px;height:30px;border-radius:8px;border:1px solid var(--a-line);background:transparent;color:var(--a-ink);cursor:pointer}
.ag-status{display:inline-flex;align-items:center;gap:.4rem;font-size:.7rem;font-weight:800;padding:.25rem .6rem;border-radius:999px;color:#fff;margin-bottom:.7rem}
.ag-big{font-size:2.2rem;font-weight:900;color:var(--a-ink);line-height:1}
.ag-big small{font-size:.8rem;font-weight:600;color:var(--a-mut)}
.ag-bar{height:8px;border-radius:99px;background:var(--a-line);overflow:hidden;margin:.5rem 0 .9rem}
.ag-bar i{display:block;height:100%;border-radius:99px}
.ag-dsec{font-size:.68rem;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:var(--a-mut);margin:.9rem 0 .4rem}
.ag-spark{width:100%;height:64px;display:block}
.ag-recent{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:.35rem}
.ag-recent li{display:flex;justify-content:space-between;gap:.6rem;font-size:.76rem;color:var(--a-ink);border-bottom:1px dashed var(--a-line);padding-bottom:.3rem}
.ag-recent span{color:var(--a-mut);font-size:.68rem;white-space:nowrap}
.ag-legend{display:flex;gap:.7rem;flex-wrap:wrap;justify-content:center;margin-top:.7rem;font-size:.68rem;color:var(--a-mut)}
.ag-legend i{display:inline-block;width:12px;height:12px;border-radius:4px;margin-right:.3rem;vertical-align:-2px}
.ag-ticker{overflow:hidden;margin-top:.8rem;mask-image:linear-gradient(90deg,transparent,#000 6%,#000 94%,transparent)}
.ag-track{display:flex;gap:2rem;width:max-content;animation:ag-scroll 40s linear infinite}
.ag-ticker:hover .ag-track{animation-play-state:paused}
@keyframes ag-scroll{to{transform:translateX(-50%)}}
.ag-titem{display:inline-flex;gap:.4rem;align-items:center;font-size:.74rem;color:var(--a-mut);white-space:nowrap}
.ag-titem i{color:hsl(150 70% 42%)}
.ag-tip{position:fixed;z-index:9999;pointer-events:none;background:hsl(190 60% 12%);color:#eaf6f7;border:1px solid hsl(150 70% 40% / .6);padding:.4rem .6rem;border-radius:8px;font-size:.72rem;box-shadow:0 8px 20px -8px rgba(0,0,0,.6);max-width:240px}
html[data-theme="light"] .ag-tip{background:#123138}
@media (max-width:640px){.ag-stage{height:400px}}
@media (prefers-reduced-motion:reduce){.ag-pulse,.ag-track,.ag-drawer,.ag-btn{animation:none;transition:none}}
</style>
<script>
(function(){
  var DATA=<?= json_encode($AG, JSON_UNESCAPED_UNICODE) ?>;
  var BASE=<?= json_encode(CURRENT_TEMPLATE_DIR) ?>;
  var stage=document.getElementById('agStage'), svg=document.getElementById('agSvg'),
      drawer=document.getElementById('agDrawer'), tip=document.getElementById('agTip'),
      chips=document.getElementById('agChips'), legend=document.getElementById('agLegend'), track=document.getElementById('agTrack');
  if(!stage||!svg) return;
  var reduce=matchMedia('(prefers-reduced-motion:reduce)').matches;
  var RAMP=['#9fb6bb','#2fa3ad','#1fbf7f','#ffb020','#ff7a1a','#ff5d47'];
  var STATUS=['Kosong','Sepi','Normal','Cukup Ramai','Ramai','Penuh'];
  var metric='today', layout='koridor', heat=true, labels=true, pulse=true, auto=!reduce, interval=30;
  var view={s:1,ox:0,oy:0}, openCode=null, pulseUntil={}, prev={}, timer=null, pan=null;
  function theme(){return document.documentElement.getAttribute('data-theme')==='light'?'light':'dark';}
  function PAL(){return theme()==='light'
    ?{floor:'#f4f8f9',corr:'#e6eef0',stroke:'rgba(10,60,70,.22)',text:'#123138',mut:'#48656d',grid:'rgba(10,60,70,.06)',empty:'#e3eced'}
    :{floor:'#0d2b31',corr:'#123a41',stroke:'rgba(255,255,255,.20)',text:'#eaf6f7',mut:'#9fc2c7',grid:'rgba(255,255,255,.05)',empty:'#12333a'};}
  function esc(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML;}
  function val(r){return metric==='today'?r.today:metric==='hour'?r.hour:r.week;}
  function level(r){var x=val(r)/Math.max(1,r.cap);return x<=0?0:x<0.25?1:x<0.5?2:x<0.75?3:x<1?4:5;}
  function ago(ts,now){if(!ts)return '—';var d=Math.max(0,now-ts);if(d<60)return 'baru saja';if(d<3600)return Math.floor(d/60)+' mnt lalu';if(d<86400)return Math.floor(d/3600)+' jam lalu';return Math.floor(d/86400)+' hr lalu';}
  function positions(n){
    var P=[];
    if(layout==='grid'){
      var cols=Math.ceil(Math.sqrt(n*1.7)), rows=Math.ceil(n/cols);
      var cw=(960- (cols-1)*16)/cols, ch=(480-(rows-1)*16)/rows;
      for(var i=0;i<n;i++){var c=i%cols,r=Math.floor(i/cols);P.push({x:20+c*(cw+16),y:40+r*(ch+16),w:cw,h:ch});}
    } else if(layout==='ring'){
      var cx=500,cy=280,R=200;
      for(var i2=0;i2<n;i2++){var a=(i2/n)*Math.PI*2-Math.PI/2;P.push({x:cx+Math.cos(a)*R-62,y:cy+Math.sin(a)*R-46,w:124,h:92});}
    } else {
      var top=Math.ceil(n/2), bot=n-top;
      var tw=(960-(top-1)*16)/top, bw=bot?(960-(bot-1)*16)/bot:tw;
      for(var t=0;t<top;t++)P.push({x:20+t*(tw+16),y:50,w:tw,h:180});
      for(var b=0;b<bot;b++)P.push({x:20+b*(bw+16),y:330,w:bw,h:180});
    }
    return P;
  }
  function render(){
    var P=PAL(), rooms=DATA.rooms, n=rooms.length, pos=positions(n);
    var s='<defs><pattern id="agGrid" width="28" height="28" patternUnits="userSpaceOnUse"><path d="M28 0H0V28" fill="none" stroke="'+P.grid+'" stroke-width="1"/></pattern></defs>';
    s+='<g id="agWorld" transform="translate('+view.ox+' '+view.oy+') scale('+view.s+')">';
    s+='<rect x="0" y="0" width="1000" height="560" rx="18" fill="'+P.floor+'"/>';
    s+='<rect x="0" y="0" width="1000" height="560" rx="18" fill="url(#agGrid)"/>';
    if(layout==='koridor'){s+='<rect x="20" y="248" width="960" height="64" rx="10" fill="'+P.corr+'"/><text x="500" y="286" text-anchor="middle" font-size="12" letter-spacing="4" fill="'+P.mut+'">KORIDOR UTAMA</text>';}
    if(layout==='ring'){s+='<circle cx="500" cy="280" r="92" fill="'+P.corr+'"/><text x="500" y="276" text-anchor="middle" font-size="13" font-weight="700" fill="'+P.mut+'">ATRIUM</text><text x="500" y="294" text-anchor="middle" font-size="10" fill="'+P.mut+'">pusat layanan</text>';}
    s+='<g><rect x="20" y="252" width="14" height="56" rx="4" fill="'+RAMP[2]+'"/><text x="44" y="270" font-size="10" fill="'+P.mut+'">PINTU</text><text x="44" y="284" font-size="10" fill="'+P.mut+'">MASUK</text></g>';
    var now=DATA.now;
    rooms.forEach(function(r,i){
      var p=pos[i], lv=level(r), fill=heat?(lv===0?P.empty:RAMP[lv]):P.empty;
      var isPulse=pulse&&!reduce&&(pulseUntil[r.code]||0)>Date.now();
      s+='<g class="ag-room" data-code="'+esc(r.code)+'" tabindex="0" role="button" aria-label="'+esc(r.name)+', '+val(r)+' pengunjung">';
      if(isPulse)s+='<circle class="ag-pulse" cx="'+(p.x+p.w/2)+'" cy="'+(p.y+p.h/2)+'" r="'+(Math.min(p.w,p.h)/2)+'" fill="none" stroke="'+RAMP[Math.max(1,lv)]+'" stroke-width="3"/>';
      s+='<rect class="ag-r" x="'+p.x+'" y="'+p.y+'" width="'+p.w+'" height="'+p.h+'" rx="14" fill="'+fill+'" stroke="'+(openCode===r.code?RAMP[Math.max(1,lv)]:P.stroke)+'" stroke-width="'+(openCode===r.code?3:1.5)+'"/>';
      if(labels){
        var maxc=Math.max(6,Math.floor(p.w/7.2));
        var nm=r.name.length>maxc?r.name.slice(0,maxc-1)+'…':r.name;
        s+='<text x="'+(p.x+p.w/2)+'" y="'+(p.y+p.h/2-6)+'" text-anchor="middle" font-size="13" font-weight="700" fill="'+(heat&&lv>=3?'#241a00':P.text)+'">'+esc(nm)+'</text>';
        s+='<text x="'+(p.x+p.w/2)+'" y="'+(p.y+p.h/2+12)+'" text-anchor="middle" font-size="10" fill="'+(heat&&lv>=3?'rgba(36,26,0,.75)':P.mut)+'">'+STATUS[lv]+'</text>';
      }
      s+='<g><rect x="'+(p.x+p.w-46)+'" y="'+(p.y+8)+'" width="38" height="20" rx="10" fill="rgba(0,0,0,.35)"/><text x="'+(p.x+p.w-27)+'" y="'+(p.y+22)+'" text-anchor="middle" font-size="11" font-weight="800" fill="#fff">'+val(r)+'</text></g>';
      s+='</g>';
    });
    s+='<g transform="translate(940,520)"><circle r="16" fill="none" stroke="'+P.mut+'" stroke-width="1.5"/><path d="M0 -12 L4 4 L0 1 L-4 4 Z" fill="'+RAMP[4]+'"/><text y="30" text-anchor="middle" font-size="9" fill="'+P.mut+'">U</text></g>';
    s+='<g transform="translate(40,530)"><rect width="80" height="4" fill="'+P.mut+'"/><text y="16" font-size="9" fill="'+P.mut+'">± 5 m</text></g>';
    s+='</g>';
    svg.innerHTML=s;
    chips.innerHTML='<span class="ag-chip"><i class="fas fa-users"></i><b>'+DATA.totals.today+'</b> pengunjung hari ini</span>'+
      '<span class="ag-chip"><i class="fas fa-door-open"></i><b>'+DATA.totals.active+'</b>/'+DATA.totals.rooms+' ruang aktif</span>'+
      '<span class="ag-chip"><i class="fas fa-crown"></i> teramai: <b>'+esc(DATA.totals.busiest)+'</b> ('+DATA.totals.busiest_c+')</span>';
    legend.innerHTML=RAMP.map(function(c,i){return '<span><i style="background:'+c+'"></i>'+STATUS[i]+'</span>';}).join('');
    var rec=[];rooms.forEach(function(r){r.recent.forEach(function(x){rec.push({n:x.n,t:x.t,room:r.name});});});
    rec.sort(function(a,b){return b.t-a.t;});rec=rec.slice(0,8);
    var th=rec.map(function(x){return '<span class="ag-titem"><i class="fas fa-door-open"></i>'+esc(x.n)+' → '+esc(x.room)+' · '+ago(x.t,now)+'</span>';}).join('');
    if(!th)th='<span class="ag-titem"><i class="fas fa-bolt"></i>Belum ada check-in hari ini</span>';
    track.innerHTML=th+th;
    if(openCode)fillDrawer(openCode);
  }
  function fillDrawer(code){
    var r=DATA.rooms.find(function(x){return x.code===code;});if(!r){closeDrawer();return;}
    var lv=level(r), pct=Math.min(100,Math.round(val(r)/Math.max(1,r.cap)*100));
    var max=Math.max.apply(null,r.series.concat([1]));
    var bars=r.series.map(function(v,i){var h=Math.round(v/max*56);return '<rect x="'+(i*10+1)+'" y="'+(60-h)+'" width="7" height="'+h+'" rx="2" fill="'+(i===new Date().getHours()?RAMP[4]:RAMP[2])+'"><title>'+i+':00 — '+v+'</title></rect>';}).join('');
    drawer.innerHTML='<div class="ag-dhead"><div><div class="ag-dtitle">'+esc(r.name)+'</div><div class="ag-dcode">'+esc(r.code)+'</div></div>'+
      '<button type="button" class="ag-dclose" id="agClose" aria-label="Tutup"><i class="fas fa-times"></i></button></div>'+
      '<span class="ag-status" style="background:'+RAMP[lv]+'">'+STATUS[lv]+'</span>'+
      '<div class="ag-big">'+val(r)+' <small>/ '+r.cap+' kapasitas</small></div>'+
      '<div class="ag-bar"><i style="width:'+pct+'%;background:'+RAMP[lv]+'"></i></div>'+
      '<div class="ag-dsec">Okupansi per jam (hari ini)</div><svg class="ag-spark" viewBox="0 0 240 64">'+bars+'</svg>'+
      '<div class="ag-dsec">Check-in terakhir</div><ul class="ag-recent">'+
      (r.recent.length?r.recent.map(function(x){return '<li>'+esc(x.n)+'<span>'+ago(x.t,DATA.now)+'</span></li>';}).join(''):'<li>Belum ada<span>—</span></li>')+
      '</ul><div class="ag-dsec">Ringkasan</div><ul class="ag-recent"><li>1 jam terakhir<span>'+r.hour+'</span></li><li>7 hari<span>'+r.week+'</span></li><li>Check-in terakhir<span>'+ago(r.last,DATA.now)+'</span></li></ul>';
    drawer.hidden=false;requestAnimationFrame(function(){drawer.classList.add('open');});
    document.getElementById('agClose').onclick=closeDrawer;
  }
  function closeDrawer(){drawer.classList.remove('open');openCode=null;setTimeout(function(){drawer.hidden=true;},350);render();}
  function openRoom(code){openCode=code;fillDrawer(code);render();}
  svg.addEventListener('click',function(e){var g=e.target.closest('.ag-room');if(g)openRoom(g.getAttribute('data-code'));});
  svg.addEventListener('keydown',function(e){if(e.key==='Enter'){var g=e.target.closest('.ag-room');if(g)openRoom(g.getAttribute('data-code'));}});
  svg.addEventListener('mousemove',function(e){
    var g=e.target.closest('.ag-room');
    if(!g){tip.hidden=true;return;}
    var r=DATA.rooms.find(function(x){return x.code===g.getAttribute('data-code');});if(!r)return;
    tip.textContent=r.name+' — '+val(r)+' pengunjung · '+STATUS[level(r)];
    tip.hidden=false;
    tip.style.left=Math.min(window.innerWidth-250,Math.max(8,e.clientX-60))+'px';
    tip.style.top=(e.clientY-44)+'px';
  });
  svg.addEventListener('mouseleave',function(){tip.hidden=true;});
  function applyView(){var w=document.getElementById('agWorld');if(w)w.setAttribute('transform','translate('+view.ox+' '+view.oy+') scale('+view.s+')');}
  stage.addEventListener('wheel',function(e){
    e.preventDefault();
    var r=stage.getBoundingClientRect(),x=(e.clientX-r.left)/r.width*1000,y=(e.clientY-r.top)/r.height*560;
    var f=e.deltaY<0?1.12:0.89,ns=Math.min(3,Math.max(0.5,view.s*f));
    view.ox=x-(x-view.ox)*(ns/view.s);view.oy=y-(y-view.oy)*(ns/view.s);view.s=ns;applyView();
  },{passive:false});
  stage.addEventListener('pointerdown',function(e){if(e.target.closest('.ag-room')||e.target.closest('.ag-drawer'))return;pan={x:e.clientX,y:e.clientY,ox:view.ox,oy:view.oy};stage.setPointerCapture(e.pointerId);});
  stage.addEventListener('pointermove',function(e){if(!pan)return;var r=stage.getBoundingClientRect();view.ox=pan.ox+(e.clientX-pan.x)/r.width*1000;view.oy=pan.oy+(e.clientY-pan.y)/r.height*560;applyView();});
  stage.addEventListener('pointerup',function(){pan=null;});
  function syncToggles(){
    [['agHeat',heat],['agLabels',labels],['agPulse',pulse],['agAuto',auto]].forEach(function(p){
      var b=document.getElementById(p[0]);b.classList.toggle('on',p[1]);b.setAttribute('aria-pressed',p[1]?'true':'false');});
  }
  document.getElementById('agMetric').onchange=function(e){metric=e.target.value;render();};
  document.getElementById('agLayout').onchange=function(e){layout=e.target.value;view={s:1,ox:0,oy:0};render();};
  document.getElementById('agHeat').onclick=function(){heat=!heat;syncToggles();render();};
  document.getElementById('agLabels').onclick=function(){labels=!labels;syncToggles();render();};
  document.getElementById('agPulse').onclick=function(){pulse=!pulse;syncToggles();render();};
  document.getElementById('agAuto').onclick=function(){auto=!auto;syncToggles();restart();};
  document.getElementById('agInterval').onchange=function(e){interval=+e.target.value;restart();};
  document.getElementById('agZoomIn').onclick=function(){view.s=Math.min(3,view.s*1.2);applyView();};
  document.getElementById('agZoomOut').onclick=function(){view.s=Math.max(0.5,view.s/1.2);applyView();};
  document.getElementById('agFit').onclick=function(){view={s:1,ox:0,oy:0};applyView();};
  document.getElementById('agReset').onclick=function(){metric='today';layout='koridor';heat=labels=pulse=true;auto=!reduce;interval=30;view={s:1,ox:0,oy:0};openCode=null;drawer.hidden=true;drawer.classList.remove('open');
    document.getElementById('agMetric').value='today';document.getElementById('agLayout').value='koridor';document.getElementById('agInterval').value='30';syncToggles();render();restart();};
  document.getElementById('agPng').onclick=function(){
    var clone=svg.cloneNode(true);clone.setAttribute('xmlns','http://www.w3.org/2000/svg');clone.setAttribute('width','1000');clone.setAttribute('height','560');
    var str=new XMLSerializer().serializeToString(clone);
    var img=new Image();
    img.onload=function(){var cv=document.createElement('canvas');cv.width=1000;cv.height=560;var x=cv.getContext('2d');
      x.fillStyle=PAL().floor;x.fillRect(0,0,1000,560);x.drawImage(img,0,0,1000,560);
      var a=document.createElement('a');a.download='peta-ruang-baca.png';a.href=cv.toDataURL('image/png');a.click();};
    img.src='data:image/svg+xml;charset=utf-8,'+encodeURIComponent(str);
  };
  function refresh(){
    fetch(BASE+'api/agora.php',{cache:'no-store'}).then(function(r){return r.json();}).then(function(d){
      var now=Date.now();
      d.rooms.forEach(function(r){var p=prev[r.code];if(p!==undefined&&r.today>p)pulseUntil[r.code]=now+4000;prev[r.code]=r.today;});
      DATA=d;render();
      if(Object.keys(pulseUntil).some(function(k){return pulseUntil[k]>now;}))setTimeout(render,4200);
    }).catch(function(){});
  }
  function restart(){if(timer)clearInterval(timer);if(auto&&!reduce)timer=setInterval(refresh,interval*1000);}
  new MutationObserver(function(){render();}).observe(document.documentElement,{attributes:true,attributeFilter:['data-theme']});
  DATA.rooms.forEach(function(r){prev[r.code]=r.today;});
  syncToggles();render();restart();
})();
</script>