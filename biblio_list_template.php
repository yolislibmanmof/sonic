<?php
/**
 * Template for Biblio List (SONIC Edition — BATCH 2)
 * Fix: 1 query gabungan (notes + call_number + availability) per baris dengan cache,
 *      call number tampil walau engine tidak>Select kolom itu, notes plain-text aman,
 *      escape-setelah-truncate untuk judul, sanitizer kuat via _security.php.
 * + PERFORMA: sampul via proxy cache immutable (fallback createthumb tetap ada).
 */
use SLiMS\Url;

$label_cache = array();

require_once __DIR__ . '/parts/_security.php';

if (!function_exists('sonic_is_bookmarked')) {
    function sonic_is_bookmarked($biblio_id) {
        global $dbs;
        static $set = null;
        if (!class_exists('utility') || !utility::isMemberLogin()) return false;
        if ($set === null) {
            $set = [];
            $mid = isset($_SESSION['mid']) ? $dbs->real_escape_string($_SESSION['mid']) : '';
            if ($mid !== '' && isset($dbs) && is_object($dbs)) {
                try {
                    $q = $dbs->query("SELECT biblio_id FROM biblio_mark WHERE member_id='{$mid}'");
                    if ($q) while ($r = $q->fetch_row()) $set[(int)$r[0]] = true;
                } catch (Throwable $e) {}
            }
        }
        return isset($set[(int)$biblio_id]);
    }
}

