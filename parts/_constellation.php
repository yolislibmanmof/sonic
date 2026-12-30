<?php
# @Filename: _constellation.php (SONIC Constellation v2 — auto-fit isi kanvas, label anti-tabrakan, latar bintang)
if (!defined('INDEX_AUTH')) { die('can not access this file directly'); }
require_once __DIR__ . '/_security.php';
if ((int)($sysconf['template']['sonic_constellation'] ?? 1) !== 1) return;
global $dbs;
if (!function_exists('sonic_constellation_data')) {
    function sonic_constellation_data($dbs) {
        return sonic_cache('sonic_constellation_v1', 600, function () use ($dbs) {
            $g = ['topik'=>['nodes'=>[],'edges'=>[]], 'pengarang'=>['nodes'=>[],'edges'=>[]], 'kata'=>['nodes'=>[],'edges'=>[]]];
            try {
                $q = $dbs->query("SELECT mt.topic_id id, mt.topic n, COUNT(bt.biblio_id) c FROM mst_topic mt
                                  JOIN biblio_topic bt ON mt.topic_id=bt.topic_id
                                  JOIN biblio b ON bt.biblio_id=b.biblio_id AND b.opac_hide=0
                                  GROUP BY mt.topic_id, mt.topic ORDER BY c DESC LIMIT 26");
                if ($q) while ($r = $q->fetch_assoc()) $g['topik']['nodes'][] = ['id'=>'t'.$r['id'], 'n'=>(string)$r['n'], 'c'=>(int)$r['c']];
                $q = $dbs->query("SELECT bt1.topic_id a, bt2.topic_id b, COUNT(*) w FROM biblio_topic bt1
                                  JOIN biblio_topic bt2 ON bt1.biblio_id=bt2.biblio_id AND bt1.topic_id<bt2.topic_id
                                  JOIN biblio b ON bt1.biblio_id=b.biblio_id AND b.opac_hide=0
                                  GROUP BY bt1.topic_id, bt2.topic_id ORDER BY w DESC LIMIT 60");
                if ($q) while ($r = $q->fetch_assoc()) $g['topik']['edges'][] = ['a'=>'t'.$r['a'], 'b'=>'t'.$r['b'], 'w'=>(int)$r['w']];
                $q = $dbs->query("SELECT ma.author_id id, ma.author_name n, COUNT(ba.biblio_id) c FROM mst_author ma
                                  JOIN biblio_author ba ON ma.author_id=ba.author_id
                                  JOIN biblio b ON ba.biblio_id=b.biblio_id AND b.opac_hide=0
                                  GROUP BY ma.author_id, ma.author_name ORDER BY c DESC LIMIT 26");
                if ($q) while ($r = $q->fetch_assoc()) $g['pengarang']['nodes'][] = ['id'=>'a'.$r['id'], 'n'=>(string)$r['n'], 'c'=>(int)$r['c']];
                $q = $dbs->query("SELECT ba1.author_id a, ba2.author_id b, COUNT(*) w FROM biblio_author ba1
                                  JOIN biblio_author ba2 ON ba1.biblio_id=ba2.biblio_id AND ba1.author_id<ba2.author_id
                                  JOIN biblio b ON ba1.biblio_id=b.biblio_id AND b.opac_hide=0
                                  GROUP BY ba1.author_id, ba2.author_id ORDER BY w DESC LIMIT 60");
                if ($q) while ($r = $q->fetch_assoc()) $g['pengarang']['edges'][] = ['a'=>'a'.$r['a'], 'b'=>'a'.$r['b'], 'w'=>(int)$r['w']];
                $stop = array_flip(['dan','atau','yang','di','ke','dari','untuk','pada','dengan','the','of','and','for','in','on','a','an','to','with','by','is','are','vol','jilid','edisi']);
                $freq = []; $co = []; $titles = [];
                $q = $dbs->query("SELECT title FROM biblio WHERE opac_hide=0 LIMIT 200");
                if ($q) while ($r = $q->fetch_assoc()) $titles[] = (string)$r['title'];
                foreach ($titles as $t) {
                    $ws = preg_split('/[^a-z0-9]+/u', mb_strtolower($t), -1, PREG_SPLIT_NO_EMPTY);
                    $uniq = [];
                    foreach ($ws as $w) { if (mb_strlen($w) < 4 || isset($stop[$w])) continue; $uniq[$w] = true; $freq[$w] = ($freq[$w] ?? 0) + 1; }
                    $uk = array_keys($uniq);
                    for ($i = 0; $i < count($uk); $i++) for ($j = $i + 1; $j < count($uk); $j++) {
                        $pair = [$uk[$i], $uk[$j]]; sort($pair); $k = $pair[0] . '|' . $pair[1];
                        $co[$k] = ($co[$k] ?? 0) + 1;
                    }
                }
                arsort($freq); $top = array_slice($freq, 0, 24, true);
                foreach ($top as $w => $c) $g['kata']['nodes'][] = ['id'=>'w'.$w, 'n'=>$w, 'c'=>$c];
                arsort($co); $n = 0;
                foreach ($co as $k => $w) {
                    list($a, $b) = explode('|', $k);
                    if (!isset($top[$a]) || !isset($top[$b])) continue;
                    $g['kata']['edges'][] = ['a'=>'w'.$a, 'b'=>'w'.$b, 'w'=>$w];
                    if (++$n >= 60) break;
                }
            } catch (Throwable $e) {}
            $def = 'kata'; $best = -1;
            foreach ($g as $k => $v) { if (count($v['nodes']) > $best) { $best = count($v['nodes']); $def = $k; } }
            $g['default'] = $def;
            return $g;
        });
    }
}
$KG = sonic_constellation_data($dbs);
?>
<section class="sonic-kg" id="sonicConstellation" aria-label="Peta ilmu interaktif">
  <div class="kg-aurora" aria-hidden="true"></div>
  <div class="sonic-container kg-inner">
    <div class="kg-head">
      <div>
        <span class="kg-eyebrow"><i class="fas fa-project-diagram" aria-hidden="true"></i> Peta ilmu</span>
        <h3 class="kg-title">Konstelasi Pengetahuan</h3>
        <p class="kg-sub">Simpul = topik/pengarang/kata kunci; garis = kemunculan bersama. Drag simpul, scroll untuk zoom, klik simpul untuk menelusuri.</p>
      </div>
      <div class="kg-controls" role="group" aria-label="Kontrol peta">
        <select class="kg-select" id="kgMetric" aria-label="Sumber simpul">
          <option value="topik">Topik</option>
          <option value="pengarang">Pengarang</option>
          <option value="kata">Kata Kunci</option>
        </select>
        <button type="button" class="kg-btn" id="kgPlay" aria-label="Jeda fisika" aria-pressed="true"><i class="fas fa-pause"></i></button>
        <button type="button" class="kg-btn" id="kgZoomIn" aria-label="Perbesar"><i class="fas fa-plus"></i></button>
        <button type="button" class="kg-btn" id="kgZoomOut" aria-label="Perkecil"><i class="fas fa-minus"></i></button>
        <button type="button" class="kg-btn" id="kgFit" aria-label="Pas-kan ke kanvas"><i class="fas fa-expand"></i></button>
        <button type="button" class="kg-btn" id="kgLabels" aria-label="Semua label" aria-pressed="false"><i class="fas fa-tag"></i></button>
        <button type="button" class="kg-btn" id="kgHeat" aria-label="Acak tata letak"><i class="fas fa-fire"></i></button>
        <button type="button" class="kg-btn kg-wide" id="kgReset">Reset</button>
        <button type="button" class="kg-btn kg-wide kg-amber" id="kgPng"><i class="fas fa-image"></i> PNG</button>
      </div>
    </div>
    <div class="kg-chips" id="kgChips"></div>
    <div class="kg-stage" id="kgStage">
      <canvas id="kgCanvas"></canvas>
      <div class="kg-empty" id="kgEmpty" hidden>Belum ada data untuk sumber ini.</div>
    </div>
    <div class="kg-legend"><span><i class="kg-dot"></i> ukuran = jumlah koleksi</span><span><i class="kg-line"></i> garis = kemunculan bersama</span><span>warna = klaster</span></div>
  </div>
  <div class="kg-tip" id="kgTip" role="tooltip" hidden></div>
</section>
<style>
.sonic-kg{--k-ink:var(--sonic-text,#eaf6f7);--k-mut:var(--sonic-muted,#9fc2c7);--k-surf:rgba(255,255,255,.05);--k-line:rgba(255,255,255,.12);position:relative;overflow:hidden;padding:2.6rem 0;border-block:1px solid var(--k-line);background:var(--k-surf)}
html[data-theme="light"] .sonic-kg{--k-surf:#ffffff;--k-line:rgba(10,60,70,.12)}
.kg-aurora{position:absolute;inset:0;pointer-events:none;background:radial-gradient(45% 110% at 12% 0%,hsl(265 80% 55% / .10),transparent 60%),radial-gradient(50% 110% at 88% 100%,hsl(190 85% 50% / .12),transparent 60%)}
.kg-inner{position:relative}
.kg-head{display:flex;flex-wrap:wrap;gap:1rem;align-items:flex-end;justify-content:space-between;margin-bottom:.9rem}
.kg-eyebrow{display:inline-flex;gap:.4rem;align-items:center;font-size:.66rem;font-weight:800;letter-spacing:.16em;text-transform:uppercase;color:hsl(265 75% 60%)}
.kg-title{font-size:1.4rem;font-weight:800;color:var(--k-ink);margin:.35rem 0 .2rem}
.kg-sub{font-size:.8rem;color:var(--k-mut);max-width:600px}
.kg-controls{display:flex;align-items:center;gap:.4rem;flex-wrap:wrap}
.kg-select{height:34px;border-radius:9px;border:1px solid var(--k-line);background:var(--k-surf);color:var(--k-ink);font-size:.8rem;padding:0 .5rem;cursor:pointer}
.kg-btn{display:inline-flex;align-items:center;justify-content:center;gap:.4rem;min-width:34px;height:34px;padding:0 .6rem;border-radius:9px;border:1px solid var(--k-line);background:transparent;color:var(--k-ink);cursor:pointer;font-size:.85rem;font-weight:700;transition:transform .2s,border-color .2s,color .2s}
.kg-btn:hover{transform:translateY(-2px);border-color:hsl(265 80% 60% / .7)}
.kg-btn.on{border-color:hsl(150 70% 45%);color:hsl(150 70% 42%);background:hsl(150 70% 45% / .12)}
.kg-amber{background:linear-gradient(135deg,hsl(38 96% 55%),hsl(25 96% 52%));color:#241a00;border-color:transparent}
.kg-chips{display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:.8rem}
.kg-chip{display:inline-flex;gap:.4rem;align-items:center;font-size:.74rem;color:var(--k-mut);background:var(--k-surf);border:1px solid var(--k-line);padding:.32rem .7rem;border-radius:999px}
.kg-chip b{color:var(--k-ink)}
.kg-chip i{color:hsl(265 75% 60%)}
.kg-stage{position:relative;height:520px;border:1px solid var(--k-line);border-radius:16px;background:var(--k-surf);overflow:hidden;cursor:grab;touch-action:none}
.kg-stage:active{cursor:grabbing}
#kgCanvas{position:absolute;inset:0;width:100%;height:100%;display:block}
.kg-empty{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:var(--k-mut);font-size:.9rem}
.kg-legend{display:flex;gap:1.2rem;flex-wrap:wrap;justify-content:center;margin-top:.7rem;font-size:.7rem;color:var(--k-mut)}
.kg-dot{display:inline-block;width:10px;height:10px;border-radius:50%;background:hsl(190 75% 50%);margin-right:.3rem}
.kg-line{display:inline-block;width:16px;height:2px;background:var(--k-mut);margin-right:.3rem;vertical-align:middle}
.kg-tip{position:fixed;z-index:9999;pointer-events:none;background:hsl(265 50% 12%);color:#f0eaf7;border:1px solid hsl(265 70% 50% / .6);padding:.4rem .6rem;border-radius:8px;font-size:.72rem;box-shadow:0 8px 20px -8px rgba(0,0,0,.6);max-width:240px}
html[data-theme="light"] .kg-tip{background:#241a38}
@media (max-width:640px){.kg-stage{height:380px}}
@media (prefers-reduced-motion:reduce){.kg-btn{transition:none}}
</style>
<script>
(function(){
  var DATA=<?= json_encode($KG, JSON_UNESCAPED_UNICODE) ?>;
  var stage=document.getElementById('kgStage'), cv=document.getElementById('kgCanvas'),
      tip=document.getElementById('kgTip'), empty=document.getElementById('kgEmpty'),
      chips=document.getElementById('kgChips'), playBtn=document.getElementById('kgPlay');
  if(!stage||!cv) return;
  var ctx=cv.getContext('2d');
  var reduce=matchMedia('(prefers-reduced-motion:reduce)').matches;
  var PAL=['#2fa3ad','#ffb020','#ff5d47','#2f9dff','#1fbf7f','#b45cff','#ff7ab8','#37b7c2'];
  var metric=DATA.default||'kata', nodes=[], edges=[], byId={}, clusters=0, labelThr=1e9, maxw=1;
  var view={s:1,ox:0,oy:0}, target=null, userView=false, alpha=1, playing=!reduce, allLabels=false;
  var hover=-1, dragNode=-1, panning=null, moved=0, W=0, H=0, dpr=1, stars=[];
  var lastTheme=null, TINK='#eaf6f7', TSURF='#fff';
  function esc(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML;}
  function resize(){
    dpr=Math.min(2,window.devicePixelRatio||1);
    W=stage.clientWidth; H=stage.clientHeight;
    cv.width=W*dpr; cv.height=H*dpr;
    ctx.setTransform(dpr,0,0,dpr,0,0);
    stars=[];
    for(var i=0;i<110;i++)stars.push({x:Math.random()*W,y:Math.random()*H,r:Math.random()*1.3+0.3,a:Math.random()*0.10+0.03});
    if(!userView)target=fitTarget();
  }
  function fitTarget(){
    if(!nodes.length)return {s:1,ox:W/2,oy:H/2};
    var minx=1e9,maxx=-1e9,miny=1e9,maxy=-1e9;
    nodes.forEach(function(n){
      minx=Math.min(minx,n.x-n.r);maxx=Math.max(maxx,n.x+n.r);
      miny=Math.min(miny,n.y-n.r);maxy=Math.max(maxy,n.y+n.r);
    });
    var pad=70, bw=Math.max(60,maxx-minx), bh=Math.max(60,maxy-miny);
    var s=Math.min((W-pad*2)/bw,(H-pad*2)/bh);
    s=Math.min(2.4,Math.max(0.4,s));
    return {s:s,ox:W/2-s*(minx+maxx)/2,oy:H/2-s*(miny+maxy)/2};
  }
  function load(){
    var g=DATA[metric]||{nodes:[],edges:[]};
    byId={}; nodes=g.nodes.map(function(n,i){
      var a=(i/Math.max(1,g.nodes.length))*Math.PI*2, r=140+Math.random()*80;
      var o={id:n.id,n:n.n,c:n.c,x:Math.cos(a)*r,y:Math.sin(a)*r,vx:0,vy:0,r:7+Math.sqrt(n.c)*3,deg:0,cl:0};
      byId[n.id]=i; return o;
    });
    edges=[];
    (g.edges||[]).forEach(function(e){
      if(byId[e.a]===undefined||byId[e.b]===undefined)return;
      edges.push({a:byId[e.a],b:byId[e.b],w:e.w});
      nodes[byId[e.a]].deg++; nodes[byId[e.b]].deg++;
    });
    var par=nodes.map(function(_,i){return i;});
    function find(i){while(par[i]!==i){par[i]=par[par[i]];i=par[i];}return i;}
    edges.forEach(function(e){var a=find(e.a),b=find(e.b);if(a!==b)par[a]=b;});
    var roots={}; clusters=0;
    nodes.forEach(function(n,i){var r=find(i);if(roots[r]===undefined)roots[r]=clusters++;n.cl=roots[r];n.color=PAL[n.cl%PAL.length];});
    var sorted=nodes.slice().sort(function(a,b){return b.c-a.c;});
    labelThr=(sorted[9]||{c:1e9}).c;
    maxw=edges.reduce(function(m,e){return Math.max(m,e.w);},1);
    alpha=1; hover=-1; dragNode=-1; userView=false;
    empty.hidden=nodes.length>0;
    chips.innerHTML='<span class="kg-chip"><i class="fas fa-circle"></i><b>'+nodes.length+'</b> simpul</span>'+
      '<span class="kg-chip"><i class="fas fa-link"></i><b>'+edges.length+'</b> hubungan</span>'+
      '<span class="kg-chip"><i class="fas fa-layer-group"></i><b>'+clusters+'</b> klaster</span>'+
      '<span class="kg-chip"><i class="fas fa-weight-hanging"></i> terkuat: <b>'+maxw+'</b></span>';
    if(reduce){for(var i=0;i<320;i++)step();alpha=0;}
    target=fitTarget(); view={s:target.s,ox:target.ox,oy:target.oy};
    draw();
  }
  function step(){
    var i,j,n,m,dx,dy,d2,d,f;
    for(i=0;i<nodes.length;i++){
      n=nodes[i];
      for(j=i+1;j<nodes.length;j++){
        m=nodes[j]; dx=n.x-m.x; dy=n.y-m.y; d2=dx*dx+dy*dy+0.01;
        if(d2>90000)continue;
        f=2200/d2; d=Math.sqrt(d2); dx/=d; dy/=d;
        n.vx+=dx*f; n.vy+=dy*f; m.vx-=dx*f; m.vy-=dy*f;
      }
      n.vx-=n.x*0.010; n.vy-=n.y*0.010;
    }
    edges.forEach(function(e){
      var a=nodes[e.a],b=nodes[e.b];
      var dx=b.x-a.x,dy=b.y-a.y,d=Math.sqrt(dx*dx+dy*dy)+0.01;
      var rest=110+Math.min(70,70/(e.w||1));
      var f=(d-rest)*0.005*(1+Math.min(2,e.w*0.2));
      dx/=d;dy/=d;
      a.vx+=dx*f;a.vy+=dy*f;b.vx-=dx*f;b.vy-=dy*f;
    });
    nodes.forEach(function(n,i){
      if(i===dragNode){n.vx=0;n.vy=0;return;}
      n.vx*=0.85;n.vy*=0.85;
      n.x+=n.vx*alpha;n.y+=n.vy*alpha;
    });
    alpha=Math.max(0.02,alpha*0.995);
  }
  function sx(x){return x*view.s+view.ox;} function sy(y){return y*view.s+view.oy;}
  function wx(x){return (x-view.ox)/view.s;} function wy(y){return (y-view.oy)/view.s;}
  function nr(n){return Math.min(26,Math.max(5,n.r*view.s));}
  function draw(){
    ctx.clearRect(0,0,W,H);
    var th=document.documentElement.getAttribute('data-theme')||'dark';
    if(th!==lastTheme){lastTheme=th;var cs=getComputedStyle(stage);
      TINK=cs.getPropertyValue('--k-ink').trim()||TINK;TSURF=cs.getPropertyValue('--k-surf').trim()||TSURF;}
    var ink=TINK, surf=TSURF;
    // latar bintang + vignette
    ctx.fillStyle=ink;
    stars.forEach(function(s){ctx.globalAlpha=s.a;ctx.beginPath();ctx.arc(s.x,s.y,s.r,0,Math.PI*2);ctx.fill();});
    ctx.globalAlpha=1;
    var vg=ctx.createRadialGradient(W/2,H/2,Math.min(W,H)*0.2,W/2,H/2,Math.max(W,H)*0.75);
    vg.addColorStop(0,'rgba(0,0,0,0)');vg.addColorStop(1, surf.indexOf('255')>=0?'rgba(10,60,70,.06)':'rgba(0,0,0,.28)');
    ctx.fillStyle=vg;ctx.fillRect(0,0,W,H);
    // garis
    edges.forEach(function(e){
      var a=nodes[e.a],b=nodes[e.b];
      var hotE=(hover===e.a||hover===e.b);
      ctx.strokeStyle=a.color;
      ctx.globalAlpha=hotE?0.85:(0.10+0.30*(e.w/maxw));
      ctx.lineWidth=Math.min(4,(hotE?2.2:1+1.4*(e.w/maxw))*Math.min(1.6,view.s));
      ctx.beginPath();
      var mx=(sx(a.x)+sx(b.x))/2, my=(sy(a.y)+sy(b.y))/2;
      var nx=-(sy(b.y)-sy(a.y)), ny=(sx(b.x)-sx(a.x));
      var nl=Math.sqrt(nx*nx+ny*ny)||1;
      ctx.moveTo(sx(a.x),sy(a.y));
      ctx.quadraticCurveTo(mx+nx/nl*14*view.s,my+ny/nl*14*view.s,sx(b.x),sy(b.y));
      ctx.stroke();
    });
    ctx.globalAlpha=1;
    // simpul
    var neigh={};
    if(hover>=0)edges.forEach(function(e){if(e.a===hover)neigh[e.b]=1;if(e.b===hover)neigh[e.a]=1;});
    nodes.forEach(function(n,i){
      var isH=i===hover, nb=!!neigh[i];
      var dim=hover>=0&&!isH&&!nb;
      ctx.globalAlpha=dim?0.25:1;
      ctx.shadowColor=n.color; ctx.shadowBlur=isH?24:12;
      ctx.fillStyle=n.color;
      ctx.beginPath(); ctx.arc(sx(n.x),sy(n.y),nr(n)*(isH?1.25:1),0,Math.PI*2); ctx.fill();
      ctx.shadowBlur=0;
      ctx.strokeStyle=ink; ctx.globalAlpha=dim?0.15:0.5; ctx.lineWidth=1; ctx.stroke();
      ctx.globalAlpha=1;
    });
    // label anti-tabrakan (prioritas: hover, tetangga, lalu count)
    var order=nodes.map(function(_,i){return i;}).sort(function(a,b){
      var pa=a===hover?0:(neigh[a]?1:2), pb=b===hover?0:(neigh[b]?1:2);
      return pa-pb || nodes[b].c-nodes[a].c;
    });
    var placed=[];
    var fh=Math.round(11*Math.min(1.4,Math.max(0.8,view.s)));
    ctx.font='600 '+fh+'px system-ui'; ctx.textAlign='center'; ctx.textBaseline='alphabetic';
    order.forEach(function(i){
      var n=nodes[i];
      var show=allLabels||i===hover||neigh[i]||n.c>=labelThr;
      if(!show)return;
      var tw=ctx.measureText(n.n).width;
      var rx=sx(n.x)-tw/2-5, ry=sy(n.y)-nr(n)-8-fh, rw=tw+10, rh=fh+6;
      if(rx<2||rx+rw>W-2||ry<2||ry+rh>H-2)return;
      var clash=placed.some(function(p){return rx<p.x+p.w&&rx+rw>p.x&&ry<p.y+p.h&&ry+rh>p.y;});
      if(clash&&i!==hover&&!neigh[i])return;
      ctx.globalAlpha=0.82; ctx.fillStyle=surf;
      ctx.beginPath(); ctx.roundRect(rx,ry,rw,rh,6); ctx.fill();
      ctx.globalAlpha=1; ctx.fillStyle=ink;
      ctx.fillText(n.n, sx(n.x), ry+fh+1);
      placed.push({x:rx,y:ry,w:rw,h:rh});
    });
  }
  function loop(){
    if(playing&&alpha>0.02&&!document.hidden)step();
    if(!userView&&nodes.length){
      target=fitTarget();
      view.s+=(target.s-view.s)*0.08;
      view.ox+=(target.ox-view.ox)*0.08;
      view.oy+=(target.oy-view.oy)*0.08;
    }
    draw();
    requestAnimationFrame(loop);
  }
  function hit(x,y){
    for(var i=nodes.length-1;i>=0;i--){
      var n=nodes[i],dx=x-sx(n.x),dy=y-sy(n.y);
      if(dx*dx+dy*dy<=Math.pow(nr(n)+4,2))return i;
    }
    return -1;
  }
  function link(n){
    if(metric==='topik')return 'index.php?search=search&subject='+encodeURIComponent(n.n);
    if(metric==='pengarang')return 'index.php?search=search&author='+encodeURIComponent(n.n);
    return 'index.php?search=search&keywords='+encodeURIComponent(n.n);
  }
  stage.addEventListener('pointerdown',function(e){
    var r=stage.getBoundingClientRect(),x=e.clientX-r.left,y=e.clientY-r.top;
    moved=0; var h=hit(x,y);
    if(h>=0){dragNode=h;alpha=Math.max(alpha,0.5);}
    else{panning={x:e.clientX,y:e.clientY,ox:view.ox,oy:view.oy};userView=true;}
    stage.setPointerCapture(e.pointerId);
  });
  stage.addEventListener('pointermove',function(e){
    var r=stage.getBoundingClientRect(),x=e.clientX-r.left,y=e.clientY-r.top;
    if(dragNode>=0){nodes[dragNode].x=wx(x);nodes[dragNode].y=wy(y);moved+=1;return;}
    if(panning){view.ox=panning.ox+(e.clientX-panning.x);view.oy=panning.oy+(e.clientY-panning.y);moved+=1;return;}
    var h=hit(x,y);
    if(h!==hover)hover=h;
    if(h>=0){
      var n=nodes[h];
      tip.textContent=n.n+' — '+n.c+' koleksi · '+n.deg+' hubungan';
      tip.hidden=false;
      tip.style.left=Math.min(window.innerWidth-250,Math.max(8,e.clientX-60))+'px';
      tip.style.top=(e.clientY-44)+'px';
      stage.style.cursor='pointer';
    } else {tip.hidden=true;stage.style.cursor='';}
  });
  stage.addEventListener('pointerup',function(){
    if(dragNode>=0&&moved<4)location.href=link(nodes[dragNode]);
    dragNode=-1;panning=null;
  });
  stage.addEventListener('pointerleave',function(){hover=-1;tip.hidden=true;});
  stage.addEventListener('wheel',function(e){
    e.preventDefault(); userView=true;
    var r=stage.getBoundingClientRect(),x=e.clientX-r.left,y=e.clientY-r.top;
    var f=e.deltaY<0?1.12:0.89, ns=Math.min(3,Math.max(0.4,view.s*f));
    view.ox=x-(x-view.ox)*(ns/view.s); view.oy=y-(y-view.oy)*(ns/view.s); view.s=ns;
  },{passive:false});
  function syncPlay(){
    playBtn.innerHTML=playing?'<i class="fas fa-pause"></i>':'<i class="fas fa-play"></i>';
    playBtn.setAttribute('aria-pressed',playing?'true':'false');
    playBtn.classList.toggle('on',playing);
  }
  playBtn.onclick=function(){playing=!playing;if(playing)alpha=Math.max(alpha,0.4);syncPlay();};
  document.getElementById('kgZoomIn').onclick=function(){userView=true;view.s=Math.min(3,view.s*1.2);};
  document.getElementById('kgZoomOut').onclick=function(){userView=true;view.s=Math.max(0.4,view.s/1.2);};
  document.getElementById('kgFit').onclick=function(){userView=false;target=fitTarget();};
  document.getElementById('kgLabels').onclick=function(e){allLabels=!allLabels;e.currentTarget.classList.toggle('on',allLabels);e.currentTarget.setAttribute('aria-pressed',allLabels?'true':'false');};
  document.getElementById('kgHeat').onclick=function(){nodes.forEach(function(n){n.x=(Math.random()-0.5)*340;n.y=(Math.random()-0.5)*340;n.vx=0;n.vy=0;});alpha=1;userView=false;};
  document.getElementById('kgReset').onclick=function(){metric=DATA.default||'kata';document.getElementById('kgMetric').value=metric;allLabels=false;playing=!reduce;syncPlay();load();};
  document.getElementById('kgMetric').onchange=function(e){metric=e.target.value;load();};
  document.getElementById('kgPng').onclick=function(){
    var out=document.createElement('canvas');out.width=cv.width;out.height=cv.height;
    var o=out.getContext('2d');
    o.fillStyle=getComputedStyle(stage).backgroundColor||'#fff';o.fillRect(0,0,out.width,out.height);
    o.drawImage(cv,0,0);
    var a=document.createElement('a');a.download='konstelasi-'+metric+'.png';a.href=out.toDataURL('image/png');a.click();
  };
  window.addEventListener('resize',resize);
  document.getElementById('kgMetric').value=metric;
  syncPlay(); resize(); load(); requestAnimationFrame(loop);
})();
</script>