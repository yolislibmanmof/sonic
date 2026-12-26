<?php
/**
 * theme_ukjp2.php — UNIFORM FINAL SONIC → UKJP PALOPO
 * Navbar & footer teal #015b66 (persis tema kampus), CTA #ff9600,
 * judul TeX Gyre Adventor, teks Roboto. CLI only. Backup *.bak-ukjp2.
 *   php tools/theme_ukjp2.php            → light (default)
 *   php tools/theme_ukjp2.php --dark     → varian gelap sepalet brand
 *   php tools/theme_ukjp2.php --rollback → pulihkan kondisi sebelum v2
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only\n"); }
$root = dirname(__DIR__);
$mode = in_array('--dark', $argv, true) ? 'dark' : 'light';
if (in_array('--rollback', $argv, true)) {
    $n = 0;
    foreach (array_merge(glob("$root/assets/css/*.css") ?: [], glob("$root/assets/js/*.js") ?: [],
             glob("$root/parts/*.php") ?: [], glob("$root/*.php") ?: []) as $f)
        if (is_file("$f.bak-ukjp2")) { copy("$f.bak-ukjp2", $f); unlink("$f.bak-ukjp2"); $n++; }
    exit("Rollback v2: $n file. Rebuild --css & --js, lalu Ctrl+F5.\n");
}

/* ---- Palet variabel (teks judul kampus #24353b) ---- */
$V = [
 'light' => '--sonic-bg:#f3f6f8;--sonic-bg-2:#ffffff;--sonic-surface:rgba(255,255,255,.92);--sonic-neon:#2c83a0;--sonic-neon-2:#1f6f8b;--sonic-electric:#015b66;--sonic-plasma:#ff9600;--sonic-text:#24353b;--sonic-muted:#7a7a7a;--sonic-success:#24712d;--sonic-danger:#c22a4a;--glass-blur:12px;--glass-border:rgba(44,131,160,.25)',
 'dark'  => '--sonic-bg:#0c1a20;--sonic-bg-2:#10242d;--sonic-surface:rgba(14,30,38,.72);--sonic-neon:#4db6d6;--sonic-neon-2:#2c83a0;--sonic-electric:#1f6f8b;--sonic-plasma:#ff9600;--sonic-text:#e9f3f6;--sonic-muted:#8fa3ad;--sonic-success:#2fbf71;--sonic-danger:#ff5470;--glass-blur:20px;--glass-border:rgba(77,182,214,.28)',
];
/* ---- Peta hex union (v1 + sisa) ---- */
$hex = [
 'light' => ['#00f0ff'=>'#2c83a0','#00b8ff'=>'#1f6f8b','#5b00ff'=>'#015b66','#ff00aa'=>'#ff9600','#00ff88'=>'#24712d','#ff3366'=>'#c22a4a','#03050a'=>'#f3f6f8','#0a0e1a'=>'#ffffff','#001018'=>'#ffffff','#0b0f1a'=>'#ffffff','#1a1f2e'=>'#e8eef2','#e6f7ff'=>'#24353b','#7a8b99'=>'#7a7a7a','#ffd1e8'=>'#ffffff'],
 'dark'  => ['#00f0ff'=>'#4db6d6','#00b8ff'=>'#2c83a0','#5b00ff'=>'#1f6f8b','#ff00aa'=>'#ff9600','#00ff88'=>'#2fbf71','#ff3366'=>'#ff5470','#03050a'=>'#0c1a20','#0a0e1a'=>'#10242d','#001018'=>'#0e2229','#0b0f1a'=>'#10242d','#1a1f2e'=>'#16303a','#e6f7ff'=>'#e9f3f6','#7a8b99'=>'#8fa3ad','#ffd1e8'=>'#ffffff'],
];
/* ---- Peta triplet rgb union: TERMASUK 3,5,10 / 5,8,15 / 10,14,26 / 255,51,102 ---- */
$rgb = [
 'light' => ['0,240,255'=>'44,131,160','0,184,255'=>'31,111,139','91,0,255'=>'1,91,102','255,0,170'=>'255,150,0','10,15,30'=>'255,255,255','3,5,10'=>'255,255,255','5,8,15'=>'243,246,248','10,14,26'=>'255,255,255','255,51,102'=>'194,42,74','255,77,109'=>'194,42,74'],
 'dark'  => ['0,240,255'=>'77,182,214','0,184,255'=>'44,131,160','91,0,255'=>'31,111,139','255,0,170'=>'255,150,0','10,15,30'=>'14,30,38','3,5,10'=>'12,26,32','5,8,15'=>'16,36,45','10,14,26'=>'16,36,45','255,51,102'=>'255,84,112','255,77,109'=>'255,84,112'],
];
$fonts = ["'Orbitron'"=>"'TeX Gyre Adventor','Poppins'", '"Orbitron"'=>'"TeX Gyre Adventor","Poppins"', "'Inter'"=>"'Roboto'", "'Rajdhani'"=>"'Roboto'"];
$face = "@font-face{font-family:'TeX Gyre Adventor';src:url('../fonts/texgyreadventor-regular-webfont.woff2') format('woff2');font-weight:100 500;font-style:normal;font-display:swap}\n@font-face{font-family:'TeX Gyre Adventor';src:url('../fonts/texgyreadventor-bold-webfont.woff2') format('woff2');font-weight:600 900;font-style:normal;font-display:swap}\n";
$oldF = 'family=Inter:wght@400;500;600;700&family=Orbitron:wght@700;800;900&family=Rajdhani:wght@400;500;600;700&display=swap';
$newF = 'family=Poppins:wght@500;600;700;800&family=Roboto:wght@400;500;700&display=swap';

