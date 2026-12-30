<?php
# @Filename: _pulse.php (SONIC Pulse — strip status live + ticker aktivitas komunitas)
if (!defined('INDEX_AUTH')) { die('can not access this file directly'); }
require_once __DIR__ . '/_security.php';

if (!function_exists('sonic_pulse_data')) {
    function sonic_pulse_data() {
        global $dbs, $sysconf;
        return sonic_cache('sonic_pulse_v1', 60, function () use ($dbs, $sysconf) {
            $anon = (int)($sysconf['template']['sonic_anonymize_people'] ?? 0) === 1;
            $nm = function ($n) use ($anon) {
                $n = trim((string)$n);
                if ($n === '') return 'Pengunjung';
                return $anon ? mb_substr($n, 0, 1) . '***' : $n;
            };
            $stats = ['titles'=>0,'members'=>0,'visits'=>0,'loans'=>0];
            $items = [];
            try {
                $q = $dbs->query("SELECT COUNT(*) c FROM biblio WHERE opac_hide=0"); if ($q) $stats['titles'] = (int)$q->fetch_row()[0];
                $q = $dbs->query("SELECT COUNT(*) c FROM member"); if ($q) $stats['members'] = (int)$q->fetch_row()[0];
                $q = $dbs->query("SELECT COUNT(*) c FROM visitor_count WHERE checkin_date >= CURDATE()"); if ($q) $stats['visits'] = (int)$q->fetch_row()[0];
                $q = $dbs->query("SELECT COUNT(*) c FROM loan WHERE is_lent=1 AND is_return=0"); if ($q) $stats['loans'] = (int)$q->fetch_row()[0];
                $q = $dbs->query("SELECT l.loan_date t, b.title, m.member_name nm FROM loan l
                                  INNER JOIN item i ON l.item_code=i.item_code
                                  INNER JOIN biblio b ON i.biblio_id=b.biblio_id
                                  LEFT JOIN member m ON l.member_id=m.member_id
                                  WHERE b.opac_hide=0 ORDER BY l.loan_date DESC LIMIT 5");
                if ($q) while ($r = $q->fetch_assoc()) $items[] = ['k'=>'loan','ts'=>strtotime((string)$r['t']),'txt'=>$nm($r['nm']).' meminjam «'.$r['title'].'»'];
                $q = $dbs->query("SELECT r.created_at t, b.title, r.rating FROM sonic_review r
                                  INNER JOIN biblio b ON r.biblio_id=b.biblio_id
                                  WHERE r.status='approved' ORDER BY r.created_at DESC LIMIT 3");
                if ($q) while ($r = $q->fetch_assoc()) $items[] = ['k'=>'review','ts'=>strtotime((string)$r['t']),'txt'=>'Ulasan ★'.(int)$r['rating'].' untuk «'.$r['title'].'»'];
                $q = $dbs->query("SELECT checkin_date t, member_name nm, institution FROM visitor_count ORDER BY checkin_date DESC LIMIT 5");
                if ($q) while ($r = $q->fetch_assoc()) $items[] = ['k'=>'visit','ts'=>strtotime((string)$r['t']),'txt'=>$nm($r['nm'] !== '' ? $r['nm'] : $r['institution']).' berkunjung'];
            } catch (Throwable $e) {}
            usort($items, fn($a, $b) => $b['ts'] <=> $a['ts']);
            return ['stats'=>$stats, 'items'=>array_slice($items, 0, 8), 'now'=>time()];
        });
    }
}
if (defined('SONIC_PULSE_API')) return;
if ((int)($sysconf['template']['sonic_pulse'] ?? 1) !== 1) return;

$P = sonic_pulse_data();
$h = (int)date('G');
$greet = $h < 11 ? 'Selamat pagi' : ($h < 15 ? 'Selamat siang' : ($h < 18 ? 'Selamat sore' : 'Selamat malam'));
$icons = ['loan'=>'fa-book-reader','review'=>'fa-star','visit'=>'fa-door-open'];
$ticker = '';
foreach ($P['items'] as $it) {
    $ticker .= '<span class="sp-item"><i class="fas '.$icons[$it['k']].'" aria-hidden="true"></i>'.htmlspecialchars($it['txt'], ENT_QUOTES).'</span>';
}
if ($ticker === '') $ticker = '<span class="sp-item"><i class="fas fa-bolt" aria-hidden="true"></i>Perpustakaan siap melayani — telusuri koleksi hari ini</span>';
?>
<section class="sonic-pulse" id="sonicPulse" aria-label="Status perpustakaan live">
  <div class="sp-aurora" aria-hidden="true"></div>
  <div class="sonic-container sp-inner">
    <div class="sp-left">
      <span class="sp-greet"><?= $greet ?>, <b>Pembaca</b></span>
      <span class="sp-clock" id="spClock" aria-label="Waktu setempat">--:--:--</span>
      <span class="sp-live"><i></i> LIVE</span>
    </div>
    <div class="sp-chips">
      <span class="sp-chip"><i class="fas fa-book" aria-hidden="true"></i><b data-n="<?= (int)$P['stats']['titles'] ?>">0</b> koleksi</span>
      <span class="sp-chip"><i class="fas fa-users" aria-hidden="true"></i><b data-n="<?= (int)$P['stats']['members'] ?>">0</b> anggota</span>
      <span class="sp-chip"><i class="fas fa-door-open" aria-hidden="true"></i><b data-n="<?= (int)$P['stats']['visits'] ?>">0</b> kunjungan hari ini</span>
      <span class="sp-chip"><i class="fas fa-book-reader" aria-hidden="true"></i><b data-n="<?= (int)$P['stats']['loans'] ?>">0</b> sedang dipinjam</span>
    </div>
    <div class="sp-ticker" aria-label="Aktivitas komunitas terbaru"><div class="sp-track" id="spTrack"><?= $ticker . $ticker ?></div></div>
  </div>
</section>
<style>
.sonic-pulse{--sp-ink:var(--sonic-text,#eaf6f7);--sp-mut:var(--sonic-muted,#9fc2c7);--sp-surf:rgba(255,255,255,.05);--sp-line:rgba(255,255,255,.12);position:relative;overflow:hidden;border-block:1px solid var(--sp-line);background:var(--sp-surf)}
html[data-theme="light"] .sonic-pulse{--sp-surf:#ffffff;--sp-line:rgba(10,60,70,.12)}
.sp-aurora{position:absolute;inset:0;pointer-events:none;background:radial-gradient(45% 120% at 8% 50%,hsl(190 85% 50% / .14),transparent 60%),radial-gradient(40% 120% at 92% 50%,hsl(38 95% 55% / .12),transparent 60%);animation:sp-drift 14s ease-in-out infinite alternate}
@keyframes sp-drift{to{transform:translateX(4%) scale(1.06)}}
.sp-inner{position:relative;display:flex;flex-wrap:wrap;align-items:center;gap:.9rem 1.4rem;padding:.7rem 1.5rem}
.sp-left{display:flex;align-items:center;gap:.7rem}
.sp-greet{font-size:.85rem;color:var(--sp-mut)}
.sp-greet b{color:var(--sp-ink)}
.sp-clock{font:700 .85rem/1 ui-monospace,Consolas,monospace;color:var(--sp-ink);background:hsl(190 80% 50% / .12);border:1px solid hsl(190 80% 50% / .3);padding:.3rem .6rem;border-radius:8px}
.sp-live{display:inline-flex;align-items:center;gap:.35rem;font-size:.62rem;font-weight:800;letter-spacing:.14em;color:hsl(150 70% 45%)}
.sp-live i{width:7px;height:7px;border-radius:50%;background:hsl(150 70% 45%);animation:sp-blink 1.6s ease-in-out infinite}
@keyframes sp-blink{50%{opacity:.25}}
.sp-chips{display:flex;flex-wrap:wrap;gap:.5rem}
.sp-chip{display:inline-flex;align-items:center;gap:.4rem;font-size:.74rem;color:var(--sp-mut);background:var(--sp-surf);border:1px solid var(--sp-line);padding:.32rem .7rem;border-radius:999px;transition:transform .25s,border-color .25s}
.sp-chip:hover{transform:translateY(-2px);border-color:hsl(190 80% 50% / .6)}
.sp-chip b{color:var(--sp-ink);font-weight:800}
.sp-chip i{color:hsl(190 75% 45%)}
.sp-ticker{flex:1 1 260px;min-width:220px;overflow:hidden;mask-image:linear-gradient(90deg,transparent,#000 6%,#000 94%,transparent)}
.sp-track{display:flex;gap:2.2rem;width:max-content;animation:sp-scroll 46s linear infinite}
.sp-ticker:hover .sp-track{animation-play-state:paused}
@keyframes sp-scroll{to{transform:translateX(-50%)}}
.sp-item{display:inline-flex;align-items:center;gap:.45rem;font-size:.76rem;color:var(--sp-mut);white-space:nowrap}
.sp-item i{color:hsl(38 95% 55%)}
@media (prefers-reduced-motion:reduce){.sp-aurora,.sp-live i,.sp-track{animation:none}.sp-ticker{overflow-x:auto}}
</style>
<script>
(function(){
  var sec=document.getElementById('sonicPulse'); if(!sec) return;
  var base=<?= json_encode(CURRENT_TEMPLATE_DIR) ?>;
  var reduce=matchMedia('(prefers-reduced-motion:reduce)').matches;
  function tick(){var d=new Date(),p=function(n){return String(n).padStart(2,'0')};
    var el=document.getElementById('spClock'); if(el)el.textContent=p(d.getHours())+':'+p(d.getMinutes())+':'+p(d.getSeconds());}
  tick(); setInterval(tick,1000);
  function count(el,t){if(reduce||!t){el.textContent=(t||0).toLocaleString('id-ID');return;}
    var s=null;function f(ts){if(!s)s=ts;var p=Math.min(1,(ts-s)/900);
      el.textContent=Math.round(t*(1-Math.pow(1-p,3))).toLocaleString('id-ID');if(p<1)requestAnimationFrame(f);}
    requestAnimationFrame(f);}
  sec.querySelectorAll('.sp-chip b').forEach(function(b){count(b,+b.getAttribute('data-n')||0);});
  function ago(ts,now){var d=Math.max(0,now-ts);if(d<60)return 'baru saja';if(d<3600)return Math.floor(d/60)+' mnt lalu';if(d<86400)return Math.floor(d/3600)+' jam lalu';return Math.floor(d/86400)+' hr lalu';}
  function paint(d){
    var ic={loan:'fa-book-reader',review:'fa-star',visit:'fa-door-open'},h='';
    (d.items||[]).forEach(function(it){h+='<span class="sp-item"><i class="fas '+ic[it.k]+'"></i>'+esc(it.txt)+' · '+ago(it.ts,d.now)+'</span>';});
    if(!h)h='<span class="sp-item"><i class="fas fa-bolt"></i>Perpustakaan siap melayani</span>';
    var tr=document.getElementById('spTrack'); if(tr)tr.innerHTML=h+h;
    var chips=sec.querySelectorAll('.sp-chip b'),v=[d.stats.titles,d.stats.members,d.stats.visits,d.stats.loans];
    chips.forEach(function(b,i){b.textContent=(v[i]||0).toLocaleString('id-ID');b.setAttribute('data-n',v[i]||0);});
  }
  function esc(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML;}
  setInterval(function(){fetch(base+'api/pulse.php',{cache:'no-store'}).then(function(r){return r.json();}).then(paint).catch(function(){});},60000);
})();
</script>