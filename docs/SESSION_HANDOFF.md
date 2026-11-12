# SESSION_HANDOFF — Edukasi Hukum

> Laporan kesinambungan antar sesi OpenCode. Diperbarui via perintah `/handoff`
> (manual); sesi baru dibuka via `/resume-project` (manual, read-only).
> Aturan lengkap: `AGENTS.md` § 7. Jangan mencantumkan rahasia di file ini.

## Ringkasan Proyek (untuk agent baru)

- Platform edukasi & analisis kasus hukum berbasis WordPress, XAMPP localhost.
- URL `http://localhost/cms` · path `C:\Xampp\htdocs\cms` · DB `cms` (MariaDB 10.4.32, prefix `wp_`).
- Tema aktif: **Variations** (pihak ketiga — JANGAN diubah). Plugin aktif: All-in-One WP Migration.
- Keputusan besar: tema kustom baru (block theme, usulan nama `edukasi-hukum`);
  plugin kustom `edukasi-hukum-core`; polling custom; forum = komentar native.
- Backup ganda terverifikasi: `C:\backup-edukasi-hukum\2026-11-12-fase0\`
  (di luar webroot, tidak masuk Git).

## Status Fase (ref: docs/DEVELOPMENT_ROADMAP.md)

| Fase | Status |
|---|---|
| 0 — Persiapan & fondasi | ✅ SELESAI (2 item tertunda, lihat riwayat) |
| 1 — Tema & design system | ✅ SELESAI (tema `edukasi-hukum` dibuat, TIDAK diaktifkan) |
| 2 — Plugin kustom: CPT & content model | 🔄 berjalan; uji lokal dan meta tertunda |
| 3 — Halaman inti | 🔄 Beranda (desain demo) selesai lebih awal di Fase 1 |
| 4–8 | ☐ |

## Konteks Kunci Sesi Terakhir (baca riwayat di bawah untuk detail)

- Tema `edukasi-hukum` (block theme FSE) lengkap: 7 template, 2 parts,
  10 pattern Beranda, theme.json v3 valid, komponen `.eh-*` di CSS.
- Tema **belum diaktifkan** (instruksi pengguna). Variations tetap aktif.
- Preview: login wp-admin → Tampilan → Tema → Preview, atau
  `http://localhost/cms/?wp_theme_preview=edukasi-hukum` saat login.
- Beranda memakai konten demo fiktif ber-label "Contoh" — diganti query
  dinamis setelah CPT (Fase 2) & konten nyata.
- Link internal via `home_url()` (pattern PHP) — aman di subdirektori `/cms/`.

## Keputusan Teknis Terkunci (jangan dibantah tanpa persetujuan pengguna)

1. Tabel multisite di DB (`wp_blogs`, `wp_sitemeta`, dll.) **dibiarkan utuh** — jangan dihapus/diubah.
2. Konten demo (8 halaman + 1 post + revisi) **tidak dibersihkan** — hati-hati konflik slug.
3. Polling: **custom** di plugin kustom (tabel `wp_eh_poll_*` via `dbDelta`).
4. Forum diskusi: **komentar native** per topik + moderasi.
5. Email form: **simpan ke DB + notifikasi admin** (implementasi Fase 5).
6. Tema kustom **baru** (bukan child theme Variations), block theme.
7. Timezone situs: **UTC+8** (setara WITA).
8. `wp-config.php` hanya boleh diubah dengan **persetujuan spesifik** pengguna.

## Masih Tertunda / Menunggu Keputusan

- [ ] Aktivasi bahasa admin `id_ID` — terjemahan sudah terunduh ke
      `wp-content/languages/` tetapi `WPLANG` masih kosong; pengguna memilih
      menunda (Pengaturan → Umum → Site Language).
- [ ] Pengaktifan `WP_DEBUG` — `false` saat ini; butuh persetujuan spesifik;
      log direncanakan `C:/logs/cms/wp-debug.log` (folder sudah dibuat).
- [ ] Nama final platform, tagline, logo (Fase 1).
- [x] Palet warna & font final (Fase 1).
- [ ] Struktur glosarium: halaman panjang vs CPT `istilah` (sebelum Fase 3).
- [ ] Video hosting & mekanisme SEO (Fase 4/7).
- [ ] Perbaikan catatan audit minor A1–A3 (tercatat di roadmap).

## Sesi audit dan perbaikan plugin — 2026-11-12

