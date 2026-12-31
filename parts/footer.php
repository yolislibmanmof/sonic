<?php
# @Filename: footer.php (SONIC — BATCH 1 + F10 + KREDIT PENULIS: presisi & terkunci)

/* ===== LIVE STATS (cache 10 menit — bukan 3 full-scan tiap halaman) ===== */
$sonic_stats = sonic_cache('footer_stats', 600, function () use ($dbs) {
    $s = ['collections' => 0, 'members' => 0, 'downloads' => 0, 'hours' => 24];
    if (isset($dbs) && is_object($dbs)) {
        try {
            $r = $dbs->query('SELECT COUNT(*) FROM biblio');
            if ($r) $s['collections'] = (int)$r->fetch_row()[0];
            $r = $dbs->query("SELECT COUNT(*) FROM member WHERE expire_date >= CURDATE()");
            if ($r) $s['members'] = (int)$r->fetch_row()[0];
            $r = $dbs->query('SELECT COUNT(*) FROM biblio_attachment');
            if ($r) $s['downloads'] = (int)$r->fetch_row()[0];
        } catch (Throwable $e) {}
    }
    return $s;
});
$sonic_social = [
    'facebook'  => sonic_http_url($sysconf['template']['sonic_fb_link'] ?? ''),
    'twitter'   => sonic_http_url($sysconf['template']['sonic_twitter_link'] ?? ''),
    'instagram' => sonic_http_url($sysconf['template']['sonic_instagram_link'] ?? ''),
    'youtube'   => sonic_http_url($sysconf['template']['sonic_youtube_link'] ?? ''),
    'telegram'  => sonic_http_url($sysconf['template']['sonic_telegram_link'] ?? ''),
];
$sonic_email = $sysconf['template']['sonic_contact_email'] ?? 'library@example.com';
$sonic_libname = htmlspecialchars($sysconf['library_name'] ?? '', ENT_QUOTES);
/* SONIC: nama kredit penulis — SATU-SATUNYA tempat mengubahnya (baris & penjaga DOM ikut otomatis). */
$sonic_credit_name = 'YOLIS LIBMAN';
$sonic_credit_html = 'Template SONIC &copy; ' . date('Y') . ' <a href="https://github.com/yolislibmanmof" target="_blank" rel="noopener">' . htmlspecialchars($sonic_credit_name, ENT_QUOTES) . '</a>. All rights reserved.';
?>

