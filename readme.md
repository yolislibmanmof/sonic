# ⚡ SONIC OPAC — Hyperdrive Library System

Template OPAC **SLiMS 9.8 (Bulian)** bertema *neon-cyberpunk* yang cepat, aman, dan kaya fitur.
Dibangun di atas kontrak resmi SLiMS `v9.8.0` — **tanpa memodifikasi core**, semua fitur bawaan tetap utuh, ditambah lapisan keamanan, performa, dan fitur premium.

> Status: **Produksi** · PHP 8.2 teruji · Bundle 31→2 request · Slider WebP ±69% lebih ringan · FA 5.15.4 · PDF.js 4.10.38 (bebas CVE-2024-4367) · Sampul cache *immutable* (home→detail instan)

**Author: YOLIS LIBMAN** · [github.com/yolislibmanmof](https://github.com/yolislibmanmof)

---

## Daftar Isi
1. [Tentang](#1-tentang)
2. [Fitur](#2-fitur)
3. [Persyaratan](#3-persyaratan)
4. [Struktur Folder](#4-struktur-folder)
5. [Instalasi](#5-instalasi)
6. [Build Tool](#6-build-tool)
7. [Kustomisasi Tema](#7-kustomisasi-tema)
8. [Cara Kerja Fitur Premium](#8-cara-kerja-fitur-premium)
9. [Endpoint API](#9-endpoint-api)
10. [Keamanan](#10-keamanan)
11. [Performa](#11-performa)
12. [Alur Pengembangan](#12-alur-pengembangan)
13. [Troubleshooting](#13-troubleshooting)
14. [Changelog](#14-changelog)
15. [Kredit & Lisensi](#15-kredit--lisensi)
16. [FAQ](#16-faq)
17. [Panduan Eksekusi Patch](#17-panduan-eksekusi-patch)
18. [Folder Cache & Perawatan](#18-folder-cache--perawatan)
19. [Kredit Penulis (Proteksi)](#19-kredit-penulis-proteksi)
20. [Verifikasi & Rollback](#20-verifikasi--rollback)

---

## 1. Tentang
SONIC adalah template OPAC untuk **SLiMS 9.8** yang mempertahankan seluruh fungsi bawaan SLiMS (pencarian, facet, detail, anggota, kiosk, sitasi, MARC, dll.) sambil menambahkan:
- **Lapisan keamanan** (sanitasi HTMLPurifier, escaping meta, CSRF fail-closed, header keamanan, moderasi ulasan, anonimisasi, proxy sampul anti path-traversal).
- **Lapisan performa** (cache file, bundling CSS/JS, WebP, flag-icon mandiri, **proxy thumbnail cache immutable**).
- **Fitur premium** (Terakhir Dilihat, Mungkin maksud Anda…, Trending 30 Hari, Anggota terbanyak mengunjungi, Virtual Shelf, Co-loan, Flipbook Reader, kartu digital QR, Reading Quest, statistik publik, RSS, Font Awesome 5.15.4).

Semua perubahan bersifat **additif** — file lama tidak dihapus, fitur lama tidak dikurangi.

---

## 2. Fitur

### 2.1 Fitur inti SLiMS (dipertahankan penuh)
| Area | Fitur |
|---|---|
| Pencarian | Simple & Advanced, multi-facet (GMD/Lokasi/Koleksi) + sort, tampilan list/grid |
| Detail | Buku 3D interaktif, tab (Deskripsi/Detail/Sitasi/Eksemplar/Digital/Editions/Ulasan/Komentar/Serupa) |
| Sitasi | APA, MLA, Chicago, Turabian + ekspor **RIS / BibTeX / EndNote** |
| MARC | Viewer ISO 2709 (byte-accurate) + unduh `.mrc` |
| Anggota | Login, basket, bookmark, pinjaman, reservasi, denda, dashboard |
| Ulasan | Rating bintang + ulasan (login, CSRF, rotasi token) |
| Kiosk | Visitor log + suara, idle reset, quotes, statistik 7 hari |
| Konten | Berita, Pustakawan, Informasi/Profil, Bantuan, peta |
| Ekspor | RSS, JSON-LD, XML · Saved searches · Autocomplete · Ganti bahasa |

### 2.2 Peningkatan (Batch 1–2)
- Sanitasi `sonic_kses` berbasis **HTMLPurifier** (fallback whitelist aman).
- Escaping penuh meta/OG/JSON-LD + sanitasi *host-header*.
- CSRF ulasan **fail-closed** + rotasi `new_token`; sesi API di-boot benar.
- State facet dibaca via `filter_input` (kebal `quoteFree` core).
- Bookmark toggle benar (`delete_bookmark`), call-number tampil di hasil.
- Cache file `sonic_cache()` (TTL) untuk statistik & query berat.
- **Bundling** CSS+JS → 2 file; **WebP** slider; **flag-icon** mandiri.
- Navbar flex deterministik (anti tumpang-tindih) + sticky; hero *search-first*.
- Slider tahan-banting, pause saat tab hidden, hormati `prefers-reduced-motion`.

### 2.3 Fitur premium (Batch 3)
| Fitur | Keterangan | Toggle |
|---|---|---|
| 🕐 Terakhir Dilihat | Rak riwayat baca client-side, rail snap + navigasi + hapus, tanggal lokal, auto-expire 14 hari | otomatis |
| 💡 Mungkin maksud Anda… | Saran koreksi saat hasil kosong/typo | otomatis |
| 📈 Trending 30 Hari | Koleksi paling dipinjam 30 hari + badge jumlah | `sonic_trending_collection` |
| 🚪 Anggota terbanyak mengunjungi | Peringkat pengunjung (medali) | `sonic_top_visitor` |
| 🎨 Font Awesome 5.15.4 | Folder baru; folder 5.0.4 lama tetap utuh | otomatis |

### 2.4 Discovery & Platform (Batch 4–8)
| Fitur | Keterangan | Toggle |
|---|---|---|
| 🔎 Instant Search Rich | Dropdown autocomplete dengan sampul + pengarang + tahun | `sonic_instant_rich` |
| 🧠 Did-you-mean Fuzzy | Koreksi typo via `index_words` (bawaan SLiMS) | `sonic_dym_fuzzy` |
| 📚 Virtual Shelf | "Tetangga rak" berdasarkan call-number/klasifikasi | `sonic_virtual_shelf` |
| 🤝 Co-loan | "Peminjam buku ini juga meminjam…" | `sonic_coloan` |
| 📅 Year Range Slider | Filter rentang tahun (kontrak core `BETWEEN`) | `sonic_year_slider` |
| 📷 Kiosk Scan QR | Check-in via kamera (html5-qrcode lokal) | `sonic_kiosk_qr` |
| 🪪 Kartu Digital QR | Kartu anggota ber-QR untuk check-in | `sonic_member_card_qr` |
| 💰 Denda Real-time | Denda berjalan per item (rumus core) | `sonic_fines` |
| 🎯 Reading Quest | Streak bulanan + target baca tahunan | `sonic_reading_quest` |
| 🔖 Wishlist→Reservasi | Reservasi 1 klik (kontrak `sendReserve` core) | `sonic_wish_reserve` |
| 🌗 Theme Mode | auto/dark/light + toolbar aksesibilitas (font scale) | `sonic_theme_mode`, `sonic_a11y_toolbar` |
| 📊 Statistik Publik | Halaman `?stats=1` | `sonic_public_stats` |
| 🚦 API Rate-limit | Sliding-window per-IP + ETag/304 | `sonic_api_rate` |
| 📖 Flipbook Reader | Baca PDF mode "Flip Buku" (page-curl 3D) + Standar | otomatis |

### 2.5 Keamanan lanjutan
- Moderasi ulasan (antrean persetujuan) + hapus ulasan sendiri + laporkan ulasan.
- Anonimisasi nama/foto anggota di rail publik (opsional).
- Proxy sampul anti path-traversal + guard `is_file` (tahan error-handler SLiMS).
- QR lokal-saja (tanpa layanan pihak ketiga).
- Kredit penulis terkunci di footer (tidak bisa diubah lewat Kustomisasi; pulih otomatis bila dihapus via DOM).

### 2.6 Fungsional & SEO
- Reservasi nyata + badge "Reserved"; ekspor kalender `.ics` + pengingat WhatsApp.
- Tombol **Cetak** (detail & dashboard) + stylesheet `@media print`.
- `aggregateRating` JSON-LD; `sitemap.xml` + `robots.txt`; RSS koleksi baru (`api/feed.php`).
- Sort jujur (opsi no-op dihapus); fallback no-JS (facet+keyword, boot screen).

### 2.7 Performa
- **Proxy thumbnail** `api/thumb.php`: cache disk + `Cache-Control: immutable` + ETag/304 → sampul home→detail **instan** (nol request ulang).
- Flipbook **single-fetch** (hapus rantai unduh ganda).
- Bundling, WebP, cache file, preload slide pertama, animasi pause saat tab hidden.

---

## 3. Persyaratan
| Komponen | Versi / Catatan |
|---|---|
| SLiMS | **9.8.0 (Bulian)** — kontrak terverifikasi terhadap tag `v9.8.0` |
| PHP | **8.x** (teruji 8.2.28) |
| Ekstensi PHP | `mysqli`, `mbstring`, `json`, `gd` (WebP + thumbnail), `openssl` (unduh FA) |
| DB | MySQL / MariaDB |
| Vendor SLiMS | utuh (HTMLPurifier, Volnix CSRF, Carbon, Flysystem) |
| Build | PHP CLI; internet **opsional** (hanya `--fa`, `fetch_pdfjs`, `fetch_qr`, `fetch_html5qrcode`) |

---

## 4. Struktur Folder
```text
sonic/
├── api/
│   ├── discovery.php         # dym / virtual-shelf / co-loan (cache + ETag)
│   ├── facet-counts.php      # hitung facet (cache 120s)
│   ├── feed.php              # RSS 2.0 koleksi baru
│   ├── marc.php              # ekspor ISO 2709 (.mrc)
│   ├── review.php            # rating/ulasan (add/delete/report, CSRF, moderasi)
│   ├── sitemap.php           # sitemap.xml dinamis
│   ├── suggest.php           # autocomplete / did-you-mean (rich)
│   └── thumb.php             # proxy thumbnail cache immutable
├── assets/
│   ├── css/                  # 24 modular + sonic.bundle.css + flag-icon.min.css
│   ├── flags/                # 1x1 & 4x3 (518 SVG)
│   ├── images/               # slider/, icon/, dewey, logo, slide*.webp
│   ├── js/                   # 15 modular bundle + visitor/premium/discovery/platform + vegas.js.php
│   └── plugin/
│       ├── font-awesome/         # 5.0.4 (lama, dipertahankan)
│       ├── font-awesome-5.15.4/  # baru (hasil --fa)
│       ├── html5-qrcode/         # scan QR kiosk (lokal)
│       ├── pdfjs/                # 4.10.38 legacy .mjs (flipbook)
│       ├── qrcode/               # QR lokal (kartu & buku)
│       └── vegas/
├── citation/                 # apa / mla / chicago / turabian
├── parts/
│   ├── _security.php         # helper (kses/cache/host/url/thumb)
│   ├── _platform.php         # rate-limit + ETag + sonic_api_swb
│   ├── _stats.php            # halaman statistik publik
│   ├── header.php  footer.php
│   ├── _navbar.php _search-form.php _home.php _result-search.php
│   ├── _member.php _member-dashboard.php _login.php _map.php
│   ├── _modal_advanced.php _modal_social_media.php _modal_topic.php
│   └── _other.php _profile.php
├── tools/
│   ├── build_bundles.php     # CLI build (CSS/JS/WebP/flags/FA)
│   ├── build_sitemap.php     # sitemap.xml + robots.txt statis
│   ├── install.php           # skema sonic_review (status/flagged)
│   ├── reviews.php           # moderasi ulasan CLI (list/pending/flagged/approve/reject)
│   ├── fetch_pdfjs.php       # unduh PDF.js 4.10.38
│   ├── fetch_qr.php          # unduh qrcode lokal
│   └── fetch_html5qrcode.php # unduh html5-qrcode lokal
├── biblio_list_template.php  classic.php  detail_template.php
├── index_template.inc.php    login_template.inc.php
├── news_template.php         tinfo.inc.php  visitor_template.php
├── custom_frontpage_record.inc.php
└── preview.png
```
> `assets/js/app.js` adalah berkas legacy (tidak dimuat); dipertahankan untuk kompatibilitas.

---

## 5. Instalasi
1. **Backup** folder template & database.
2. Salin folder `sonic` ke `template/sonic` (boleh di-rename; *rename-safe*).
3. Aktifkan: **Admin → System → Theme → tema publik = `sonic`**.
4. Jalankan installer skema ulasan (sekali):
   ```bat
   php tools/install.php
   ```
5. (Disarankan) unduh aset lokal + build:
   ```bat
   cd C:\laragon\www\digilib\template\sonic
   php tools/fetch_qr.php
   php tools/fetch_html5qrcode.php
   php tools/fetch_pdfjs.php
   php tools/build_bundles.php --fa
   php tools/build_bundles.php
   ```
6. **Ctrl+F5** di browser.
7. Sesuaikan lewat **Admin → System → Theme → Customize** (lihat §7).

> Tanpa build pun template tetap jalan (mode modular). Build hanya optimasi.

---

## 6. Build Tool
`tools/build_bundles.php` — **CLI only**. Tidak menyentuh core; file asli tidak dihapus.

| Perintah | Fungsi |
|---|---|
| `php tools/build_bundles.php` | build semua (CSS+JS+WebP+flags+FA) |
| `... --css` | bundle CSS saja |
| `... --js` | bundle JS saja |
| `... --webp` | konversi slide → WebP |
| `... --flags` | generate `flag-icon.min.css` |
| `... --fa` | unduh Font Awesome 5.15.4 |
| `... --clean` | hapus bundle → kembali modular |

**Mode bundle vs modular:** bila `sonic.bundle.css/js` ada, header/footer memakainya; bila dihapus (`--clean`), kembali modular. **Setiap edit modular wajib rebuild.**

Tool lain:
- `php tools/build_sitemap.php [domain] [--http]` → `sitemap.xml` + `robots.txt` di root SLiMS.
- `php tools/reviews.php list|pending|flagged|approve ID|reject ID` → moderasi ulasan.

---

## 7. Kustomisasi Tema
Semua opsi di panel Kustomisasi (nilai DB menang atas default). **49 opsi template** + form visitor.

| Grup | dbfield | Default |
|---|---|---|
| Profil | `sonic_profile_vision/_mission/_year/_accreditation` | – |
| Brand | `sonic_library_subname`, `sonic_footer_about_us`, `sonic_welcome_text` | Hyperdrive… |
| Visual | `sonic_particle`, `sonic_walker` | books / person |
| Kontak | `sonic_contact_email`, `sonic_fb/_twitter/_instagram/_youtube/_telegram_link` | – |
| Navbar | `sonic_extra_menus`, `sonic_extra_menu_label` | – / Lainnya |
| Rail | `sonic_popular_collection/_limit`, `sonic_new_collection/_limit`, `sonic_top_reader` | 1/10, 1/10, 1 |
| Premium | `sonic_trending_collection/_limit`, `sonic_top_visitor/_limit` | 1/10, 1/6 |
| Peta | `sonic_map/_link/_desc` | 1 |
| Kiosk | `sonic_kiosk_idle`, `sonic_kiosk_quotes`, `sonic_kiosk_qr` | 20 / – / 1 |
| Discovery | `sonic_instant_rich`, `sonic_dym_fuzzy`, `sonic_virtual_shelf/_limit`, `sonic_coloan/_limit`, `sonic_year_slider` | 1/8/8/1 |
| Anggota | `sonic_member_card_qr`, `sonic_fines`, `sonic_reading_quest`, `sonic_wish_reserve` | 1 |
| Platform | `sonic_theme_mode`, `sonic_a11y_toolbar`, `sonic_public_stats`, `sonic_api_rate` | auto/1/1/1 |
| Privasi | `sonic_review_moderation`, `sonic_anonymize_people` | 0 / 0 |

---

## 8. Cara Kerja Fitur Premium
- **Terakhir Dilihat** — `sonic-premium.js` mencatat ke `localStorage['sonicViewed']`; rail snap maks 8, auto-expire 14 hari; kiosk idle membersihkannya.
- **Mungkin maksud Anda…** — `api/discovery.php?action=dym` (fuzzy `index_words`), fallback `api/suggest.php`.
- **Virtual Shelf / Co-loan** — `api/discovery.php?action=shelf|coloan`; cache + ETag; hanya koleksi tampil (`opac_hide=0`).
- **Trending / Top Visitor** — `getTrendingBiblio()` / `getTopVisitors()`; cache 300/600s; anonimisasi bila `sonic_anonymize_people=1`.
- **Flipbook Reader** — PDF.js 4.10.38 (ESM, dimuat via `import` dibungkus `Function` agar bundle classic tetap parse); `isEvalSupported:false`; single-fetch; fallback Standar.
- **Kartu Digital / Kiosk QR** — `qrcode` & `html5-qrcode` lokal; kamera hanya HTTPS/localhost; input manual selalu ada.
- **Proxy Sampul** — `sonic_thumb_url()` → `api/thumb.php`; cache disk `files/sonic_thumb/` + `immutable` + ETag/304; normalisasi path (data plugin `images/docs/…`); guard `is_file`; fallback `createthumb` core bila GD/proxy tiada.
- **Kredit penulis** — hardcoded di footer + `MutationObserver` memulihkan bila dihapus via DOM; tidak ada di panel Kustomisasi.

---

## 9. Endpoint API
| Endpoint | Method | Output |
|---|---|---|
| `api/suggest.php?q=` | GET | `[{t,v,id,cover,author,year}]` |
| `api/facet-counts.php` | GET | `{gmd,location,colltype}` (cache 120s) |
| `api/discovery.php?action=dym\|shelf\|coloan` | GET | saran / tetangga rak / co-loan |
| `api/marc.php?id=` | GET | ISO 2709 (.mrc) |
| `api/review.php?biblio_id=` | GET | `{avg,count,items[]}` (approved + flag `own`) |
| `api/review.php` `action=add\|delete\|report` | POST | `{status,message,new_token,token_name}` (login+CSRF) |
| `api/thumb.php?f=&w=&v=` | GET | JPEG cache (immutable + 304) |
| `api/feed.php` | GET | RSS 2.0 koleksi baru |
| `api/sitemap.php` | GET | sitemap.xml dinamis |

Semua endpoint (kecuali `thumb`) memakai rate-limit per-IP + ETag/304 bila `sonic_api_rate=1`.

---

## 10. Keamanan
- `sonic_kses` = HTMLPurifier + fallback tahan `<svg/onload>`, tag tak tertutup, `javascript:` berentitas.
- Escaping `htmlspecialchars` meta/OG/JSON-LD/atribut; sanitasi host-header.
- CSRF ulasan **fail-closed** + rotasi token; sesi member di-boot di API.
- `sonic_http_url` menolak `javascript:/data:/vbscript:` **dan** protocol-relative `//`/`/\`.
- Header: `X-Content-Type-Options`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`.
- Query ter-guard `try/catch` + `(int)`/`real_escape_string`; `opac_hide=0` di semua rail/saran/sitemap.
- **Moderasi ulasan** (`status` pending/approved/rejected) + hapus milik sendiri + lapor (`flagged`).
- **Anonimisasi** nama/foto anggota di rail publik (opsional).
- **Proxy sampul**: whitelist folder `docs/persons/default`, tolak `..`/null-byte, guard `is_file` sebelum `filemtime` (slimsErrorHandler melempar Exception walau `@`).
- **PDF.js 4.10.38** menutup CVE-2024-4367; `isEvalSupported:false`.
- **QR lokal-saja** (tanpa api.qrserver.com).
- **Kredit penulis terkunci** (hardcoded + penjaga DOM).

---

## 11. Performa
- **Proxy thumbnail** `api/thumb.php`: cache disk `files/sonic_thumb/` + `Cache-Control: public, max-age=31536000, immutable` + ETag/304 → sampul home→detail instan, tanpa generate GD ulang.
- **Bundling** 31→2 request; cache-bust `filemtime`.
- **WebP** slider ±69% lebih kecil; preload slide pertama.
- **Cache file** `sonic_cache()` (statistik, trending, visitor, similar, rating, facet).
- **1 query/baris** hasil (notes+call_number+availability) cache per-request.
- **Flipbook single-fetch** (PDF diunduh sekali).
- Animasi pause saat tab hidden; hormati `prefers-reduced-motion`.
- Cache & rate-limit di temp sistem (`sonic_cache/`, `sonic_rl/`); aman dibersihkan.

---

## 12. Alur Pengembangan
1. Edit file **modular** (`assets/css/*.css`, `assets/js/*.js`, `parts/*.php`).
2. Rebuild sesuai jenis: `--css` / `--js` (atau penuh).
3. **Ctrl+F5**.
4. Debug tanpa bundle: `--clean`, uji, lalu build lagi.
> Jangan edit `sonic.bundle.*` manual — selalu hasil generate.

---

## 13. Troubleshooting
| Gejala | Penyebab | Solusi |
|---|---|---|
| Perubahan tidak terlihat | bundle stale / cache browser | rebuild `--css`/`--js` + Ctrl+F5 |
| Sampul lambat home→detail | proxy belum aktif / cache kosong | pastikan `api/thumb.php` ada; kunjungi home sekali; cek `files/sonic_thumb/` |
| Exception `filemtime … images\docs\images\docs` | path ganda data plugin | sudah dinormalisasi di `sonic_thumb_url`; timpa `_security.php` terbaru |
| `Cannot use import statement outside a module` | bundle classic memuat token `import` | loader pakai `new Function`; timpa `sonic-detail.js` + rebuild `--js` |
| Flipbook gagal | PDF.js belum diunduh / GD tiada | `php tools/fetch_pdfjs.php`; fallback Standar tetap ada |
| Slider hanya 1 slide | markup & JS tidak sinkron | samakan `_search-form.php`+`sonic.js`, rebuild |
| Kiosk fatal (PHP 8) | variabel hilang | pakai `visitor_template.php` final |
| QR tidak muncul | lib lokal belum ada | `php tools/fetch_qr.php` / `fetch_html5qrcode.php` |
| "CLI only" di browser | memang ditolak | jalankan via terminal |
| FA gagal unduh | tanpa internet | ulangi `--fa` saat online (fallback lama aman) |
| WebP dilewati | GD tidak ada | aktifkan `extension=gd` |
| Permission denied | folder tak writable | chmod `assets/css`, `assets/js`, `files/` |
| `php` tidak dikenal | PATH | pakai terminal Laragon / path penuh `php.exe` |

---

## 14. Changelog
- **Batch 1** — keamanan & bug: kses HTMLPurifier, escaping meta, CSRF+sesi ulasan, facet `filter_input`, bookmark toggle, cache, guard query, fix kiosk/slider/navbar.
- **Batch 2** — performa: bundling, WebP, flag-icon mandiri, build tool, hero search-first, navbar sticky.
- **Batch 3** — premium: Terakhir Dilihat, DYM, Trending, Top Visitor, FA 5.15.4.
- **Batch 4–8** — discovery (rich suggest, dym fuzzy, virtual shelf, co-loan, year slider), platform (theme/a11y/stats/rate-limit/ETag), kiosk QR, kartu digital, denda, reading quest, wishlist→reservasi, flipbook, sitemap.
- **Keamanan** — K1–K4 (sitemap fatal, SWB api, opac_hide, GROUP BY, MARC join, FULLTEXT, PDF.js CVE), T8 (DDL→CLI), S1–S3/S7 (validasi map/URL, vegas json_encode, QR lokal), F2 (moderasi/hapus/lapor), F6 (anonimisasi + expire riwayat).
- **Fungsional** — T5/F1 (reservasi nyata+badge), T6 (sort jujur), T9 (no-JS), F3 (.ics+WA), F4 (cetak), F5 (aggregateRating+robots), F10 (RSS).
- **Performa** — T4 (flipbook single-fetch), proxy thumbnail immutable (home→detail instan), normalisasi path + guard `is_file`.
- **Kredit** — footer "Dibuat oleh YOLIS LIBMAN" terkunci + penjaga DOM.

---

## 15. Kredit & Lisensi
- **Author SONIC: YOLIS LIBMAN** — [github.com/yolislibmanmof](https://github.com/yolislibmanmof).
- **SLiMS** (SLiMS Developer Community) — GPL-3.0.
- **SONIC** — template turunan, lisensi mengikuti SLiMS (GPL-3.0).
- Font Awesome · flag-icons (lipis) · Vegas (jaywils) · HTMLPurifier (ezyang) · Volnix CSRF · Carbon · PDF.js (Mozilla, Apache-2.0) · qrcode-generator (kazuhikoarase, MIT) · html5-qrcode (MIT) · Google Fonts (Inter/Orbitron/Rajdhani).
- Aset pihak ketiga tetap pada lisensi masing-masing.

---

## 16. FAQ
**Q: Apakah core SLiMS diubah?**
A: Tidak. Semua di dalam folder template.

**Q: Apakah fitur lama hilang?**
A: Tidak. Semua fitur bawaan dipertahankan; perubahan additif.

**Q: Wajib build?**
A: Tidak (mode modular jalan). Build = optimasi.

**Q: Boleh rename folder?**
A: Boleh — template rename-safe.

**Q: Offline?**
A: Hampir. Aset lokal (FA/QR/PDF.js) offline setelah diunduh; **Google Fonts masih CDN** (bisa dimatikan bila ingin offline penuh).

**Q: Kenapa sampul kini instan?**
A: Proxy `api/thumb.php` menyimpan thumbnail di `files/sonic_thumb/` dengan cache immutable; browser memakai ulang tanpa request ulang.

**Q: Apakah kredit penulis bisa dihapus?**
A: Tidak lewat Kustomisasi; bila dihapus via DOM, penjaga memulihkannya. Pemegang akses file tetap dapat mengubah (konsekuensi GPL).

---

## 17. Panduan Eksekusi Patch
Urutan aman menerapkan patch (selalu **backup** dulu). Setelah menimpa file PHP/JS/CSS, rebuild bila menyentuh aset modular, lalu **Ctrl+F5**.

| Batch | Perintah setelah timpa file | Catatan |
|---|---|---|
| Instalasi awal | `php tools/install.php` | skema `sonic_review` (status/flagged); idempoten |
| Aset lokal | `php tools/fetch_qr.php` · `fetch_html5qrcode.php` · `fetch_pdfjs.php` | butuh internet sekali |
| Build | `php tools/build_bundles.php --fa` lalu `php tools/build_bundles.php` | atau `--css`/`--js` saja |
| Keamanan (K/T/S/F2/F6) | `php tools/build_bundles.php --js` | PDF.js/QR/ulasan/anonim |
| Fungsional (T5/T6/T9/F3/F4/F5/F10) | `--css` lalu `--js` | cetak + RSS + reservasi |
| Performa (sampul/flipbook) | `--js` | proxy sampul aktif otomatis |
| SEO | `php tools/build_sitemap.php [domain] [--http]` | sitemap + robots |
| Moderasi | `php tools/reviews.php pending` → `approve ID` | bila `sonic_review_moderation=1` |

> Patch PHP saja (mis. `_security.php`, `api/thumb.php`) **tidak** perlu rebuild; cukup Ctrl+F5.

---

## 18. Folder Cache & Perawatan
| Folder | Isi | Perawatan |
|---|---|---|
| `files/sonic_thumb/` | thumbnail JPEG hash (immutable) | aman dihapus; regenerate on-demand |
| `…\Temp\sonic_cache\` | cache JSON (statistik/similar/rating/facet) | aman dibersihkan berkala |
| `…\Temp\sonic_rl\` | rate-limit per-IP | aman dibersihkan berkala |

- `files/sonic_thumb/` dibuat otomatis saat request sampul pertama; berada di direktori upload SLiMS yang writable (tidak menyentuh core/aset).
- Kunci cache menyertakan `filemtime`+ukuran → sampul diganti = file baru; file lama tertinggal (normal). Bersihkan bila mau.
- Ukuran tiap thumbnail hanya beberapa KB–puluhan KB; total ≈ jumlah sampul × lebar (240/600/120).

---

## 19. Kredit Penulis (Proteksi)
- Footer menampilkan `Dibuat oleh YOLIS LIBMAN` + baris `Template SONIC © <tahun> YOLIS LIBMAN`.
- **Hardcoded** di `parts/footer.php` (bukan opsi DB) → tidak muncul/diubah lewat panel Kustomisasi.
- **Penjaga DOM** (`MutationObserver`) memulihkan node `#sonicAuthorCredit` bila dihapus/diedit lewat DevTools.
- Batas jujur: pemegang akses file server tetap dapat mengubah (konsekuensi lisensi GPL); kredit berfungsi sebagai *copyright notice*.

---

## 20. Verifikasi & Rollback
**Verifikasi cepat:**
- `findstr /C:"isEvalSupported" assets\js\sonic.bundle.js` → ada (flipbook aman).
- `findstr /C:"sonic_thumb_url" parts\_security.php` → ada (proxy sampul).
- `php tools/reviews.php list` → skema ulasan OK.
- Browser: sampul home→detail instan (Network: 200 from cache / 304); console bersih.

**Rollback:**
1. Kembalikan file dari backup.
2. `php tools/build_bundles.php --css` + `--js` (atau `--clean` untuk modular).
3. **Ctrl+F5**. Kolom `status`/`flagged` boleh tetap ada (kode lama mengabaikannya).

---
⚡ **SONIC — perpustakaan digital dengan akses kecepatan cahaya.** · Dibuat oleh **YOLIS LIBMAN**