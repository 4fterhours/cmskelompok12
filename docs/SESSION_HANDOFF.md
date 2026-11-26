# SESSION_HANDOFF — Edukasi Hukum

> Laporan kesinambungan antar sesi OpenCode. Diperbarui via perintah `/handoff`
> (manual); sesi baru dibuka via `/resume-project` (manual, read-only).
> Aturan lengkap: `AGENTS.md` § 7. Jangan mencantumkan rahasia di file ini.

## Sesi 2026-11-26 — Fase 1: Alat migrasi konten WPress (alat siap, belum ada impor)

- Branch `arena/6beda965-cmskelompok12` dari `main` @ `6949ccf` (setelah PR #15
  merge). **Belum di-merge** — menunggu review pengguna.
- Konteks: sumber `.wpress` diperiksa di ChatGPT, bukan di Agent Mode. Arena
  menyediakan mekanisme migrasi lokal yang menerima **paket JSON** dari ChatGPT.
- Baru dibuat: `tools/migration/` (CLI `migrate.php`, `dry-run-web.php`,
  `lib/EhMig.php` logika murni, `lib/EhMigWp.php` adapter WordPress,
  `lib/EhMigCli.php`, `data/` terlindungi `.htaccess`, `tests/`), plus
  `docs/PANDUAN_MIGRASI_WPRESS.md`, `tools/migration/README.md`, dan
  `tools/migration/MANIFEST_FORMAT.md` (spesifikasi paket data untuk ChatGPT).
- Ruang lingkup data: 6 `media-edukasi`, 11 `kasus`, 16 `post`. Agenda `wr4`,
  komentar, attachment/PDF, dan user baru tidak pernah dibuat/diimpor.
- Kebijakan ditegakkan alat: dry-run default; import selalu Draft; insert-only
  (tidak menimpa existing); idempoten via `tipe:source_id` + meta
  `_eh_migration_source_*`; tanggal asli; `eh_link_materi` dari blok YouTube;
  PDF tanpa URL eksternal = Draft + `blocked`; `status_kasus` tidak diisi;
  metadata kasus tidak dikarang; dua "Hukum Pidana" bukan duplikat; rollback
  hanya ID hasil impor yang identitasnya terverifikasi.
- Pengujian: 175 assertion lulus (99 logika + 76 alur CLI dengan stub WordPress
  in-memory), dijalankan via PHP-WASM 8.4 karena sandbox tanpa PHP. **Tidak ada
  import dan tidak ada perubahan database.**
- Tindak lanjut: review PR; jalankan dry-run di XAMPP; minta paket
  `manifest.json` dari ChatGPT sesuai `MANIFEST_FORMAT.md`; perbaikan CTA
  "Tonton Podcast"/embed YouTube di `dynamic-content.php` adalah pekerjaan tema
  terpisah (bukan migrasi).
- **Final review (commit `d76d8dd`, dilanjutkan commit snapshot):** rollback
  tidak menghapus post yang sudah diedit pengguna — memakai snapshot lengkap
  (`_eh_migration_target_snapshot`: judul, isi, excerpt, slug, status, tanggal,
  author, taxonomy, meta, featured image) + `hash_equals` pada sidik jarinya;
  URL lokal (`localhost/edukasihukum`) ditandai `needs_url_mapping` +
  `url_mapping` tanpa menulis ulang konten; `wp_slash()` mencegah korupsi
  backslash Gutenberg; status `trash` ikut diperiksa saat deteksi duplikasi;
  halaman web dipecah ke `lib/EhMigWeb.php` dengan resolusi anti-traversal.
  Snapshot kini juga merekam `post_date` presisi detik + `post_date_gmt` (nilai
  hasil simpan WordPress, dibaca ulang setelah insert) dengan
  `snapshot_version` 2; snapshot v1 di-upgrade otomatis. Uji bertambah menjadi
  353 assertion (121 logika + 173 CLI + 59 web) + 5 renderer, lulus pada
  PHP 8.1.28 & 8.4. Ditemukan & diperbaiki juga bug
  `term_exists()` yang mengembalikan array (cast ke `(int)` = 1, sehingga term
  existing seperti `pidana` bisa salah dipetakan). Podcast YouTube **belum** ber-CTA
  "Tonton Podcast": dibuktikan `tests/run-renderer-test.php` memakai fungsi
  asli tema (audio provider hanya Spotify/SoundCloud) — perlu PR tema terpisah.

