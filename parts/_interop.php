<?php
# @Filename: _interop.php (SONIC Interop — hub standar internasional: OAI-PMH, SRU, DC, MARC21, JSON-LD, RSS)
if (!defined('INDEX_AUTH')) { die('can not access this file directly'); }
require_once __DIR__ . '/_security.php';
require_once __DIR__ . '/_dc.php';
if ((int)($sysconf['template']['sonic_interop'] ?? 1) !== 1) return;
global $dbs;
$firstId = 1;
try { $q = $dbs->query("SELECT biblio_id FROM biblio WHERE opac_hide=0 ORDER BY biblio_id ASC LIMIT 1"); if ($q && ($x = $q->fetch_row())) $firstId = (int)$x[0]; } catch (Throwable $e) {}
$TPL = CURRENT_TEMPLATE_DIR;
$cards = [
    ['k'=>'oai',  'icon'=>'fa-archive',        'name'=>'OAI-PMH 2.0',   'std'=>'Open Archives Initiative', 'desc'=>'Protokol harvesting metadata internasional. Dipanen WorldCat, BASE, OpenAIRE.', 'ep'=>$TPL.'api/oai.php', 'probe'=>$TPL.'api/oai.php?verb=Identify', 'sample'=>$TPL.'api/oai.php?verb=ListRecords&metadataPrefix=oai_dc'],
    ['k'=>'sru',  'icon'=>'fa-search',         'name'=>'SRU 1.2',       'std'=>'Search/Retrieve via URL',  'desc'=>'Pencarian terstandar CQL (title/creator/subject any) mengembalikan Dublin Core.', 'ep'=>$TPL.'api/sru.php', 'probe'=>$TPL.'api/sru.php?version=1.2&operation=explain', 'sample'=>$TPL.'api/sru.php?version=1.2&operation=searchRetrieve&query=*&maximumRecords=1'],
    ['k'=>'dc',   'icon'=>'fa-tags',           'name'=>'Dublin Core',   'std'=>'ISO 15836 / DCMI',         'desc'=>'15 elemen metadata lintas-domain untuk interoperabilitas global.', 'ep'=>$TPL.'api/oai.php?verb=ListRecords&metadataPrefix=oai_dc', 'probe'=>$TPL.'api/oai.php?verb=ListMetadataFormats', 'sample'=>$TPL.'api/oai.php?verb=GetRecord&metadataPrefix=oai_dc&identifier='.rawurlencode(sonic_oai_id($firstId))],
    ['k'=>'marc', 'icon'=>'fa-barcode',        'name'=>'MARC21 / ISO 2709','std'=>'Library of Congress',   'desc'=>'Rekaman bibliografis byte-accurate siap impor ke katalog lain.', 'ep'=>$TPL.'api/marc.php?id='.$firstId, 'probe'=>$TPL.'api/marc.php?id='.$firstId, 'sample'=>$TPL.'api/marc.php?id='.$firstId],
    ['k'=>'jsonld','icon'=>'fa-code',          'name'=>'JSON-LD / Schema.org','std'=>'W3C',                'desc'=>'Data tertaut mesin-pencari: Book, aggregateRating,BreadcrumbList.', 'ep'=>'index.php?p=show_detail&id='.$firstId, 'probe'=>'index.php?p=show_detail&id='.$firstId, 'sample'=>'index.php?p=show_detail&id='.$firstId],
    ['k'=>'rss',  'icon'=>'fa-rss',            'name'=>'RSS 2.0',       'std'=>'Really Simple Syndication','desc'=>'Umpan koleksi baru untuk aggregator & pembaca feed.', 'ep'=>$TPL.'api/feed.php', 'probe'=>$TPL.'api/feed.php', 'sample'=>$TPL.'api/feed.php'],
];
?>
<section class="sonic-io" id="sonicInterop" aria-label="Standar dan interoperabilitas">
  <div class="io-aurora" aria-hidden="true"></div>
  <div class="sonic-container io-inner">
    <div class="io-head">
      <div>
        <span class="io-eyebrow"><i class="fas fa-globe" aria-hidden="true"></i> Interoperabilitas internasional</span>
        <h3 class="io-title">Standar &amp; Protokol Terbuka</h3>
        <p class="io-sub">OPAC ini berbicara bahasa katalog dunia — metadata dapat dipanen, dicari, dan dipertukarkan oleh sistem perpustakaan mana pun.</p>
      </div>
      <div class="io-controls" role="group" aria-label="Kontrol interoperabilitas">
        <button type="button" class="io-btn io-wide" id="ioPingAll"><i class="fas fa-heartbeat"></i> Uji semua</button>
        <button type="button" class="io-btn io-wide" id="ioClosePrev">Tutup pratinjau</button>
      </div>
    </div>
    <div class="io-badges">
      <span class="io-badge"><i class="fas fa-check-circle"></i> MARC21</span>
      <span class="io-badge"><i class="fas fa-check-circle"></i> ISO 2709</span>
      <span class="io-badge"><i class="fas fa-check-circle"></i> Dublin Core</span>
      <span class="io-badge"><i class="fas fa-check-circle"></i> OAI-PMH 2.0</span>
      <span class="io-badge"><i class="fas fa-check-circle"></i> SRU 1.2</span>
      <span class="io-badge"><i class="fas fa-check-circle"></i> JSON-LD</span>
      <span class="io-badge"><i class="fas fa-check-circle"></i> UTF-8</span>
    </div>
    <div class="io-grid" id="ioGrid"></div>
    <div class="io-preview" id="ioPrev" hidden>
      <div class="io-phead"><b id="ioPrevTitle">Pratinjau</b>
        <span><button type="button" class="io-btn" id="ioCopyPrev" title="Salin"><i class="fas fa-copy"></i></button>
        <button type="button" class="io-btn" id="ioClose2" title="Tutup"><i class="fas fa-times"></i></button></span>
      </div>
      <pre id="ioPrevBody"></pre>
    </div>
  </div>
