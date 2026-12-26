<?php
# @Filename: _trivia.php (SONIC BATCH 10 — ticker Tahukah Anda?)
if ((int)($sysconf['template']['sonic_trivia'] ?? 1) !== 1) return;
$tv_raw = trim((string)($sysconf['template']['sonic_trivia_texts'] ?? ''));
$tv = $tv_raw !== '' ? array_values(array_filter(array_map('trim', explode('||', $tv_raw)))) : [];
if (!$tv) {
    $tv = [
        'Perpustakaan adalah "jantung" universitas — tempat semua ilmu bertemu.',
        'Katalog OPAC bisa diakses 24 jam dari mana saja, bahkan di luar jam buka.',
        'Gunakan fitur Sitasi (APA/MLA/Chicago) untuk referensi skripsi otomatis.',
        'Nomor panggil (call number) memudahkan Anda menemukan buku di rak.',
        'Fitur "Virtual Shelf" menampilkan buku-buku di sebelah rak buku yang Anda lihat.',
    ];
}
$tv_pick = $tv[crc32(date('Y-m-d')) % count($tv)];
?>
<section class="sonic-trivia" aria-label="Tahukah Anda">
    <span class="sonic-trivia-badge"><i class="fas fa-lightbulb"></i> Tahukah Anda?</span>
    <div class="sonic-trivia-viewport"><div class="sonic-trivia-track">
        <?php foreach ($tv as $t): ?><span class="sonic-trivia-item"><?= htmlspecialchars($t) ?></span><?php endforeach; ?>
        <?php foreach ($tv as $t): ?><span class="sonic-trivia-item" aria-hidden="true"><?= htmlspecialchars($t) ?></span><?php endforeach; ?>
    </div></div>
</section>