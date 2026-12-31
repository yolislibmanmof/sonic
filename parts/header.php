<?php
# @Filename: header.php (SONIC — BATCH 1 + BATCH 8 + FUNGSIONAL T9/F4/F10)
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    // BATCH 6 FIX: JANGAN kirim Cache-Control kustom di sini.
    // Di Laragon (Apache mod_fcgid), Cache-Control kustom bentrok dengan
    // session-cache-limiter SLiMS pada halaman member/logout →
    // "malformed header: Bad header: Cache-Control" → 500.
    // Biarkan PHP/SLiMS yang mengatur cache sesi.
}

/* ===== T9 FIX: kanonisasi facet+keyword TANPA JS (sebelum output apa pun).
   Core mengabaikan keywords bila facet GET hadir tanpa filter JSON. Di sini kita
   redirect ke URL ber-filter JSON agar keywords tetap dipakai. Dengan JS, facet.js
   sudah mengirim filter → kondisi ini tidak aktif (tidak loop). ===== */
if (isset($_GET['search']) && !isset($_GET['filter'])) {
    $t9_facet = [];
    foreach (['gmd', 'location', 'colltype'] as $t9k) {
        $v = $_GET[$t9k] ?? [];
        if (!is_array($v)) $v = ($v === '' || $v === '0') ? [] : [$v];
        $v = array_values(array_filter(array_map('strval', $v), fn($x) => $x !== '' && $x !== '0'));
        if ($v) $t9_facet[$t9k] = $v;
    }
    foreach (['publishyear', 'years', 'sort', 'title', 'author', 'subject', 'isbn', 'callnumber'] as $t9k) {
        $v = trim(strip_tags((string)($_GET[$t9k] ?? '')));
        if ($v !== '') $t9_facet[$t9k] = $v;
    }
    $t9_kw = trim(strip_tags((string)($_GET['keywords'] ?? '')));
    if ($t9_kw !== '' && $t9_facet) {
        $t9_params = ['search' => 'search', 'keywords' => $t9_kw, 'filter' => json_encode($t9_facet, JSON_UNESCAPED_UNICODE)];
        header('Location: index.php?' . http_build_query($t9_params), true, 302);
        exit;
    }
}

$sonic_host = sonic_host();
$sonic_scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$sonic_req_uri = htmlspecialchars($_SERVER['REQUEST_URI'] ?? '', ENT_QUOTES);
$sonic_pt = htmlspecialchars($page_title ?? '', ENT_QUOTES);
$sonic_lib = htmlspecialchars($sysconf['library_name'] ?? '', ENT_QUOTES);
$sonic_sub = htmlspecialchars($sysconf['library_subname'] ?? '', ENT_QUOTES);
$sonic_img_src = htmlspecialchars(htmlspecialchars_decode($image_src ?? '', ENT_QUOTES), ENT_QUOTES);
$sonic_notes_meta = htmlspecialchars(mb_substr(strip_tags($notes ?? ''), 0, 152), ENT_QUOTES);
$sonic_theme_mode = (string)($sysconf['template']['sonic_theme_mode'] ?? 'auto');
if (!in_array($sonic_theme_mode, ['auto','dark','light'], true)) $sonic_theme_mode = 'auto';
$sonic_a11y_on = (int)($sysconf['template']['sonic_a11y_toolbar'] ?? 1) === 1;
$sonic_stats_on = (int)($sysconf['template']['sonic_public_stats'] ?? 1) === 1;

/**
 * SONIC VENDOR FALLBACK — pinjam aset vendor dari template lain bila tidak ada di sonic.
 */
