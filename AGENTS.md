# AGENTS.md — Instruksi Permanen untuk AI Coding Agent

> Dokumen ini adalah sumber kebenaran (source of truth) untuk perilaku AI coding agent
> (OpenCode dan sejenisnya) yang bekerja pada proyek ini. Baca dokumen ini SEBELUM
> melakukan pekerjaan apa pun. Jika instruksi dari percakapan bertentangan dengan
> dokumen ini, konfirmasi ke pengguna terlebih dahulu.

## 1. Konteks Proyek

- **Proyek:** Platform edukasi dan analisis kasus hukum berbasis WordPress.
- **Lingkungan:** XAMPP localhost, Windows.
- **URL lokal:** `http://localhost/cms`
- **Path proyek:** `C:\Xampp\htdocs\cms`
- **WordPress:** 7.1.4 (terverifikasi dari `wp-includes/version.php`)
- **PHP:** 8.1.25 · **Database:** MariaDB 10.4.32 (XAMPP), nama DB `cms`, prefix tabel `wp_`
- **Timezone situs:** UTC+8 (setara WITA/Asia-Makassar, tanpa DST) — diset via wp-admin
- **Bahasa admin situs:** masih en_US (terjemahan `id_ID` sudah terunduh ke
  `wp-content/languages/`, aktivasi situs ditunda — lihat SESSION_HANDOFF.md)
