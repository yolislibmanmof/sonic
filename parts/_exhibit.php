<?php
# @Filename: _exhibit.php (SONIC Exhibit — pameran kuratorial bergaya museum: narasi + bab + label koleksi)
if (!defined('INDEX_AUTH')) { die('can not access this file directly'); }
require_once __DIR__ . '/_security.php';
if ((int)($sysconf['template']['sonic_exhibit'] ?? 1) !== 1) return;
global $dbs;
if (!function_exists('sonic_exhibit_items')) {
    function sonic_exhibit_items($dbs, $cond, $order, $limit) {
        $out = [];
        try {
            $q = $dbs->query("SELECT b.biblio_id, b.title, b.image, b.publish_year, b.call_number, b.notes, p.publisher_name,
                (SELECT GROUP_CONCAT(ma.author_name SEPARATOR ' · ') FROM biblio_author ba JOIN mst_author ma ON ba.author_id=ma.author_id WHERE ba.biblio_id=b.biblio_id) author
                FROM biblio b LEFT JOIN mst_publisher p ON b.publisher_id=p.publisher_id
                WHERE b.opac_hide=0 AND ({$cond}) {$order} LIMIT " . (int)$limit);
            if ($q) while ($r = $q->fetch_assoc()) {
                $img = (string)($r['image'] ?? '');
                $big = function_exists('sonic_thumb_url') ? sonic_thumb_url($img, 600, 'docs') : './lib/minigalnano/createthumb.php?filename=' . urlencode('images/docs/' . $img) . '&width=600';
                $th  = function_exists('sonic_thumb_url') ? sonic_thumb_url($img, 240, 'docs') : './lib/minigalnano/createthumb.php?filename=' . urlencode('images/docs/' . $img) . '&width=240';
                $note = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$r['notes'])));
                if ($note !== '') $note = mb_substr($note, 0, 160) . (mb_strlen($note) > 160 ? '…' : '');
                else $note = 'Diterbitkan ' . ($r['publish_year'] ?: 'tanpa tahun') . (!empty($r['publisher_name']) ? ' oleh ' . $r['publisher_name'] : '') . '.';
                $out[] = ['id'=>(int)$r['biblio_id'], 't'=>(string)$r['title'], 'a'=>(string)($r['author'] ?? ''), 'y'=>(string)($r['publish_year'] ?? ''),
                          'cn'=>(string)($r['call_number'] ?? ''), 'note'=>$note, 'big'=>$big, 'th'=>$th];
            }
        } catch (Throwable $e) {}
        return $out;
    }
}
if (!function_exists('sonic_exhibit_data')) {
    function sonic_exhibit_data($dbs) {
        return sonic_cache('sonic_exhibit_v1', 300, function () use ($dbs) {
            $N = [
                'curator'=>['t'=>'Pilihan Kurator','i'=>'Koleksi terbaru yang baru memasuki ruang baca kami — sebuah undangan untuk menjelajah sebelum yang lain.'],
                '0'=>['t'=>'Menata Pengetahuan','i'=>'Dari katalog hingga komputasi: bagaimana manusia menata pengetahuan itu sendiri.'],
                '1'=>['t'=>'Filsafat & Pikiran','i'=>'Pertanyaan-pertanyaan yang mendahului jawaban — logika, etika, dan kesadaran.'],
                '2'=>['t'=>'Agama & Kepercayaan','i'=>'Teks-teks yang membentuk kehidupan batin dan ritual komunitas.'],
                '3'=>['t'=>'Cermin Masyarakat','i'=>'Ekonomi, pendidikan, dan kekuasaan — masyarakat yang membaca dirinya sendiri.'],
                '4'=>['t'=>'Jembatan Bahasa','i'=>'Bahasa sebagai jembatan makna antarbudaya dan antar generasi.'],
                '5'=>['t'=>'Alam yang Terhitung','i'=>'Sains dan matematika: alam semesta yang dapat dihitung dan diuji.'],
                '6'=>['t'=>'Pengetahuan Menjadi Karya','i'=>'Ilmu terapan dan teknologi: gagasan yang menjelma alat dan sistem.'],
                '7'=>['t'=>'Ekspresi & Permainan','i'=>'Kesenian, hiburan, dan olahraga — tubuh dan imajinasi yang bermain.'],
                '8'=>['t'=>'Imajinasi yang Diarsipkan','i'=>'Kesusastraan: cerita yang disimpan agar terus dibaca ulang.'],
                '9'=>['t'=>'Waktu & Ruang','i'=>'Sejarah dan geografi: ingatan tentang waktu dan tempat.'],
            ];
            $H = ['curator'=>210,'0'=>190,'1'=>265,'2'=>150,'3'=>38,'4'=>205,'5'=>80,'6'=>25,'7'=>315,'8'=>345,'9'=>30];
            $exs = [];
            $it = sonic_exhibit_items($dbs, '1=1', 'ORDER BY b.last_update DESC', 6);
            if ($it) $exs[] = ['id'=>'curator','code'=>'—','title'=>$N['curator']['t'],'hue'=>$H['curator'],'intro'=>$N['curator']['i'],'items'=>$it];
            try {
                $q = $dbs->query("SELECT LEFT(COALESCE(NULLIF(classification,''),call_number),1) k, COUNT(*) c
                                  FROM biblio WHERE opac_hide=0 AND COALESCE(NULLIF(classification,''),call_number)<>''
                                  GROUP BY k HAVING c>=2");
                $codes = [];
                if ($q) while ($r = $q->fetch_assoc()) { $k = (string)$r['k']; if (ctype_digit($k)) $codes[] = $k; }
                sort($codes);
                foreach ($codes as $k) {
                    $items = sonic_exhibit_items($dbs, "LEFT(COALESCE(NULLIF(classification,''),call_number),1)='" . $dbs->real_escape_string($k) . "'", 'ORDER BY b.last_update DESC', 6);
                    if (count($items) >= 2) $exs[] = ['id'=>'d'.$k, 'code'=>$k.'00', 'title'=>$N[$k]['t'], 'hue'=>$H[$k], 'intro'=>$N[$k]['i'], 'items'=>$items];
                }
            } catch (Throwable $e) {}
            return $exs;
        });
    }
}
$EX = sonic_exhibit_data($dbs);
?>
<section class="sonic-ex" id="sonicExhibit" aria-label="Pameran kuratorial">
  <div class="ex-aurora" id="exAurora" aria-hidden="true"></div>
  <div class="ex-grain" aria-hidden="true"></div>
  <div class="sonic-container ex-inner">
    <div class="ex-head">
      <div>
        <span class="ex-eyebrow"><i class="fas fa-landmark" aria-hidden="true"></i> Pameran kuratorial</span>
        <h3 class="ex-title">Ruang Pameran</h3>
        <p class="ex-sub">Perjalanan bernarasi menyusuri koleksi — tiap bab adalah satu karya dengan label museum dan catatan kurator.</p>
      </div>
      <div class="ex-controls" role="group" aria-label="Kontrol pameran">
        <select class="ex-select" id="exPick" aria-label="Pilih pameran"></select>
        <button type="button" class="ex-btn" id="exPrev" aria-label="Bab sebelumnya"><i class="fas fa-chevron-left"></i></button>
        <button type="button" class="ex-btn" id="exPlay" aria-label="Putar tur" aria-pressed="false"><i class="fas fa-play"></i></button>
        <button type="button" class="ex-btn" id="exNext" aria-label="Bab berikutnya"><i class="fas fa-chevron-right"></i></button>
        <select class="ex-select" id="exSpeed" aria-label="Kecepatan tur">
          <option value="4">4 dtk</option><option value="7" selected>7 dtk</option><option value="11">11 dtk</option>
        </select>
        <select class="ex-select" id="exView" aria-label="Tampilan">
          <option value="plate">Vitrin</option><option value="grid">Galeri</option>
        </select>
        <button type="button" class="ex-btn on" id="exAmbient" aria-pressed="true" title="Cahaya ruang"><i class="fas fa-lightbulb"></i></button>
        <button type="button" class="ex-btn on" id="exLabels" aria-pressed="true" title="Label museum"><i class="fas fa-tag"></i></button>
        <button type="button" class="ex-btn ex-wide" id="exReset">Reset</button>
        <button type="button" class="ex-btn ex-wide ex-amber" id="exPng"><i class="fas fa-image"></i> PNG</button>
        <button type="button" class="ex-btn ex-wide ex-amber" id="exOpen"><i class="fas fa-book-open"></i> Buka detail</button>
      </div>
    </div>
    <div class="ex-main">
      <aside class="ex-narr">
        <span class="ex-code" id="exCode"></span>
        <h4 class="ex-name" id="exName"></h4>
        <p class="ex-intro" id="exIntro"></p>
        <div class="ex-progress"><i id="exBar"></i></div>
        <div class="ex-count" id="exCount"></div>
        <p class="ex-colophon" id="exColophon"></p>
      </aside>
      <div class="ex-stage" id="exStage">
        <div class="ex-plate" id="exPlate">
          <figure class="ex-cover"><img id="exImg" alt="" loading="lazy"></figure>
          <div class="ex-label" id="exLabel">
            <b id="exLT"></b>
            <span id="exLA"></span>
            <span id="exLM"></span>
            <p id="exLN"></p>
          </div>
        </div>
        <div class="ex-gridview" id="exGrid" hidden></div>
      </div>
    </div>
    <div class="ex-strip" id="exStrip" tabindex="0" aria-label="Daftar bab"></div>
  </div>
</section>
<style>
.sonic-ex{--e-ink:var(--sonic-text,#eaf6f7);--e-mut:var(--sonic-muted,#9fc2c7);--e-surf:rgba(255,255,255,.05);--e-line:rgba(255,255,255,.12);--e-h:210;position:relative;overflow:hidden;padding:2.8rem 0;border-block:1px solid var(--e-line);background:var(--e-surf)}
html[data-theme="light"] .sonic-ex{--e-surf:#ffffff;--e-line:rgba(10,60,70,.12)}
.ex-aurora{position:absolute;inset:0;pointer-events:none;transition:opacity .6s;background:radial-gradient(50% 120% at 12% 0%,hsl(var(--e-h) 85% 50% / .16),transparent 60%),radial-gradient(45% 110% at 88% 100%,hsl(calc(var(--e-h) + 40) 90% 55% / .12),transparent 60%)}
.sonic-ex.no-ambient .ex-aurora{opacity:.15}
.ex-grain{position:absolute;inset:0;pointer-events:none;opacity:.05;background-image:repeating-linear-gradient(0deg,transparent 0 2px,rgba(255,255,255,.5) 2px 3px),repeating-linear-gradient(90deg,transparent 0 3px,rgba(0,0,0,.4) 3px 4px)}
.ex-inner{position:relative}
.ex-head{display:flex;flex-wrap:wrap;gap:1rem;align-items:flex-end;justify-content:space-between;margin-bottom:1.2rem}
.ex-eyebrow{display:inline-flex;gap:.4rem;align-items:center;font-size:.66rem;font-weight:800;letter-spacing:.16em;text-transform:uppercase;color:hsl(var(--e-h) 75% 50%)}
.ex-title{font-size:1.4rem;font-weight:800;color:var(--e-ink);margin:.35rem 0 .2rem}
.ex-sub{font-size:.8rem;color:var(--e-mut);max-width:620px}
.ex-controls{display:flex;align-items:center;gap:.4rem;flex-wrap:wrap}
.ex-select{height:34px;border-radius:9px;border:1px solid var(--e-line);background:var(--e-surf);color:var(--e-ink);font-size:.8rem;padding:0 .5rem;cursor:pointer;max-width:200px}
.ex-btn{display:inline-flex;align-items:center;justify-content:center;gap:.4rem;min-width:34px;height:34px;padding:0 .6rem;border-radius:9px;border:1px solid var(--e-line);background:transparent;color:var(--e-ink);cursor:pointer;font-size:.85rem;font-weight:700;transition:transform .2s,border-color .2s,color .2s}
.ex-btn:hover{transform:translateY(-2px);border-color:hsl(var(--e-h) 80% 55% / .7)}
.ex-btn.on{border-color:hsl(var(--e-h) 70% 45%);color:hsl(var(--e-h) 70% 42%);background:hsl(var(--e-h) 70% 45% / .12)}
.ex-amber{background:linear-gradient(135deg,hsl(38 96% 55%),hsl(25 96% 52%));color:#241a00;border-color:transparent}
.ex-main{display:grid;grid-template-columns:minmax(260px,5fr) 7fr;gap:1.4rem;align-items:stretch}
.ex-narr{border-left:3px solid hsl(var(--e-h) 80% 50%);padding-left:1.1rem;display:flex;flex-direction:column;gap:.6rem}
.ex-code{font:800 .72rem/1 ui-monospace,Consolas,monospace;letter-spacing:.14em;color:hsl(var(--e-h) 75% 50%)}
.ex-name{font-size:1.6rem;font-weight:800;color:var(--e-ink);line-height:1.2}
.ex-intro{font-size:.95rem;line-height:1.7;color:var(--e-mut)}
.ex-intro::first-letter{font-size:2.6rem;font-weight:800;color:hsl(var(--e-h) 75% 50%);float:left;line-height:1;padding-right:.4rem}
.ex-progress{height:4px;border-radius:99px;background:var(--e-line);overflow:hidden}
.ex-progress i{display:block;height:100%;width:0;background:linear-gradient(90deg,hsl(var(--e-h) 85% 50%),hsl(calc(var(--e-h) + 40) 90% 55%))}
.ex-count{font:700 .78rem/1 ui-monospace,Consolas,monospace;color:var(--e-ink)}
.ex-colophon{font-size:.68rem;color:var(--e-mut);letter-spacing:.04em}
.ex-stage{position:relative;min-height:420px}
.ex-plate{display:grid;grid-template-columns:auto 1fr;gap:1.2rem;align-items:start;height:100%}
.ex-cover{margin:0;position:relative;width:250px;height:360px;border-radius:6px;overflow:hidden;background:var(--e-line);box-shadow:0 30px 60px -25px rgba(0,0,0,.6),0 0 0 1px var(--e-line);cursor:grab}
.ex-cover:active{cursor:grabbing}
.ex-cover img{width:100%;height:100%;object-fit:cover;display:block}
.ex-cover::after{content:"";position:absolute;left:8%;right:8%;bottom:-16px;height:16px;background:radial-gradient(50% 50% at 50% 50%,rgba(0,0,0,.4),transparent 70%);filter:blur(4px)}
.ex-label{background:var(--e-surf);border:1px solid var(--e-line);border-radius:10px;padding:1rem 1.1rem;display:flex;flex-direction:column;gap:.4rem;box-shadow:0 12px 30px -18px rgba(0,0,0,.5)}
.ex-label b{font-size:1.05rem;font-weight:800;color:var(--e-ink);line-height:1.35}
.ex-label span{font-size:.78rem;color:var(--e-mut)}
.ex-label p{font-size:.8rem;line-height:1.6;color:var(--e-mut);border-top:1px dashed var(--e-line);padding-top:.6rem;margin-top:.2rem}
.sonic-ex.no-labels .ex-label{display:none}
.ex-gridview{display:grid;grid-template-columns:repeat(3,1fr);gap:.9rem}
.ex-gcard{background:var(--e-surf);border:1px solid var(--e-line);border-radius:10px;padding:.6rem;cursor:pointer;display:flex;flex-direction:column;gap:.4rem;transition:transform .25s,border-color .25s}
.ex-gcard:hover{transform:translateY(-4px);border-color:hsl(var(--e-h) 80% 55% / .6)}
.ex-gcard img{width:100%;height:150px;object-fit:cover;border-radius:6px}
.ex-gcard b{font-size:.76rem;font-weight:700;color:var(--e-ink);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.ex-strip{display:flex;gap:.6rem;overflow-x:auto;margin-top:1.1rem;padding:.3rem .2rem .7rem;scroll-snap-type:x mandatory;scrollbar-width:thin;scrollbar-color:hsl(var(--e-h) 70% 50%) rgba(120,140,150,.18);outline:none}
.ex-strip::-webkit-scrollbar{height:8px}
.ex-strip::-webkit-scrollbar-track{background:rgba(120,140,150,.18);border-radius:99px}
.ex-strip::-webkit-scrollbar-thumb{background:linear-gradient(90deg,hsl(var(--e-h) 80% 50%),hsl(38 96% 55%));border-radius:99px}
.ex-th{flex:0 0 64px;height:92px;border-radius:6px;overflow:hidden;border:2px solid transparent;cursor:pointer;scroll-snap-align:start;opacity:.6;transition:opacity .25s,border-color .25s,transform .25s;background:var(--e-line)}
.ex-th img{width:100%;height:100%;object-fit:cover;display:block}
.ex-th.on{opacity:1;border-color:hsl(var(--e-h) 85% 55%);transform:translateY(-3px)}
.ex-empty{color:var(--e-mut);padding:2rem;font-size:.9rem}
@media (max-width:900px){.ex-main{grid-template-columns:1fr}.ex-plate{grid-template-columns:1fr}.ex-cover{width:200px;height:290px;margin:0 auto}.ex-gridview{grid-template-columns:repeat(2,1fr)}}
@media (prefers-reduced-motion:reduce){.ex-btn,.ex-th,.ex-gcard,.ex-aurora{transition:none}}
</style>
<script>
(function(){
  var EX=<?= json_encode($EX, JSON_UNESCAPED_UNICODE) ?>;
  var sec=document.getElementById('sonicExhibit'); if(!sec||!EX.length) { if(sec) sec.innerHTML='<div class="sonic-container ex-empty">Belum ada cukup koleksi untuk dipamerkan.</div>'; return; }
  var reduce=matchMedia('(prefers-reduced-motion:reduce)').matches;
  var ex=0, it=0, playing=!reduce, speed=7, view='plate', ambient=true, labels=true;
  var elapsed=0, lastTs=null, hover=false, drag=null;
  var $=function(id){return document.getElementById(id);};
  var pick=$('exPick'), bar=$('exBar'), strip=$('exStrip'), plate=$('exPlate'), grid=$('exGrid');
  function esc(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML;}
  function cur(){return EX[ex];} function item(){return cur().items[it];}
  pick.innerHTML=EX.map(function(e,i){return '<option value="'+i+'">'+esc(e.title)+'</option>';}).join('');
  function syncPlay(){var b=$('exPlay');b.innerHTML=playing?'<i class="fas fa-pause"></i>':'<i class="fas fa-play"></i>';b.setAttribute('aria-pressed',playing?'true':'false');b.classList.toggle('on',playing);}
  function renderNarr(){
    var e=cur();
    sec.style.setProperty('--e-h',e.hue);
    $('exCode').textContent='RUANG '+e.code;
    $('exName').textContent=e.title;
    $('exIntro').textContent=e.intro;
    $('exCount').textContent='Bab '+(it+1)+' / '+e.items.length;
    $('exColophon').textContent='Dikurasi otomatis dari koleksi kelas '+e.code+' · '+e.items.length+' bab dipamerkan · SLiMS SONIC';
  }
  function renderPlate(){
    var b=item();
    $('exImg').src=b.big; $('exImg').onerror=function(){this.src='./images/default/image.png';};
    $('exLT').textContent=b.t;
    $('exLA').textContent=b.a||'—';
    $('exLM').textContent=(b.y?b.y+' · ':'')+(b.cn?'No. panggil '+b.cn:'');
    $('exLN').textContent='Catatan kurator: '+b.note;
  }
  function renderStrip(){
    strip.innerHTML=cur().items.map(function(b,i){return '<span class="ex-th'+(i===it?' on':'')+'" data-i="'+i+'" role="button" tabindex="0" aria-label="Bab '+(i+1)+': '+esc(b.t)+'"><img loading="lazy" src="'+b.th+'" alt="" onerror="this.src=\'./images/default/image.png\'"></span>';}).join('');
  }
  function renderGrid(){
    grid.innerHTML=cur().items.map(function(b,i){return '<div class="ex-gcard" data-i="'+i+'" role="button" tabindex="0"><img loading="lazy" src="'+b.th+'" alt="" onerror="this.src=\'./images/default/image.png\'"><b>'+esc(b.t)+'</b></div>';}).join('');
  }
  function render(){
    renderNarr(); renderStrip();
    if(view==='plate'){plate.hidden=false;grid.hidden=true;renderPlate();}
    else{plate.hidden=true;grid.hidden=false;renderGrid();}
    elapsed=0; bar.style.width='0%';
  }
  function go(d){var n=cur().items.length;it=(it+d+n)%n;render();}
  function setEx(i){ex=i;it=0;pick.value=i;render();}
  function loop(ts){
    if(lastTs===null)lastTs=ts;
    var dt=(ts-lastTs)/1000;lastTs=ts;
    if(playing&&view==='plate'&&!hover&&!document.hidden&&!drag){
      elapsed+=dt;
      bar.style.width=Math.min(100,elapsed/speed*100)+'%';
      if(elapsed>=speed){go(1);}
    }
    requestAnimationFrame(loop);
  }
  pick.onchange=function(e){setEx(+e.target.value);};
  $('exPrev').onclick=function(){go(-1);};
  $('exNext').onclick=function(){go(1);};
  $('exPlay').onclick=function(){playing=!playing;syncPlay();};
  $('exSpeed').onchange=function(e){speed=+e.target.value;elapsed=0;};
  $('exView').onchange=function(e){view=e.target.value;if(view==='grid')playing=false;syncPlay();render();};
  $('exAmbient').onclick=function(e){ambient=!ambient;sec.classList.toggle('no-ambient',!ambient);e.currentTarget.classList.toggle('on',ambient);e.currentTarget.setAttribute('aria-pressed',ambient?'true':'false');};
  $('exLabels').onclick=function(e){labels=!labels;sec.classList.toggle('no-labels',!labels);e.currentTarget.classList.toggle('on',labels);e.currentTarget.setAttribute('aria-pressed',labels?'true':'false');};
  $('exReset').onclick=function(){ex=0;it=0;speed=7;view='plate';ambient=true;labels=true;playing=!reduce;
    pick.value=0;$('exSpeed').value='7';$('exView').value='plate';sec.classList.remove('no-ambient','no-labels');
    $('exAmbient').classList.add('on');$('exLabels').classList.add('on');syncPlay();render();};
  $('exOpen').onclick=function(){location.href='index.php?p=show_detail&id='+item().id;};
  strip.addEventListener('click',function(e){var t=e.target.closest('.ex-th');if(t){it=+t.dataset.i;render();}});
  strip.addEventListener('keydown',function(e){if(e.key==='Enter'){var t=e.target.closest('.ex-th');if(t){it=+t.dataset.i;render();}}});
  grid.addEventListener('click',function(e){var c=e.target.closest('.ex-gcard');if(c){it=+c.dataset.i;view='plate';$('exView').value='plate';render();}});
  var cover=document.querySelector('.ex-cover');
  cover.addEventListener('pointerdown',function(e){drag={x:e.clientX};cover.setPointerCapture(e.pointerId);});
  cover.addEventListener('pointerup',function(e){if(drag){var dx=e.clientX-drag.x;drag=null;if(dx<-40)go(1);else if(dx>40)go(-1);}});
  cover.addEventListener('pointercancel',function(){drag=null;});
  sec.addEventListener('mouseenter',function(){hover=true;});
  sec.addEventListener('mouseleave',function(){hover=false;});
  sec.addEventListener('keydown',function(e){
    if(e.key==='ArrowRight'){go(1);e.preventDefault();}
    if(e.key==='ArrowLeft'){go(-1);e.preventDefault();}
    if(e.key===' '){playing=!playing;syncPlay();e.preventDefault();}
  });
  $('exPng').onclick=function(){
    var b=item(),e=cur();
    var img=new Image();
    img.onload=function(){
      var cv=document.createElement('canvas');cv.width=1000;cv.height=620;var x=cv.getContext('2d');
      var light=document.documentElement.getAttribute('data-theme')==='light';
      x.fillStyle=light?'#ffffff':'#0d2b31';x.fillRect(0,0,1000,620);
      x.fillStyle='hsl('+e.hue+',80%,50%)';x.fillRect(0,0,1000,8);
      x.drawImage(img,60,60,300,440);
      x.fillStyle=light?'#123138':'#eaf6f7';x.font='800 30px system-ui';
      x.fillText(e.title,400,100);
      x.font='600 20px system-ui';x.fillText(b.t.slice(0,44),400,150);
      x.fillStyle=light?'#48656d':'#9fc2c7';x.font='400 16px system-ui';
      x.fillText((b.a||'—').slice(0,50),400,185);
      x.fillText((b.y||'')+(b.cn?'  ·  '+b.cn:''),400,212);
      x.font='400 15px system-ui';
      var words=('Catatan kurator: '+b.note).split(' '),line='',y=260;
      words.forEach(function(w){if(x.measureText(line+w).width>540){x.fillText(line,400,y);y+=24;line=w+' ';}else line+=w+' ';});
      x.fillText(line,400,y);
      x.font='700 13px ui-monospace,monospace';x.fillStyle='hsl('+e.hue+',75%,50%)';
      x.fillText('SONIC EXHIBIT · RUANG '+e.code+' · BAB '+(it+1)+'/'+e.items.length,400,560);
      var a=document.createElement('a');a.download='exhibit-'+e.id+'-bab'+(it+1)+'.png';a.href=cv.toDataURL('image/png');a.click();
    };
    img.onerror=function(){alert('Sampul tidak dapat dimuat untuk ekspor.');};
    img.src=b.big;
  };
  syncPlay(); render(); requestAnimationFrame(loop);
})();
</script>