<footer class="sonic-footer" id="sonicFooter">
    <div class="sonic-footer-grid-bg"></div>

    <div class="sonic-footer-top">
        <div class="sonic-container">
            <div class="sonic-stats-row">
                <div class="sonic-stat-card">
                    <div class="sonic-stat-icon"><i class="fas fa-book"></i></div>
                    <div class="sonic-stat-content">
                        <span class="sonic-stat-number" data-target="<?= (int)$sonic_stats['collections'] ?>">0</span>
                        <span class="sonic-stat-label"><?= sonic_t('Total Collections') ?></span>
                    </div>
                </div>
                <div class="sonic-stat-card">
                    <div class="sonic-stat-icon"><i class="fas fa-users"></i></div>
                    <div class="sonic-stat-content">
                        <span class="sonic-stat-number" data-target="<?= (int)$sonic_stats['members'] ?>">0</span>
                        <span class="sonic-stat-label"><?= sonic_t('Active Members') ?></span>
                    </div>
                </div>
                <div class="sonic-stat-card">
                    <div class="sonic-stat-icon"><i class="fas fa-download"></i></div>
                    <div class="sonic-stat-content">
                        <span class="sonic-stat-number" data-target="<?= (int)$sonic_stats['downloads'] ?>">0</span>
                        <span class="sonic-stat-label"><?= sonic_t('Downloads') ?></span>
                    </div>
                </div>
                <div class="sonic-stat-card">
                    <div class="sonic-stat-icon"><i class="fas fa-clock"></i></div>
                    <div class="sonic-stat-content">
                        <span class="sonic-stat-number" data-target="<?= (int)$sonic_stats['hours'] ?>">0</span>
                        <span class="sonic-stat-label"><?= sonic_t('Hours Online') ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="sonic-container">
        <div class="sonic-footer-grid">
            <div class="sonic-footer-brand">
                <div class="sonic-footer-logo">
                    <?php
                    if(isset($sysconf['logo_image']) && $sysconf['logo_image'] != '' && $imagesDisk->isExists($path = 'default/'.$sysconf['logo_image'])){
                        echo '<img src="'.SWB . 'lib/minigalnano/createthumb.php?filename=images/' . $path.'&width=350" alt="logo">';
                    } else {
                        echo '<div class="sonic-logo-glow"><i class="fas fa-bolt"></i></div>';
                    }
                    ?>
                </div>
                <h3 class="sonic-footer-title"><?= $sonic_libname ?></h3>
                <p class="sonic-footer-desc"><?= htmlspecialchars($sysconf['template']['sonic_footer_about_us'] ?? sonic_t('Digital library with lightning-fast access'), ENT_QUOTES) ?></p>

                <div class="sonic-social-links">
                    <?php foreach ($sonic_social as $net => $link): if ($link === '') continue; ?>
                    <a href="<?= htmlspecialchars($link, ENT_QUOTES) ?>" target="_blank" rel="noopener" class="sonic-social-btn" title="<?= ucfirst($net) ?>"><i class="fab fa-<?= $net === 'facebook' ? 'facebook-f' : ($net === 'telegram' ? 'telegram-plane' : $net) ?>"></i></a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="sonic-footer-col">
                <h4 class="sonic-footer-heading"><i class="fas fa-compass"></i> <?= sonic_t('Quick Links') ?></h4>
                <ul class="sonic-footer-links">
                    <li><a href="index.php?p=libinfo"><i class="fas fa-angle-right"></i> <?= sonic_t('Information') ?></a></li>
                    <li><a href="index.php?p=libinfo"><i class="fas fa-angle-right"></i> <?= sonic_t('Services') ?></a></li>
                    <li><a href="index.php?p=news"><i class="fas fa-angle-right"></i> <?= sonic_t('News') ?></a></li>
                    <li><a href="index.php?p=help"><i class="fas fa-angle-right"></i> <?= sonic_t('Help') ?></a></li>
                    <li><a href="index.php?p=librarian"><i class="fas fa-angle-right"></i> <?= sonic_t('Librarian') ?></a></li>
                    <li><a href="index.php?p=member"><i class="fas fa-angle-right"></i> <?= sonic_t('Member Area') ?></a></li>
                    <li><a href="<?= CURRENT_TEMPLATE_DIR ?>api/feed.php" target="_blank" rel="noopener"><i class="fas fa-rss"></i> RSS</a></li>
                </ul>
            </div>

            <div class="sonic-footer-col">
                <h4 class="sonic-footer-heading"><i class="fas fa-cogs"></i> <?= sonic_t('Our Services') ?></h4>
                <ul class="sonic-footer-links">
                    <li><a href="index.php?search=search&gmd=E-Book"><i class="fas fa-angle-right"></i> <?= sonic_t('E-Books') ?></a></li>
                    <li><a href="index.php?search=search&gmd=Journal"><i class="fas fa-angle-right"></i> <?= sonic_t('Journals') ?></a></li>
                    <li><a href="index.php?search=search&gmd=Thesis"><i class="fas fa-angle-right"></i> <?= sonic_t('Thesis & Dissertations') ?></a></li>
                    <li><a href="mailto:<?= htmlspecialchars($sonic_email) ?>?subject=<?= rawurlencode(sonic_t('Interlibrary Loan')) ?>"><i class="fas fa-angle-right"></i> <?= sonic_t('Interlibrary Loan') ?></a></li>
                    <li><a href="mailto:<?= htmlspecialchars($sonic_email) ?>?subject=<?= rawurlencode(sonic_t('Reference Service')) ?>"><i class="fas fa-angle-right"></i> <?= sonic_t('Reference Service') ?></a></li>
                </ul>
            </div>

            <div class="sonic-footer-col">
                <h4 class="sonic-footer-heading"><i class="fas fa-search"></i> <?= sonic_t('Quick Search') ?></h4>
                <form action="index.php" class="sonic-footer-search">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES) ?>">
                    <div class="sonic-search-box">
                        <i class="fas fa-search"></i>
                        <input name="keywords" type="text" placeholder="<?= sonic_t('Search collections...') ?>" autocomplete="off">
                        <button type="submit" name="search" value="search" class="sonic-search-btn"><i class="fas fa-bolt"></i></button>
                    </div>
                </form>

                <div class="sonic-footer-contact">
                    <h5 class="sonic-contact-title"><i class="fas fa-headset"></i> <?= sonic_t('Need Help?') ?></h5>
                    <p class="sonic-contact-text"><?= sonic_t('Our team is ready to assist you') ?></p>
                    <a href="mailto:<?= htmlspecialchars($sonic_email) ?>" class="sonic-contact-btn"><i class="fas fa-envelope"></i> <?= htmlspecialchars($sonic_email) ?></a>
                </div>

                <div class="sonic-footer-actions">
                    <a target="_blank" rel="noopener" href="https://slims.web.id/web/pages/support-us/" class="sonic-action-btn sonic-action-primary">
                        <i class="fas fa-heart"></i> <?= sonic_t('Support SLiMS') ?>
                    </a>
                    <a target="_blank" rel="noopener" href="https://github.com/slims/" class="sonic-action-btn sonic-action-outline">
                        <i class="fab fa-github"></i> <?= sonic_t('Contribute') ?>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="sonic-footer-bottom">
        <div class="sonic-container">
            <div class="sonic-footer-bottom-content">
                <div class="sonic-footer-copyright">
                    <p>&copy; <?= date('Y') ?> <span class="sonic-highlight"><?= $sonic_libname ?></span>. <?= sonic_t('All rights reserved') ?>.</p>
                    <p class="sonic-powered-row">
                        <span><?= sonic_t('Powered by') ?> <a href="https://slims.web.id" target="_blank" rel="noopener" class="sonic-link"><code>SLiMS</code></a></span>
                        <span class="sonic-author-sep">·</span>
                        <span>Template <span class="sonic-brand-lockup">SONIC <i class="fas fa-bolt"></i></span></span>
                        <span class="sonic-author-sep">·</span>
                        <span>Dibuat oleh <strong class="sonic-author"><?= htmlspecialchars($sonic_credit_name, ENT_QUOTES) ?></strong></span>
                    </p>
                    <p id="sonicAuthorCredit" class="sonic-author-credit" data-locked="1"><?= $sonic_credit_html ?></p>
                </div>
                <div class="sonic-footer-badges">
                    <span class="sonic-badge"><i class="fas fa-shield-alt"></i> <?= sonic_t('Secure') ?></span>
                    <span class="sonic-badge"><i class="fas fa-tachometer-alt"></i> <?= sonic_t('Fast') ?></span>
                    <span class="sonic-badge"><i class="fas fa-mobile-alt"></i> <?= sonic_t('Responsive') ?></span>
                </div>
            </div>
        </div>
    </div>
