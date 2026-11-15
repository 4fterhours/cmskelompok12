# Development Roadmap — Edukasi Hukum

> Urutan kerja bertahap. Setiap fase punya checklist penyelesaian; fase berikut
> baru dimulai setelah fase dependennya selesai. Status: ☐ belum / 🔄 berjalan / ✅ selesai.

## Ringkasan Fase

| Fase | Nama | Dependensi | Status |
|---|---|---|---|
| 0 | Persiapan & fondasi | — | ✅ (detail historis di bawah) |
| 1 | Tema FSE & design system | 0 | ✅ (FigCraft; 2026-11-12) |
| 2 | Plugin/CPT dan content model | 1 | Plugin/CPT tersedia sebelumnya; tidak diubah/redesign |
| 3 | Beranda, Bedah Kasus, Belajar | 2 | 🔄 (template/query dibuat; runtime belum diuji) |
| 4 | Media, Diskusi & Agenda | 3 | 🔄 (template dibuat; runtime belum diuji) |
| 5 | Kontak & Kirim Kasus + alur admin | 2 | 🔄 (shortcode existing digunakan; runtime belum diuji) |
| 6 | Polling & interaksi | 4 | 🔄 (plugin tidak disentuh; verifikasi WP belum dilakukan) |
| 7 | QA, aksesibilitas, performa, SEO | 3–6 | 🔄 (uji statis pass; browser/XAMPP masih tertunda) |
| 8 | Peluncuran & pemeliharaan | 7 | ☐ |

---

## Catatan status terbaru

Implementasi FigCraft kini memakai template/pattern FSE dan Query Loop WordPress,
bukan demo statis. Runtime WordPress/XAMPP, struktur halaman yang sudah tersimpan
di database, dan tampilan browser tetap perlu diperiksa manual. Panduan pemilik:
`docs/PANDUAN_PRESENTASI.md`. Riwayat milestone sebelum redesign ada pada catatan
Fase 0/1 di bawah; checklist lama berlabel "demo" bukan status implementasi kini.

## FigCraft redesign — perubahan presentasi (2026-11-12)

Brief redesign yang dikonfirmasi pengguna menjadi sumber utama di atas catatan
Fase 1 terdahulu: tema target adalah `edukasi-hukum`, dan token visual berasal dari
`docs/design-handoff/DESIGN_HANDOFF.md` + `Untitled.figcraft`. Variations tidak
disentuh. Plugin `edukasi-hukum-core`, formulir/handler, penyimpanan, moderasi,
CPT/taxonomy, polling, dan admin tidak masuk cakupan perubahan.

1. ✅ **Fondasi visual:** ganti theme.json ke palet hitam FigCraft, sediakan
   font Newsreader/Plus Jakarta Sans lokal berlisensi OFL, dan bangun ulang CSS
   komponen bersama, navigation/footer serta grid responsif.
2. ✅ **Halaman/query:** startsida memakai tiga tulisan terbaru, Bedah Kasus
   memakai CPT `kasus`, Belajar memakai sembilan WordPress Posts per halaman,
   serta halaman Media/Agenda memakai CPT yang sudah terdaftar. Kontak tetap
   merender shortcode formulir tema-plugin yang sudah ada.
3. ✅ **Single/archive FSE:** template dinamis untuk artikel, kasus, media,
   agenda dan archive CPT; semua title/content/terms berasal dari WordPress.
4. 🔄 **Verifikasi akhir:** jalankan pengujian statis yang tersedia dan tinjau
   diff; uji WP/XAMPP dan browser 375/768/1280 belum dapat dilakukan dari sandbox.

## Fase 0 — Persiapan & Fondasi ✅ SELESAI (2026-11-12)