- `edukasi-hukum-core` sudah tersedia; perubahan mencakup capability khusus
  usulan, perlindungan baca/REST, asosiasi taxonomy dengan hitungan publik tanpa
  usulan, dukungan komentar, dan rewrite activation/deactivation.
- Fase 2 **belum selesai**: meta/panel dan pengujian runtime masih tertunda.
- Tidak ada plugin/tema yang diaktifkan dan tidak ada database yang diubah dalam
  sesi ini. Aktivasi kelak mengubah role dan rewrite di database; minta izin,
  backup dan jalankan `docs/LOCAL_TEST_CHECKLIST.md` di lingkungan uji.
- PHP CLI dan WordPress lokal tidak tersedia di lingkungan audit; jangan
  menyimpulkan bahwa lint atau uji WordPress lulus. Konflik slug demo belum
  diperiksa terhadap database. Lampiran media biasa belum privat.
- Dokumen ini diperbarui manual; perintah `/handoff` tidak dijalankan.

## Riwayat Sesi

### Sesi 2026-11-12 (3) — Fase 1: Tema edukasi-hukum + Beranda ✅

- **Fase aktif:** Fase 1 selesai; Fase 2 (plugin kustom CPT) berikutnya.
- **Selesai (terverifikasi):**
  - Tema block theme `edukasi-hukum` dibuat di `wp-content/themes/edukasi-hukum/`
    (22 file + screenshot.png 117 KB, commit `69a700f`): `style.css`,
    `theme.json` (v3 — 12 token warna, serif Georgia heading + system body,
    spacing 4–96px, contentSize 720/wideSize 1200), `functions.php`
    (enqueue + pattern category), 7 template, 2 parts, 10 pattern Beranda
    (hero/kasus-terbaru/kasus-trending/kasus-pilihan/kategori/belajar/media/cta
    + header-bar/footer-columns), `assets/css/eh-styles.css` (komponen `.eh-*`).
  - Beranda: 9 bagian sesuai SITE_BLUEPRINT §1, konten demo fiktif ber-label
    "Contoh" (tanpa kasus/nomor perkara palsu-realistis).
  - Link internal via `esc_url(home_url())` — perbaikan atas temuan link
    root-relative yang rusak di subdirektori `/cms/`.
  - Verifikasi saya (bukan klaim agent): `php -l` 11/11 OK; `theme.json`
    JSON OK + `WP_Theme_JSON` parse OK; tema dikenali WordPress (block theme,
    tanpa error, via wp-load read-only); `parse_blocks` semua
    template/pattern valid; render test in-process **17/17 check OK**
    (header, 8 section, footer, index fallback); situs utama Variations HTTP
    200; tidak ada referensi eksternal/script; `href="/` literal = 0.
- **Belum selesai:** tema TIDAK diaktifkan (instruksi pengguna); uji visual
  manual 375/768/1280px menunggu preview login (sudah dicoba anonim —
  `?wp_theme_preview=` butuh cap switch_themes, wajar); komponen agenda/form/
  polling/breadcrumb menyusul Fase 3+.
- **Keputusan teknis baru:** palet & font final terkunci (navy/gold/paper +
  serif Georgia stack, zero-dependency); breakpoint implementasi 640/1024px;
  pattern PHP dipakai untuk header/footer agar link dinamis; demo content
  ber-label "Contoh".
- **File berubah:** tema (22 file baru + screenshot) + `docs/DESIGN_SYSTEM.md`
  (palet/font/komponen terkunci) + `docs/DEVELOPMENT_ROADMAP.md` (Fase 1 ✅,
  Fase 3 🔄) + file ini. Commit: `69a700f` (+ commit handoff).
- **Pengujian:** lihat verifikasi di atas; semua read-only terhadap DB
  (wp-load bootstrap + filter in-process, tanpa DML).
- **Masalah terbuka:** `?wp_theme_preview=edukasi-hukum` hanya berfungsi saat
  login (cap switch_themes) — beri tahu pengguna cara preview; logo masih
  wordmark teks (aset brand TBD).
- **Langkah berikutnya (Fase 2):**
  1. Buat plugin kustom `edukasi-hukum-core` (nama final perlu konfirmasi
     pengguna) di `wp-content/plugins/edukasi-hukum-core/`.
  2. Registrasi CPT: `kasus`, `media-edukasi`, `agenda`, `usulan-kasus`
     (private) + taxonomy: `bidang_hukum`, `topik`, `jenis_media`,
     `status_kasus` sesuai CONTENT_MODEL.
  3. Verifikasi: CPT muncul di admin, `php -l`, flush rewrite via permalink
     settings (tanpa DML).
  4. Akhiri sesi dengan `/handoff`.

