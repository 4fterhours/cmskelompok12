# Development Roadmap — Edukasi Hukum

> Urutan kerja bertahap. Setiap fase punya checklist penyelesaian; fase berikut
> baru dimulai setelah fase dependennya selesai. Status: ☐ belum / 🔄 berjalan / ✅ selesai.

## Ringkasan Fase

| Fase | Nama | Dependensi | Status |
|---|---|---|---|
| 0 | Persiapan & fondasi | — | ✅ (2 item tertunda — lihat detail fase) |
| 1 | Keputusan tema & design system | 0 | ☐ |
| 2 | Plugin kustom: CPT, taxonomy, content model | 1 | ☐ |
| 3 | Halaman inti: Beranda, Bedah Kasus, Belajar | 2 | ☐ |
| 4 | Media, Diskusi & Agenda | 3 | ☐ |
| 5 | Kontak & Kirim Kasus + alur admin | 2 | ☐ |
| 6 | Polling & interaksi | 4 | ☐ |
| 7 | QA, aksesibilitas, performa, SEO | 3–6 | ☐ |
| 8 | Peluncuran & pemeliharaan | 7 | ☐ |

---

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

## Fase 1 — Keputusan Tema & Design System

- ☐ Putuskan: child theme Variations vs tema kustom baru (TBD → keputusan).
- ☐ Tentukan nama tema kustom + text domain.
- ☐ Kunci palet warna & font final (isi TBD di `DESIGN_SYSTEM.md`).
- ☐ Buat kerangka tema (style.css, functions.php, enqueue, theme.json bila block theme).
- ☐ Implementasi design tokens (warna, spacing, tipografi) + komponen dasar
  (header, footer, kartu, tombol, form).

**Checklist selesai:** tema kustom aktif, halaman kosong mengikuti design system,
uji responsif 375/768/1280px lulus.

## Fase 2 — Plugin Kustom: CPT, Taxonomy, Content Model

- ☐ Buat plugin kustom (nama TBD, usulan `edukasi-hukum-core`).
- ☐ Registrasi CPT: `kasus`, `media-edukasi`, `agenda`, `usulan-kasus` (private).
- ☐ Registrasi taxonomy: `bidang_hukum`, `topik`, `jenis_media`, `status_kasus`.
- ☐ Meta box/panel custom fields sesuai `CONTENT_MODEL.md`.
- ☐ Uji: CPT muncul di admin, bisa simpan data, tidak ada PHP notice.

**Checklist selesai:** semua CPT/taxonomy terdaftar dan teruji; docs diperbarui
jika ada penyimpangan.

## Fase 3 — Halaman Inti

- ☐ Template arsip + single `kasus` (struktur 5 bagian, sidebar, komentar).
  Catatan: widget polling di Beranda hanya slot kosong — diisi Fase 6 (lihat
  `SITE_BLUEPRINT.md` § Beranda); penomoran bagian kasus mengikuti
  `CONTENT_MODEL.md` §1 (ringkasan = excerpt + 5 bagian konten).
- ☐ Template arsip + single `post` (Belajar dari Kasus) + halaman glosarium
  (kunci struktur glosarium: halaman panjang vs CPT `istilah` — TBD sebelum
  mulai bagian ini).
- ☐ Beranda: hero, kasus unggulan/terbaru, sorotan edukasi, agenda terdekat.
- ☐ Filter & pencarian arsip kasus.
- ☐ Navigasi utama 6 menu + footer.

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