</footer>

<?php
$_sonic_modals = ['_modal_topic.php', '_modal_advanced.php', '_modal_social_media.php'];
foreach ($_sonic_modals as $_modal) {
    $_modal_path = __DIR__ . '/' . $_modal;
    if (file_exists($_modal_path)) include $_modal_path;
}
include __DIR__ . '/_ask-librarian.php';
?>

<script src="<?= JWB; ?>highlight.js"></script>
<?php
$_sonic_ctx = $opac ?? ($this ?? null);
if (isset($engine) && is_object($_sonic_ctx) && method_exists($_sonic_ctx, 'generateKeywords') && $searchableInJsArray = $_sonic_ctx->generateKeywords($engine->searchable_fields)): ?>
    <script>$('.card-body > *').highlight(<?= $searchableInJsArray ?>);</script>
<?php endif; ?>

<?php if (is_file(__DIR__ . '/../assets/plugin/qrcode/qrcode.min.js')): ?>
<script defer src="<?= assets('plugin/qrcode/qrcode.min.js') ?>?v=<?= sonic_asset_ver('plugin/qrcode/qrcode.min.js') ?>"></script>
<?php endif; ?>

<?php
if (is_file(__DIR__ . '/../assets/js/sonic.bundle.js')) {
    echo '<script defer src="' . assets('js/sonic.bundle.js') . '?v=' . sonic_asset_ver('js/sonic.bundle.js') . '"></script>' . "\n";
} else {
    $_sonic_js = ['js/app_jquery.js', 'js/sonic.js', 'js/sonic-marc.js', 'js/sonic-facet.js', 'js/sonic-member.js', 'js/sonic-footer.js', 'js/sonic-librarian.js', 'js/sonic-info.js', 'js/sonic-particles.js', 'js/sonic-detail.js', 'js/sonic-suggest.js', 'js/sonic-result.js','js/sonic-premium.js','js/sonic-discovery.js','js/sonic-platform.js','js/sonic-palette.js','js/sonic-pwa.js','js/sonic-scholar.js','js/sonic-plus.js','js/sonic-guide.js','js/sonic-luxe.js','js/sonic-pocket.js'];
    foreach ($_sonic_js as $_js) {
        if (file_exists(__DIR__ . '/../assets/' . $_js)) {
            echo '<script defer src="' . assets($_js) . '?v=' . sonic_asset_ver($_js) . '"></script>' . "\n";
        }
    }
}