$targets = array_merge(glob("$root/assets/css/*.css") ?: [], glob("$root/assets/js/*.js") ?: [],
                       glob("$root/parts/*.php") ?: [], glob("$root/*.php") ?: []);
$skip = ['sonic.bundle.css','sonic.bundle.js','flag-icon.min.css'];
$targets = array_values(array_filter($targets, fn($f) => !in_array(basename($f), $skip, true)));
$changed = [];
foreach ($targets as $f) {
    $src = file_get_contents($f); $t = $src; $bn = basename($f);
    foreach ($hex[$mode] as $k=>$v) $t = preg_replace('/'.preg_quote($k,'/').'\b/i', $v, $t);
    foreach ($rgb[$mode] as $k=>$v)
        $t = preg_replace('/(?<!\d)'.str_replace(',', ',\s*', preg_quote($k,'/')).'(?!\d)/', $v, $t);
    if (substr($f,-4) !== '.js') $t = strtr($t, $fonts);
    if ($bn === 'sonic-base.css') {
        $t = preg_replace('/:root\{[^}]*\}/', ':root{'.$V[$mode].'}', $t, 1);
        if (strpos($t,'texgyreadventor-regular-webfont') === false) $t = $face.$t;
    }
    if ($bn === 'sonic-platform.css') {
        $t = preg_replace('/html\[data-theme="light"\]\{[^}]*\}/', 'html[data-theme="light"]{'.$V['light'].'}', $t, 1);
        if ($mode === 'light' && strpos($t,'html[data-theme="dark"]') === false)
            $t .= "\nhtml[data-theme=\"dark\"]{".$V['dark']."}\n";
    }
    if ($bn === 'header.php') {
        $t = str_replace($oldF, $newF, $t);
        $t = preg_replace('/(name="theme-color" content=")#[0-9a-fA-F]{6}(")/', '${1}#015b66${2}', $t);
    }
    if ($t !== $src) {
        if (!is_file("$f.bak-ukjp2")) copy($f, "$f.bak-ukjp2");
        file_put_contents($f, $t); $changed[] = str_replace($root.'/','',$f);
    }
}

