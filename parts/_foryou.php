<?php
# @Filename: _foryou.php (SONIC Untukmu v3 — sampul seragam ukuran kecil, kartu tidak melar)
if (!defined('INDEX_AUTH')) { die('can not access this file directly'); }
require_once __DIR__ . '/_security.php';
if ((int)($sysconf['template']['sonic_foryou'] ?? 1) !== 1) return;
global $dbs, $sysconf;
$isMember = class_exists('utility') && utility::isMemberLogin();
$mid = $isMember ? $dbs->real_escape_string((string)$_SESSION['mid']) : '';
$mname = $isMember ? (string)($_SESSION['m_name'] ?? 'Pembaca') : '';

if (!function_exists('sonic_foryou_item')) {
    function sonic_foryou_item($r, $reason) {
        $img = (string)($r['image'] ?? '');
        $cover = function_exists('sonic_thumb_url') ? sonic_thumb_url($img, 240, 'docs')
               : './lib/minigalnano/createthumb.php?filename=' . urlencode('images/docs/' . $img) . '&width=240';
        return [
            'id' => (int)$r['biblio_id'], 't' => (string)$r['title'],
            'a' => (string)($r['author'] ?? ''), 'y' => (string)($r['publish_year'] ?? ''),
            'img' => $cover, 'av' => (int)($r['avail'] ?? 0),
            'rt' => (float)($r['rating'] ?? 0), 'rc' => (int)($r['rcount'] ?? 0),
            'rs' => $reason,
        ];
    }
}
if (!function_exists('sonic_foryou_pools')) {
    function sonic_foryou_pools($dbs, $mid, $isMember) {
        $key = 'sonic_foryou_v2_' . ($isMember ? md5($mid) : 'guest');
        return sonic_cache($key, 300, function () use ($dbs, $mid, $isMember) {
            $hasReview = false;
            try { $t = $dbs->query("SHOW TABLES LIKE 'sonic_review'"); $hasReview = $t && $t->num_rows > 0; } catch (Throwable $e) {}
            $rate = $hasReview
                ? "(SELECT ROUND(AVG(rating),1) FROM sonic_review WHERE biblio_id=b.biblio_id AND status='approved') rating,
                   (SELECT COUNT(*) FROM sonic_review WHERE biblio_id=b.biblio_id AND status='approved') rcount"
                : "0 rating, 0 rcount";
            $cols = "b.biblio_id, b.title, b.image, b.publish_year,
                (SELECT GROUP_CONCAT(ma.author_name SEPARATOR ' · ') FROM biblio_author ba JOIN mst_author ma ON ba.author_id=ma.author_id WHERE ba.biblio_id=b.biblio_id) author,
                (SELECT COUNT(*) FROM item i WHERE i.biblio_id=b.biblio_id)
                  - (SELECT COUNT(*) FROM loan l JOIN item i ON l.item_code=i.item_code WHERE i.biblio_id=b.biblio_id AND l.is_lent=1 AND l.is_return=0) avail,
                {$rate}";
            $pools = ['untukmu'=>[], 'trending'=>[], 'latest'=>[]];
            try {
                $q = $dbs->query("SELECT {$cols} FROM biblio b WHERE b.opac_hide=0 ORDER BY b.last_update DESC LIMIT 12");
                if ($q) while ($r = $q->fetch_assoc()) $pools['latest'][] = sonic_foryou_item($r, 'Baru diperbarui');
            } catch (Throwable $e) {}
            if (!$pools['latest']) {
                try {
                    $q = $dbs->query("SELECT b.biblio_id, b.title, b.image, b.publish_year, '' author, 0 avail, 0 rating, 0 rcount
                                      FROM biblio b WHERE b.opac_hide=0 ORDER BY b.biblio_id DESC LIMIT 12");
                    if ($q) while ($r = $q->fetch_assoc()) $pools['latest'][] = sonic_foryou_item($r, 'Baru diperbarui');
                } catch (Throwable $e) {}
            }
            try {
                $q = $dbs->query("SELECT {$cols}, COUNT(l.loan_id) score FROM loan l
                                  JOIN item i ON l.item_code=i.item_code JOIN biblio b ON i.biblio_id=b.biblio_id
                                  WHERE l.loan_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND b.opac_hide=0
                                  GROUP BY b.biblio_id ORDER BY score DESC LIMIT 12");
                if ($q) while ($r = $q->fetch_assoc()) $pools['trending'][] = sonic_foryou_item($r, 'Trending 30 hari');
            } catch (Throwable $e) {}
            if (!$pools['trending']) $pools['trending'] = $pools['latest'];
            if ($isMember && $mid !== '') {
                try {
                    $q = $dbs->query("SELECT {$cols}, COUNT(DISTINCT l2.member_id) score
                                      FROM loan l1 JOIN item i1 ON l1.item_code=i1.item_code
                                      JOIN loan l2 ON l2.member_id=l1.member_id AND l2.item_code<>l1.item_code
                                      JOIN item i2 ON l2.item_code=i2.item_code JOIN biblio b ON i2.biblio_id=b.biblio_id
                                      WHERE l1.member_id='{$mid}' AND b.opac_hide=0
                                        AND b.biblio_id NOT IN (SELECT i3.biblio_id FROM loan l3 JOIN item i3 ON l3.item_code=i3.item_code WHERE l3.member_id='{$mid}')
                                      GROUP BY b.biblio_id ORDER BY score DESC LIMIT 12");
                    if ($q) while ($r = $q->fetch_assoc()) $pools['untukmu'][] = sonic_foryou_item($r, 'Sering dipinjam bersama bukumu');
                } catch (Throwable $e) {}
            }
            if (!$pools['untukmu']) $pools['untukmu'] = $pools['trending'] ?: $pools['latest'];
            return $pools;
        });
    }
}
$POOLS = sonic_foryou_pools($dbs, $mid, $isMember);
$FY = ['member'=>$isMember, 'name'=>$mname, 'pools'=>$POOLS];
?>
<section class="sonic-fy" id="sonicForYou" aria-label="Rekomendasi untukmu">
  <div class="fy-aurora" aria-hidden="true"></div>
  <div class="sonic-container fy-inner">
    <div class="fy-head">
      <div>
        <span class="fy-eyebrow"><i class="fas fa-wand-magic-sparkles" aria-hidden="true"></i> Rekomendasi</span>
        <h3 class="fy-title"><?= $isMember ? 'Untukmu, ' . htmlspecialchars($mname, ENT_QUOTES) : 'Pilihan untuk Pembaca' ?></h3>
        <p class="fy-sub" id="fySub"><?= $isMember ? 'Dihitung dari buku-buku yang pernah kamu pinjam — semakin sering dipinjam bersama, semakin kuat rekomendasinya.' : 'Koleksi yang paling banyak dipinjam bersama oleh komunitas pembaca bulan ini.' ?></p>
      </div>
      <div class="fy-controls" role="group" aria-label="Kontrol rekomendasi">
        <select class="fy-select" id="fySource" aria-label="Sumber rekomendasi">
          <option value="untukmu">Untukmu</option>
          <option value="trending">Trending</option>
          <option value="latest">Terbaru</option>
        </select>
        <button type="button" class="fy-btn" id="fyShuffle" title="Acak ulang"><i class="fas fa-random"></i></button>
        <button type="button" class="fy-btn" id="fyPrev" aria-label="Geser kiri"><i class="fas fa-chevron-left"></i></button>
        <button type="button" class="fy-btn" id="fyNext" aria-label="Geser kanan"><i class="fas fa-chevron-right"></i></button>
        <button type="button" class="fy-btn fy-wide" id="fyReset">Reset</button>
        <a class="fy-btn fy-wide fy-amber" href="index.php?search=search"><i class="fas fa-compass"></i> Jelajahi semua</a>
      </div>
    </div>
    <div class="fy-rail" id="fyRail" tabindex="0" aria-label="Daftar rekomendasi"></div>
  </div>
</section>
<style>
.sonic-fy{--f-ink:var(--sonic-text,#eaf6f7);--f-mut:var(--sonic-muted,#9fc2c7);--f-surf:rgba(255,255,255,.05);--f-line:rgba(255,255,255,.12);position:relative;overflow:hidden;padding:2.6rem 0;border-block:1px solid var(--f-line);background:var(--f-surf)}
html[data-theme="light"] .sonic-fy{--f-surf:#ffffff;--f-line:rgba(10,60,70,.12)}
.fy-aurora{position:absolute;inset:0;pointer-events:none;background:radial-gradient(45% 110% at 15% 0%,hsl(315 80% 55% / .10),transparent 60%),radial-gradient(50% 110% at 85% 100%,hsl(190 85% 50% / .12),transparent 60%)}
.fy-inner{position:relative}
.fy-head{display:flex;flex-wrap:wrap;gap:1rem;align-items:flex-end;justify-content:space-between;margin-bottom:1.2rem}
.fy-eyebrow{display:inline-flex;gap:.4rem;align-items:center;font-size:.66rem;font-weight:800;letter-spacing:.16em;text-transform:uppercase;color:hsl(315 75% 55%)}
.fy-title{font-size:1.4rem;font-weight:800;color:var(--f-ink);margin:.35rem 0 .2rem}
.fy-sub{font-size:.8rem;color:var(--f-mut);max-width:560px}
.fy-controls{display:flex;align-items:center;gap:.4rem;flex-wrap:wrap}
.fy-select{height:34px;border-radius:9px;border:1px solid var(--f-line);background:var(--f-surf);color:var(--f-ink);font-size:.8rem;padding:0 .5rem;cursor:pointer}
.fy-btn{display:inline-flex;align-items:center;justify-content:center;gap:.4rem;min-width:34px;height:34px;padding:0 .6rem;border-radius:9px;border:1px solid var(--f-line);background:transparent;color:var(--f-ink);cursor:pointer;font-size:.85rem;font-weight:700;text-decoration:none;transition:transform .2s,border-color .2s}
.fy-btn:hover{transform:translateY(-2px);border-color:hsl(315 80% 55% / .7)}
.fy-amber{background:linear-gradient(135deg,hsl(38 96% 55%),hsl(25 96% 52%));color:#241a00;border-color:transparent}
/* Rail: kartu TIDAK me-stretch; tinggi ditentukan isi, sampul ukuran tetap */
.fy-rail{display:flex;align-items:flex-start;gap:.9rem;overflow-x:auto;scroll-snap-type:x mandatory;padding:.4rem .2rem .9rem;scrollbar-width:thin;scrollbar-color:hsl(315 70% 50%) rgba(120,140,150,.18);outline:none}
.fy-rail::-webkit-scrollbar{height:8px}
.fy-rail::-webkit-scrollbar-track{background:rgba(120,140,150,.18);border-radius:99px}
.fy-rail::-webkit-scrollbar-thumb{background:linear-gradient(90deg,#b45cff,#ffb020);border-radius:99px}
.fy-card{flex:0 0 168px;width:168px;max-width:168px;align-self:flex-start;scroll-snap-align:start;display:flex;flex-direction:column;gap:.45rem;background:var(--f-surf);border:1px solid var(--f-line);border-radius:14px;padding:.7rem;text-decoration:none;color:var(--f-ink);transition:transform .3s,box-shadow .3s,border-color .3s;position:relative}
.fy-card:hover{transform:translateY(-6px);border-color:hsl(315 80% 55% / .6);box-shadow:0 16px 34px -16px hsl(315 80% 50% / .45)}
/* Sampul: dimensi TETAP (kecil), tidak bergantung aspect-ratio / tinggi rail */
.fy-cover{display:block;position:relative;flex:0 0 auto;width:100%;height:218px;border-radius:9px;overflow:hidden;background:var(--f-line)}
.fy-cover img{display:block;width:100%;height:100%;object-fit:cover;object-position:center top;transition:transform .4s}
.fy-card:hover .fy-cover img{transform:scale(1.06)}
.fy-av{position:absolute;left:.4rem;bottom:.4rem;font-size:.6rem;font-weight:800;padding:.2rem .5rem;border-radius:999px;color:#fff}
.fy-av.ok{background:hsl(150 70% 38%)}
.fy-av.no{background:hsl(0 70% 45%)}
.fy-title2{font-size:.8rem;font-weight:700;line-height:1.3;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:2.1em}
.fy-meta{font-size:.68rem;color:var(--f-mut);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.fy-stars{font-size:.7rem;color:hsl(38 96% 55%);letter-spacing:.05em}
.fy-stars .off{color:var(--f-line)}
.fy-stars small{color:var(--f-mut);letter-spacing:0}
.fy-reason{font-size:.62rem;color:hsl(315 70% 55%);background:hsl(315 80% 55% / .12);border:1px solid hsl(315 80% 55% / .3);padding:.18rem .5rem;border-radius:999px;align-self:flex-start;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.fy-empty{color:var(--f-mut);font-size:.85rem;padding:1rem}
@media (prefers-reduced-motion:reduce){.fy-card,.fy-cover img,.fy-btn{transition:none}}
</style>
<script>
(function(){
  var DATA=<?= json_encode($FY, JSON_UNESCAPED_UNICODE) ?>;
  var rail=document.getElementById('fyRail'); if(!rail) return;
  var source='untukmu', order=[];
  var SUB={untukmu:DATA.member?'Dihitung dari buku-buku yang pernah kamu pinjam — semakin sering dipinjam bersama, semakin kuat rekomendasinya.':'Koleksi yang paling banyak dipinjam bersama oleh komunitas pembaca bulan ini.',
           trending:'Koleksi paling banyak dipinjam 30 hari terakhir.',
           latest:'Tambahan dan pembaruan terbaru di basis data.'};
  function pool(){return DATA.pools[source]||[];}
  function shuffle(a){for(var i=a.length-1;i>0;i--){var j=Math.floor(Math.random()*(i+1));var t=a[i];a[i]=a[j];a[j]=t;}return a;}
  function stars(rt,rc){
    if(!rc)return '<span class="fy-stars"><small>belum ada ulasan</small></span>';
    var full=Math.round(rt),s='';
    for(var i=1;i<=5;i++)s+='<span class="'+(i<=full?'':'off')+'">★</span>';
    return '<span class="fy-stars">'+s+' <small>'+rt.toFixed(1)+' ('+rc+')</small></span>';
  }
  function esc(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML;}
  function render(){
    document.getElementById('fySub').textContent=SUB[source];
    var p=pool();
    if(!p.length){rail.innerHTML='<div class="fy-empty">Belum ada rekomendasi untuk sumber ini — coba sumber lain atau jelajahi semua koleksi.</div>';return;}
    if(!order.length||order.length!==p.length)order=p.map(function(_,i){return i;});
    rail.innerHTML=order.map(function(i){
      var b=p[i];
      return '<a class="fy-card" href="index.php?p=show_detail&id='+b.id+'">'+
        '<span class="fy-cover"><img loading="lazy" src="'+b.img+'" alt="" onerror="this.src=\'./images/default/image.png\'">'+
        '<span class="fy-av '+(b.av>0?'ok':'no')+'">'+(b.av>0?'Tersedia '+b.av:'Dipinjam')+'</span></span>'+
        '<span class="fy-title2">'+esc(b.t)+'</span>'+
        '<span class="fy-meta">'+esc(b.a||'—')+(b.y?' · '+esc(b.y):'')+'</span>'+
        stars(b.rt,b.rc)+
        '<span class="fy-reason">'+esc(b.rs)+'</span></a>';
    }).join('');
  }
  document.getElementById('fySource').onchange=function(e){source=e.target.value;order=[];render();rail.scrollTo({left:0,behavior:'smooth'});};
  document.getElementById('fyShuffle').onclick=function(){order=shuffle(pool().map(function(_,i){return i;}));render();};
  document.getElementById('fyPrev').onclick=function(){rail.scrollBy({left:-360,behavior:'smooth'});};
  document.getElementById('fyNext').onclick=function(){rail.scrollBy({left:360,behavior:'smooth'});};
  document.getElementById('fyReset').onclick=function(){source='untukmu';order=[];document.getElementById('fySource').value='untukmu';render();rail.scrollTo({left:0,behavior:'smooth'});};
  rail.addEventListener('keydown',function(e){
    if(e.key==='ArrowRight'){rail.scrollBy({left:180,behavior:'smooth'});e.preventDefault();}
    if(e.key==='ArrowLeft'){rail.scrollBy({left:-180,behavior:'smooth'});e.preventDefault();}
  });
  render();
})();
</script>