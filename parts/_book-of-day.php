<?php
# @Filename: _book-of-day.php (SONIC BATCH 9 — Sorotan Hari Ini)
if ((int)($sysconf['template']['sonic_book_of_day'] ?? 1) !== 1) return;
if (!function_exists('getBookOfDay') || !isset($dbs) || !is_object($dbs)) return;
$bod = getBookOfDay($dbs);
if (empty($bod)) return;
$bod_id = (int)$bod['biblio_id'];
$bod_avail = 0;
try {
    $q = $dbs->query("SELECT (SELECT COUNT(*) FROM item WHERE biblio_id={$bod_id}) -
        (SELECT COUNT(*) FROM loan l INNER JOIN item i ON l.item_code=i.item_code
         WHERE l.is_lent=1 AND l.is_return=0 AND i.biblio_id={$bod_id})");
    if ($q) $bod_avail = max(0, (int)$q->fetch_row()[0]);
} catch (Throwable $e) {}
$bod_url = 'index.php?p=show_detail&id=' . $bod_id;
?>
<section class="sonic-section sonic-bod" id="sonicBookOfDay">
    <div class="sonic-bod-card">
        <a class="sonic-bod-cover" href="<?= $bod_url ?>">
            <span class="sonic-bod-ribbon"><i class="fas fa-sun"></i> <?= sonic_t('Book of the Day') ?></span>
            <img loading="lazy" src="<?= sonic_cover($bod['image'] ?? '', 240) ?>" alt="<?= htmlspecialchars($bod['title']) ?>" onerror="this.src='./images/default/image.png'">
        </a>
        <div class="sonic-bod-body">
            <p class="sonic-bod-kicker"><i class="fas fa-bolt"></i> <?= sonic_t('Daily spotlight — same pick for everyone, refreshed at midnight') ?></p>
            <h3 class="sonic-bod-title"><a href="<?= $bod_url ?>"><?= htmlspecialchars($bod['title']) ?></a></h3>
            <p class="sonic-bod-author"><i class="fas fa-user-edit"></i> <?= htmlspecialchars($bod['author'] ?: '—') ?> &middot; <i class="far fa-calendar-alt"></i> <?= htmlspecialchars($bod['publish_year'] ?: '—') ?></p>
            <?php if (!empty($bod['notes'])): ?><p class="sonic-bod-notes"><?= htmlspecialchars(truncate($bod['notes'], 180)) ?></p><?php endif; ?>
            <div class="sonic-bod-meta">
                <?php if (!empty($bod['call_number'])): ?><span class="sonic-tag"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($bod['call_number']) ?></span><?php endif; ?>
                <span class="sonic-tag" style="color:<?= $bod_avail > 0 ? 'var(--sonic-success)' : 'var(--sonic-danger)' ?>;"><i class="fas fa-box"></i> <?= $bod_avail > 0 ? $bod_avail . ' ' . sonic_t('available') : sonic_t('Unavailable') ?></span>
            </div>
            <div class="sonic-bod-actions">
                <a class="sonic-btn" href="<?= $bod_url ?>"><i class="fas fa-book-open"></i> <?= sonic_t('View Detail') ?></a>
                <a class="sonic-btn-outline" href="javascript:void(0)" data-id="<?= $bod_id ?>" data-title="<?= htmlspecialchars($bod['title'], ENT_QUOTES) ?>" data-target="#mediaSocialModal"><i class="fas fa-share-alt"></i> <?= sonic_t('Share') ?></a>
            </div>
        </div>
    </div>
</section>