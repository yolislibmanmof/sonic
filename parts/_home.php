<?php
# @Filename: _home.php (SONIC v4.1 — Dewey Explorer tunggal, bagian topik lama dihapus)
require_once __DIR__ . '/_security.php';
include '_navbar.php';
include '_search-form.php';
include __DIR__ . '/_dewey.php';
include __DIR__ . '/_insights.php';
include __DIR__ . '/_foryou.php';
include __DIR__ . '/_coverflow.php';
include __DIR__ . '/_constellation.php';
include __DIR__ . '/_agora.php';
include __DIR__ . '/_interop.php';
include __DIR__ . '/_exhibit.php';
include __DIR__ . '/_pulse.php';
include __DIR__ . '/_hours.php';

if (!function_exists('sonic_cover')) {
    function sonic_cover($image, $width = 240, $folder = 'docs') {
        if (function_exists('sonic_thumb_url')) return sonic_thumb_url($image, $width, $folder);
        if (!empty($image)) {
            return './lib/minigalnano/createthumb.php?filename=' . urlencode('images/' . $folder . '/' . $image) . '&width=' . $width;
        }
        return './lib/minigalnano/createthumb.php?filename=images/default/image.png&width=' . $width;
    }
}

$sonic_popular = []; $sonic_latest = []; $sonic_readers = [];
try {
    if (!empty($sysconf['template']['sonic_popular_collection']))
        $sonic_popular = getPopularBiblio($dbs, (int)($sysconf['template']['sonic_popular_collection_limit'] ?? 10));
    if (!empty($sysconf['template']['sonic_new_collection']))
        $sonic_latest = getLatestBiblio($dbs, (int)($sysconf['template']['sonic_new_collection_limit'] ?? 10));
    if (!empty($sysconf['template']['sonic_top_reader']))
        $sonic_readers = getActiveMembers($dbs, date('Y'), 3);
} catch (Throwable $e) { /* tetap aman */ }
$sonic_trending = []; $sonic_visitors = [];
try {
    if (!empty($sysconf['template']['sonic_trending_collection']))
        $sonic_trending = getTrendingBiblio($dbs, (int)($sysconf['template']['sonic_trending_collection_limit'] ?? 10));
    if (!empty($sysconf['template']['sonic_top_visitor']))
        $sonic_visitors = getTopVisitors($dbs, (int)($sysconf['template']['sonic_top_visitor_limit'] ?? 6));
} catch (Throwable $e) { /* tetap aman */ }
?>