### Sesi 2026-11-12 (2) — Fase 0: Persiapan & Fondasi ✅

- **Fase aktif:** Fase 0 selesai; Fase 1 siap dimulai (perlu keputusan nama tema
  + design tokens sebelum coding).
- **Selesai (terverifikasi):**
  - Backup ganda: `.wpress` 38,35 MB (AI1WM) + `db-cms-fase0.sql` 432 KB
    (mysqldump, berisi `CREATE TABLE wp_posts`/`wp_options`) + salinan
    `wp-content` (1.245 file, 35,1 MB) + salinan privat `wp-config.php` &
    `.htaccess` → `C:\backup-edukasi-hukum\2026-11-12-fase0\`.
  - Uji restore (scratch): dump `.sql` di-import ke DB `cms_restore_test`
    (34 post, 156 options, 1 user; HTTP 200) + `.wpress` di-import pengguna
    via AI1WM ke `C:\Xampp\htdocs\cms-test-restore` (siteurl otomatis
    direwrite; 34 post, 1 user; HTTP 200). Scratch dihapus total (folder +
    `DROP DATABASE cms_restore_test`).
  - Timezone: `gmt_offset=8` (UTC+8) tersimpan di DB — diset pengguna via
    wp-admin.
  - Git: repo baru branch `main`, `.gitignore` sesuai spesifikasi (exclude
    wp-config.php/core/uploads/backup/temp; track docs + custom theme/plugin).
  - Sistem handoff: `.opencode/commands/handoff.md`,
    `.opencode/commands/resume-project.md`, file ini.
- **Belum selesai / ditunda:** aktivasi bahasa admin (user memilih tunda);
  `WP_DEBUG` (user menunda — `wp-config.php` tidak disentuh).
- **Keputusan teknis:** lihat daftar di atas (semua Fase 0).
- **File berubah:** `.gitignore` (baru), `AGENTS.md` (konteks + §7 handoff +
  TBD terupdate), `README.md`, `docs/*` (5 dokumen terupdate), `opencode.json`
  (baru, sesi sebelumnya), `.opencode/commands/*` (baru), `docs/SESSION_HANDOFF.md` (baru).
- **Pengujian:** mysqldump exit 0; verifikasi SQL berisi CREATE TABLE;
  `mysql cms_restore_test < dump` exit 0; HTTP 200 situs utama & scratch;
  hitung baris DB cocok; upload_max_filesize 40M > 38,35 MB.
- **Masalah terbuka:** (1) layanan Windows `MySQL80` Stopped padahal MySQL
  berjalan sebagai proses XAMPP (port 3306, PID mysqld) — bukan blocker,
  jangan menyimpulkan DB mati dari status service; (2) anomaly table multisite
  telah diputuskan "biarkan utuh".
- **Langkah berikutnya (Fase 1):**
  1. Konfirmasi nama final tema (`edukasi-hukum`?) + text domain.
  2. Kunci palet warna & font (isi TBD di `docs/DESIGN_SYSTEM.md`).
  3. Buat kerangka tema kustom block theme di
     `wp-content/themes/edukasi-hukum/` (area kerja diizinkan).
  4. Verifikasi responsive 375/768/1280px + lint `php -l`.
  5. Akhiri sesi dengan `/handoff`.

### Sesi 2026-11-12 (1) — Dokumentasi proyek ✅

- **Fase aktif:** pra-Fase 0 (dokumentasi).
- **Selesai:** 8 dokumen + `opencode.json` dibuat; audit konsistensi; recon
  WordPress (WP 7.1.4, PHP 8.1.25, tema Variations, plugin AI1WM aktif,
  permalink `/blog/...`); 1 inkonsistensi slug `usulan-kasus` diperbaiki.
- **File berubah:** `AGENTS.md`, `README.md`, `docs/PROJECT_BRIEF.md`,
  `docs/SITE_BLUEPRINT.md`, `docs/DESIGN_SYSTEM.md`,
  `docs/TECHNICAL_ARCHITECTURE.md`, `docs/CONTENT_MODEL.md`,
  `docs/DEVELOPMENT_ROADMAP.md`, `opencode.json`.
- **Langkah berikutnya:** Fase 0 (diselesaikan pada Sesi 2 di atas).