- **Tema kerja/target untuk tugas FigCraft saat ini:** `edukasi-hukum` (block theme FSE). Brief pengguna yang dikonfirmasi secara eksplisit memberi tema ini prioritas atas catatan tema aktif yang lebih lama. Variations tetap tema pihak ketiga: jangan ubah filenya.
- **Plugin aktif:** All-in-One WP Migration. Terpasang nonaktif: Akismet, Hello Dolly.
- **Permalink:** `/blog/%year%/%monthnum%/%day%/%postname%/`
- **Backup luar webroot:** `C:\backup-edukasi-hukum\2026-11-12-fase0\`
  (.wpress + .sql + wp-content + salinan wp-config.php/htaccess) — jangan dimasukkan ke Git.

Detail lengkap: lihat `docs/TECHNICAL_ARCHITECTURE.md`.

## 2. Peta Dokumentasi (wajib dibaca sesuai konteks tugas)

| Dokumen | Kapan dibaca |
|---|---|
| `README.md` | Orientasi awal proyek |
| `docs/PROJECT_BRIEF.md` | Memahami visi, tujuan, target pengguna |
| `docs/SITE_BLUEPRINT.md` | Bekerja pada halaman/fitur salah satu dari 7 menu |
| `docs/DESIGN_SYSTEM.md` | Pekerjaan UI/UX, styling, komponen |
| `docs/TECHNICAL_ARCHITECTURE.md` | Keputusan teknis: tema, plugin, CPT, database |
| `docs/CONTENT_MODEL.md` | Struktur data, custom fields, taxonomy |
| `docs/DEVELOPMENT_ROADMAP.md` | Menentukan urutan kerja dan status fase |

Aturan konsistensi: setiap keputusan baru yang mengubah rancangan WAJIB
di-update ke dokumen terkait agar semua dokumen tetap sinkron.

## 3. Batasan Perubahan File (HARD RULES)

### 3.1 DILARANG KERAS mengubah (tanpa persetujuan eksplisit pengguna)

- `wp-admin/**` — core WordPress
- `wp-includes/**` — core WordPress
- Semua file core di root: `index.php`, `wp-*.php`, `xmlrpc.php`, `license.txt`, `readme.html`
- `wp-config.php` — hanya boleh diubah jika pengguna menyetujui secara eksplisit
  (mis. mengaktifkan `WP_DEBUG`). Catat setiap perubahan yang diminta.
- Database (MySQL) — dilarang menjalankan DDL/DML langsung ke DB produksi lokal
  tanpa persetujuan; gunakan mekanisme WordPress (register CPT, activation hook, dll.)
- `wp-content/themes/variations/**` — tema pihak ketiga; jangan diubah/di-edit. Untuk redesign FigCraft yang telah disetujui, perubahan presentasi dilakukan pada `wp-content/themes/edukasi-hukum/**`.
- `wp-content/plugins/**` (plugin yang sudah terpasang) — jangan mengubah kode plugin.
- `.htaccess` — hanya diubah melalui mekanisme WordPress (permalink), bukan edit manual.

### 3.2 DILARANG menghapus/menimpa

- `wp-content/uploads/**` — aset media pengguna.
- Backup hasil All-in-One WP Migration.

### 3.3 Area kerja yang diizinkan

- `docs/**`, `AGENTS.md`, `README.md`, `opencode.json` — dokumentasi & konfigurasi agent.
- `wp-content/themes/edukasi-hukum/**` — tema block FSE kustom yang menjadi target kerja FigCraft sesuai persetujuan pengguna.
- `wp-content/plugins/<plugin-kustom-baru>/**` — plugin fungsional kustom
  (CPT, meta box, form, polling) yang dibuat sendiri. Nama plugin kustom: TBD.
- `wp-content/uploads/**` hanya untuk menambah aset baru yang diminta pengguna.

### 3.4 Aturan tambahan

- JANGAN menginstal plugin/tema baru dari luar tanpa persetujuan pengguna.
- JANGAN menjalankan perintah yang bersifat destruktif (`DROP`, `TRUNCATE`,
  `rm -rf`, overwrite massal) tanpa konfirmasi.
- JANGAN mempublikasikan/mengubah konten lewat WP-CLI atau skrip tanpa persetujuan.
- Setiap sesi kerja: mulai dari `DEVELOPMENT_ROADMAP.md` untuk mengetahui fase aktif.

## 4. Standar Kode

Ikuti **WordPress Coding Standards** (WPCS):

- **PHP:** indentasi tab, kurung kurawal selalu dipakai, prefix fungsi/Class unik
  (mis. `eh_` untuk "Edukasi Hukum"), hindari `extract()`, gunakan `wp_enqueue_*`
  untuk aset (dilarang hardcode `<script>`/`<link>` di template).
- **Keamanan (wajib):**
  - Input: sanitize (`sanitize_text_field`, `absint`, `wp_kses_post`, dst.).
  - Output: escape (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`).
  - Database: `$wpdb->prepare()` untuk semua query kustom.
  - Nonce untuk semua form dan aksi state-changing.
  - Capability check (`current_user_can`) untuk semua aksi admin.
- **CSS:** konvensi BEM ringan atau prefix `eh-`; tidak ada `!important` kecuali
  override pihak ketiga yang terdokumentasi.
- **JS:** vanilla JS dulu (tanpa framework) kecuali disepakati lain; `defer`/enqueue benar.
- **i18n:** string yang bisa diterjemahkan dibungkus `__()`/`_e()` dengan text domain tema/plugin kustom.
- **Komentar:** docblock untuk setiap file dan fungsi non-trivial, gaya PHPDoc.

## 5. Prosedur Pengujian

1. **Lint statis:** `& C:\Xampp\php\php.exe -l <file>` untuk setiap file PHP yang diubah.
2. **Debug mode:** `WP_DEBUG` saat ini `false` — pengguna memutuskan menunda
   pengaktifannya (Fase 0). Bila kelak disetujui, rencananya:
   ```php
   define( 'WP_DEBUG', true );
   define( 'WP_DEBUG_LOG', 'C:/logs/cms/wp-debug.log' ); // log privat di luar webroot
   define( 'WP_DEBUG_DISPLAY', false );
   ```
   Setiap perubahan `wp-config.php` memerlukan **persetujuan spesifik** pengguna.
   WP_DEBUG wajib `false` sebelum situs pindah ke hosting produksi.
3. **Uji manual di browser:** buka `http://localhost/cms` dan halaman terkait;
   verifikasi tidak ada PHP notice/warning, layout tidak rusak, form berfungsi.
4. **Uji fungsional per fitur:** setiap fitur baru wajib punya checklist uji di
   fase roadmap terkait (lihat `docs/DEVELOPMENT_ROADMAP.md`).
5. **Responsif:** uji minimal 3 lebar: 375px (mobile), 768px (tablet), 1280px (desktop).
6. **Aksesibilitas dasar:** kontras warna, navigasi keyboard, alt text gambar.
7. **Backup sebelum perubahan besar:** sarankan pengguna membuat backup via
   All-in-One WP Migration sebelum migrasi skema besar atau update besar.

## 6. Alur Kerja Agent

1. **Pahami** → baca dokumen terkait (bagian 2).
2. **Rencanakan** → usulkan perubahan + file yang akan disentuh; tunggu persetujuan
   untuk pekerjaan di luar dokumentasi.
3. **Implementasi bertahap** → ikuti urutan fase di `DEVELOPMENT_ROADMAP.md`;
   jangan melompat fase yang dependensinya belum selesai.
4. **Verifikasi** → jalankan prosedur pengujian (bagian 5) yang relevan.
5. **Update dokumentasi** → jika keputusan/struktur berubah, perbarui dokumen
   terkait di `docs/` pada commit/step yang sama.

## 7. Session Handoff (wajib)

Setiap sesi OpenCode pada proyek ini wajib memakai sistem handoff:

- **Akhir sesi** (atau setelah menyelesaikan satu blok pekerjaan): jalankan
  `/handoff` untuk membuat/memperbarui `docs/SESSION_HANDOFF.md`.
- **Awal sesi baru**: jalankan `/resume-project` — agent membaca AGENTS.md,
  dokumentasi, dan handoff terakhir, lalu merangkum kondisi **tanpa mengubah
  file** sampai pengguna menyetujui arah kerja.
- Keduanya adalah perintah **manual** — tidak ada mekanisme otomatis; jangan
  mengklaim handoff berjalan otomatis.
- Aturan verifikasi: tidak mengklaim pekerjaan selesai tanpa bukti; tidak
  mencantumkan password/key/rahasia; laporan harus bisa dibaca sesi baru.
- File yang terkait handoff (`.opencode/commands/*.md`, `docs/SESSION_HANDOFF.md`)
  wajib ikut di-commit ke Git.

## 8. Hal yang Belum Dipastikan (TBD)

Jangan mengarang keputusan untuk item berikut; tanyakan ke pengguna atau tandai TBD:

- Nama final platform dan domain/branding.
- Font/palet untuk implementasi FigCraft: `docs/design-handoff/DESIGN_HANDOFF.md` adalah sumber kebenaran; gunakan Newsreader/Plus Jakarta Sans dan token hitam/abu/emasnya.
- Aktivasi bahasa admin situs (`id_ID` terunduh, aktivasi ditunda).
- Aktivasi `WP_DEBUG` (ditunda — memerlukan persetujuan spesifik per perubahan
  `wp-config.php`).
- Keputusan tema untuk implementasi FigCraft: tema block FSE kustom `edukasi-hukum`; brief terbaru yang dikonfirmasi mengesampingkan catatan lama soal Variations dan token Fase 1.
- Mekanisme polling & forum: **sudah diputuskan** — polling custom di plugin
  kustom; forum memakai komentar native.
