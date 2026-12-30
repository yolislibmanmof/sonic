<?php
/**
 * SONIC INSTALL/UPGRADE — skema tabel ulasan (T8/F2). CLI only, idempotent.
 * Pemakaian: php tools/install.php
 * Menggantikan DDL runtime di api/review.php. Aman dijalankan berulang.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only. Jalankan: php tools/install.php\n"); }
define('INDEX_AUTH', '1');
require_once __DIR__ . '/../../../sysconfig.inc.php';

if (!isset($dbs) || !is_object($dbs)) { exit("ERROR: koneksi DB tidak tersedia.\n"); }

try {
    $dbs->query("CREATE TABLE IF NOT EXISTS sonic_review (
        review_id INT AUTO_INCREMENT PRIMARY KEY,
        biblio_id INT NOT NULL,
        member_id VARCHAR(20) NOT NULL,
        rating TINYINT NOT NULL DEFAULT 5,
        review TEXT,
        status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved',
        flagged TINYINT NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL,
        UNIQUE KEY uq_member_biblio (biblio_id, member_id),
        INDEX idx_biblio (biblio_id, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "= tabel sonic_review siap.\n";
} catch (Throwable $e) { exit("ERROR CREATE: " . $e->getMessage() . "\n"); }

/* Upgrade instalasi lama: tambah kolom bila belum ada (abaikan error duplikat). */
foreach ([
    "ALTER TABLE sonic_review ADD COLUMN status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved'",
    "ALTER TABLE sonic_review ADD COLUMN flagged TINYINT NOT NULL DEFAULT 0",
    "ALTER TABLE sonic_review ADD INDEX idx_biblio (biblio_id, status)",
] as $sql) {
    try { $dbs->query($sql); echo "+ upgrade OK\n"; } catch (Throwable $e) { /* kolom/index sudah ada */ }
}
echo "Selesai. Ulasan lama otomatis berstatus 'approved' (perilaku tidak berubah).\n";