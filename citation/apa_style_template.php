<?php
/**
 * APA 7th Edition — SONIC B9 (upgrade penuh dari APA sederhana).
 * Aturan APA 7 (reference list):
 *  - Hingga 20 penulis: tulis semua, "&" sebelum penulis terakhir.
 *  - 21+ penulis: 19 pertama, elipsis (. . .), lalu penulis terakhir.
 *  - Nama dibalik "Last, F. M."; nama satu kata ditulis apa adanya.
 *  - Tahun "(n.d.)" bila kosong; judul italic; edisi dalam kurung (tidak italic);
 *    tempat terbit TIDAK dicantumkan (hanya penerbit).
 * Semua keluaran di-escape (anti-XSS). UI terminal SONIC dipertahankan.
 */
$sonic_e = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES); };
$sonic_src = (isset($authors) && is_array($authors)) ? $authors : [];
$sonic_names = [];
foreach ($sonic_src as $sonic_data) {
    $n = trim(is_array($sonic_data) ? ($sonic_data['author_name'] ?? '') : (string)$sonic_data);
    if ($n !== '') $sonic_names[] = preg_replace('/\s+/', ' ', $n);
}
$sonic_fmt = function ($n) {
    if (strpos($n, ',') !== false) {
        [$last, $rest] = array_map('trim', explode(',', $n, 2));
    } else {
        $p = preg_split('/\s+/', $n, -1, PREG_SPLIT_NO_EMPTY);
        if (count($p) === 1) return $p[0];
        $last = array_pop($p);
        $rest = implode(' ', $p);
    }
    $inits = [];
    foreach (preg_split('/[\s.]+/', $rest, -1, PREG_SPLIT_NO_EMPTY) as $w) {
        $inits[] = mb_strtoupper(mb_substr($w, 0, 1)) . '.';
    }
    return $last . ($inits ? ', ' . implode(' ', $inits) : '');
};
$sonic_list = array_map($sonic_fmt, $sonic_names);
$sonic_n = count($sonic_list);
if ($sonic_n === 0)      $authors_string = '';
elseif ($sonic_n === 1)  $authors_string = $sonic_list[0];
elseif ($sonic_n === 2)  $authors_string = $sonic_list[0] . ', & ' . $sonic_list[1];
elseif ($sonic_n <= 20)  $authors_string = implode(', ', array_slice($sonic_list, 0, $sonic_n - 1)) . ', & ' . $sonic_list[$sonic_n - 1];
else                     $authors_string = implode(', ', array_slice($sonic_list, 0, 19)) . ', . . . ' . $sonic_list[$sonic_n - 1];
$sonic_year = trim((string)($publish_year ?? ''));
$sonic_year_disp = $sonic_year !== '' ? $sonic_year : 'n.d.';
$sonic_css = SWB . ($GLOBALS['sysconf']['template']['dir'] ?? 'template') . '/' . basename(dirname(__DIR__)) . '/assets/css/';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Citation - APA 7</title>
    <link rel="stylesheet" href="<?= $sonic_css ?>sonic-base.css">
    <link rel="stylesheet" href="<?= $sonic_css ?>sonic-modal.css">
    <style>body { padding: 2rem; } p.citation { padding-left: 2em; text-indent: -2em; line-height: 1.8; }</style>
</head>
<body class="sonic-theme">
<div class="sonic-terminal" style="max-width: 700px; margin: 0 auto;">
    <div class="sonic-terminal-head">
        <span class="sonic-dot r"></span>
        <span class="sonic-dot y"></span>
        <span class="sonic-dot g"></span>
        <span class="sonic-terminal-title">apa_citation.exe</span>
    </div>
    <div class="sonic-terminal-body">
        <h3>APA Style Citation (7th ed.)</h3>
        <p class="citation">
            <?php if ($authors_string !== ''): ?><span class="authors"><?= $sonic_e($authors_string) ?></span> <?php endif; ?>
            <span class="year">(<?= $sonic_e($sonic_year_disp) ?>).</span>
            <span class="title"><em><?= $sonic_e($title ?? '') ?></em><?php if (!empty($edition)): ?> (<span class="edition"><?= $sonic_e($edition) ?></span>)<?php endif; ?>.</span>
            <?php if (!empty($publisher_name)): ?><span class="publisher"><?= $sonic_e($publisher_name) ?>.</span><?php endif; ?>
        </p>
    </div>
</div>
</body>
</html>