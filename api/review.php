<?php
/**
 * SONIC OPAC — Rating & Ulasan (BATCH 1 + BATCH 8 + KEAMANAN T8/F2)
 * GET  ?biblio_id=X        → {avg,count,items[]}  (hanya approved; flag own per sesi; cache private)
 * POST action=add          → simpan ulasan (status sesuai toggle moderasi)
 * POST action=delete       → hapus ulasan MILIK SENDIRI (login + CSRF)
 * POST action=report       → tandai flagged=1 untuk ditinjau pustakawan (login + CSRF)
 * T8: DDL dipindah ke tools/install.php (CLI). Jalankan sekali: php tools/install.php
 */
define('INDEX_AUTH', '1');
require_once '../../../sysconfig.inc.php';
require_once LIB . 'member_session.inc.php'; // WAJIB: sesi member

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

/* BATCH 8: rate-limit (POST lebih ketat) */
if (is_file(__DIR__ . '/../parts/_platform.php')) {
    require_once __DIR__ . '/../parts/_platform.php';
    if (function_exists('sonic_api_rate')) {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') sonic_api_rate('review_post', 10, 60);
        else sonic_api_rate('review_get', 60, 60);
    }
}

$TOKEN_NAME = class_exists('\Volnix\CSRF\CSRF') ? \Volnix\CSRF\CSRF::getTokenName() : '_csrf_token_645a83a41868941e4692aa31e7235f2';
$moderate = (int)($sysconf['template']['sonic_review_moderation'] ?? 0) === 1; // F2: default 0 = perilaku lama

$biblio_id = (int)($_REQUEST['biblio_id'] ?? 0);
if ($biblio_id <= 0) { echo json_encode(['avg'=>0,'count'=>0,'items'=>[]]); exit; }

/* ===== POST: add / delete / report (login + CSRF fail-closed + rotasi token) ===== */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    if (in_array($action, ['add', 'delete', 'report'], true)) {
        $out = ['status'=>false,'message'=>'','new_token'=>'','token_name'=>$TOKEN_NAME];

        if (!class_exists('utility') || !utility::isMemberLogin()) {
            http_response_code(401);
            $out['message'] = 'Login dulu untuk melakukan aksi ini';
            echo json_encode($out); exit;
        }
        if (!class_exists('\Volnix\CSRF\CSRF') || !\Volnix\CSRF\CSRF::validate($_POST)) {
            http_response_code(403);
            $out['message'] = 'Token tidak valid / kedaluwarsa. Muat ulang halaman.';
            $out['new_token'] = class_exists('\Volnix\CSRF\CSRF') ? \Volnix\CSRF\CSRF::getToken() : '';
            echo json_encode($out); exit;
        }
        $out['new_token'] = \Volnix\CSRF\CSRF::getToken();
        $mid = (string)$_SESSION['mid'];

        if ($action === 'add') {
            $now = time();
            if (isset($_SESSION['sonic_review_last']) && ($now - (int)$_SESSION['sonic_review_last']) < 15) {
                $out['message'] = 'Terlalu cepat. Tunggu beberapa detik lagi.';
                echo json_encode($out); exit;
            }
            $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
            $review = mb_substr(trim(strip_tags((string)($_POST['review'] ?? ''))), 0, 1000);
            $status = $moderate ? 'pending' : 'approved';
            try {
                $stmt = $dbs->prepare("INSERT INTO sonic_review (biblio_id, member_id, rating, review, status, created_at)
                                       VALUES (?,?,?,?,?,NOW())
                                       ON DUPLICATE KEY UPDATE rating=VALUES(rating), review=VALUES(review), status=VALUES(status), flagged=0, created_at=NOW()");
                $stmt->bind_param('isiss', $biblio_id, $mid, $rating, $review, $status);
                $stmt->execute();
                $_SESSION['sonic_review_last'] = $now;
                $out['status'] = true;
                $out['message'] = $moderate ? 'Ulasan terkirim dan menunggu moderasi pustakawan. Terima kasih!' : 'Ulasan tersimpan. Terima kasih!';
            } catch (Throwable $e) {
                $out['message'] = 'Gagal menyimpan ulasan';
            }
        } elseif ($action === 'delete') {
            try {
                $stmt = $dbs->prepare("DELETE FROM sonic_review WHERE biblio_id=? AND member_id=?");
                $stmt->bind_param('is', $biblio_id, $mid);
                $stmt->execute();
                $out['status'] = true;
                $out['message'] = 'Ulasan Anda dihapus.';
            } catch (Throwable $e) {
                $out['message'] = 'Gagal menghapus ulasan';
            }
        } elseif ($action === 'report') {
            $rid = (int)($_POST['review_id'] ?? 0);
            if ($rid > 0) {
                try {
                    $stmt = $dbs->prepare("UPDATE sonic_review SET flagged=1 WHERE review_id=? AND biblio_id=?");
                    $stmt->bind_param('ii', $rid, $biblio_id);
                    $stmt->execute();
                } catch (Throwable $e) {}
            }
            $out['status'] = true;
            $out['message'] = 'Laporan diterima. Pustakawan akan meninjau. Terima kasih.';
        }
        echo json_encode($out); exit;
    }
}

/* ===== GET: ringkasan + 20 ulasan approved (prepared). Cache PRIVATE karena ada flag own. ===== */
$out = ['avg'=>0,'count'=>0,'items'=>[]];
$mid = (class_exists('utility') && utility::isMemberLogin()) ? (string)($_SESSION['mid'] ?? '') : '';
try {
    $stmt = $dbs->prepare("SELECT AVG(rating) a, COUNT(*) c FROM sonic_review WHERE biblio_id=? AND status='approved'");
    $stmt->bind_param('i', $biblio_id); $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    if ($r) { $out['avg'] = round((float)$r['a'], 1); $out['count'] = (int)$r['c']; }

    $stmt = $dbs->prepare("SELECT r.review_id, r.rating, r.review, r.created_at, r.member_id, m.member_name
                           FROM sonic_review r LEFT JOIN member m ON r.member_id=m.member_id
                           WHERE r.biblio_id=? AND r.status='approved' ORDER BY r.created_at DESC LIMIT 20");
    $stmt->bind_param('i', $biblio_id); $stmt->execute();
    $q = $stmt->get_result();
    $anon = (int)($sysconf['template']['sonic_anonymize_people'] ?? 0) === 1;
    while ($row = $q->fetch_assoc()) {
        $own = ($mid !== '' && (string)$row['member_id'] === $mid);
        if ($anon && !$own) { $row['member_name'] = trim(mb_substr((string)($row['member_name'] ?? ''), 0, 1)) . '***'; }
        unset($row['member_id']); // jangan bocorkan ID anggota ke publik
        $row['review_id'] = (int)$row['review_id'];
        $row['own'] = $own;
        $out['items'][] = $row;
    }
} catch (Throwable $e) {}
$json = json_encode($out);
header('Cache-Control: private, max-age=60');
$etag = '"' . md5($json) . '"';
header('ETag: ' . $etag);
$inm = trim((string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
if ($inm !== '' && $inm === $etag) { http_response_code(304); exit; }
echo $json;