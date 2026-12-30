<?php
/**
 * SONIC MODERASI ULASAN (F2) — CLI untuk pustakawan. Tidak menyentuh core.
 * Pemakaian:
 *   php tools/reviews.php list        → 50 ulasan terbaru
 *   php tools/reviews.php pending     → antrean moderasi
 *   php tools/reviews.php flagged     → ulasan dilaporkan
 *   php tools/reviews.php approve ID  → setujui
 *   php tools/reviews.php reject ID   → tolak (sembunyikan)
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only.\n"); }
define('INDEX_AUTH', '1');
require_once __DIR__ . '/../../../sysconfig.inc.php';
if (!isset($dbs) || !is_object($dbs)) { exit("ERROR: koneksi DB tidak tersedia.\n"); }

$cmd = strtolower((string)($argv[1] ?? 'list'));
$id  = (int)($argv[2] ?? 0);

function rows($dbs, $where) {
    $sql = "SELECT r.review_id, r.biblio_id, r.status, r.flagged, r.rating, r.created_at,
                   m.member_name, b.title, r.review
            FROM sonic_review r
            LEFT JOIN member m ON r.member_id=m.member_id
            LEFT JOIN biblio b ON r.biblio_id=b.biblio_id
            $where ORDER BY r.created_at DESC LIMIT 50";
    try { $q = $dbs->query($sql); } catch (Throwable $e) { echo "ERROR: " . $e->getMessage() . " (jalankan tools/install.php dulu?)\n"; return; }
    if (!$q || !$q->num_rows) { echo "(kosong)\n"; return; }
    while ($r = $q->fetch_assoc()) {
        printf("#%d [%s%s] ★%d %s | %s | %s\n  %s\n",
            $r['review_id'], $r['status'], ((int)$r['flagged'] ? ' ⚑' : ''), $r['rating'],
            $r['created_at'], $r['member_name'] ?? '-', mb_substr((string)$r['title'], 0, 60),
            mb_substr(trim((string)$r['review']), 0, 120));
    }
}

switch ($cmd) {
    case 'list':    rows($dbs, ''); break;
    case 'pending': rows($dbs, "WHERE r.status='pending'"); break;
    case 'flagged': rows($dbs, "WHERE r.flagged=1"); break;
    case 'approve':
    case 'reject':
        if ($id <= 0) { exit("Pemakaian: php tools/reviews.php $cmd ID\n"); }
        $st = ($cmd === 'approve') ? 'approved' : 'rejected';
        try {
            $stmt = $dbs->prepare("UPDATE sonic_review SET status=?, flagged=0 WHERE review_id=?");
            $stmt->bind_param('si', $st, $id); $stmt->execute();
            echo "OK: ulasan #$id → $st\n";
        } catch (Throwable $e) { echo "ERROR: " . $e->getMessage() . "\n"; }
        break;
    default:
        echo "Perintah: list | pending | flagged | approve ID | reject ID\n";
}