### Tambahan: penyesuaian replace lima Post pengujian (PR terpisah)

- Lima Post pengujian di target (ID `47`/`49`/`51`/`53`/`55`) boleh diganti oleh
  lima tulisan sumber (`HUKUM PIDANA`, `HUKUM PERDATA`,
  `HUKUM INFORMASI DAN TRANSAKSI ELEKTRONIK (ITE)`,
  `HUKUM PERLINDUNGAN KONSUMEN`, `HUKUM KETENAGAKERJAAN`). Pemetaan tetap di
  `eh_mig_replace_map()` — tidak bisa diubah dari manifest; item lain tetap
  insert-only.
- Proteksi: verifikasi **persis** ID + `post_type` + judul + slug target sebelum
  menulis; mismatch = `error` (konten target tidak disentuh, `--import` exit 1).
  ID dipertahankan, hasil Draft, slug angka (`1`–`4`) menjadi slug terbaca,
  featured image tidak diganti.
- Cadangan `_eh_migration_replace_backup` (+ hash) memuat seluruh field post,
  taxonomy, metadata non-migrasi, dan featured image. Rollback memulihkan
  konten lama dengan ID yang sama bila hasil migrasi belum diedit; bila sudah
  diedit pengguna, entri dilewati. Import ulang idempoten (cadangan asli tidak
  tertimpa).
- Dry-run yang diharapkan pada paket 33 item: `would-replace: 5`,
  `would-import: 22`, `skip-conflict-slug: 0`, `error: 0`. **Belum ada import
  sungguhan dan tidak ada database pengguna yang diubah.**
- Koreksi pasca-merge: judul sumber #51 semula `HUKUM ITE` (singkatan) sehingga
  item ITE tidak cocok, tetap insert-only, lalu kena `skip-conflict-slug: 1`
  (slug manifest `2` = slug target). Pemetaan kini memakai judul aktual
  `HUKUM INFORMASI DAN TRANSAKSI ELEKTRONIK (ITE)`; validasi target tetap exact
  (`post` · `2` · `2`), slug hasil tetap `hukum-ite-pengantar`, dan singkatan
  lama sengaja tidak dicocokkan.
- Pengujian: 620 assertion (183 logika + 367 CLI + 70 web) + 5 renderer, lulus
  pada PHP 8.1.28 & 8.4.

## Sesi 2026-11-23 — Audit & Implementasi CMS Dynamic Content (branch sesi, belum di-merge)

- Branch `arena/fa29e138-cmskelompok12` dari `main` @ `9ae6481`. **Belum ada PR
  dan tidak di-merge** — menunggu review pengguna. Laporan lengkap:
  `docs/AUDIT_DYNAMIC_CONTENT.md`.
- Audit menemukan konten demo/hardcode di: Galeri Multimedia, Kategori Media,
  Sedang Dibahas (Beranda + Diskusi & Agenda), Bedah Kasus Terbaru, Kasus
  Pilihan, Cerita di Sekitar Kita/belajar, dan detail `kasus`/`media-edukasi`
  (tanpa template). Semua kini membaca data WordPress yang sudah ada.
- Tidak ada CPT/taxonomy baru. Plugin hanya menyemai istilah bawaan ke taxonomy
  yang sudah ada (`includes/default-terms.php`, guard `eh_core_terms_version`).
- Implementasi: `includes/dynamic-content.php` baru (15 shortcode `eh_*`),
  `functions.php` filter `render_block` untuk shortcode terdaftar, pola/template
  dinamis, CSS bagian 10, template `single-kasus|single-media-edukasi|single-agenda`.
- Aturan: query selalu `publish`; Draft/Pending/Private 404 dan tidak muncul di
  listing/filter/pencarian; filter `jenis/bidang/status` divalidasi ke taxonomy,
  slug tak dikenal → pemberitahuan + empty state (bukan galeri lengkap); fallback
  gambar berlabel; komentar hanya yang `approved`; label SIMULASI di materi
  editorial.
- Pengujian: `check-public-pages.py`, `test-dynamic-posts.py`,
  `test-agenda-query.py` (statis + HTTP), `test-dynamic-content-http.py` (baru,
  11 pemeriksaan), `test-fse-frontend.py`, `test-fse-case-frontend.py`,
  `local-poll.test.cjs` (9/9), 3 tes tema terisolasi, 3 tes plugin — semua PASS.
  `php -l` bersih, `git diff --check` bersih.