if (!function_exists('sonic_vendor')) {
    function sonic_vendor($path = '') {
        global $sysconf;
        static $cache = [];
        if (isset($cache[$path])) return $cache[$path];
        $sonicFile = dirname(__DIR__) . '/assets/' . $path;
        if (file_exists($sonicFile)) return $cache[$path] = assets($path);
        $tplBase = dirname(__DIR__, 2);
        foreach (glob($tplBase . '/*', GLOB_ONLYDIR) as $dir) {
            if (file_exists($dir . '/assets/' . $path)) {
                return $cache[$path] = $sysconf['template']['dir'] . '/' . basename($dir) . '/assets/' . $path;
            }
        }
        return $cache[$path] = assets($path);
    }
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(substr($sysconf['default_lang'] ?? 'en', 0, 2)) ?>">
<head>
    <meta charset="utf-8">
    <!-- T9: tanpa JS, boot screen tidak boleh mengunci halaman -->
    <noscript><style>#sonicBoot{display:none!important}</style></noscript>
    <script>
    (function(){try{
      var m=localStorage.getItem('sonicTheme')||<?php echo json_encode($sonic_theme_mode); ?>;
      var d=document.documentElement;
      var eff=function(x){return x==='auto'?(window.matchMedia&&matchMedia('(prefers-color-scheme: light)').matches?'light':'dark'):x;};
      d.setAttribute('data-theme',eff(m)); d.setAttribute('data-theme-mode',m);
      var f=parseInt(localStorage.getItem('sonicFontScale')||'100',10);
      if(f>=80&&f<=140){d.style.fontSize=f+'%';}
    }catch(e){}})();
    </script>
    <title><?php echo $sonic_pt; ?><?php if ($sonic_lib !== '' && stripos($sonic_pt, $sonic_lib) === false) echo ' | ' . $sonic_lib; ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <?php echo $metadata; ?>

    <?php if (isset($_GET['p']) && ($_GET['p'] == 'show_detail')): ?>
        <meta name="description" content="<?php echo $sonic_notes_meta; ?>...">
        <meta name="keywords" content="<?php echo htmlspecialchars($subject ?? '', ENT_QUOTES); ?>">
    <?php else: ?>
        <meta name="description" content="<?php echo $sonic_pt; ?>">
        <meta name="keywords" content="<?php echo $sonic_sub; ?>">
    <?php endif; ?>

    <meta name="generator" content="<?php echo SENAYAN_VERSION ?>">
    <meta name="theme-color" content="#015b66">
    <meta property="og:locale" content="<?php echo htmlspecialchars(str_replace('-', '_', $sysconf['default_lang'] ?? 'en')); ?>"/>
    <meta property="og:type" content="book"/>
    <meta property="og:title" content="<?php echo $sonic_pt; ?>"/>
    <?php if (isset($_GET['p']) && ($_GET['p'] == 'show_detail')): ?>
        <meta property="og:description" content="<?php echo $sonic_notes_meta; ?>..."/>
        <meta property="og:image" content="//<?php echo $sonic_host . SWB . $sonic_img_src ?>"/>
    <?php else: ?>
        <meta property="og:description" content="<?php echo $sonic_sub; ?>"/>
        <meta property="og:image" content="//<?php echo $sonic_host . SWB . CURRENT_TEMPLATE_DIR ?>assets/images/logo-big.png"/>
    <?php endif; ?>
    <meta property="og:url" content="//<?php echo $sonic_host . $sonic_req_uri; ?>"/>
    <meta property="og:site_name" content="<?php echo $sonic_lib; ?>"/>
    <meta name="twitter:card" content="summary_large_image">
    <?php if (isset($_GET['p']) && ($_GET['p'] == 'show_detail')): ?>
    <meta name="twitter:image" content="//<?php echo $sonic_host . SWB . $sonic_img_src ?>"/>
    <meta property="og:image:width" content="600"/>
    <meta property="og:image:height" content="800"/>
    <?php endif; ?>
    <meta name="twitter:url" content="//<?php echo $sonic_host . $sonic_req_uri; ?>"/>
    <meta name="twitter:title" content="<?php echo $sonic_pt; ?>"/>

    <!-- F10: discovery RSS koleksi baru -->
    <link rel="alternate" type="application/rss+xml" title="<?= $sonic_lib ?> — Koleksi Baru" href="<?= CURRENT_TEMPLATE_DIR ?>api/feed.php">
        <!-- BATCH 9: canonical + WebSite SearchAction (Google Sitelinks Searchbox) -->
    <link rel="canonical" href="<?= htmlspecialchars($sonic_scheme . '://' . $sonic_host . ($_SERVER['REQUEST_URI'] ?? '/'), ENT_QUOTES) ?>">
    <!-- BATCH 10: PWA -->
    <link rel="manifest" href="<?= CURRENT_TEMPLATE_DIR ?>manifest.php">
    <?php if (is_file(__DIR__ . '/../assets/images/pwa-192.png')): ?>
    <link rel="apple-touch-icon" href="<?= CURRENT_TEMPLATE_DIR ?>assets/images/pwa-192.png">
    <?php endif; ?>
    <?php if (!isset($_GET['p']) && !isset($_GET['search']) && !isset($_GET['stats'])): ?>
    <script type="application/ld+json"><?= json_encode([
        '@context' => 'https://schema.org', '@type' => 'WebSite',
        'name' => $sysconf['library_name'] ?? 'OPAC',
        'url' => $sonic_scheme . '://' . $sonic_host . SWB,
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => $sonic_scheme . '://' . $sonic_host . SWB . 'index.php?keywords={search_term_string}&search=search',
            'query-input' => 'required name=search_term_string',
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) ?></script>
    <?php endif; ?>

    <!-- Fonts -->
    <?php if (is_file(__DIR__ . '/../assets/css/sonic-fonts.css')): ?>
    <link rel="stylesheet" href="<?= assets('css/sonic-fonts.css') ?>">
    <?php else: ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700;800&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <?php endif; ?>

    <!-- Vendor CSS (FALLBACK AMAN) -->
    <link rel="stylesheet" href="<?php echo sonic_vendor('css/bootstrap.min.css'); ?>">
    <?php $sonic_fa = is_file(__DIR__ . '/../assets/plugin/font-awesome-5.15.4/css/all.min.css') ? 'plugin/font-awesome-5.15.4/css/all.min.css' : 'plugin/font-awesome/css/fontawesome-all.min.css'; ?>
    <link rel="stylesheet" href="<?php echo sonic_vendor($sonic_fa); ?>">
    <link rel="stylesheet" href="<?php echo sonic_vendor('css/tailwind.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo sonic_vendor('css/flag-icon.min.css'); ?>">

    <!-- SLiMS core CSS (FIX: versi stabil, bukan date('this')) -->
    <link href="<?php echo JWB; ?>toastr/toastr.min.css?v=<?php echo SENAYAN_VERSION_TAG ?>" rel="stylesheet" type="text/css"/>
    <link rel="stylesheet" href="<?= JWB; ?>ckeditor5/ckeditor5.css">
    <link rel="stylesheet" href="<?= JWB; ?>colorbox/colorbox.css">
    <link rel="stylesheet" href="<?= JWB; ?>ion.rangeSlider/css/ion.rangeSlider.min.css">

    <!-- SONIC THEME: bundle bila ada (Batch 2), fallback modular -->
    <?php
    require_once __DIR__ . '/_autobundle.php';
    if (function_exists('sonic_autobundle')) sonic_autobundle();
    if (is_file(__DIR__ . '/../assets/css/sonic.bundle.css')) {
        echo '<link rel="stylesheet" href="' . assets('css/sonic.bundle.css') . '?v=' . sonic_asset_ver('css/sonic.bundle.css') . '">' . "\n";
    } else {
        foreach (['sonic-base','sonic-navbar','sonic-hero','sonic-cards','sonic-detail','sonic-modal','sonic-footer','sonic-components','sonic-facet','sonic-marc','sonic-member','sonic-auth','sonic-admin','sonic-librarian','sonic-info','sonic-particles','sonic-suggest','sonic-result','sonic-member-dash','sonic-premium','sonic-discovery','sonic-platform','sonic-print','sonic-scholar','sonic-plus','sonic-guide','sonic-luxe','sonic-pocket'] as $scf) {
            echo '<link rel="stylesheet" href="' . assets('css/' . $scf . '.css') . '?v=' . sonic_asset_ver('css/' . $scf . '.css') . '">' . "\n";
        }
    }

    /* SONIC HOTFIX v2 — additif, dimuat TERAKHIR: menang atas bundle & modular */
    if (is_file(__DIR__ . '/../assets/css/sonic-hotfix.css')) {
        echo '<link rel="stylesheet" href="' . assets('css/sonic-hotfix.css') . '?v=' . sonic_asset_ver('css/sonic-hotfix.css') . '">' . "\n";
    }
    ?>

    <?php
    $icon = SWB . 'webicon.ico';
    if (isset($sysconf['webicon']) && !empty($sysconf['webicon']) && $imagesDisk->isExists($path = 'default/' . $sysconf['webicon'])) {
        $icon = SWB . 'lib/minigalnano/createthumb.php?filename=images/' . $path . '&width=130';
    }
    ?>
    <link rel="shortcut icon" href="<?php echo htmlspecialchars($icon, ENT_QUOTES) ?>" type="image/x-icon"/>

    <!-- Vendor JS (jquery dulu; bootstrap defer) -->
    <script src="<?php echo sonic_vendor('js/jquery.min.js'); ?>"></script>
    <script defer src="<?php echo sonic_vendor('js/bootstrap.bundle.min.js'); ?>"></script>
    <script>
    window.SONIC_CFG = <?php echo json_encode([
        'particle' => (string)($sysconf['template']['sonic_particle'] ?? 'books'),
        'walker'   => (string)($sysconf['template']['sonic_walker'] ?? 'person'),
        'lang'     => substr($sysconf['default_lang'] ?? 'en', 0, 2),
        'base'     => CURRENT_TEMPLATE_DIR,
        'logged'   => !empty($is_login),
        'discovery' => [
            'rich'   => (int)($sysconf['template']['sonic_instant_rich'] ?? 1) === 1,
            'dym'    => (int)($sysconf['template']['sonic_dym_fuzzy'] ?? 1) === 1,
            'shelf'  => (int)($sysconf['template']['sonic_virtual_shelf'] ?? 1) === 1,
            'coloan' => (int)($sysconf['template']['sonic_coloan'] ?? 1) === 1,
            'year'   => (int)($sysconf['template']['sonic_year_slider'] ?? 1) === 1,
        ],
        'platform' => [
            'theme' => $sonic_theme_mode,
            'a11y'  => $sonic_a11y_on,
            'stats' => $sonic_stats_on,
            'pwa'   => (int)($sysconf['template']['sonic_pwa'] ?? 1) === 1,
        ],
        'scholar' => [
           'shelf'   => (int)($sysconf['template']['sonic_scholar'] ?? 1) === 1,
           'compare' => (int)($sysconf['template']['sonic_scholar_compare'] ?? 1) === 1,
           'tts'     => (int)($sysconf['template']['sonic_scholar_tts'] ?? 1) === 1,
           'scan'    => (int)($sysconf['template']['sonic_scholar_scan'] ?? 1) === 1,
       ],
        'plus' =>    [
           'access'   => (int)($sysconf['template']['sonic_plus_access'] ?? 1) === 1,
           'printkit' => (int)($sysconf['template']['sonic_plus_printkit'] ?? 1) === 1,
           'quiz'     => (int)($sysconf['template']['sonic_plus_quiz'] ?? 1) === 1,
       ],
        'guide' => [
           'on'   => (int)($sysconf['template']['sonic_guide'] ?? 1) === 1,
           'auto' => (int)($sysconf['template']['sonic_guide_auto'] ?? 1) === 1,
       ],
        'luxe' => [
           'on'     => (int)($sysconf['template']['sonic_luxe'] ?? 1) === 1,
           'motion' => (int)($sysconf['template']['sonic_luxe_motion'] ?? 1) === 1,
       ],
        'pocket' => [
           'on'  => (int)($sysconf['template']['sonic_pocket'] ?? 1) === 1,
           'max' => (int)($sysconf['template']['sonic_pocket_max'] ?? 24),
       ],
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG); ?>;
    </script>

    <!-- SLiMS core JS -->
    <script src="<?php echo JWB; ?>toastr/toastr.min.js"></script>
    <script src="<?php echo JWB; ?>colorbox/jquery.colorbox-min.js"></script>
    <script src="<?php echo JWB . v('gui.js'); ?>"></script>
    <script src="<?php echo JWB; ?>fancywebsocket.js"></script>
    <script defer src="<?php echo JWB; ?>ion.rangeSlider/js/ion.rangeSlider.min.js"></script>

    <?php if (isset($js)) echo $js; ?>
</head>
<body class="sonic-theme">
<a class="sonic-skip-link" href="#sonicMain"><?= __('Skip to main content') ?></a>

<!-- SONIC BOOT SCREEN -->
<div id="sonicBoot">
    <div class="sonic-boot-core"><i class="fas fa-bolt"></i></div>
    <div class="sonic-boot-text">SONIC</div>
    <div class="sonic-boot-bar"><span></span></div>
</div>
<script>
/* FIX flash boot: buang overlay SEGERA bila sesi ini sudah pernah boot */
(function(){try{if(sessionStorage.getItem('sonicBooted')){var b=document.getElementById('sonicBoot');if(b&&b.parentNode)b.parentNode.removeChild(b);}}catch(e){}})();
</script>