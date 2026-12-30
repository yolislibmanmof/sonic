<?php
/**
 * SONIC LIBRARIAN v2 — kartu profil elegan (additif, tanpa menyentuh core).
 * Dipanggil dari parts/_other.php di dalam #sonicLibrarianGrid.
 * Fallback: markup bawaan SLiMS bila query gagal/kosong.
 */
if (!defined('INDEX_AUTH')) { die('can not access this file directly'); }

/* FIX: muat helper kuat (kses/cache/thumb) pada jalur halaman apa pun.
   Guard function_exists di dalamnya mencegah redeclare. */
require_once __DIR__ . '/_security.php';

global $dbs, $sysconf;

$sl_rows = [];
if (isset($dbs) && $dbs instanceof mysqli) {
    try {
        $sl_q = $dbs->query('SELECT user_id, realname, user_type, email, social_media, user_image
                             FROM user WHERE user_type IN (1,2)
                             ORDER BY user_type DESC, realname ASC LIMIT 20');
        if ($sl_q) { while ($sl_r = $sl_q->fetch_assoc()) { $sl_rows[] = $sl_r; } }
    } catch (Throwable $e) { $sl_rows = []; }
}
if (!$sl_rows) { echo $main_content ?? ''; return; }

$sl_esc = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$sl_nets = [
    'facebook'  => ['fab fa-facebook-f',      'facebook'],
    'twitter'   => ['fab fa-twitter',         'twitter'],
    'instagram' => ['fab fa-instagram',       'instagram'],
    'linkedin'  => ['fab fa-linkedin-in',     'linkedin'],
    'youtube'   => ['fab fa-youtube',         'youtube'],
    'telegram'  => ['fab fa-telegram-plane',  'telegram'],
    'whatsapp'  => ['fab fa-whatsapp',        'whatsapp'],
    'tiktok'    => ['fab fa-tiktok',          'tiktok'],
    'github'    => ['fab fa-github',          'github'],
];

foreach ($sl_rows as $sl_i => $sl_u):
    $sl_name  = $sl_esc($sl_u['realname']);
    $sl_pos   = $sl_esc($sysconf['system_user_type'][$sl_u['user_type']] ?? __('Librarian'));
    $sl_email = trim((string)$sl_u['email']);
    $sl_photo = function_exists('sonic_thumb_url')
    ? sonic_thumb_url($sl_u['user_image'] ?: 'person.png', 240, 'persons')
    : sonic_cover($sl_u['user_image'] ?: 'person.png', 240, 'persons');
    $sl_social = [];
    if (!empty($sl_u['social_media'])) {
        $sl_tmp = @unserialize($sl_u['social_media'], ['allowed_classes' => false]);
        if (is_array($sl_tmp)) { $sl_social = $sl_tmp; }
    }
?>
<article class="sl-card" style="--sl-i:<?= (int)$sl_i ?>">
    <div class="sl-avatar">
        <img src="<?= $sl_esc($sl_photo) ?>" alt="<?= $sl_name ?>" width="112" height="112" loading="lazy">
    </div>
    <h3 class="sl-name"><?= $sl_name ?></h3>
    <p class="sl-role"><i class="fas fa-id-badge" aria-hidden="true"></i><?= $sl_pos ?></p>
    <div class="sl-divider" aria-hidden="true"></div>
    <dl class="sl-info">
        <?php if ($sl_email !== ''): ?>
        <div class="sl-row">
            <dt><i class="fas fa-envelope" aria-hidden="true"></i><span><?= __('E-Mail') ?></span></dt>
            <dd>
                <a class="sl-mail" href="mailto:<?= $sl_esc($sl_email) ?>" title="<?= $sl_esc($sl_email) ?>"><?= $sl_esc($sl_email) ?></a>
                <button type="button" class="sl-copy" data-mail="<?= $sl_esc($sl_email) ?>"
                        aria-label="<?= $sl_esc(__('Copy email')) ?>" title="<?= $sl_esc(__('Copy email')) ?>">
                    <i class="fas fa-copy" aria-hidden="true"></i>
                </button>
            </dd>
        </div>
        <?php endif; ?>
        <?php if ($sl_social): ?>
        <div class="sl-row">
            <dt><i class="fas fa-share-alt" aria-hidden="true"></i><span><?= __('Social') ?></span></dt>
            <dd class="sl-socials">
                <?php foreach ((array)($sysconf['social'] ?? []) as $sl_sid => $sl_slabel):
                    if (!isset($sl_social[$sl_sid]) || trim((string)$sl_social[$sl_sid]) === '') { continue; }
                    $sl_val  = trim((string)$sl_social[$sl_sid]);
                    $sl_key  = strtolower($sl_sid . ' ' . $sl_slabel);
                    $sl_icon = 'fas fa-globe'; $sl_net = 'website';
                    foreach ($sl_nets as $sl_k => $sl_map) {
                        if (strpos($sl_key, $sl_k) !== false) { $sl_icon = $sl_map[0]; $sl_net = $sl_map[1]; break; }
                    }
                    $sl_href = preg_match('#^https?://#i', $sl_val)
    ? (function_exists('sonic_http_url') ? sonic_http_url($sl_val) : $sl_val)
    : '';
                    if ($sl_href !== ''): ?>
                        <a class="sl-soc" data-net="<?= $sl_net ?>" href="<?= $sl_esc($sl_href) ?>"
                           target="_blank" rel="noopener noreferrer"
                           title="<?= $sl_esc($sl_slabel) ?>" aria-label="<?= $sl_esc($sl_slabel) ?>">
                            <i class="<?= $sl_icon ?>" aria-hidden="true"></i>
                        </a>
                    <?php else: ?>
                        <span class="sl-soc sl-soc-text" data-net="<?= $sl_net ?>" title="<?= $sl_esc($sl_slabel) ?>">
                            <i class="<?= $sl_icon ?>" aria-hidden="true"></i><b><?= $sl_esc($sl_val) ?></b>
                        </span>
                    <?php endif;
                endforeach; ?>
            </dd>
        </div>
        <?php endif; ?>
    </dl>
    <?php if ($sl_email !== ''): ?>
    <div class="sl-actions">
        <a class="sl-cta" href="mailto:<?= $sl_esc($sl_email) ?>">
            <i class="fas fa-paper-plane" aria-hidden="true"></i><?= __('Contact') ?>
        </a>
    </div>
    <?php endif; ?>
</article>
<?php endforeach;