- Bukti "konten baru tanpa ubah kode": kasus `kasus-baru-setelah-deploy`,
  media `media-baru-setelah-deploy`, post `artikel-baru-setelah-deploy` (5
  komentar) tampil otomatis di arsip, Beranda, dan single.
- Runtime verifikasi: WP 6.8.3 + PHP WASM 8.5.12 + SQLite di `/tmp/wp`
  (`http://127.0.0.1:8099`), admin `admin`/`password`. `/tmp` tidak persisten;
  langkah rebuild ada di `AUDIT_DYNAMIC_CONTENT.md` § 7 dan catatan sesi ini.
- Screenshot belum dihasilkan: sandbox tanpa browser/headless. URL yang perlu
  difoto tercantum di `AUDIT_DYNAMIC_CONTENT.md` § 8.
- Tindak lanjut wajib sebelum merge: review visual + screenshot di XAMPP/browser
  pengguna, beri istilah taxonomy pada konten lama, setujui komentar lama agar
  muncul di Sedang Dibahas, lalu buka PR dari branch ini (jangan merge dulu).

## Sesi 2026-11-12 — Dashboard Admin/CMS dan integrasi Posts (PR #7, aktif)

- Branch sesi `arena/6a2fa426-cmskelompok12` berasal dari main setelah PR #6
  merge (`ac4f2eb`). Pekerjaan CMS ini merupakan pengecualian terbatas sesuai
  permintaan; roadmap/fase produksi tidak diubah dan PR #1 tidak dipakai.
- Audit: editor native WP, CPT publik, taxonomy, meta box moderasi, dan
  kapabilitas privat pertanyaan/usulan sudah tersedia. Perubahan memakai ulang
  storage/editor tersebut; artikel edukasi baru menggunakan `post` standar.
- Dashboard Admin/Editor memakai enam jumlah dinamis dengan tautan daftar,
  menu untuk `post` standar dan CPT existing, kolom/filter list sesuai taxonomy
  dan status, serta CSS responsif. CPT pertanyaan/usulan tetap privat, capability
  gate dan pencegahan publish tidak berubah.
- Integrasi Posts: Beranda menampilkan tiga post terbaru dan halaman Belajar dari
  Kasus sembilan post per halaman melalui Query Loop native, kategori, gambar
  unggulan, judul/permalink, tanggal, ringkasan, tautan baca, dan pagination.
  Materi statis tetap ada; tes source memeriksa Query Loop serta materi itu.
- Commit dashboard `4619df9` dan integrasi Posts `28b1f46` telah di-push ke branch
  sesi. PR #7 tetap Draft terbuka menuju `main`:
  https://github.com/4fterhours/cmskelompok12/pull/7; tidak di-merge.
- `check-public-pages.py`, `test-dynamic-posts.py`, lint PHP statis via PHP WASM,
  dan `git diff --check` lulus. Belum ada uji publikasi post percobaan yang
  berhasil diverifikasi di XAMPP/browser pengguna. Tindak lanjut wajib: ikuti
  `docs/PANDUAN_DASHBOARD_ADMIN.md`, buat/publish post di XAMPP, cek Beranda,
  Belajar dari Kasus, pagination, kategori/gambar dan permalink, lalu pastikan
  draft/pending/private/trash tak tampak. Jangan merge PR sebelum pemeriksaan itu.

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
| 2 — Plugin kustom: CPT & content model | ☐ berikutnya |
| 3 — Halaman inti | 🔄 Beranda (desain demo) selesai lebih awal di Fase 1 |
| 4–8 | ☐ |

## Konteks Kunci Sesi Terakhir (baca riwayat di bawah untuk detail)

- Dengan persetujuan pengecualian roadmap, fitur pertanyaan privat ditambahkan
  pada plugin dan tema, terpisah dari `usulan-kasus` dan PR #1. Rincian aktivasi,
  privasi dan checklist XAMPP ada di `docs/PANDUAN_PERTANYAAN.md`. PR #5
  menggunakan token acak sekali pakai untuk pesan sukses. Filter khusus blok
  shortcode memperbaiki render FSE; frontend WordPress 6.8.3 sementara (SQLite)
  diuji dengan plugin aktif dan nonaktif serta POST dan token. XAMPP pengguna,
  akses per peran, pembersihan WP-Cron dan browser visual belum diuji. Tidak ada
  fase yang ditandai selesai, dan forum/polling produksi tidak berubah.