/* ---- Lapisan override otoritatif (hotfix dimuat TERAKHIR) ---- */
$css = <<<'CSS'
/* ===== UKJP UNIFORM v2 — begin ===== */
/* NAVBAR kampus: teal solid #015b66, teks putih, aksen oranye */
.sonic-navbar{background:#015b66!important;border-bottom:1px solid rgba(255,255,255,.12);backdrop-filter:none;-webkit-backdrop-filter:none}
.sonic-navbar.scrolled{background:#014b54!important;box-shadow:0 6px 24px rgba(0,0,0,.18)}
.sonic-navbar .sonic-nav a{color:#fff;font-family:'TeX Gyre Adventor','Poppins',sans-serif;text-transform:uppercase;font-size:.82rem;letter-spacing:.06em}
.sonic-navbar .sonic-nav a i{color:#fff}
.sonic-navbar .sonic-nav a:hover,.sonic-navbar .sonic-nav li.active>a,.sonic-navbar .sonic-nav-group.active>a{color:#fff;background:#ff9600}
.sonic-navbar .sonic-nav a::after{background:#ff9600}
.sonic-navbar .sonic-brand-text h1{background:none;-webkit-text-fill-color:#fff;color:#fff}
.sonic-navbar .sonic-brand-text h2{color:rgba(255,255,255,.75)}
.sonic-navbar .sonic-brand-badge{background:linear-gradient(135deg,#2c83a0,#015b66);color:#fff;box-shadow:none}
.sonic-navbar .sonic-user-btn{background:#ff9600!important;color:#fff!important;box-shadow:0 4px 14px rgba(255,150,0,.35)}
.sonic-navbar .sonic-badge-count{background:#fff;color:#015b66;box-shadow:none}
.sonic-navbar .sonic-burger{color:#fff;border-color:rgba(255,255,255,.4)}
.sonic-navbar .sonic-a11y-btn,.sonic-navbar .sonic-nav-protected button{background:rgba(255,255,255,.10);border-color:rgba(255,255,255,.35);color:#fff}
.sonic-navbar .sonic-a11y-btn:hover{background:#ff9600;border-color:#ff9600;color:#fff}
.sonic-navbar .sonic-nav .dropdown-menu,.sonic-navbar .sonic-group-menu{background:#fff;border:0;border-top:4px solid #ff9600;box-shadow:0 14px 34px rgba(0,0,0,.18)}
.sonic-navbar .sonic-nav .dropdown-item,.sonic-navbar .sonic-group-menu .dropdown-item,.sonic-navbar .sonic-nav-more .dropdown-menu a{color:#24353b}
.sonic-navbar .sonic-nav .dropdown-item i,.sonic-navbar .sonic-group-menu .dropdown-item i{color:#2c83a0}
.sonic-navbar .sonic-nav .dropdown-item:hover,.sonic-navbar .sonic-group-menu .dropdown-item:hover,.sonic-navbar .sonic-nav-more .dropdown-menu a:hover{background:#ff9600;color:#fff}
.sonic-navbar .sonic-nav .dropdown-item:hover i,.sonic-navbar .sonic-group-menu .dropdown-item:hover i{color:#fff}
.sonic-navbar .sonic-nav .dropdown-header{color:#7a7a7a}
@media(max-width:900px){.sonic-navbar .sonic-nav{background:#015b66}}
/* HERO: scrim teal, welcome putih solid (tidak belang) */
.sonic-slider-overlay{background:linear-gradient(180deg,rgba(1,91,102,.55) 0%,rgba(1,91,102,.30) 40%,rgba(1,91,102,.12) 72%,var(--sonic-bg) 100%)!important}
.sonic-welcome-word{background:none!important;-webkit-text-fill-color:#fff;color:#fff!important;filter:none;text-shadow:0 2px 14px rgba(0,0,0,.45)}
.sonic-hud{border-color:rgba(255,255,255,.7);filter:drop-shadow(0 0 6px rgba(1,91,102,.6))}
.sonic-slider-arrow,.sonic-slider-sound{background:rgba(255,255,255,.9);color:#015b66;border-color:rgba(255,255,255,.6)}
.sonic-slider-arrow:hover,.sonic-slider-sound:hover{background:#ff9600;color:#fff;box-shadow:0 0 18px rgba(255,150,0,.5)}
.sonic-slide-badge{background:rgba(1,91,102,.65);border-color:rgba(255,255,255,.5);color:#fff}
.sonic-hero-title .glow{background:none;-webkit-text-fill-color:var(--sonic-neon);color:var(--sonic-neon);animation:none}
.sonic-search-input{background:var(--sonic-bg-2)}
.sonic-search-card{box-shadow:0 18px 44px rgba(1,91,102,.14)}
.sonic-search-go,.sonic-stat-icon,.sonic-footer .sonic-search-btn,.sonic-logo-glow,.sonic-totop{color:#fff!important}
/* FOOTER kampus: teal solid #015b66, teks putih, aksen oranye */
.sonic-footer{background:#015b66!important;border-top:0}
.sonic-footer-grid-bg{background-image:linear-gradient(rgba(255,255,255,.05) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.05) 1px,transparent 1px)}
.sonic-footer-top{background:var(--sonic-bg);border-bottom:1px solid rgba(0,0,0,.06)}
.sonic-footer-top .sonic-stat-card{background:var(--sonic-bg-2);border:1px solid rgba(0,0,0,.06);box-shadow:0 6px 18px rgba(1,91,102,.08)}
.sonic-footer-top .sonic-stat-card:hover{border-color:#2c83a0;box-shadow:0 10px 26px rgba(44,131,160,.18)}
.sonic-footer-top .sonic-stat-number{color:#015b66;text-shadow:none}
html[data-theme="dark"] .sonic-footer-top .sonic-stat-number{color:var(--sonic-neon)}
.sonic-footer-title,.sonic-footer-heading,.sonic-contact-title{color:#fff!important}
.sonic-footer-heading i,.sonic-contact-title i{color:#ff9600;filter:none}
.sonic-footer-desc,.sonic-contact-text{color:rgba(255,255,255,.78)}
.sonic-footer-links a{color:rgba(255,255,255,.85)}
.sonic-footer-links a:hover{color:#ff9600}
.sonic-footer-links a i{color:#ff9600}
.sonic-social-btn{background:transparent;border:1px solid rgba(255,255,255,.4);color:#fff}
.sonic-social-btn:hover{background:#ff9600;border-color:#ff9600;color:#fff!important;box-shadow:0 8px 18px rgba(255,150,0,.35)}
.sonic-footer .sonic-search-box{background:#fff;border-color:#fff}
.sonic-footer .sonic-search-box i{color:#7a7a7a}
.sonic-footer .sonic-search-box input{color:#24353b}
.sonic-footer .sonic-search-box input::placeholder{color:#9aa5ab}
.sonic-footer .sonic-search-btn{background:#2c83a0}
.sonic-footer-contact{background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.22)}
.sonic-contact-btn{color:rgba(255,255,255,.85)}
.sonic-contact-btn:hover{color:#ff9600}
.sonic-action-primary{background:#ff9600!important;border:1px solid #ff9600!important;color:#fff!important;box-shadow:0 6px 18px rgba(255,150,0,.3)}
.sonic-action-primary:hover{background:#e08600!important;border-color:#e08600!important;color:#fff!important}
.sonic-action-outline{border:1px solid rgba(255,255,255,.45);color:#fff}
.sonic-action-outline:hover{border-color:#ff9600;color:#ff9600;background:transparent}
.sonic-footer-bottom{border-top:1px solid rgba(255,255,255,.16)}
.sonic-footer-copyright p{color:rgba(255,255,255,.75)}
.sonic-footer .sonic-highlight,.sonic-footer .sonic-link{color:#fff;font-weight:700}
.sonic-footer .sonic-author,.sonic-footer .sonic-brand-lockup,.sonic-footer .sonic-author-credit a{color:#ff9600}
.sonic-footer .sonic-author-sep,.sonic-footer .sonic-author-credit{color:rgba(255,255,255,.6)}
.sonic-footer code{color:#fff;background:rgba(255,255,255,.12)}
.sonic-badge{background:rgba(255,255,255,.10);border:1px solid rgba(255,255,255,.28);color:#fff}
.sonic-badge i{color:#ff9600}
.sonic-totop{background:linear-gradient(135deg,#2c83a0,#015b66);border-color:rgba(255,255,255,.25);box-shadow:0 8px 22px rgba(1,91,102,.35)}
.sonic-footer-widgets .sonic-ask-panel,.sonic-footer-widgets .sonic-scholar-dock{background:#fff;border-color:rgba(0,0,0,.08)}
html[data-theme="dark"] .sonic-footer-widgets .sonic-ask-panel,html[data-theme="dark"] .sonic-footer-widgets .sonic-scholar-dock{background:var(--sonic-bg-2)}
/* FONT seragam kampus */
body,button,input,select,textarea{font-family:'Roboto',-apple-system,system-ui,sans-serif}
h1,h2,h3,h4,h5,h6,.sonic-hero-title,.sonic-welcome-text,.sonic-brand-text h1,.sonic-footer-title,.sonic-footer-heading,.sonic-stat-number,.sonic-contact-title,.sonic-section-title,.sonic-detail-title{font-family:'TeX Gyre Adventor','Poppins',sans-serif}
.sonic-footer-heading,.sonic-section-title{text-transform:uppercase;letter-spacing:1.2px}
.sonic-skip-link,.sonic-stats-list.visitors .rank{color:#fff}
/* ===== UKJP UNIFORM v2 — end ===== */
CSS;
$hf = "$root/assets/css/sonic-hotfix.css";
$h = file_get_contents($hf);
$h = preg_replace('/\/\* ===== UKJP UNIFORM v2 — begin ===== \*\/.*?\/\* ===== UKJP UNIFORM v2 — end ===== \*\/\n?/s', '', $h);
if (!is_file("$hf.bak-ukjp2")) copy($hf, "$hf.bak-ukjp2");
file_put_contents($hf, rtrim($h)."\n\n".$css."\n");

/* ---- Webfont Adventor lokal (retry bila v1 gagal) ---- */
@mkdir("$root/assets/fonts", 0775, true);
foreach (['regular','bold'] as $w) {
    $dst = "$root/assets/fonts/texgyreadventor-$w-webfont.woff2";
    if (!is_file($dst) || filesize($dst) < 1000) {
        $ctx = stream_context_create(['http'=>['timeout'=>25,'header'=>"User-Agent: Mozilla/5.0\r\n"]]);
        $data = @file_get_contents("https://ukjp.ac.id/wp-content/themes/edumart/fonts/texgyreadventor-$w-webfont.woff2", false, $ctx);
        if ($data !== false && strlen($data) > 1000) file_put_contents($dst, $data);
        else echo "WARN: font $w gagal diunduh — fallback Poppins aktif.\n";
    }
}
echo "Mode: $mode | sweep: ".count($changed)." file | override v2 appended ke sonic-hotfix.css\n";
echo "Lanjut: php tools/build_bundles.php --css && php tools/build_bundles.php --js, lalu Ctrl+F5.\n";