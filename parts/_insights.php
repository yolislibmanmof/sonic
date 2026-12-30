<?php
# @Filename: _insights.php (SONIC Insights v3 — tautan skalar core, cache segar, default metrik terisi)
if (!defined('INDEX_AUTH')) { die('can not access this file directly'); }
require_once __DIR__ . '/_security.php';
if ((int)($sysconf['template']['sonic_insights'] ?? 1) !== 1) return;
global $dbs;
if (!function_exists('sonic_insights_data')) {
    function sonic_insights_data() {
        global $dbs;
        return sonic_cache('sonic_insights_v3', 120, function () use ($dbs) {
            $out = ['gmd'=>[], 'location'=>[], 'language'=>[], 'dewey'=>[]];
            try {
                $q = $dbs->query("SELECT g.gmd_name n, COUNT(b.biblio_id) c FROM mst_gmd g
                                  LEFT JOIN biblio b ON b.gmd_id=g.gmd_id AND b.opac_hide=0
                                  GROUP BY g.gmd_name HAVING c>0 ORDER BY c DESC");
                if ($q) while ($r = $q->fetch_assoc()) $out['gmd'][] = ['n'=>(string)$r['n'], 'c'=>(int)$r['c']];
                $q = $dbs->query("SELECT l.location_name n, COUNT(i.item_code) c FROM mst_location l
                                  INNER JOIN item i ON i.location_id=l.location_id
                                  INNER JOIN biblio b ON i.biblio_id=b.biblio_id AND b.opac_hide=0
                                  GROUP BY l.location_name HAVING c>0 ORDER BY c DESC");
                if ($q) while ($r = $q->fetch_assoc()) $out['location'][] = ['n'=>(string)$r['n'], 'c'=>(int)$r['c']];
                $q = $dbs->query("SELECT language n, COUNT(*) c FROM biblio WHERE opac_hide=0 AND language<>''
                                  GROUP BY language HAVING c>0 ORDER BY c DESC");
                if ($q) while ($r = $q->fetch_assoc()) $out['language'][] = ['n'=>(string)$r['n'], 'c'=>(int)$r['c']];
                $dl = ['0'=>'Karya Umum','1'=>'Filsafat & Psikologi','2'=>'Agama','3'=>'Ilmu Sosial','4'=>'Bahasa',
                       '5'=>'Sains & Matematika','6'=>'Teknologi & Terapan','7'=>'Kesenian & Olahraga','8'=>'Kesusastraan','9'=>'Sejarah & Geografi'];
                $q = $dbs->query("SELECT LEFT(COALESCE(NULLIF(classification,''), call_number),1) k, COUNT(*) c
                                  FROM biblio WHERE opac_hide=0 AND COALESCE(NULLIF(classification,''), call_number)<>'' GROUP BY k");
                if ($q) while ($r = $q->fetch_assoc()) { $k = (string)$r['k']; if (isset($dl[$k])) $out['dewey'][] = ['n'=>$dl[$k], 'c'=>(int)$r['c'], 'q'=>$k]; }
                usort($out['dewey'], fn($a,$b) => $b['c'] <=> $a['c']);
            } catch (Throwable $e) {}
            $def = 'gmd'; $best = -1;
            foreach ($out as $k => $v) { if (count($v) > $best) { $best = count($v); $def = $k; } }
            $out['default'] = $def;
            return $out;
        });
    }
}
$INS = sonic_insights_data();
$DEF = $INS['default'] ?? 'gmd';
?>
<section class="sonic-ins" id="sonicInsights" aria-label="Wawasan koleksi">
  <div class="ins-aurora" aria-hidden="true"></div>
  <div class="sonic-container ins-inner">
    <div class="ins-head">
      <div>
        <span class="ins-eyebrow"><i class="fas fa-chart-pie" aria-hidden="true"></i> Wawasan koleksi</span>
        <h3 class="ins-title">Komposisi Koleksi Perpustakaan</h3>
        <p class="ins-sub">Distribusi live koleksi tampil — arahkan kursor ke segmen atau bar untuk detail, klik untuk menelusuri.</p>
      </div>
      <div class="ins-controls" role="group" aria-label="Kontrol wawasan">
        <select class="ins-select" id="insMetric" aria-label="Metrik">
          <option value="gmd">GMD / Media</option>
          <option value="location">Lokasi</option>
          <option value="language">Bahasa</option>
          <option value="dewey">Kelas Dewey</option>
        </select>
        <select class="ins-select" id="insSort" aria-label="Urutan">
          <option value="count">Terbanyak</option>
          <option value="name">A–Z</option>
        </select>
        <button type="button" class="ins-btn" id="insMinus" aria-label="Kurangi kategori">−</button>
        <span class="ins-topn" id="insTopN">6</span>
        <button type="button" class="ins-btn" id="insPlus" aria-label="Tambah kategori">+</button>
        <button type="button" class="ins-btn ins-wide" id="insReset">Reset</button>
        <button type="button" class="ins-btn ins-wide ins-amber" id="insPng"><i class="fas fa-image"></i> PNG</button>
        <button type="button" class="ins-btn ins-wide" id="insCsv"><i class="fas fa-file-csv"></i> CSV</button>
      </div>
    </div>
    <div class="ins-chips" id="insChips"></div>
    <div class="ins-grid">
      <div class="ins-card ins-donutcard">
        <svg id="insDonut" viewBox="0 0 220 220" role="img" aria-label="Donut komposisi koleksi"></svg>
        <div class="ins-center"><b id="insTotal">0</b><span id="insCenterLabel">koleksi</span></div>
      </div>
      <div class="ins-card ins-barscard"><div class="ins-bars" id="insBars"></div></div>
    </div>
  </div>
  <div class="ins-tip" id="insTip" role="tooltip" hidden></div>
</section>
<style>
.sonic-ins{--i-ink:var(--sonic-text,#eaf6f7);--i-mut:var(--sonic-muted,#9fc2c7);--i-surf:rgba(255,255,255,.05);--i-line:rgba(255,255,255,.12);position:relative;overflow:hidden;padding:2.6rem 0;border-block:1px solid var(--i-line);background:var(--i-surf)}
html[data-theme="light"] .sonic-ins{--i-surf:#ffffff;--i-line:rgba(10,60,70,.12)}
.ins-aurora{position:absolute;inset:0;pointer-events:none;background:radial-gradient(50% 110% at 10% 0%,hsl(190 85% 50% / .12),transparent 60%),radial-gradient(45% 110% at 90% 100%,hsl(315 80% 55% / .10),transparent 60%),radial-gradient(35% 80% at 55% 50%,hsl(38 95% 55% / .08),transparent 70%)}
.ins-inner{position:relative}
.ins-head{display:flex;flex-wrap:wrap;gap:1rem;align-items:flex-end;justify-content:space-between;margin-bottom:1rem}
.ins-eyebrow{display:inline-flex;gap:.4rem;align-items:center;font-size:.66rem;font-weight:800;letter-spacing:.16em;text-transform:uppercase;color:hsl(190 75% 45%)}
.ins-title{font-size:1.4rem;font-weight:800;color:var(--i-ink);margin:.35rem 0 .2rem}
.ins-sub{font-size:.8rem;color:var(--i-mut)}
.ins-controls{display:flex;align-items:center;gap:.4rem;flex-wrap:wrap}
.ins-select{height:34px;border-radius:9px;border:1px solid var(--i-line);background:var(--i-surf);color:var(--i-ink);font-size:.8rem;padding:0 .5rem;cursor:pointer}
.ins-btn{display:inline-flex;align-items:center;justify-content:center;gap:.4rem;min-width:34px;height:34px;padding:0 .6rem;border-radius:9px;border:1px solid var(--i-line);background:transparent;color:var(--i-ink);cursor:pointer;font-size:.85rem;font-weight:700;transition:transform .2s,border-color .2s}
.ins-btn:hover{transform:translateY(-2px);border-color:hsl(190 80% 50% / .7)}
.ins-amber{background:linear-gradient(135deg,hsl(38 96% 55%),hsl(25 96% 52%));color:#241a00;border-color:transparent}
.ins-topn{font:800 .95rem/1 ui-monospace,Consolas,monospace;color:var(--i-ink);min-width:24px;text-align:center}
.ins-chips{display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:1rem}
.ins-chip{display:inline-flex;gap:.4rem;align-items:center;font-size:.74rem;color:var(--i-mut);background:var(--i-surf);border:1px solid var(--i-line);padding:.32rem .7rem;border-radius:999px}
.ins-chip b{color:var(--i-ink)}
.ins-chip i{color:hsl(38 96% 55%)}
.ins-grid{display:grid;grid-template-columns:minmax(240px,340px) 1fr;gap:1rem;align-items:start}
.ins-card{background:var(--i-surf);border:1px solid var(--i-line);border-radius:16px;padding:1.1rem;position:relative}
.ins-donutcard{display:flex;align-items:center;justify-content:center;min-height:300px}
#insDonut{width:100%;max-width:300px;height:auto;overflow:visible}
#insDonut path,#insDonut circle{cursor:pointer;transition:transform .25s,opacity .25s;transform-origin:110px 110px}
#insDonut path.dim,#insDonut circle.dim{opacity:.35}
.ins-center{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;pointer-events:none;text-align:center}
.ins-center b{font-size:1.9rem;font-weight:900;color:var(--i-ink)}
.ins-center span{font-size:.7rem;color:var(--i-mut);max-width:120px}
.ins-bars{display:flex;flex-direction:column;gap:.55rem;max-height:340px;overflow-y:auto;padding-right:.4rem;scrollbar-width:thin;scrollbar-color:hsl(190 70% 45%) rgba(120,140,150,.18)}
.ins-bars::-webkit-scrollbar{width:8px}
.ins-bars::-webkit-scrollbar-track{background:rgba(120,140,150,.18);border-radius:99px}
.ins-bars::-webkit-scrollbar-thumb{background:linear-gradient(180deg,#2fa3ad,#ffb020);border-radius:99px}
.ins-row{display:grid;grid-template-columns:14px 1fr auto auto;gap:.6rem;align-items:center;padding:.45rem .6rem;border-radius:10px;border:1px solid transparent;text-decoration:none;color:var(--i-ink);transition:background .2s,border-color .2s,transform .2s}
.ins-row:hover,.ins-row.hot{background:hsl(190 80% 50% / .10);border-color:var(--i-line);transform:translateX(3px)}
.ins-dot{width:12px;height:12px;border-radius:4px}
.ins-name{font-size:.82rem;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ins-count{font:800 .82rem/1 ui-monospace,Consolas,monospace}
.ins-pct{font-size:.7rem;color:var(--i-mut);min-width:44px;text-align:right}
.ins-track{grid-column:2/5;display:block;height:6px;border-radius:99px;background:var(--i-line);overflow:hidden}
.ins-fill{display:block;height:100%;border-radius:99px;width:0;transition:width .8s cubic-bezier(.2,.8,.2,1)}
.ins-tip{position:fixed;z-index:9999;pointer-events:none;background:hsl(190 60% 12%);color:#eaf6f7;border:1px solid hsl(190 70% 40% / .6);padding:.4rem .6rem;border-radius:8px;font-size:.72rem;box-shadow:0 8px 20px -8px rgba(0,0,0,.6)}
html[data-theme="light"] .ins-tip{background:#123138}
.ins-empty{color:var(--i-mut);font-size:.85rem;padding:1rem;display:flex;flex-direction:column;gap:.7rem;align-items:flex-start}
@media (max-width:860px){.ins-grid{grid-template-columns:1fr}}
@media (prefers-reduced-motion:reduce){#insDonut path,#insDonut circle,.ins-fill,.ins-row,.ins-btn{transition:none}}
</style>
<script>
(function(){
  var DATA=<?= json_encode($INS, JSON_UNESCAPED_UNICODE) ?>;
  var sec=document.getElementById('sonicInsights'); if(!sec) return;
  var PAL=['#0e6b72','#ffb020','#ff5d47','#2f9dff','#1fbf7f','#b45cff','#ff7ab8','#37b7c2'];
  var OTHER='#8aa0a6';
  var metric=DATA.default||'gmd', sort='count', topN=6, rows=[], cols=[];
  var svg=document.getElementById('insDonut'), bars=document.getElementById('insBars'),
      tip=document.getElementById('insTip'), totalEl=document.getElementById('insTotal'),
      centerLabel=document.getElementById('insCenterLabel'), chips=document.getElementById('insChips'),
      selMetric=document.getElementById('insMetric');
  var LABEL={gmd:'GMD / Media',location:'Lokasi',language:'Bahasa',dewey:'Kelas Dewey'};
  selMetric.value=metric;
  function link(r){
    if(metric==='gmd')return 'index.php?search=search&gmd='+encodeURIComponent(r.n);
    if(metric==='location')return 'index.php?search=search&location='+encodeURIComponent(r.n);
    if(metric==='dewey'&&r.q)return 'index.php?search=search&callnumber='+encodeURIComponent(r.q);
    return null;
  }
  function polar(r,a){return [110+r*Math.cos(a),110+r*Math.sin(a)];}
  function arc(r0,r1,a0,a1){
    var p0=polar(r1,a0),p1=polar(r1,a1),p2=polar(r0,a1),p3=polar(r0,a0),lg=(a1-a0)>Math.PI?1:0;
    return 'M'+p0[0]+' '+p0[1]+' A'+r1+' '+r1+' 0 '+lg+' 1 '+p1[0]+' '+p1[1]+
           ' L'+p2[0]+' '+p2[1]+' A'+r0+' '+r0+' 0 '+lg+' 0 '+p3[0]+' '+p3[1]+' Z';
  }
  function compute(){
    var all=(DATA[metric]||[]).slice();
    all.sort(sort==='name'?function(a,b){return a.n.localeCompare(b.n,'id');}:function(a,b){return b.c-a.c;});
    var total=all.reduce(function(s,r){return s+r.c;},0);
    rows=all.slice(0,topN);
    var rest=all.slice(topN).reduce(function(s,r){return s+r.c;},0);
    if(rest>0)rows.push({n:'Lainnya',c:rest,other:true});
    cols=rows.map(function(r,i){return r.other?OTHER:PAL[i%PAL.length];});
    return total;
  }
  function render(){
    var total=compute();
    document.getElementById('insTopN').textContent=topN;
    centerLabel.textContent=LABEL[metric];
    totalEl.textContent=total.toLocaleString('id-ID');
    var top=rows[0];
    chips.innerHTML='<span class="ins-chip"><i class="fas fa-layer-group"></i><b>'+total.toLocaleString('id-ID')+'</b> total</span>'+
      '<span class="ins-chip"><i class="fas fa-tags"></i><b>'+rows.length+'</b> kategori tampil</span>'+
      (top?'<span class="ins-chip"><i class="fas fa-crown"></i> teratas: <b>'+esc(top.n)+'</b></span>':'');
    if(!rows.length){
      svg.innerHTML='';
      bars.innerHTML='<div class="ins-empty">Belum ada data untuk metrik ini.'+
        (DATA.default&&DATA.default!==metric?' <button type="button" class="ins-btn ins-amber" id="insSwitch">Buka '+LABEL[DATA.default]+' yang terisi</button>':'')+
        '</div>';
      var sw=document.getElementById('insSwitch');
      if(sw)sw.onclick=function(){metric=DATA.default;selMetric.value=metric;render();};
      return;
    }
    if(rows.length===1){
      svg.innerHTML='<circle cx="110" cy="110" r="79" fill="none" stroke="'+cols[0]+'" stroke-width="34" data-i="0" data-mid="0"><title>'+esc(rows[0].n)+'</title></circle>';
    } else {
      var a=-Math.PI/2, pad=0.02, paths='';
      rows.forEach(function(r,i){
        var span=(r.c/total)*(Math.PI*2);
        var a0=a+pad/2, a1=a+span-pad/2; if(a1<=a0)a1=a0+0.0001;
        var mid=(a0+a1)/2;
        paths+='<path d="'+arc(62,96,a0,a1)+'" fill="'+cols[i]+'" data-i="'+i+'" data-mid="'+mid+'"><title>'+esc(r.n)+'</title></path>';
        a+=span;
      });
      svg.innerHTML=paths;
    }
    var max=Math.max.apply(null,rows.map(function(r){return r.c;}));
    bars.innerHTML=rows.map(function(r,i){
      var href=link(r), tag=href?'a':'div', pct=total?Math.round(r.c/total*100):0;
      return '<'+tag+(href?' href="'+href+'"':'')+' class="ins-row" data-i="'+i+'">'+
        '<span class="ins-dot" style="background:'+cols[i]+'"></span>'+
        '<span class="ins-name">'+esc(r.n)+'</span>'+
        '<span class="ins-count">'+r.c.toLocaleString('id-ID')+'</span>'+
        '<span class="ins-pct">'+pct+'%</span>'+
        '<span class="ins-track"><span class="ins-fill" data-w="'+(r.c/max*100)+'" style="background:'+cols[i]+'"></span></span>'+
        '</'+tag+'>';
    }).join('');
    requestAnimationFrame(function(){requestAnimationFrame(function(){
      bars.querySelectorAll('.ins-fill').forEach(function(f){f.style.width=f.dataset.w+'%';});
    });});
  }
  function esc(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML;}
  function hot(i,on){
    svg.querySelectorAll('path,circle').forEach(function(p){p.classList.toggle('dim',on&&+p.dataset.i!==i);
      if(+p.dataset.i===i){var m=+p.dataset.mid;p.style.transform=on?'translate('+(Math.cos(m)*6)+'px,'+(Math.sin(m)*6)+'px)':'';}});
    bars.querySelectorAll('.ins-row').forEach(function(r){r.classList.toggle('hot',on&&+r.dataset.i===i);});
  }
  function showTip(e,i){
    var r=rows[i]; if(!r)return;
    var total=rows.reduce(function(s,x){return s+x.c;},0);
    tip.textContent=r.n+' — '+r.c.toLocaleString('id-ID')+' ('+(total?Math.round(r.c/total*100):0)+'%)';
    tip.hidden=false;
    tip.style.left=Math.min(window.innerWidth-220,Math.max(8,e.clientX-60))+'px';
    tip.style.top=(e.clientY-44)+'px';
  }
  svg.addEventListener('mousemove',function(e){var p=e.target.closest('path,circle');if(p){hot(+p.dataset.i,true);showTip(e,+p.dataset.i);}else{hot(0,false);tip.hidden=true;}});
  svg.addEventListener('mouseleave',function(){hot(0,false);tip.hidden=true;});
  bars.addEventListener('mouseover',function(e){var r=e.target.closest('.ins-row');if(r){hot(+r.dataset.i,true);showTip(e,+r.dataset.i);}});
  bars.addEventListener('mouseleave',function(){hot(0,false);tip.hidden=true;});
  selMetric.onchange=function(e){metric=e.target.value;render();};
  document.getElementById('insSort').onchange=function(e){sort=e.target.value;render();};
  document.getElementById('insMinus').onclick=function(){if(topN>3){topN--;render();}};
  document.getElementById('insPlus').onclick=function(){if(topN<8){topN++;render();}};
  document.getElementById('insReset').onclick=function(){metric=DATA.default||'gmd';sort='count';topN=6;
    selMetric.value=metric;document.getElementById('insSort').value='count';render();};
  document.getElementById('insCsv').onclick=function(){
    var total=rows.reduce(function(s,x){return s+x.c;},0);
    var csv='kategori,jumlah,persen\n'+rows.map(function(r){return '"'+r.n.replace(/"/g,'""')+'",'+r.c+','+(total?Math.round(r.c/total*100):0);}).join('\n');
    var a=document.createElement('a');a.download='wawasan-'+metric+'.csv';
    a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv'}));a.click();URL.revokeObjectURL(a.href);
  };
  document.getElementById('insPng').onclick=function(){
    var total=rows.reduce(function(s,x){return s+x.c;},0);
    if(!total)return;
    var cv=document.createElement('canvas');cv.width=980;cv.height=520;var x=cv.getContext('2d');
    x.fillStyle='#ffffff';x.fillRect(0,0,980,520);
    x.fillStyle='#123138';x.font='700 24px system-ui';x.fillText('Wawasan Koleksi — '+LABEL[metric],32,44);
    if(rows.length===1){x.beginPath();x.arc(170,260,79,0,Math.PI*2);x.lineWidth=34;x.strokeStyle=cols[0];x.stroke();}
    else{var a=-Math.PI/2;rows.forEach(function(r,i){var span=(r.c/total)*Math.PI*2;
      x.beginPath();x.moveTo(170+62*Math.cos(a),260+62*Math.sin(a));
      x.arc(170,260,96,a,a+span);x.arc(170,260,62,a+span,a,true);x.closePath();
      x.fillStyle=cols[i];x.fill();a+=span;});}
    x.fillStyle='#123138';x.font='800 30px system-ui';x.textAlign='center';
    x.fillText(total.toLocaleString('id-ID'),170,256);x.font='400 13px system-ui';x.fillText('koleksi',170,278);x.textAlign='left';
    var y=90,mx=Math.max.apply(null,rows.map(function(z){return z.c;}));
    rows.forEach(function(r,i){
      x.fillStyle=cols[i];x.beginPath();x.roundRect(360,y,14,14,4);x.fill();
      x.fillStyle='#123138';x.font='600 15px system-ui';x.fillText(r.n,384,y+12);
      x.font='800 15px ui-monospace,monospace';x.fillText(r.c.toLocaleString('id-ID'),760,y+12);
      x.fillStyle='#48656d';x.font='400 13px system-ui';x.fillText((total?Math.round(r.c/total*100):0)+'%',830,y+12);
      x.fillStyle='rgba(10,60,70,.12)';x.fillRect(384,y+22,520,6);
      x.fillStyle=cols[i];x.fillRect(384,y+22,520*(r.c/mx),6);
      y+=48;
    });
    var dl=document.createElement('a');dl.download='wawasan-'+metric+'.png';dl.href=cv.toDataURL('image/png');dl.click();
  };
  render();
})();
</script>