- Polling demo Diskusi & Agenda kini menyimpan pilihan hanya di browser; belum
  diuji di WordPress/browser lokal. Fase 6 dan polling global tetap tertunda.

- Pengguna melaporkan lima halaman demo versi sebelumnya tampil di WordPress
  lokal; polish berikutnya ditulis dan diuji statis, belum diuji ulang lokal.

- Prioritas baru: lima halaman demo ditulis; lihat `docs/PANDUAN_PRESENTASI.md`.
  Belum diuji di WordPress lokal atau browser, dan belum dibuat di database.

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
- [ ] Palet warna & font final (Fase 1).
- [ ] Struktur glosarium: halaman panjang vs CPT `istilah` (sebelum Fase 3).
- [ ] Video hosting & mekanisme SEO (Fase 4/7).
- [ ] Perbaikan catatan audit minor A1–A3 (tercatat di roadmap).

## Riwayat Sesi

### Sesi 2026-11-13 — Formulir Kirim Kasus (PR #6, draft)

- **Fase aktif:** pengecualian terbatas yang disetujui pengguna untuk
  mengerjakan Kirim Kasus sebelum Fase 2 selesai; status fase tidak berubah
  dan fitur lain tidak dimulai. PR #1 tidak dipakai.
- **Selesai:** CPT `usulan-kasus` diperketat (tanpa REST/query publik,
  kapabilitas Admin/Editor, anti-publikasi) dan dipakai ulang untuk
  formulir publik dengan nonce, validasi, honeypot, throttle, PRG dan
  token konfirmasi sekali pakai; dashboard moderasi (status + catatan
  internal) tanpa publikasi otomatis; formulir tema `[eh_case_form]`
  dengan fallback dan render FSE; tanpa lampiran. Dokumentasi:
  `docs/PANDUAN_KIRIM_KASUS.md`.
- **Pengujian:** tes terisolasi PHP lulus; frontend WordPress 6.8.3
  sementara (SQLite) diuji aktif/nonaktif, POST, penyimpanan pending,
  peran, REST dan anti-publikasi. Bug `sanitize_email` ditemukan dan
  diperbaiki. XAMPP pengguna, akun peran nyata, WP-Cron dan browser
  visual belum diuji. PR #6 tetap draft, belum merge.

### Sesi 2026-11-12 23:18 UTC — Polling lokal sementara

- **Fase aktif:** Fase 2 belum selesai, Fase 3 berjalan; Fase 6 tetap belum
  selesai. Pengguna secara eksplisit menyetujui pengecualian terbatas untuk
  polling demonstrasi localStorage di tema, dan melarang perubahan roadmap atau
  rencana polling global melalui plugin.
- **Selesai (terverifikasi dalam pengujian terisolasi):** tiga opsi radio,
  tombol aktif hanya setelah memilih, konfirmasi lokal, pemulihan pilihan,
  penguncian tampilan, pesan kegagalan storage, dan sinkronisasi event antartab.
  Script di-enqueue pada halaman publik Diskusi & Agenda, bukan editor.
- **Belum selesai:** WordPress/XAMPP pengguna, browser sesungguhnya, keyboard,
  dan layout pada 375/768/1280 belum diuji untuk perubahan ini. Belum ada polling
  global, statistik, backend, migrasi, atau perlindungan anti-manipulasi.
- **Keputusan teknis:** penyimpanan localStorage hanya per origin/browser dan
  kunci memuat `home_url`, sehingga instalasi `/cms/` terpisah dari situs root.
  Menghapus atau mengubah storage bisa memungkinkan pemilihan ulang; pilihan
  tidak dikirim ke server. Fieldset default nonaktif jika JS/config tidak ada.
  Keputusan plugin custom Fase 6 tetap berlaku; roadmap tidak diubah.
- **File berubah:** `docs/CONTENT_MODEL.md`, `docs/DESIGN_SYSTEM.md`,
  `docs/PANDUAN_PRESENTASI.md`, `docs/SITE_BLUEPRINT.md`,
  `docs/TECHNICAL_ARCHITECTURE.md`, dan file handoff ini; di tema
  `edukasi-hukum`: `functions.php`, `assets/css/eh-styles.css`,
  `assets/js/eh-local-poll.js`, `patterns/halaman-diskusi-agenda.php`,
  `tests/check-public-pages.py`, `tests/check-poll-enqueue.php`, dan
  `tests/local-poll.test.cjs`.