if (!function_exists('sonic_row_extras')) {
    /**
     * Satu query per biblio (cache per-request): notes, call_number, availability.
     * Menggantikan 2 query terpisah (getNotes + getAvailability) → beban DB turun 50%.
     */
    function sonic_row_extras($dbs, $biblio_id) {
        static $cache = [];
        $biblio_id = (int)$biblio_id;
        if (isset($cache[$biblio_id])) return $cache[$biblio_id];
        $out = ['notes' => '', 'call_number' => '', 'avail' => 0];
        try {
            $q = $dbs->query("SELECT b.notes, b.call_number,
                (SELECT COUNT(*) FROM item WHERE biblio_id={$biblio_id}) -
                (SELECT COUNT(*) FROM loan AS l INNER JOIN item AS i ON l.item_code=i.item_code
                 WHERE l.is_lent=1 AND l.is_return=0 AND i.biblio_id={$biblio_id}) AS avail
                FROM biblio b WHERE b.biblio_id={$biblio_id}");
            if ($q && ($r = $q->fetch_assoc())) {
                $out['call_number'] = (string)($r['call_number'] ?? '');
                $out['avail'] = max(0, (int)($r['avail']));
                $t = trim(preg_replace('/\s+/u', ' ', strip_tags((string)($r['notes'] ?? ''))));
                $out['notes'] = html_entity_decode($t, ENT_QUOTES, 'UTF-8');
            }
        } catch (Throwable $e) {}
        return $cache[$biblio_id] = $out;
    }
}

function biblio_list_format($dbs, $biblio_detail, $n, $settings = array(), &$return_back = array()) {
    global $label_cache, $sysconf;

    $output = '';
    $title = (string)($biblio_detail['title'] ?? '');
    $biblio_id = (int)$biblio_detail['biblio_id'];
    $detail_url = SWB.'index.php?p=show_detail&id='.$biblio_id.'&keywords='.urlencode($settings['keywords'] ?? '');
    $cite_url = SWB.'index.php?p=cite&id='.$biblio_id.'&keywords='.urlencode($settings['keywords'] ?? '');

    $images_loc = 'images/docs/'.($biblio_detail['image'] ?? '');
    if (($biblio_detail['image'] ?? '') == '' || ($biblio_detail['image'] ?? null) === null) { $images_loc = 'images/default/image.png'; }
    $thumb_url = function_exists('sonic_thumb_url')
        ? sonic_thumb_url($biblio_detail['image'] ?? '', 240, 'docs')
        : './lib/minigalnano/createthumb.php?filename='.urlencode($images_loc).'&width=240';

    $extras = sonic_row_extras($dbs, $biblio_id);
    $notes = ($extras['notes'] !== '') ? htmlspecialchars(addEllipsis($extras['notes'], 400), ENT_QUOTES) : '';
    $call_number = trim((string)($biblio_detail['call_number'] ?? '')) !== '' ? $biblio_detail['call_number'] : $extras['call_number'];
    $availability = $extras['avail'];

    $custom_field = '';
    $i = 0;
    $expand = true;

    if (!empty($settings['enable_custom_frontpage']) && !empty($settings['custom_fields'])) {
        $custom_field = '<dl>';
        foreach ($settings['custom_fields'] as $field => $field_opts) {
            if ($field_opts[0] == 1) {
                $field_value = (trim($biblio_detail[$field] ?? '') !== '' ? htmlspecialchars($biblio_detail[$field]) : '-');
                $custom_field .= '<dt style="color: var(--sonic-muted); font-size: 0.8rem;">'.$field_opts[1].'</dt><dd>'.$field_value.'</dd>';
                $i++;
            }
        }
        $custom_field .= '</dl>';
    }

    if (empty($notes)) { $notes = $custom_field; $expand = false; }

    $class_avail = ($availability > 0) ? '' : 'unavailable';

    $_authors = isset($biblio_detail['author']) ? $biblio_detail['author'] : biblio_list_model::getAuthors($dbs, $biblio_id, true);
    $_authors_string = '';
    if ($_authors) {
        if (!is_array($_authors)) $_authors = explode('-', $_authors);
        foreach ($_authors as $a) {
            $a = trim($a);
            if ($a === '') continue;
            $_authors_string .= '<a href="index.php?author='.urlencode($a).'&search=Search" class="sonic-tag" style="padding: 0.2rem 0.6rem; font-size: 0.75rem;">'.htmlspecialchars($a).'</a>';
        }
    }

    if (($_POST['view'] ?? $_SESSION['LIST_VIEW'] ?? 'list') === 'list'):
        $output .= '<div class="sonic-list-card">';
        $output .= '<div class="sonic-list-cover"><img loading="lazy" src="'.$thumb_url.'" alt="cover"></div>';
        $output .= '<div class="sonic-list-content">';
        $output .= '<h4 class="sonic-list-title"><a href="'.$detail_url.'">'.htmlspecialchars(addEllipsis(stripslashes($title), 80), ENT_QUOTES).'</a></h4>';
        $output .= createButton($biblio_id, $title);
        $output .= '<div class="sonic-list-meta"><span><i class="far fa-calendar-alt"></i>'.htmlspecialchars($biblio_detail['publish_year'] ?? '—').'</span><span><i class="fas fa-map-marker-alt"></i>'.htmlspecialchars($call_number !== '' ? $call_number : '—').'</span><span><i class="fas fa-box"></i><span style="color:'.($availability > 0 ? 'var(--sonic-success)' : 'var(--sonic-danger)').';">'.($availability > 0 ? $availability.' '.__('available') : __('Unavailable')).'</span></span></div>';
        $output .= '<p class="sonic-list-notes">'.$notes.'</p>';
        if ($i > 0 && $expand) {
            $output .= '<div id="expand-'.$biblio_id.'" class="collapse py-2">'.$custom_field.'</div>';
            $output .= '<a class="sonic-mini-btn" data-toggle="collapse" href="#expand-'.$biblio_id.'"><i class="fas fa-chevron-down" aria-hidden="true"></i> '.__('Show more').'</a>';
        }
        $output .= '</div>';

        $output .= '<div class="sonic-list-actions">';
        $output .= '<div style="text-align: center; padding: 0.8rem; background: rgba(44,131,160,0.1); border-radius: 10px; border: 1px solid var(--glass-border);">';
        $output .= '<div style="color: var(--sonic-muted); font-size: 0.7rem; text-transform: uppercase;">'.__('Availability').'</div>';
        $output .= '<div style="font-size: 1.5rem; font-weight: 900; color: '.($availability > 0 ? 'var(--sonic-success)' : 'var(--sonic-danger)').';">'.$availability.'</div>';
        $output .= '</div>';
        $output .= '<a class="sonic-mini-btn add-to-chart-button" data-biblio="'.$biblio_id.'" href="#" style="justify-content: center; padding: 0.5rem;"><i class="fas fa-plus" aria-hidden="true"></i> '.__('Add to basket').'</a>';
        $output .= '<a class="sonic-mini-btn sonic-marc-trigger" href="'.$detail_url.'&MARC=true" style="justify-content: center;"><i class="fas fa-file-download" aria-hidden="true"></i> MARC</a>';
        $output .= '<a class="sonic-mini-btn openPopUp citationLink" href="'.$cite_url.'" style="justify-content: center;"><i class="fas fa-quote-right" aria-hidden="true"></i> '.__('Cite').'</a>';
        $output .= '<a class="sonic-mini-btn" href="'.$detail_url.'" style="justify-content: center; background: var(--sonic-neon); color: #000; border-color: var(--sonic-neon);"><i class="fas fa-bolt" aria-hidden="true"></i> '.__('View Detail').'</a>';
        $output .= '</div>';
        $output .= '</div>';
    else:
        $output .= '<a href="'.$detail_url.'" class="sonic-book">';
        $output .= '<div class="sonic-book-cover">';
        $output .= '<img loading="lazy" src="'.$thumb_url.'" alt="cover">';
        $output .= '<span class="sonic-avail-badge '.$class_avail.'">'.($availability > 0 ? $availability.' '.__('available') : __('Unavailable')).'</span>';
        $output .= '</div>';
        $output .= '<h4 class="sonic-book-title">'.htmlspecialchars(addEllipsis(stripslashes($title), 60), ENT_QUOTES).'</h4>';
        $output .= '<p class="sonic-book-year"><i class="far fa-calendar-alt"></i>'.htmlspecialchars($biblio_detail['publish_year'] ?? '—').' &middot; '.htmlspecialchars($call_number !== '' ? $call_number : '—').'</p>';
        $output .= '<div class="sonic-book-actions"><span class="sonic-mini-btn" style="pointer-events: none;"><i class="fas fa-bolt" aria-hidden="true"></i> '.__('View').'</span></div>';
        $output .= '</a>';
    endif;

    return $output;
}

function getNotes($dbs, $biblio_id) {
    $e = sonic_row_extras($dbs, $biblio_id);
    return ($e['notes'] !== '') ? htmlspecialchars(addEllipsis($e['notes'], 400), ENT_QUOTES) : '';
}

function addEllipsis($string, $length, $end = '…') {
    $string = (string)$string;
    if (function_exists('mb_strlen')) {
        if (mb_strlen($string) > $length) { return mb_substr($string, 0, $length - mb_strlen($end)) . $end; }
        return $string;
    }
    if (strlen($string) > $length) { return substr($string, 0, $length - strlen($end)) . $end; }
    return $string;
}

function getAvailability($dbs, $biblio_id, $sysconf) {
    return sonic_row_extras($dbs, $biblio_id)['avail'];
}

function createButton(int $biblio_id, string $title) {
    $commentUrlCondition = (utility::isMemberLogin() ?
        Url::getSlimsBaseUri('?p=show_detail&id=' . $biblio_id . '#comment') :
        Url::getSlimsBaseUri('?p=member&destination=' . Url::getSlimsBaseUri('?p=show_detail&id=' . $biblio_id . '#comment')->encode()));

    $bookmarked = function_exists('sonic_is_bookmarked') ? sonic_is_bookmarked($biblio_id) : isset($_SESSION['bookmark'][$biblio_id]);
    $comment = __('Comment');
    $bookmark = $bookmarked ? __('Bookmarked') : __('Bookmark');
    $share = __('Share');
    $setBookmarked = $bookmarked ? 'active' : '';
    $title_attr = htmlspecialchars($title, ENT_QUOTES);
    $label_on = htmlspecialchars(__('Bookmarked'), ENT_QUOTES);
    $label_off = htmlspecialchars(__('Bookmark'), ENT_QUOTES);

    // PENTING: tanpa data-toggle="modal" agar tidak bentrok Bootstrap (pakai handler jQuery SONIC).
    return <<<HTML
    <div style="display: flex; flex-wrap: wrap; gap: 0.4rem; margin: 0.5rem 0;">
        <a href="{$commentUrlCondition}" class="sonic-mini-btn"><i class="fas fa-comment" aria-hidden="true"></i> {$comment}</a>
        <a href="javascript:void(0)" data-id="{$biblio_id}" data-label-on="{$label_on}" data-label-off="{$label_off}" class="sonic-mini-btn bookMarkBook {$setBookmarked}"><i class="fas fa-bookmark" aria-hidden="true"></i> <span id="label-{$biblio_id}">{$bookmark}</span></a>
        <a href="javascript:void(0)" data-id="{$biblio_id}" data-title="{$title_attr}" data-target="#mediaSocialModal" class="sonic-mini-btn"><i class="fas fa-share-alt" aria-hidden="true"></i> {$share}</a>
    </div>
    HTML;
}