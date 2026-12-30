<?php
# @Filename: _coverflow.php (SONIC Coverflow v2 — autoplay rAF kontinu, play/pause nyata, kecepatan live)
if (!defined('INDEX_AUTH')) { die('can not access this file directly'); }
require_once __DIR__ . '/_security.php';
if ((int)($sysconf['template']['sonic_coverflow'] ?? 1) !== 1) return;
global $dbs;
if (!function_exists('sonic_coverflow_pools')) {
    function sonic_coverflow_pools($dbs) {
        return sonic_cache('sonic_coverflow_v1', 300, function () use ($dbs) {
            $cols = "b.biblio_id, b.title, b.image, b.publish_year,
                (SELECT GROUP_CONCAT(ma.author_name SEPARATOR ' · ') FROM biblio_author ba JOIN mst_author ma ON ba.author_id=ma.author_id WHERE ba.biblio_id=b.biblio_id) author";
            $p = ['latest'=>[], 'trending'=>[], 'popular'=>[]];
            try {
                $q = $dbs->query("SELECT {$cols} FROM biblio b WHERE b.opac_hide=0 ORDER BY b.last_update DESC LIMIT 9");
                if ($q) while ($r = $q->fetch_assoc()) $p['latest'][] = $r;
                $q = $dbs->query("SELECT {$cols}, COUNT(l.loan_id) s FROM loan l JOIN item i ON l.item_code=i.item_code JOIN biblio b ON i.biblio_id=b.biblio_id
                                  WHERE l.loan_date>=DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND b.opac_hide=0 GROUP BY b.biblio_id ORDER BY s DESC LIMIT 9");
                if ($q) while ($r = $q->fetch_assoc()) $p['trending'][] = $r;
                $q = $dbs->query("SELECT {$cols}, COUNT(l.loan_id) s FROM loan l JOIN item i ON l.item_code=i.item_code JOIN biblio b ON i.biblio_id=b.biblio_id
                                  WHERE b.opac_hide=0 GROUP BY b.biblio_id ORDER BY s DESC LIMIT 9");
                if ($q) while ($r = $q->fetch_assoc()) $p['popular'][] = $r;
                if (!$p['trending']) $p['trending'] = $p['latest'];
                if (!$p['popular']) $p['popular'] = $p['latest'];
            } catch (Throwable $e) {}
            foreach ($p as &$list) {
                foreach ($list as &$r) {
                    $img = (string)($r['image'] ?? '');
                    $r['cover'] = function_exists('sonic_thumb_url') ? sonic_thumb_url($img, 240, 'docs')
                              : './lib/minigalnano/createthumb.php?filename=' . urlencode('images/docs/' . $img) . '&width=240';
                }
                unset($r);
            }
            unset($list);
            return $p;
        });
    }
}
$CF = sonic_coverflow_pools($dbs);
?>
<section class="sonic-cf" id="sonicCoverflow" aria-label="Galeri 3D koleksi">
  <div class="cf-aurora" aria-hidden="true"></div>
  <div class="sonic-container cf-inner">
    <div class="cf-head">
      <div>
        <span class="cf-eyebrow"><i class="fas fa-cube" aria-hidden="true"></i> Sorotan koleksi</span>
        <h3 class="cf-title">Galeri 3D Koleksi</h3>
        <p class="cf-sub">Tekan Play untuk putar otomatis halus; geser, scroll, atau panah untuk kendali manual.</p>
      </div>
      <div class="cf-controls" role="group" aria-label="Kontrol galeri">
        <select class="cf-select" id="cfSource" aria-label="Sumber koleksi">
          <option value="latest">Terbaru</option>
          <option value="trending">Trending</option>
          <option value="popular">Terpopuler</option>
        </select>
        <select class="cf-select" id="cfSpeed" aria-label="Kecepatan putar">
          <option value="6">Lambat</option>
          <option value="14" selected>Sedang</option>
          <option value="30">Cepat</option>
        </select>
        <button type="button" class="cf-btn" id="cfPlay" aria-label="Putar otomatis" aria-pressed="false"><i class="fas fa-play"></i></button>
        <button type="button" class="cf-btn" id="cfPrev" aria-label="Putar kiri"><i class="fas fa-chevron-left"></i></button>
        <button type="button" class="cf-btn" id="cfNext" aria-label="Putar kanan"><i class="fas fa-chevron-right"></i></button>
        <button type="button" class="cf-btn" id="cfShuffle" aria-label="Acak urutan"><i class="fas fa-random"></i></button>
        <button type="button" class="cf-btn cf-wide" id="cfReset">Reset</button>
        <button type="button" class="cf-btn cf-wide cf-amber" id="cfOpen"><i class="fas fa-book-open"></i> Buka detail</button>
      </div>
    </div>
    <div class="cf-stage" id="cfStage" tabindex="0" aria-label="Rak sampul 3D">
      <div class="cf-ring" id="cfRing"></div>
      <div class="cf-floor" aria-hidden="true"></div>
    </div>
    <div class="cf-caption" id="cfCaption" aria-live="polite"></div>
  </div>
</section>
<style>
.sonic-cf{--c-ink:var(--sonic-text,#eaf6f7);--c-mut:var(--sonic-muted,#9fc2c7);--c-surf:rgba(255,255,255,.05);--c-line:rgba(255,255,255,.12);position:relative;overflow:hidden;padding:2.6rem 0 3rem;border-block:1px solid var(--c-line);background:var(--c-surf)}
html[data-theme="light"] .sonic-cf{--c-surf:#ffffff;--c-line:rgba(10,60,70,.12)}
.cf-aurora{position:absolute;inset:0;pointer-events:none;background:radial-gradient(50% 120% at 20% 0%,hsl(190 85% 50% / .12),transparent 60%),radial-gradient(45% 120% at 80% 100%,hsl(38 95% 55% / .10),transparent 60%)}
.cf-inner{position:relative}
.cf-head{display:flex;flex-wrap:wrap;gap:1rem;align-items:flex-end;justify-content:space-between;margin-bottom:1rem}
.cf-eyebrow{display:inline-flex;gap:.4rem;align-items:center;font-size:.66rem;font-weight:800;letter-spacing:.16em;text-transform:uppercase;color:hsl(190 75% 45%)}
.cf-title{font-size:1.4rem;font-weight:800;color:var(--c-ink);margin:.35rem 0 .2rem}
.cf-sub{font-size:.8rem;color:var(--c-mut)}
.cf-controls{display:flex;align-items:center;gap:.4rem;flex-wrap:wrap}
.cf-select{height:34px;border-radius:9px;border:1px solid var(--c-line);background:var(--c-surf);color:var(--c-ink);font-size:.8rem;padding:0 .5rem;cursor:pointer}
.cf-btn{display:inline-flex;align-items:center;justify-content:center;gap:.4rem;min-width:34px;height:34px;padding:0 .6rem;border-radius:9px;border:1px solid var(--c-line);background:transparent;color:var(--c-ink);cursor:pointer;font-size:.85rem;font-weight:700;transition:transform .2s,border-color .2s,color .2s}
.cf-btn:hover{transform:translateY(-2px);border-color:hsl(190 80% 50% / .7)}
.cf-btn.on{border-color:hsl(150 70% 45%);color:hsl(150 70% 42%);background:hsl(150 70% 45% / .12)}
.cf-amber{background:linear-gradient(135deg,hsl(38 96% 55%),hsl(25 96% 52%));color:#241a00;border-color:transparent}
.cf-stage{position:relative;height:320px;perspective:1100px;outline:none;cursor:grab;touch-action:pan-y}
.cf-stage:active{cursor:grabbing}
.cf-ring{position:absolute;inset:0;transform-style:preserve-3d}
.cf-card{position:absolute;left:50%;top:24px;width:150px;height:220px;margin-left:-75px;border-radius:10px;overflow:hidden;background:var(--c-line);box-shadow:0 18px 40px -18px rgba(0,0,0,.6);transition:transform .6s cubic-bezier(.2,.8,.2,1),opacity .6s,filter .6s;-webkit-box-reflect:below 4px linear-gradient(transparent 62%,rgba(0,0,0,.28));backface-visibility:hidden}
.cf-card img{width:100%;height:100%;object-fit:cover;display:block}
.cf-card .cf-tag{position:absolute;left:0;right:0;bottom:0;padding:.4rem .5rem;font-size:.62rem;font-weight:700;color:#fff;background:linear-gradient(transparent,rgba(0,0,0,.85));white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.cf-card.active{box-shadow:0 24px 60px -20px hsl(190 85% 50% / .6)}
.cf-floor{position:absolute;left:50%;bottom:-6px;width:min(560px,80%);height:40px;transform:translateX(-50%);background:radial-gradient(50% 50% at 50% 50%,hsl(190 85% 50% / .25),transparent 70%);filter:blur(6px);pointer-events:none}
.cf-caption{display:flex;flex-wrap:wrap;gap:.5rem 1rem;align-items:center;justify-content:center;text-align:center;margin-top:1rem;min-height:44px}
.cf-caption b{font-size:1rem;font-weight:800;color:var(--c-ink)}
.cf-caption span{font-size:.78rem;color:var(--c-mut)}
.cf-empty{color:var(--c-mut);font-size:.85rem;padding:2rem;text-align:center}
@media (max-width:640px){.cf-stage{height:260px}.cf-card{width:120px;height:176px;margin-left:-60px;top:20px}}
@media (prefers-reduced-motion:reduce){.cf-card{transition:none;-webkit-box-reflect:none}}
</style>
<script>
(function(){
  var POOLS=<?= json_encode($CF, JSON_UNESCAPED_UNICODE) ?>;
  var stage=document.getElementById('cfStage'), ring=document.getElementById('cfRing'), cap=document.getElementById('cfCaption'),
      playBtn=document.getElementById('cfPlay');
  if(!stage||!ring) return;
  var reduce=matchMedia('(prefers-reduced-motion:reduce)').matches;
  var source='latest', list=[], N=0, step=0, R=250, rot=0, drag=null, lastActive=-1;
  var playing=!reduce, speed=14, lastTs=null;
  function esc(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML;}
  function syncPlay(){
    playBtn.innerHTML=playing?'<i class="fas fa-pause"></i>':'<i class="fas fa-play"></i>';
    playBtn.setAttribute('aria-pressed',playing?'true':'false');
    playBtn.setAttribute('aria-label',playing?'Jeda putar otomatis':'Putar otomatis');
    playBtn.classList.toggle('on',playing);
  }
  function build(){
    list=(POOLS[source]||[]).slice(0,9);
    N=list.length; lastActive=-1;
    if(!N){ring.innerHTML='';cap.innerHTML='<div class="cf-empty">Belum ada koleksi untuk sumber ini.</div>';return;}
    step=360/N;
    R=Math.max(200, Math.round((75/Math.tan(Math.PI/N))+50));
    ring.innerHTML=list.map(function(b,i){
      return '<div class="cf-card" data-i="'+i+'" role="button" tabindex="-1" aria-label="'+esc(b.title)+'">'+
        '<img loading="lazy" src="'+b.cover+'" alt="" onerror="this.src=\'./images/default/image.png\'">'+
        '<span class="cf-tag">'+esc(b.title)+'</span></div>';
    }).join('');
    rot=0; apply(true);
  }
  function norm(a){a=((a%360)+360)%360; return a>180?a-360:a;}
  function activeIndex(){ if(!N)return 0; return ((Math.round(-rot/step)%N)+N)%N; }
  function apply(instant){
    var cards=ring.children;
    for(var i=0;i<cards.length;i++){
      var a=norm(i*step+rot), rad=a*Math.PI/180, depth=Math.cos(rad);
      cards[i].style.transition=instant?'none':'';
      cards[i].style.transform='rotateY('+a+'deg) translateZ('+R+'px)';
      cards[i].style.opacity=(0.35+0.65*Math.max(0,depth)).toFixed(2);
      cards[i].style.filter='brightness('+(0.55+0.45*Math.max(0,depth)).toFixed(2)+')';
      cards[i].style.zIndex=Math.round(depth*100)+100;
      cards[i].classList.toggle('active', i===activeIndex());
    }
    var ai=activeIndex();
    if(ai!==lastActive){
      lastActive=ai;
      var b=list[ai];
      if(b)cap.innerHTML='<b>'+esc(b.title)+'</b><span>'+esc(b.author||'—')+(b.publish_year?' · '+esc(b.publish_year):'')+'</span>';
    }
  }
  function snap(){ rot=Math.round(rot/step)*step; apply(false); }
  function manual(d){ rot+=d*step; playing?apply(true):apply(false); }
  function loop(ts){
    if(lastTs===null)lastTs=ts;
    var dt=Math.min(0.05,(ts-lastTs)/1000); lastTs=ts;
    if(playing&&!drag&&!document.hidden&&N){ rot-=speed*dt; apply(true); }
    requestAnimationFrame(loop);
  }
  stage.addEventListener('pointerdown',function(e){drag={x:e.clientX,r:rot};stage.setPointerCapture(e.pointerId);});
  stage.addEventListener('pointermove',function(e){if(!drag)return;rot=drag.r+(e.clientX-drag.x)*0.35;apply(true);});
  stage.addEventListener('pointerup',function(){if(drag){drag=null;playing?apply(true):snap();}});
  stage.addEventListener('pointercancel',function(){if(drag){drag=null;playing?apply(true):snap();}});
  stage.addEventListener('wheel',function(e){e.preventDefault();manual(e.deltaY>0?-1:1);},{passive:false});
  stage.addEventListener('keydown',function(e){
    if(e.key==='ArrowRight'){manual(-1);e.preventDefault();}
    if(e.key==='ArrowLeft'){manual(1);e.preventDefault();}
    if(e.key==='Enter'){openActive();}
    if(e.key===' '){togglePlay();e.preventDefault();}
  });
  ring.addEventListener('click',function(e){
    var c=e.target.closest('.cf-card'); if(!c)return;
    var i=+c.dataset.i;
    if(i===activeIndex())openActive();
    else{rot=-i*step;playing?apply(true):apply(false);}
  });
  function openActive(){var b=list[activeIndex()];if(b)location.href='index.php?p=show_detail&id='+b.biblio_id;}
  function togglePlay(){ playing=!playing; syncPlay(); if(!playing)snap(); }
  playBtn.onclick=togglePlay;
  document.getElementById('cfPrev').onclick=function(){manual(1);};
  document.getElementById('cfNext').onclick=function(){manual(-1);};
  document.getElementById('cfOpen').onclick=openActive;
  document.getElementById('cfSpeed').onchange=function(e){speed=+e.target.value;};
  document.getElementById('cfShuffle').onclick=function(){
    var p=POOLS[source]||[];
    for(var i=p.length-1;i>0;i--){var j=Math.floor(Math.random()*(i+1));var t=p[i];p[i]=p[j];p[j]=t;}
    build();
  };
  document.getElementById('cfReset').onclick=function(){
    source='latest';speed=14;playing=!reduce;
    document.getElementById('cfSource').value='latest';
    document.getElementById('cfSpeed').value='14';
    syncPlay();build();
  };
  document.getElementById('cfSource').onchange=function(e){source=e.target.value;build();};
  document.addEventListener('visibilitychange',function(){lastTs=null;});
  syncPlay(); build(); requestAnimationFrame(loop);
})();
</script>