- **Pengujian:** `node --check` lulus; `node --test` + jsdom: 9/9 lulus
  (ketiga pilihan, simpan/pulihkan, larangan UI, storage gagal, nilai asing,
  event antartab, dan fallback). PHP WASM 8.1.34 lint untuk `functions.php`,
  pattern, dan tes PHP: lulus. Stub PHP enqueue dan `check-public-pages.py`
  lulus; parser WordPress membaca 29 file/695 blok; parser HTML5 dan CSS lulus;
  `git diff --check` lulus. Semua ini uji terisolasi, bukan runtime WP.
- **Masalah terbuka:** `curl http://localhost/cms` gagal di sandbox (HTTP 000).
  Chromium headless sandbox gagal memulai karena `libnspr4.so` tidak tersedia;
  karenanya tidak ada klaim uji visual/browser sebenarnya. Template atau pola
  yang disimpan di database dapat mengalahkan file tema.
- **Langkah berikutnya:** gunakan checklist `docs/PANDUAN_PRESENTASI.md` untuk
  menguji XAMPP, reload, browser yang menolak storage, keyboard, console dan
  responsif; periksa override template sebelum melakukan perubahan database.
  Jalankan `/resume-project` pada awal sesi berikutnya.

### Sesi 2026-11-12 15:28 UTC — Polish demo presentasi

- **Fase aktif:** Fase 2 belum selesai, Fase 3 berjalan; pengecualian urutan
  untuk demo Fase 3–5 tetap berlaku. Fitur backend tidak dikerjakan.
- **Selesai (terverifikasi secara statis):** isi dan alur simulasi bedah kasus,
  ilustrasi Pasal 28D dan glosarium, galeri empat format dengan infografis blok
  native, mock polling/pertanyaan, mock usulan, serta label navigasi/footer
  diperbarui. URL/anchor dan kontrol nonaktif diperiksa dengan uji source.
- **Belum selesai:** pengguna melaporkan lima halaman versi sebelum polish telah
  tampil di WordPress lokal. Perubahan sesi ini belum diuji di WordPress/browser
  lokal; uji keyboard dan 375/768/1280 masih terbuka. Form, polling, forum,
  konsultasi, video, podcast dan PDF tetap tidak aktif/tidak tersedia.
- **Keputusan teknis:** memakai komponen/tokens tema yang ada; grid infografis
  4→2→1 dan fieldset nonaktif memakai wrapper agar label/field terpisah. Tidak
  ada tautan sumber hukum eksternal karena alamat resmi belum diverifikasi.
  Blueprint mencantumkan Foto, namun instruksi pengguna memprioritaskan empat
  format demo; foto tetap di rancangan produksi dan tidak ditampilkan pada demo.
- **File berubah:** `docs/{DESIGN_SYSTEM,DEVELOPMENT_ROADMAP,PANDUAN_PRESENTASI,
  SITE_BLUEPRINT,SESSION_HANDOFF}.md`; pada tema `edukasi-hukum`:
  `assets/css/eh-styles.css`, `patterns/header-bar.php`,
  `patterns/footer-columns.php`, `patterns/halaman-{bedah-kasus,
  belajar-dari-kasus,media,diskusi-agenda,kontak-kirim-kasus}.php`, dan
  `tests/check-public-pages.py`. Tidak ada perubahan plugin atau database.
- **Pengujian:** PHP WASM 8.1.34 `-l` untuk 7 pattern PHP yang diubah: lulus.
  `PHP=8.1 EH_PHP=<php-wasm-cli> python .../tests/check-public-pages.py`: lulus
  untuk tautan `/cms/`, anchor, urutan alur, label dan kontrol demo nonaktif.
  WordPress block serialization parser: 29 file/699 blok tanpa freeform tak
  terduga; parser HTML5: 15 pola tanpa parse error; parser CSS dan JSON lulus;
  `git diff --check` lulus. Pemeriksaan breakpoint hanya statis.
- **Masalah terbuka:** `curl http://localhost/cms` di sandbox gagal (HTTP 000);
  tidak dapat mengakses XAMPP pengguna atau memastikan kustomisasi template/part
  di database tidak mengalahkan source. Pengujian lokal setelah polish wajib.
  Blueprint dan model media mencakup foto; keputusan empat format hanya untuk demo.