</section>
<style>
.sonic-io{--o-ink:var(--sonic-text,#eaf6f7);--o-mut:var(--sonic-muted,#9fc2c7);--o-surf:rgba(255,255,255,.05);--o-line:rgba(255,255,255,.12);position:relative;overflow:hidden;padding:2.6rem 0;border-block:1px solid var(--o-line);background:var(--o-surf)}
html[data-theme="light"] .sonic-io{--o-surf:#ffffff;--o-line:rgba(10,60,70,.12)}
.io-aurora{position:absolute;inset:0;pointer-events:none;background:radial-gradient(45% 110% at 12% 0%,hsl(210 85% 55% / .12),transparent 60%),radial-gradient(45% 110% at 88% 100%,hsl(38 95% 55% / .10),transparent 60%)}
.io-inner{position:relative}
.io-head{display:flex;flex-wrap:wrap;gap:1rem;align-items:flex-end;justify-content:space-between;margin-bottom:.9rem}
.io-eyebrow{display:inline-flex;gap:.4rem;align-items:center;font-size:.66rem;font-weight:800;letter-spacing:.16em;text-transform:uppercase;color:hsl(210 80% 55%)}
.io-title{font-size:1.4rem;font-weight:800;color:var(--o-ink);margin:.35rem 0 .2rem}
.io-sub{font-size:.8rem;color:var(--o-mut);max-width:620px}
.io-controls{display:flex;gap:.4rem;flex-wrap:wrap}
.io-btn{display:inline-flex;align-items:center;justify-content:center;gap:.4rem;min-width:34px;height:34px;padding:0 .6rem;border-radius:9px;border:1px solid var(--o-line);background:transparent;color:var(--o-ink);cursor:pointer;font-size:.82rem;font-weight:700;transition:transform .2s,border-color .2s}
.io-btn:hover{transform:translateY(-2px);border-color:hsl(210 80% 55% / .7)}
.io-badges{display:flex;gap:.45rem;flex-wrap:wrap;margin-bottom:1rem}
.io-badge{display:inline-flex;gap:.4rem;align-items:center;font-size:.7rem;font-weight:700;color:hsl(150 70% 40%);background:hsl(150 70% 45% / .12);border:1px solid hsl(150 70% 45% / .35);padding:.28rem .7rem;border-radius:999px}
.io-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:.9rem}
.io-card{background:var(--o-surf);border:1px solid var(--o-line);border-radius:14px;padding:1rem;display:flex;flex-direction:column;gap:.5rem;transition:transform .25s,border-color .25s,box-shadow .25s}
.io-card:hover{transform:translateY(-4px);border-color:hsl(210 80% 55% / .6);box-shadow:0 16px 34px -18px hsl(210 80% 50% / .45)}
.io-top{display:flex;align-items:center;gap:.6rem}
.io-ico{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;background:hsl(210 80% 55% / .14);color:hsl(210 80% 55%);font-size:1rem}
.io-name{font-size:.95rem;font-weight:800;color:var(--o-ink)}
.io-std{font-size:.64rem;color:var(--o-mut);letter-spacing:.06em;text-transform:uppercase}
.io-desc{font-size:.76rem;color:var(--o-mut);line-height:1.5}
.io-status{display:inline-flex;align-items:center;gap:.4rem;font-size:.68rem;font-weight:700}
.io-dot{width:8px;height:8px;border-radius:50%;background:var(--o-mut)}
.io-status.ok .io-dot{background:hsl(150 70% 45%)}
.io-status.ok{color:hsl(150 70% 42%)}
.io-status.err .io-dot{background:hsl(0 70% 50%)}
.io-status.err{color:hsl(0 70% 50%)}
.io-ep{font-family:ui-monospace,Consolas,monospace;font-size:.66rem;color:var(--o-mut);background:var(--o-line);border-radius:8px;padding:.35rem .5rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.io-acts{display:flex;gap:.4rem;flex-wrap:wrap;margin-top:auto}
.io-preview{margin-top:1rem;border:1px solid var(--o-line);border-radius:14px;background:var(--o-surf);overflow:hidden}
.io-phead{display:flex;justify-content:space-between;align-items:center;padding:.6rem .9rem;border-bottom:1px solid var(--o-line);color:var(--o-ink)}
.io-phead span{display:flex;gap:.4rem}
#ioPrevBody{margin:0;padding:.9rem;max-height:340px;overflow:auto;font-family:ui-monospace,Consolas,monospace;font-size:.72rem;line-height:1.55;color:var(--o-ink);white-space:pre-wrap;word-break:break-word;scrollbar-width:thin;scrollbar-color:hsl(210 70% 50%) rgba(120,140,150,.18)}
#ioPrevBody::-webkit-scrollbar{width:8px;height:8px}
#ioPrevBody::-webkit-scrollbar-thumb{background:linear-gradient(180deg,#2f9dff,#ffb020);border-radius:99px}
@media (max-width:980px){.io-grid{grid-template-columns:repeat(2,1fr)}}
@media (max-width:640px){.io-grid{grid-template-columns:1fr}}
@media (prefers-reduced-motion:reduce){.io-card,.io-btn{transition:none}}
</style>
<script>
(function(){
  var CARDS=<?= json_encode($cards, JSON_UNESCAPED_UNICODE) ?>;
  var grid=document.getElementById('ioGrid'), prev=document.getElementById('ioPrev'),
      pTitle=document.getElementById('ioPrevTitle'), pBody=document.getElementById('ioPrevBody');
  if(!grid) return;
  function esc(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML;}
  grid.innerHTML=CARDS.map(function(c,i){
    return '<div class="io-card" data-i="'+i+'">'+
      '<div class="io-top"><span class="io-ico"><i class="fas '+c.icon+'"></i></span><span><span class="io-name">'+esc(c.name)+'</span><br><span class="io-std">'+esc(c.std)+'</span></span></div>'+
      '<p class="io-desc">'+esc(c.desc)+'</p>'+
      '<span class="io-status" id="ioSt'+i+'"><span class="io-dot"></span> memeriksa…</span>'+
      '<code class="io-ep" title="'+esc(c.ep)+'">'+esc(c.ep)+'</code>'+
      '<div class="io-acts">'+
        '<button type="button" class="io-btn" data-act="copy" title="Salin endpoint"><i class="fas fa-copy"></i></button>'+
        '<button type="button" class="io-btn" data-act="ping" title="Uji koneksi"><i class="fas fa-heartbeat"></i></button>'+
        '<button type="button" class="io-btn" data-act="sample" title="Pratinjau rekaman"><i class="fas fa-eye"></i></button>'+
        '<a class="io-btn" href="'+esc(c.ep)+'" target="_blank" rel="noopener" title="Buka endpoint"><i class="fas fa-external-link-alt"></i></a>'+
      '</div></div>';
  }).join('');
  function setStatus(i,ok,ms){
    var el=document.getElementById('ioSt'+i); if(!el)return;
    el.className='io-status '+(ok?'ok':'err');
    el.innerHTML='<span class="io-dot"></span> '+(ok?'online · '+ms+' ms':'tidak merespons');
  }
  function ping(i){
    var c=CARDS[i], t0=performance.now();
    return fetch(c.probe,{cache:'no-store'}).then(function(r){
      var ms=Math.round(performance.now()-t0);
      setStatus(i, r.ok, ms); return r.ok;
    }).catch(function(){setStatus(i,false,0);return false;});
  }
  function sample(i){
    var c=CARDS[i];
    pTitle.textContent='Pratinjau — '+c.name;
    pBody.textContent='memuat…';
    prev.hidden=false;
    fetch(c.sample,{cache:'no-store'}).then(function(r){return r.text();}).then(function(t){
      if(c.k==='marc'){ pBody.textContent='[ISO 2709 binary] '+t.length+' bytes\n'+t.slice(0,24).replace(/[^\x20-\x7e]/g,'.')+'…\nUnduh lewat tombol buka endpoint untuk .mrc lengkap.'; }
      else if(c.k==='jsonld'){ var m=t.match(/<script type="application\/ld\+json">([\s\S]*?)<\/script>/); pBody.textContent=m?m[1]:'JSON-LD tertanam di halaman detail.'; }
      else pBody.textContent=t;
      prev.scrollIntoView({behavior:'smooth',block:'nearest'});
    }).catch(function(){pBody.textContent='gagal memuat pratinjau.';});
  }
  grid.addEventListener('click',function(e){
    var b=e.target.closest('button[data-act]'); if(!b)return;
    var card=b.closest('.io-card'), i=+card.dataset.i, c=CARDS[i];
    if(b.dataset.act==='copy'){navigator.clipboard&&navigator.clipboard.writeText(location.origin+'/'+c.ep.replace(/^\//,''));b.innerHTML='<i class="fas fa-check"></i>';setTimeout(function(){b.innerHTML='<i class="fas fa-copy"></i>';},1200);}
    if(b.dataset.act==='ping')ping(i);
    if(b.dataset.act==='sample')sample(i);
  });
  document.getElementById('ioPingAll').onclick=function(){CARDS.forEach(function(_,i){ping(i);});};
  function closePrev(){prev.hidden=true;}
  document.getElementById('ioClosePrev').onclick=closePrev;
  document.getElementById('ioClose2').onclick=closePrev;
  document.getElementById('ioCopyPrev').onclick=function(){navigator.clipboard&&navigator.clipboard.writeText(pBody.textContent);};
  CARDS.forEach(function(_,i){ping(i);});
})();
</script>