<div id="slims-home" class="sonic-container">
    <?php include __DIR__ . '/_book-of-day.php'; ?>
    <?php include __DIR__ . '/_trivia.php'; ?>
    <?php include __DIR__ . '/_reading-year.php'; ?>

    <!-- POPULER (server-side) -->
    <?php if (count($sonic_popular) > 0): ?>
    <section class="sonic-section">
        <h3 class="sonic-section-title"><i class="fas fa-fire" style="color:var(--sonic-plasma);margin-right:.5rem;"></i><?= sonic_t('Popular among our collection') ?></h3>
        <p class="sonic-section-sub"><?= sonic_t("Our library's top-borrowed titles") ?></p>
        <div class="sonic-biblio-grid">
            <?php foreach ($sonic_popular as $b): ?>
            <a class="sonic-book" href="index.php?p=show_detail&id=<?= (int)$b['biblio_id'] ?>">
                <div class="sonic-book-cover">
                    <img loading="lazy" src="<?= sonic_cover($b['image'] ?? '') ?>" alt="<?= htmlspecialchars($b['title']) ?>" onerror="this.src='./images/default/image.png'">
                </div>
                <h4 class="sonic-book-title"><?= htmlspecialchars($b['title']) ?></h4>
                <p class="sonic-book-author"><i class="fas fa-book-reader"></i> <?= (int)($b['total'] ?? 0) ?>x <?= sonic_t('borrowed') ?></p>
            </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- TERBARU (server-side) + F10 ikon RSS -->
    <?php if (count($sonic_latest) > 0): ?>
    <section class="sonic-section">
        <h3 class="sonic-section-title"><i class="fas fa-bolt" style="color:var(--sonic-neon);margin-right:.5rem;"></i><?= sonic_t('New collections + updated') ?></h3>
        <p class="sonic-section-sub"><?= sonic_t('Fresh additions to our database') ?>
            <a class="sonic-mini-btn" href="<?= CURRENT_TEMPLATE_DIR ?>api/feed.php" target="_blank" rel="noopener" title="RSS Koleksi Baru" style="margin-left:.6rem;"><i class="fas fa-rss"></i> RSS</a>
        </p>
        <div class="sonic-biblio-grid">
            <?php foreach ($sonic_latest as $b): ?>
            <a class="sonic-book" href="index.php?p=show_detail&id=<?= (int)$b['biblio_id'] ?>">
                <div class="sonic-book-cover">
                    <img loading="lazy" src="<?= sonic_cover($b['image'] ?? '') ?>" alt="<?= htmlspecialchars($b['title']) ?>" onerror="this.src='./images/default/image.png'">
                </div>
                <h4 class="sonic-book-title"><?= htmlspecialchars($b['title']) ?></h4>
                <p class="sonic-book-author"><i class="fas fa-clock"></i> <?= sonic_t('updated') ?></p>
            </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- TERAKHIR DILIHAT (client-side, diisi sonic-premium.js) -->
    <section class="sonic-section sonic-viewed-section" id="sonicViewedSection" style="display:none;">
        <h3 class="sonic-section-title"><i class="fas fa-history" style="color:var(--sonic-neon);margin-right:.5rem;"></i><?= sonic_t('Recently viewed') ?></h3>
        <p class="sonic-section-sub"><?= sonic_t('Your reading history on this device') ?>
            <button type="button" class="sonic-mini-btn" id="sonicViewedClear" style="margin-left:.6rem;"><i class="fas fa-trash-alt"></i> <?= sonic_t('Clear history') ?></button>
        </p>
        <div class="sonic-biblio-grid" id="sonicViewedGrid"></div>
    </section>

    <!-- TRENDING 30 HARI -->
    <?php if (count($sonic_trending) > 0): ?>
    <section class="sonic-section">
        <h3 class="sonic-section-title"><i class="fas fa-chart-line" style="color:var(--sonic-plasma);margin-right:.5rem;"></i><?= sonic_t('Trending in the last 30 days') ?></h3>
        <p class="sonic-section-sub"><?= sonic_t('Most borrowed this month') ?></p>
        <div class="sonic-biblio-grid">
            <?php foreach ($sonic_trending as $b): ?>
            <a class="sonic-book" href="index.php?p=show_detail&id=<?= (int)$b['biblio_id'] ?>">
                <span class="sonic-trend-badge"><i class="fas fa-fire"></i> <?= (int)($b['total'] ?? 0) ?>x</span>
                <div class="sonic-book-cover">
                    <img loading="lazy" src="<?= sonic_cover($b['image'] ?? '') ?>" alt="<?= htmlspecialchars($b['title']) ?>" onerror="this.src='./images/default/image.png'">
                </div>
                <h4 class="sonic-book-title"><?= htmlspecialchars($b['title']) ?></h4>
                <p class="sonic-book-author"><i class="fas fa-chart-line"></i> <?= (int)($b['total'] ?? 0) ?>x <?= sonic_t('borrowed (30d)') ?></p>
            </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- ANGGOTA TERBANYAK MENGUNJUNGI -->
    <?php if (count($sonic_visitors) > 0): ?>
    <section class="sonic-section">
        <h3 class="sonic-section-title"><i class="fas fa-door-open" style="color:var(--sonic-success);margin-right:.5rem;"></i><?= sonic_t('Most frequent visitors') ?></h3>
        <p class="sonic-section-sub"><?= sonic_t('Our most active visitors') ?></p>
        <ul class="sonic-topics">
            <?php foreach ($sonic_visitors as $i => $m): ?>
            <li>
                <div class="sonic-topic sonic-visitor-card" style="cursor:default;">
                    <span class="sonic-visitor-rank"><?= $i + 1 ?></span>
                    <div class="sonic-topic-icon" style="border-radius:50%;overflow:hidden;">
                        <img src="<?= sonic_cover($m['member_image'] ?? 'person.png', 120, 'persons') ?>" style="width:100%;height:100%;object-fit:cover;" onerror="this.src='./images/persons/person.png'">
                    </div>
                    <span class="sonic-topic-label"><?= htmlspecialchars($m['member_name']) ?></span>
                    <span class="sonic-tag" style="cursor:default;"><i class="fas fa-door-open"></i> <?= (int)$m['total'] ?> <?= sonic_t('visits') ?></span>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>

    <!-- MAP (dari Kustomisasi) -->
    <?php include __DIR__ . '/_map.php'; ?>
    <?php include __DIR__ . '/_resources.php'; ?>
    <?php include __DIR__ . '/_vtour.php'; ?>

    <!-- TOP READER (server-side) -->
    <?php if (count($sonic_readers) > 0): ?>
    <section class="sonic-section">
        <h3 class="sonic-section-title"><i class="fas fa-trophy" style="color:#ffd700;margin-right:.5rem;"></i><?= sonic_t('Top reader of the year') ?></h3>
        <p class="sonic-section-sub"><?= sonic_t('Our most active scholars') ?></p>
        <ul class="sonic-topics">
            <?php foreach ($sonic_readers as $m): ?>
            <li>
                <div class="sonic-topic" style="cursor:default;">
                    <div class="sonic-topic-icon" style="border-radius:50%;overflow:hidden;">
                        <img src="<?= sonic_cover($m['image'] ?? 'person.png', 120, 'persons') ?>" style="width:100%;height:100%;object-fit:cover;" onerror="this.src='./images/persons/person.png'">
                    </div>
                    <span class="sonic-topic-label"><?= htmlspecialchars($m['name']) ?></span>
                    <span class="sonic-tag" style="cursor:default;"><i class="fas fa-book-reader"></i> <?= (int)$m['total'] ?> · <?= (int)$m['total_title'] ?></span>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>

</div>

<style>
/* SONIC: judul seksi pakai font baca normal, bukan font display tema */
.ins-title,.fy-title,.cf-title{
  font-family:Inter,system-ui,-apple-system,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif!important;
  letter-spacing:normal!important;text-transform:none!important;font-weight:700!important;
}
</style>