- **Langkah berikutnya:** ikuti `docs/PANDUAN_PRESENTASI.md` untuk memasang
  perubahan dan menguji ulang enam menu, focus, layout, dan status nonaktif pada
  375/768/1280px tanpa menimpa kustomisasi. Setelah presentasi lanjutkan fase
  sesuai roadmap. Jalankan `/resume-project` pada awal sesi berikutnya.

### Sesi 2026-11-12 — Demo lima halaman untuk deadline

- **Fase aktif:** Fase 2 belum selesai; Fase 3 berjalan. Atas prioritas pengguna,
  demo tampilan untuk area Fase 3–5 ditulis lebih awal tanpa menyatakan fase
  dependensi selesai; backend lanjutan dan Fase 6 dibekukan untuk presentasi.
- **Selesai (terverifikasi secara statis):** lima template halaman dan pola
  demonstrasi, navigasi/CTA menuju slug baru, serta panduan dan checklist lokal.
  Setiap simulasi tidak mengklaim sebagai kasus nyata; form tidak mengirim data.
- **Belum selesai:** belum ada uji WordPress, editor, visual browser atau
  keyboard di XAMPP; halaman belum dibuat/diterbitkan di database lokal. Fitur
  dinamis dan pengiriman, polling, konsultasi, diskusi, media riil tetap tertunda.
- **Keputusan teknis:** template block `page-{slug}` menggunakan satu pola
  statis masing-masing dan tidak menampilkan Post Content; slug juga didaftarkan
  sebagai custom template. Ini menghindari ketergantungan data yang belum ada.
  Email/jam pada footer lama diganti TBD karena belum diverifikasi. Nama branch
  sesi adalah `arena/ae8d8af5-cmskelompok12` dari commit `a569c3e` main, bukan
  branch yang diminta pengguna; branch sesi tidak dapat diganti. PR #1 tidak
  dipakai. Navbar mobile tetap wrap sebagaimana implementasi lama; design system
  juga menyebut hamburger, sehingga keputusan final masih terbuka.
- **File berubah:** `docs/DEVELOPMENT_ROADMAP.md`, `docs/SESSION_HANDOFF.md`,
  `docs/PANDUAN_PRESENTASI.md`; `theme.json`; `assets/css/eh-styles.css`;
  lima `templates/page-{bedah-kasus,belajar-dari-kasus,media,diskusi-agenda,
  kontak-kirim-kasus}.html`; lima pola `patterns/halaman-<slug>.php`;
  `patterns/{header-bar,footer-columns,hero,cta,belajar,media,kasus-terbaru,
  kasus-trending,kasus-pilihan,kategori}.php`; dan
  `tests/check-public-pages.py` — semuanya di tema `edukasi-hukum` kecuali docs.
- **Pengujian:** PHP WASM 8.1.34 `-l` untuk 15 pattern PHP berubah: lulus.
  `PHP=8.1 EH_PHP=<php-wasm-cli> python .../tests/check-public-pages.py`:
  lulus, validasi struktur blok/JSON, tujuan header/footer dan anchor `/cms/`.
  `@wordpress/block-serialization-default-parser`: 29 template/part/pola,
  657 blok terbaca, tanpa markup bebas tak terduga. `python -m json.tool
  theme.json` dan `git diff --check` lulus. Pemeriksaan breakpoint 1024/640
  dilakukan secara statis, bukan di browser.
- **Masalah terbuka:** sandbox tidak memiliki instalasi WordPress lokal;
  `curl http://localhost/cms` gagal tersambung (HTTP 000). Salinan template/part
  di database atau slug yang telah terpakai dapat mengalahkan source baru. Dokumen
  arsitektur/blueprint memiliki TBD lama; sebagian registrasi plugin sudah ada di
  main meskipun handoff lama menulis Fase 2 berikutnya, dan tidak diuji di sesi ini.
- **Langkah berikutnya:** pengguna mengikuti `docs/PANDUAN_PRESENTASI.md`,
  memeriksa konflik slug, menyiapkan halaman dan melakukan checklist lokal;
  setelah presentasi selesaikan Fase 2 dan lanjutkan fitur berurutan. Jalankan
  `/resume-project` pada awal sesi berikutnya.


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