- ✅ Backup ganda terverifikasi di `C:\backup-edukasi-hukum\2026-11-12-fase0\`:
  `.wpress` (38,35 MB, AI1WM) + `.sql` (mysqldump, 432 KB) + `wp-content`
  (1.245 file, 35,1 MB) + salinan privat `wp-config.php` & `.htaccess`.
- ✅ Uji restore lulus di lingkungan scratch: dump `.sql` di-import ke DB
  `cms_restore_test` (34 post, 1 user) + `.wpress` di-import via AI1WM ke
  `C:\Xampp\htdocs\cms-test-restore` (HTTP 200) — scratch lalu dibersihkan total.
- ✅ Keputusan teknis terkunci: tabel multisite dibiarkan utuh; konten demo
  **tidak dibersihkan** (keputusan pengguna); polling custom + forum komentar
  native; tema kustom baru (block theme, usulan nama `edukasi-hukum`).
- ✅ Timezone situs: **UTC+8** (setara WITA/Asia-Makassar) — diset via wp-admin.
- ✅ Git repo diinisialisasi (`main`) + `.gitignore` sesuai spesifikasi
  (exclude core/sensitif/uploads; track docs + custom theme/plugin).
- ✅ Sistem Session Handoff terpasang (`.opencode/commands/handoff.md`,
  `.opencode/commands/resume-project.md`, `docs/SESSION_HANDOFF.md`).
- ⏸️ **Tertunda (keputusan pengguna):** aktivasi bahasa admin `id_ID`
  (terjemahan sudah terunduh); pengaktifan `WP_DEBUG` (butuh persetujuan
  spesifik per perubahan `wp-config.php`; log direncanakan ke
  `C:/logs/cms/wp-debug.log`).

**Checklist selesai:** backup terverifikasi ✓ · keputusan TBD Fase 0 tercatat ✓ ·
timezone diset ✓ · git repo ✓ · handoff system ✓ · konten demo dibiarkan (keputusan
pengguna, bukan kelalaian) ✓ · WP_DEBUG & bahasa ditunda (tercatat) ✓

## Fase 1 — Keputusan Tema & Design System ✅ SELESAI (snapshot sebelum FigCraft)

Catatan di bawah ini merekam baseline historis sebelum konfirmasi FigCraft pada
2026-11-12. Token dan status presentasi lama tidak menggambarkan implementasi
terbaru; lihat bagian FigCraft di atas.

- ✅ Putusan awal: tema kustom FSE `edukasi-hukum`, dibuat di
  `wp-content/themes/edukasi-hukum/`. Variations tidak disentuh.
- ℹ️ Palet navy/gold/paper dan Georgia/system-font adalah **baseline desain lama**
  (catatan historis Fase 1), bukan lagi token yang aktif. Brief FigCraft yang
  dikonfirmasi pada 2026-11-12 menggantikannya; gunakan `DESIGN_SYSTEM.md` dan
  handoff FigCraft untuk warna/font yang berlaku.
- ✅ `theme.json` v3 valid (12 token warna, 8 skala font, spacing 4–96px,
  contentSize 720 / wideSize 1200, styles tombol/link/quote).
- ✅ 7 template (`front-page`, `index`, `single`, `archive`, `page`, `404`,
  `search`) + 2 parts (`header`, `footer`) + 10 pattern Beranda (hero → cta).
- ✅ Komponen CSS `.eh-*` (kartu, badge, grid, hero, storyline, media card,
  header sticky, skip-link, focus-visible) — tanpa `!important`, tanpa JS.
- ✅ Beranda (milestone permintaan pengguna): konten demo fiktif ber-label
  "Contoh" — 9 bagian sesuai SITE_BLUEPRINT §1.
- ✅ Link internal via `esc_url(home_url())` di pattern PHP (aman untuk
  subdirektori `/cms/` maupun domain root); `wp:home-link` untuk fallback.
- ✅ Verifikasi: `php -l` 11/11 file OK; `theme.json` JSON OK + parse
  `WP_Theme_JSON` OK; parse_blocks semua template/pattern valid; render test
  in-process 17/17 check OK (header, 8 section Beranda, footer, index); tema
  dikenali WordPress (block theme, tanpa error); situs utama Variations tetap
  HTTP 200; `screenshot.png` 1200×900 dibuat.
- ☐ **Belum (dipindah ke Fase 3+):** uji visual manual 375/768/1280px di
  browser dengan tema aktif/preview login; kartu agenda, form field, widget
  polling, breadcrumb, pagination komponen visual.
- ℹ️ Tema belum diaktifkan sesuai instruksi — preview via wp-admin
  (Tampilan → Tema → Preview) atau `?wp_theme_preview=edukasi-hukum` saat login.

**Checklist selesai:** tema kustom aktif-arsip & terverifikasi, halaman
(Beranda) mengikuti design system, uji responsif lanjut di Fase 3, docs
diperbarui.

## Fase 2 — Plugin Kustom: CPT, Taxonomy, Content Model

- ☐ Buat plugin kustom (nama TBD, usulan `edukasi-hukum-core`).
- ☐ Registrasi CPT: `kasus`, `media-edukasi`, `agenda`, `usulan-kasus` (private).
- ☐ Registrasi taxonomy: `bidang_hukum`, `topik`, `jenis_media`, `status_kasus`.
- ☐ Meta box/panel custom fields sesuai `CONTENT_MODEL.md`.
- ☐ Uji: CPT muncul di admin, bisa simpan data, tidak ada PHP notice.

**Checklist selesai:** semua CPT/taxonomy terdaftar dan teruji; docs diperbarui
jika ada penyimpangan.

## Fase 3 — Halaman Inti

- ✅ **Beranda:** FSE hero, tiga tulisan terbaru WordPress, tiga kasus terbaru
  dari CPT dan CTA. Konten kartu aktual disediakan WordPress, bukan string contoh.
- ✅ Template custom page Bedah Kasus memakai CPT `kasus`/taxonomy
  `bidang_hukum` dengan sembilan item dan pagination WordPress. Template hierarki
  `archive-kasus` dan `single-kasus` juga dibuat.
- ✅ Belajar menampilkan sembilan `post` per halaman dan pagination; artikel
  single memakai blok isi WordPress dinamis. Struktur glosarium terpisah tetap TBD.
- ✅ Template Media memakai `media-edukasi`/`jenis_media`; Diskusi & Agenda
  memakai CPT `agenda` dan formulir pertanyaan plugin yang sudah ada.
- ☐ Filter interaktif bidang/topik dan pencarian CPT kasus (tidak disimulasikan
  dengan tautan statis).
- 🔄 Uji visual/runtime WordPress, breakpoint 375/768/1280px dan aksesibilitas
  manual belum dilakukan; tidak tersedia browser/PHP pada sandbox.

**Checklist selesai:** alur Beranda → Bedah Kasus → detail kasus berfungsi;
uji manual tanpa warning; responsif lulus.

## Fase 4 — Media, Diskusi & Agenda

- ☐ Template arsip + single `media-edukasi` (tab jenis, embed video/lightbox).
- ☐ Template arsip + single `agenda` (status mendatang/selesai).
- ☐ Halaman Diskusi (mekanisme sesuai keputusan TBD Fase 0) + tata tertib.
- ☐ Moderasi komentar/diskusi di admin.

**Checklist selesai:** media tampil per jenis; agenda urut tanggal; diskusi
termoderasi.

## Fase 5 — Kontak & Kirim Kasus + Alur Admin

- ☐ Form kontak + form Kirim Kasus (nonce, honeypot, validasi, sanitasi).
- ☐ Simpan usulan sebagai `usulan-kasus` draft; notifikasi admin (mekanisme TBD).
- ☐ Alur kurasi admin: usulan → review → terbit sebagai `kasus`.
- ☐ Halaman FAQ + disclaimer privasi.
- ☐ Peran pengguna dikonfigurasi (Editor, Contributor).

**Checklist selesai:** usulan masuk tersimpan, tidak tampil publik, bisa
dikurasi hingga terbit.

## Fase 6 — Polling & Interaksi

- ☐ Implementasi polling sesuai keputusan TBD (plugin vs custom).
- ☐ Widget polling di Beranda + halaman Diskusi & Agenda + arsip hasil.
- ☐ Anti double-vote (cookie/user).

**Checklist selesai:** vote tercatat benar, hasil akurat, arsip polling tampil.

## Fase 7 — QA, Aksesibilitas, Performa, SEO

- ☐ Uji fungsional semua form & fitur (checklist per fase di atas).
- ☐ Aksesibilitas: kontras, keyboard, alt text, skip-link, focus state.
- ☐ Responsif final di 375/768/1280px.
- ☐ Performa: optimasi gambar, enqueue bersih, tanpa script berat.
- ☐ SEO dasar: meta title/description, sitemap, struktur heading.
- ☐ Keamanan: audit sanitize/escape/nonce/capability semua file kustom.
- ☐ WP_DEBUG diaktifkan sementara untuk sweep warning → kembalikan false.

**Checklist selesai:** semua uji lulus, tidak ada warning/error.

## Fase 8 — Peluncuran & Pemeliharaan

- ☐ Backup final sebelum "go live" lokal.
- ☐ Isi konten peluncuran (10 kasus, 15 artikel, glosarium, agenda).
- ☐ Dokumentasi penggunaan CMS untuk editor (singkat).
- ☐ Rutinitas pemeliharaan: backup berkala, update WP/plugin (dengan uji).

**Checklist selesai:** konten peluncuran tayang, backup final tersimpan.

---

## Aturan Kerja

1. Kerjakan fase berurutan; jangan melompat dependensi.
2. Setiap fase diakhiri update status di dokumen ini + update docs terkait.
3. Setiap perubahan besar didahului backup (All-in-One WP Migration).
4. Semua kode mengikuti `AGENTS.md` § 4 (standar & keamanan).

## Prosedur Pergantian Sesi (Session Handoff)

1. **Akhir sesi:** jalankan `/handoff` → agent memverifikasi kondisi aktual
   (git status/diff, hasil uji) dan menulis/memperbarui
   `docs/SESSION_HANDOFF.md`. Jangan klaim selesai tanpa bukti.
2. **Awal sesi baru:** jalankan `/resume-project` → agent membaca AGENTS.md +
   dokumentasi + handoff terakhir, memverifikasi kondisi repository, lalu
   merangkum kondisi **tanpa mengubah file** hingga pengguna menyetujui arah.
3. Kedua perintah manual (`.opencode/commands/`); tidak ada otomatisasi.
4. File handoff & command wajib ikut di-commit ke Git bersama pekerjaannya.

### Pengecualian terbatas — formulir pertanyaan Diskusi & Agenda

Pengguna menyetujui implementasi lebih awal, terpisah dari form usulan kasus:
plugin menyimpan pertanyaan privat untuk moderasi Admin/Editor. Pengujian
WordPress/XAMPP dan browser masih harus dilakukan (`PANDUAN_PERTANYAAN.md`).
Ini tidak menyelesaikan Fase 2/4/5/6 atau mengganti rencana forum, form kasus,
dan polling produksi.
