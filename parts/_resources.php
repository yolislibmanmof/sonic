<?php
# @Filename: _resources.php (SONIC — Other Resources: jurnal & basis data mitra)
# Additif, tanpa query DB. Sumber: Kustomisasi sonic_resources_*.
# Logo: kolom ketiga (opsional) menang; bila kosong, auto-deteksi file lokal
#       assets/images/resources/<slug-nama>.<ext> (case-insensitive).
if (empty($sysconf['template']['sonic_resources'])) return;
$rawList = trim((string)($sysconf['template']['sonic_resources_list'] ?? ''));
if ($rawList === '') return;
$resTitle = trim((string)($sysconf['template']['sonic_resources_title'] ?? 'Other Resources'));
$resSub   = trim((string)($sysconf['template']['sonic_resources_sub'] ?? ''));
$resCols  = max(2, min(6, (int)($sysconf['template']['sonic_resources_cols'] ?? 4)));

/* peta file logo lokal (lowercase => nama asli), dibangun sekali per request */
$resLogoMap = [];
$resLogoDir = dirname(__DIR__) . '/assets/images/resources';
if (is_dir($resLogoDir)) {
    foreach (scandir($resLogoDir) as $fn) {
        if ($fn === '.' || $fn === '..') continue;
        if (is_file($resLogoDir . '/' . $fn)) $resLogoMap[strtolower($fn)] = $fn;
    }
}
$resLogoRel = 'assets/images/resources/';
$resLogoBase = defined('CURRENT_TEMPLATE_DIR') ? CURRENT_TEMPLATE_DIR : '';

$items = [];
$rawList = str_replace(['\\r\\n', '\\n', '||'], "\n", $rawList);
foreach (preg_split('/\r\n|\r|\n/', $rawList) as $line) {
    $line = trim($line);
    if ($line === '' || $line[0] === '#') continue;
    $f = array_map('trim', explode('|', $line));
    $label = $f[0] ?? ''; $url = $f[1] ?? ''; $logo = $f[2] ?? '';
    if ($label === '' || $url === '') continue;
    $safe = function_exists('sonic_http_url') ? sonic_http_url($url) : '';
    if ($safe === '' && preg_match('#^https?://#i', $url)) $safe = $url;
    if ($safe === '') continue;

    $logoSafe = '';
    if ($logo !== '') {
        if (preg_match('#^https?://#i', $logo)) {
            $logoSafe = function_exists('sonic_http_url') ? sonic_http_url($logo) : $logo;
        } elseif (preg_match('#^[\w][\w./-]*$#', $logo) && strpos($logo, '..') === false) {
            $logoSafe = $resLogoBase . $logo;
        }
    }
    // auto-deteksi: slug nama (huruf kecil, pemisah '-') atau tanpa pemisah
    if ($logoSafe === '') {
        $slug  = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($label)), '-');
        $cands = [$slug, str_replace('-', '', $slug)];
        foreach ($cands as $c) {
            if ($c === '') continue;
            foreach (['png', 'svg', 'jpg', 'jpeg', 'webp', 'gif'] as $ext) {
                $key = $c . '.' . $ext;
                if (isset($resLogoMap[$key])) {
                    $logoSafe = $resLogoBase . $resLogoRel . $resLogoMap[$key];
                    break 2;
                }
            }
        }
        // FALLBACK FUZZY: kata kunci label (>=4 huruf) cocok ke nama file apa pun yang memuatnya.
        // Mis. label "Garuda …" menemukan garuda1.png / garuda-kemdikbud.png / garuda-kemdiktisaintek.png.
        if ($logoSafe === '' && $slug !== '') {
            $words = array_values(array_filter(explode('-', $slug), function ($w) { return strlen($w) >= 4; }));
            foreach ($resLogoMap as $fnLow => $fnReal) {
                foreach ($words as $w) {
                    if (strpos($fnLow, $w) !== false) {
                        $logoSafe = $resLogoBase . $resLogoRel . $fnReal;
                        break 2;
                    }
                }
            }
        }
    }

    $w = preg_split('/\s+/', $label);
    $ini = strtoupper(substr($w[0], 0, 1) . (isset($w[1]) ? substr($w[1], 0, 1) : ''));
    $hue = crc32($label) % 360;
    $items[] = ['label' => $label, 'url' => $safe, 'logo' => $logoSafe, 'ini' => $ini, 'hue' => $hue];
}
if (!$items) return;
?>
<section class="sonic-section sonic-res-section" id="sonicResources">
    <div class="sonic-res-head">
        <h3 class="sonic-res-title"><?= htmlspecialchars($resTitle) ?></h3>
        <?php if ($resSub !== ''): ?><p class="sonic-res-sub"><?= htmlspecialchars($resSub) ?></p><?php endif; ?>
    </div>
    <div class="sonic-res-grid" style="--res-cols:<?= (int)$resCols ?>">
        <?php foreach ($items as $it): ?>
        <a class="sonic-res-card" href="<?= htmlspecialchars($it['url']) ?>" target="_blank" rel="noopener noreferrer" title="<?= htmlspecialchars($it['label']) ?>">
            <span class="sonic-res-logo<?= $it['logo'] === '' ? ' noimg' : '' ?>">
                <?php if ($it['logo'] !== ''): ?>
                <img loading="lazy" src="<?= htmlspecialchars($it['logo']) ?>" alt="<?= htmlspecialchars($it['label']) ?>" onerror="this.parentNode.classList.add('noimg');this.remove();">
                <?php endif; ?>
                <span class="sonic-res-mono" style="background:linear-gradient(135deg,hsl(<?= $it['hue'] ?>,62%,46%),hsl(<?= ($it['hue'] + 40) % 360 ?>,62%,34%))"><?= htmlspecialchars($it['ini']) ?></span>
            </span>
            <span class="sonic-res-name"><?= htmlspecialchars($it['label']) ?></span>
        </a>
        <?php endforeach; ?>
    </div>
</section>