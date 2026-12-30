<?php
# @Filename: _dewey.php (SONIC — Dewey Explorer v4: hitungan jujur per kelas, kelas kosong = "belum ada koleksi")
if (!defined('INDEX_AUTH')) { die('can not access this file directly'); }
if ((int)($sysconf['template']['sonic_dewey_explorer'] ?? 1) !== 1) return;

global $dbs;
$dw_counts = [];
if (function_exists('sonic_cache') && isset($dbs) && is_object($dbs)) {
    $dw_counts = sonic_cache('sonic_dewey_counts_v4', 600, function () use ($dbs) {
        $out = [];
        try {
            $q = $dbs->query("SELECT LEFT(classification,1) AS k, COUNT(*) AS c
                              FROM biblio WHERE opac_hide=0 AND classification<>'' GROUP BY k");
            if ($q) while ($r = $q->fetch_assoc()) {
                $k = (string)$r['k'];
                // Hanya digit tunggal 0–9 yang masuk kartu; kunci lain (mis. 'R', '') diabaikan
                if (strlen($k) === 1 && ctype_digit($k)) $out[$k] = (int)$r['c'];
            }
        } catch (Throwable $e) {}
        return $out;
    });
}
$dw_map = [
    ['0','0-chemical.png','Karya Umum & Komputer',190],
    ['1','1-memory.png','Filsafat & Psikologi',265],
    ['2','2-mosque.png','Agama',150],
    ['3','3-diploma.png','Ilmu Sosial',38],
    ['4','4-translation.png','Bahasa',205],
    ['5','5-math.png','Sains & Matematika',80],
    ['6','6-blackboard.png','Teknologi & Terapan',25],
    ['7','7-quill.png','Kesenian & Olahraga',315],
    ['8','8-books.png','Kesusastraan',345],
    ['9','9-return-to-the-past.png','Sejarah & Geografi',30],
];
// Total = jumlah dari 10 kelas yang tampil, supaya angka header konsisten dengan kartu
$dw_total = 0;
foreach ($dw_map as $d) $dw_total += (int)($dw_counts[$d[0]] ?? 0);
?>
<section class="sonic-dewey" id="sonicDewey" aria-label="Jelajahi ranah ilmu">
  <div class="dw-bg" aria-hidden="true"></div>
  <div class="sonic-container dw-inner">
    <div class="dw-head">
      <span class="dw-eyebrow"><i class="fas fa-compass" aria-hidden="true"></i> Klasifikasi Desimal Dewey</span>
      <h2 class="dw-title">Jelajahi Ranah Ilmu</h2>
      <p class="dw-sub">Sepuluh kelas pengetahuan — <b><?= number_format($dw_total,0,',','.') ?></b> koleksi terklasifikasi siap ditelusuri</p>
    </div>
    <div class="dw-rail" id="dwRail">
      <?php foreach ($dw_map as $i => $d):
        $n    = (int)($dw_counts[$d[0]] ?? 0);
        $code = str_pad((int)$d[0] * 100, 3, '0', STR_PAD_LEFT); // 000,100,200,…,900
        $href = 'index.php?search=search&filter=' . rawurlencode(json_encode(['callnumber'=>$d[0]]));
      ?>
      <a class="dw-card<?= $n===0?' empty':'' ?>" style="--dw-h:<?= $d[3] ?>;--i:<?= $i ?>"
         href="<?= htmlspecialchars($href, ENT_QUOTES) ?>" data-count="<?= $n ?>"
         aria-label="<?= htmlspecialchars($d[2], ENT_QUOTES) ?>, kelas <?= $code ?>, <?= $n ?> judul">
        <span class="dw-bar" aria-hidden="true"></span>
        <span class="dw-ghost" aria-hidden="true"><?= $code ?></span>
        <span class="dw-chip"><?= $code ?></span>
        <span class="dw-halo"><img class="dw-ico" src="<?= assets('images/'.$d[1]) ?>" alt="" loading="lazy"></span>
        <span class="dw-label"><?= htmlspecialchars($d[2], ENT_QUOTES) ?></span>
        <?php if ($n > 0): ?>
          <span class="dw-count"><b class="dw-n">0</b>&nbsp;judul</span>
        <?php else: ?>
          <span class="dw-count dw-zero">belum ada koleksi</span>
        <?php endif; ?>
        <span class="dw-go" aria-hidden="true">Telusuri <i class="fas fa-arrow-right"></i></span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<style>
.sonic-dewey{--dw-surface:rgba(255,255,255,.05);--dw-line:rgba(255,255,255,.12);--dw-ink:var(--sonic-text,#eaf6f7);--dw-mut:var(--sonic-muted,#9fc2c7);--dw-chip-ink:hsl(var(--dw-h) 85% 72%);--dw-shadow:0 12px 32px -18px rgba(0,0,0,.65);position:relative;padding:3.2rem 0 3.4rem;scroll-margin-top:96px;overflow:hidden}
html[data-theme="light"] .sonic-dewey{--dw-surface:#ffffff;--dw-line:rgba(10,60,70,.13);--dw-ink:#123138;--dw-mut:#48656d;--dw-chip-ink:hsl(var(--dw-h) 80% 32%);--dw-shadow:0 10px 26px -16px rgba(10,60,70,.35)}
.dw-bg{position:absolute;inset:0;pointer-events:none;
  background:radial-gradient(60% 90% at 12% 0%,hsl(190 80% 50% / .10),transparent 60%),
             radial-gradient(50% 80% at 88% 100%,hsl(38 95% 55% / .10),transparent 60%),
             radial-gradient(40% 60% at 50% 50%,hsl(315 80% 55% / .05),transparent 70%)}
.dw-inner{position:relative}
.dw-head{text-align:center;margin-bottom:1.9rem}
.dw-eyebrow{display:inline-flex;align-items:center;gap:.45rem;font-size:.68rem;font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:hsl(190 75% 45%);background:hsl(190 80% 50% / .12);border:1px solid hsl(190 80% 50% / .3);padding:.3rem .8rem;border-radius:999px}
.dw-title{font-size:1.7rem;font-weight:800;color:var(--dw-ink);margin:.7rem 0 .3rem;letter-spacing:.01em}
.dw-sub{color:var(--dw-mut);font-size:.87rem}
.dw-sub b{color:var(--dw-ink)}
.dw-rail{display:grid;grid-template-columns:repeat(5,1fr);gap:1rem}
.dw-card{position:relative;overflow:hidden;display:flex;flex-direction:column;align-items:center;gap:.5rem;
  padding:1.5rem .8rem 1.15rem;border-radius:18px;text-decoration:none;text-align:center;
  background:var(--dw-surface);border:1.5px solid hsl(var(--dw-h) 65% 50% / .35);box-shadow:var(--dw-shadow);
  opacity:0;transform:translateY(22px);transition:transform .35s cubic-bezier(.2,.8,.2,1),opacity .5s,box-shadow .35s,border-color .35s}
.dw-card.in{opacity:1;transform:none;transition-delay:calc(var(--i)*50ms)}
.dw-card:hover,.dw-card:focus-visible{transform:translateY(-7px);border-color:hsl(var(--dw-h) 85% 52% / .9);
  box-shadow:0 20px 44px -18px hsl(var(--dw-h) 85% 50% / .55);outline:none}
.dw-bar{position:absolute;top:0;left:0;right:0;height:3px;background:linear-gradient(90deg,hsl(var(--dw-h) 90% 55%),hsl(calc(var(--dw-h) + 45) 90% 55%))}
.dw-ghost{position:absolute;right:.35rem;bottom:-.9rem;font:900 4.6rem/1 ui-monospace,Consolas,monospace;letter-spacing:-.03em;color:var(--dw-ink);opacity:.06;pointer-events:none}
.dw-chip{position:absolute;top:.7rem;left:.7rem;font:800 .72rem/1 ui-monospace,Consolas,monospace;letter-spacing:.06em;color:var(--dw-chip-ink);background:hsl(var(--dw-h) 85% 50% / .14);border:1px solid hsl(var(--dw-h) 85% 50% / .35);padding:.28rem .5rem;border-radius:8px}
.dw-halo{width:80px;height:80px;margin-top:.4rem;border-radius:50%;display:flex;align-items:center;justify-content:center;
  background:radial-gradient(circle at 50% 42%,hsl(var(--dw-h) 85% 60% / .20),hsl(var(--dw-h) 85% 60% / 0) 70%);transition:transform .35s}
.dw-card:hover .dw-halo{transform:scale(1.07)}
.dw-ico{width:58px;height:58px;object-fit:contain;filter:drop-shadow(0 4px 10px hsl(var(--dw-h) 80% 45% / .35));transition:transform .35s}
.dw-card:hover .dw-ico{transform:scale(1.12) rotate(-3deg)}
.dw-label{font-size:.84rem;font-weight:700;color:var(--dw-ink);line-height:1.25;min-height:2.1em;display:flex;align-items:center}
.dw-count{font-size:.72rem;font-weight:600;color:var(--dw-chip-ink);background:hsl(var(--dw-h) 80% 50% / .13);border:1px solid hsl(var(--dw-h) 80% 50% / .32);padding:.22rem .7rem;border-radius:999px}
.dw-count b{font-weight:800}
.dw-zero{color:var(--dw-mut);background:transparent;border:1px dashed var(--dw-line);font-weight:600;letter-spacing:.02em}
.dw-go{position:absolute;left:0;right:0;bottom:0;display:flex;justify-content:center;align-items:center;gap:.4rem;
  font-size:.7rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#fff;
  background:linear-gradient(90deg,hsl(var(--dw-h) 85% 45%),hsl(calc(var(--dw-h) + 45) 85% 45%));
  padding:.42rem 0;transform:translateY(100%);transition:transform .3s}
.dw-card:hover .dw-go,.dw-card:focus-visible .dw-go{transform:none}
.dw-card.empty{opacity:.82}
.dw-card.empty:hover,.dw-card.empty:focus-visible{opacity:1}
@media (max-width:980px){.dw-rail{grid-template-columns:repeat(3,1fr)}}
@media (max-width:820px){
  .dw-rail{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;gap:.85rem;padding-bottom:.9rem;
    scrollbar-width:thin;scrollbar-color:hsl(190 70% 45%) rgba(120,140,150,.18)}
  .dw-rail::-webkit-scrollbar{height:8px}
  .dw-rail::-webkit-scrollbar-track{background:rgba(120,140,150,.18);border-radius:99px}
  .dw-rail::-webkit-scrollbar-thumb{background:linear-gradient(90deg,#2fa3ad,#ffb020);border-radius:99px}
  .dw-rail::-webkit-scrollbar-thumb:hover{background:linear-gradient(90deg,#37b7c2,#ffc14d)}
  .dw-card{flex:0 0 162px;scroll-snap-align:start}
}
@media (prefers-reduced-motion:reduce){.dw-card{opacity:1;transform:none;transition:none}.dw-ico,.dw-halo,.dw-go{transition:none}}
</style>
<script>
(function(){
  var rail=document.getElementById('dwRail'); if(!rail) return;
  var cards=[].slice.call(rail.querySelectorAll('.dw-card'));
  var reduce=matchMedia('(prefers-reduced-motion:reduce)').matches;
  function countUp(el,target){
    if(reduce||!target){el.textContent=(target||0).toLocaleString('id-ID');return;}
    var t0=null,dur=900;
    function step(ts){if(!t0)t0=ts;var p=Math.min(1,(ts-t0)/dur);
      el.textContent=Math.round(target*(1-Math.pow(1-p,3))).toLocaleString('id-ID');
      if(p<1)requestAnimationFrame(step);}
    requestAnimationFrame(step);
  }
  function activate(c){
    c.classList.add('in');
    var target=+c.getAttribute('data-count')||0;
    var n=c.querySelector('.dw-n');           // hanya ada bila kelas punya koleksi
    if(n&&target>0)countUp(n,target);
  }
  if('IntersectionObserver' in window){
    var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){activate(e.target);io.unobserve(e.target);}});},{threshold:.18});
    cards.forEach(function(c){io.observe(c);});
  } else { cards.forEach(activate); }
})();
</script>