/* SONIC HOTFIX v2 — defer terakhir, setelah mesin slider sonic.js (additif) */
if (is_file(__DIR__ . '/../assets/js/sonic-hotfix.js')) {
    echo '<script defer src="' . assets('js/sonic-hotfix.js') . '?v=' . sonic_asset_ver('js/sonic-hotfix.js') . '"></script>' . "\n";
}
$_vegas_path = __DIR__ . '/../assets/js/vegas.js.php';
if (file_exists($_vegas_path)) include $_vegas_path;
?>

<style>
/* Kredit penulis + lockup merek: presisi, inline, tidak patah */
.sonic-author{color:var(--sonic-neon);font-weight:800;letter-spacing:.05em}
.sonic-author-sep{color:var(--sonic-muted)}
.sonic-powered-row{display:flex;flex-wrap:wrap;align-items:center;gap:.45rem;margin:0}
.sonic-powered-row>span{display:inline-flex;align-items:center;gap:.3rem;white-space:nowrap}
.sonic-brand-lockup{display:inline-flex!important;align-items:center;gap:.3rem;white-space:nowrap;color:var(--sonic-neon);font-weight:800;letter-spacing:.03em}
.sonic-brand-lockup i{display:inline-block;line-height:1;font-size:.9em}
.sonic-author-credit{margin-top:.35rem;font-size:.72rem;letter-spacing:.06em;color:var(--sonic-muted)}
.sonic-author-credit a{color:var(--sonic-neon);font-weight:700;text-decoration:none}

/* LIGHT MODE: glyph ubin gradien wajib terang (menang atas bundle & hotfix) */
html[data-theme="light"] .sonic-stat-icon,
html[data-theme="light"] .sonic-stat-icon i,
html[data-theme="light"] .sonic-search-btn,
html[data-theme="light"] .sonic-search-btn i,
html[data-theme="light"] .sonic-logo-glow,
html[data-theme="light"] .sonic-logo-glow i,
html[data-theme="light"] .sonic-search-go,
html[data-theme="light"] .sonic-search-go i,
html[data-theme="light"] .sonic-totop,
html[data-theme="light"] .sonic-totop i{color:#fff}
html[data-theme="light"] .sonic-social-btn:hover,
html[data-theme="light"] .sonic-social-btn:hover i{color:#fff}
html[data-theme="light"] .sonic-stat-number{text-shadow:none}
</style>
<script>
/* Penjaga kredit penulis: pulihkan otomatis bila dihapus/diedit lewat DOM/DevTools.
   Nama hardcoded di PHP (tidak bisa diubah lewat panel Kustomisasi). */
(function(){
  var HTML=<?= json_encode($sonic_credit_html, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var T=document.createElement('template'); T.innerHTML=HTML; var EXPECT=T.innerHTML;
  function ensure(){
    var el=document.getElementById('sonicAuthorCredit');
    if(!el){
      var host=document.querySelector('.sonic-footer-copyright')||document.querySelector('.sonic-footer-bottom-content')||document.querySelector('footer');
      if(!host) return;
      el=document.createElement('p'); el.id='sonicAuthorCredit'; el.className='sonic-author-credit'; el.setAttribute('data-locked','1');
      host.appendChild(el);
    }
    if(el.innerHTML!==EXPECT) el.innerHTML=EXPECT;
    el.contentEditable='false';
  }
  ensure();
  var t=null;
  var mo=new MutationObserver(function(){ if(t) return; t=setTimeout(function(){ t=null; ensure(); },200); });
  var creditHost=document.getElementById('sonicAuthorCredit');
  mo.observe(creditHost&&creditHost.parentNode?creditHost.parentNode:document.body,{childList:true,subtree:true,characterData:true});
})();
</script>

</body>
</html>