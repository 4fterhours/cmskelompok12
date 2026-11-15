# Technical Architecture — Edukasi Hukum

> Semua nilai di bawah **terverifikasi** dari instalasi aktual kecuali yang
> ditandai TBD. Dokumen ini adalah acuan keputusan teknis.

## 1. Lingkungan (terverifikasi)

| Item | Nilai |
|---|---|
| Path proyek | `C:\Xampp\htdocs\cms` |
| URL | `http://localhost/cms` |
| WordPress | 7.1.4 (`wp-includes/version.php`) |
| PHP | 8.1.25 (`C:\Xampp\php\php.exe`) |
| Database | MariaDB 10.4.32 (XAMPP), DB `cms`, user `root` tanpa password, prefix `wp_` |
| Charset | utf8mb4 |
| Timezone situs | UTC+8 (setara WITA/Asia-Makassar) — diset via wp-admin (Fase 0) |
| WP_DEBUG | `false` (pengaktifan ditunda; butuh persetujuan spesifik; log rencana: `C:/logs/cms/wp-debug.log`) |
| Permalink | `/blog/%year%/%monthnum%/%day%/%postname%/` |
| Site name | "Edukasi Hukum" |
| User admin | `cms` (Administrator), 1 user total |

## 2. Tema

- **Tema aktif saat ini:** Variations (block theme FSE, v4.4.1, pihak ketiga —
  Tyler Moore). **Dilarang mengedit** tema ini.
- **Keputusan Fase 1:** tema kustom baru block theme FSE `edukasi-hukum`
  (text domain sama) dibuat; belum diaktifkan. Variations tetap tema aktif
  menurut handoff; verifikasi kondisi instalasi lokal sebelum pengujian.

## 3. Plugin

| Plugin | Status | Peran |
|---|---|---|
| All-in-One WP Migration | **Aktif** | Backup/restore — jangan diubah |
| Akismet | Nonaktif | Kandidat anti-spam komentar (aktifkan saat implementasi, dengan persetujuan) |
| Hello Dolly | Nonaktif | Tidak dipakai; kandidat dihapus (dengan persetujuan) |

**Plugin kustom:** `edukasi-hukum-core` tersedia di repository; tidak diaktifkan
dalam sesi ini. Fase 2 masih berjalan dan perlu uji lokal.
Tanggung jawab: registrasi CPT & taxonomy, meta box, form usulan kasus, shortcode
widget (polling/agenda), dan logika yang tidak boleh hilang saat ganti tema.
Prinsip: **logika data di plugin, presentasi di tema.**

Plugin pihak ketiga tambahan (polling, forum): **TBD** — lihat § 7.

## 4. Database

- Semua tabel core WP standar dengan prefix `wp_`.
- **Catatan anomali (TERSELESAIKAN Fase 0):** terdapat tabel multisite
  (`wp_blogs`, `wp_sitemeta`, `wp_blogmeta`, `wp_site`, `wp_signups`,
  `wp_registration_log`) padahal `MULTISITE` tidak didefinisikan di
  `wp-config.php`. **Keputusan pengguna (Fase 0): tabel dibiarkan utuh, tidak
  dihapus/diubah.** Situs terbukti berfungsi normal single-site.
- Data kustom disimpan via mekanisme WordPress (post meta, options, comment meta),
  **bukan** tabel baru, kecuali polling custom membutuhkan tabel sendiri
  (`wp_eh_poll_*`) — keputusan menyusul mekanisme polling (TBD).
- Dilarang DDL/DML langsung ke DB; semua lewat hook WordPress
  (`register_post_type`, `register_taxonomy`, activation hook, `dbDelta` jika perlu).

## 5. Custom Post Type & Taxonomy

Ringkasan (detail field: `docs/CONTENT_MODEL.md`):

| CPT | Slug | Public | Kegunaan |
|---|---|---|---|
| Kasus | `kasus` | ya | Bedah kasus |
| Artikel edukasi | `post` (bawaan) | ya | Belajar dari Kasus |
| Media edukasi | `media-edukasi` | ya | Galeri video/foto/infografis |
| Agenda | `agenda` | ya | Kegiatan/diskusi & agenda |
| Usulan kasus | `usulan-kasus` | **tidak** (admin-only) | Form kirim kasus |

| Taxonomy | Berlaku untuk | Hierarkis |
|---|---|---|
| `bidang_hukum` | kasus, post, usulan-kasus | ya |
| `topik` | post | ya |
| `jenis_media` | media-edukasi | tidak |
| `status_kasus` | kasus | tidak |

Registrasi via plugin kustom, prefix `eh_core_`. Semua taxonomy menggunakan
`with_front = false`: `bidang-hukum`, `topik`, `jenis-media`, `status-kasus`;
CPT publik memakai `/kasus/`, `/media-edukasi/`, `/agenda/`, relatif terhadap
URL instalasi (`/cms/` lokal), tanpa awalan permalink `/blog/`. Usulan tidak
memiliki rewrite publik. Slug dapat berbenturan dengan halaman demo; data lokal
belum diperiksa dan uji konflik wajib dilakukan tanpa menghapus konten.

Saat aktivasi WordPress menambahkan capability `eh_usulan_items` khusus kepada
Administrator dan Editor dan melakukan flush rewrite; deaktivasi melepas
registrasi dari memori sebelum flush. Capabilities dan konten tetap tersimpan
setelah deaktivasi; aktivasi/deaktivasi mengubah opsi WordPress dan rewrite,
sehingga lakukan hanya dengan persetujuan serta backup. Akses baca item dan
route REST usulan memerlukan `edit_eh_usulan_items`; capability terpisah juga
melindungi CRUD admin. Role/capability kustom yang diberi hak ini atau plugin
lain dapat memengaruhi privasi dan harus diaudit. Taxonomy bidang hukum bersifat
publik; hanya gunakan nama term umum. Hitungan term hanya menghitung `post` dan
`kasus` terbit, bukan usulan. Lampiran media standar tidak otomatis privat.

## 6. Aset & Performa

- CSS/JS di-enqueue via `wp_enqueue_style/script`, versi file untuk cache-busting.
- Vanilla JS, tanpa framework; `defer` untuk script non-kritis.
- Gambar: gunakan ukuran thumbnail WP + `loading="lazy"`.
- Target: tanpa PHP notice/warning; halaman utama < 1s di localhost.

## 7. Integrasi Fitur (keputusan TBD)

| Fitur | Opsi | Status |
|---|---|---|
| Polling | (a) plugin pihak ketiga, (b) custom di plugin kustom + tabel sendiri | **Diputuskan Fase 0: (b) custom** — tabel `wp_eh_poll_*` via `dbDelta`, detail di Fase 6 |
| Forum diskusi | (a) komentar native per topik, (b) plugin forum (mis. bbPress) | **Diputuskan Fase 0: (a) komentar native** + moderasi & tata tertib |
| Email form | mail() XAMPP umumnya tak terkonfigurasi; opsi: simpan ke DB + notifikasi admin, atau SMTP lokal | **Diputuskan Fase 0: simpan ke DB + notifikasi admin** (implementasi Fase 5) |
| Video hosting | YouTube/Vimeo embed vs self-host | TBD |
| SEO | plugin SEO (mis. Yoast/Rank Math) vs manual | TBD |

### Demonstrasi polling lokal sementara

Atas persetujuan pengguna, tema menyediakan polling lokal pada halaman Diskusi &
Agenda memakai JavaScript vanilla dan `localStorage` untuk satu pilihan di browser.
Script hanya di-enqueue pada halaman publik terkait, bukan editor. Penyimpanan
ini tidak dikirim ke server, tidak menghasilkan statistik global, dan dapat
hilang atau dimanipulasi; ia bukan mekanisme anti-double-vote produksi. Keputusan
Fase 6 untuk polling global di plugin kustom tetap berlaku dan belum selesai.

## 8. Keamanan & Backup

- Semua input di-sanitize, output di-escape, query pakai `$wpdb->prepare()`.
- Nonce di semua form; capability check di semua aksi admin.
- `usulan-kasus` tidak pernah public-queryable; hanya editor/admin.
- Rate limit sederhana form kirim kasus (honeypot + throttle opsi waktu).
- **Backup ganda** (prosedur Fase 0, terverifikasi): Layer 1 `.wpress` AI1WM +
  Layer 2 `mysqldump` + salin `wp-content` + salinan privat `wp-config.php`/
  `.htaccess` → disimpan **di luar webroot** (`C:\backup-edukasi-hukum\`),
  tidak pernah masuk Git. Uji restore wajib di lingkungan scratch terpisah
  (folder + DB khusus), dibersihkan setelah verifikasi.

## Pengecualian terbatas: pertanyaan privat

Plugin mendaftarkan `eh_pertanyaan` dan handler admin-post dengan nonce, validasi,
honeypot, transient throttle berbasis HMAC IP 60 detik dan redirect 303. Pesan
sukses memerlukan token acak sekali pakai, dibuat setelah penyimpanan, yang hash
dan masa berlakunya disimpan sebagai option (hapus atomik, pembersihan WP-Cron); tema
merender shortcode form dan fallback saat plugin nonaktif. Filter khusus
`render_block_core/shortcode` merender hanya blok dengan isi tepat
`[eh_question_form]` agar pattern dalam template FSE berfungsi tanpa menjalankan
shortcode lain secara global. CPT tidak publik/REST,
hak kelola dibatasi Admin/Editor, status publik dicegah. Tidak menggunakan CPT
`usulan-kasus` maupun perubahan PR #1. Ini tidak menggantikan forum native atau
rencana form kasus dan polling produksi. Cache, retensi transient/log dan batas
mitigasi dijelaskan dalam `PANDUAN_PERTANYAAN.md`; render frontend dan POST
diuji pada WordPress sementara terisolasi, bukan instalasi XAMPP pengguna.

## Artikel edukasi standar WordPress (PR #7)

Artikel edukasi publik menggunakan tipe konten bawaan `post` (bukan CPT atau
storage tambahan). Pattern beranda `patterns/belajar.php` menampilkan tiga post
terbit terbaru; pattern halaman Belajar dari Kasus
`patterns/halaman-belajar-dari-kasus.php` menampilkan sembilan post per halaman
beserta navigasi pagination. Keduanya memakai Query Loop native dengan urutan
tanggal menurun, kategori, judul/permalink, tanggal, ringkasan, tautan baca
selengkapnya, dan featured image yang hanya tampil saat post memilikinya.
Konten edukasi statis yang telah ada tetap dipertahankan. WordPress Query Loop
publik mengikuti visibilitas post publik; draft, pending, private, dan trash
tidak dimasukkan untuk pengunjung umum. Template `single.html` menjadi tujuan
permalink standar. Pembuatan/penerbitan post baru melalui editor WordPress
langsung memasukkannya ke Query Loop tanpa perubahan tema.

Checklist statis integrasi ada di
`wp-content/themes/edukasi-hukum/tests/test-dynamic-posts.py`. Opsi HTTP-nya
dapat memeriksa tampilan post terbit pada situs lokal dengan `--expect-title`
dan judul non-publik opsional `--hidden-title`; uji pembuatan post dan tampilan
sebenarnya di XAMPP tetap perlu dilakukan sebelum PR #7 di-merge.

## Formulir Kirim Kasus (PR #6)

Formulir publik menyimpan usulan ke CPT `usulan-kasus` yang sudah ada
(tidak ada penyimpanan kedua). CPT diperketat: tidak publik/queryable/REST,
kapabilitas `eh_manage_case_submissions` khusus Admin/Editor, dan
publish/future dicegah sehingga "Disetujui untuk Penyuntingan" tidak
memublikasikan. Handler di `includes/kirim-kasus.php` memakai nonce,
validasi server-side, sanitasi, honeypot, throttle transient HMAC IP 60
detik dan redirect 303; pesan sukses memerlukan token acak sekali pakai
seperti formulir pertanyaan. Status moderasi dan catatan internal disimpan
sebagai meta; bidang hukum disimpan sebagai meta dan term taxonomy
`bidang_hukum`. Tema merender shortcode `[eh_case_form]` dengan fallback
saat plugin nonaktif; filter `render_block_core/shortcode` hanya menangani
blok dengan isi tepat shortcode formulir. Detail, batas dan checklist ada
di `docs/PANDUAN_KIRIM_KASUS.md`; render frontend dan POST diuji pada
WordPress sementara terisolasi, bukan instalasi XAMPP pengguna.

## Dashboard Admin/CMS (PR #7)

`includes/admin-dashboard.php` menambahkan menu **Edukasi Hukum** untuk
Administrator/Editor. Dashboard menghitung konten melalui API post count
WordPress dan pertanyaan/usulan pending melalui post type privat yang sudah
ada. Menu artikel menunjuk ke `post` standar; menu CPT kasus, media, agenda,
pertanyaan, dan usulan hanya dipindahkan sebagai submenu tanpa mengubah CPT,
taxonomy, storage, atau alur moderasi. Kapabilitas dashboard khusus
`eh_view_editorial_dashboard` dibatasi dengan `map_meta_cap`; kedua CPT privat
tetap memakai gate masing-masing yang telah ada. `assets/css/admin-dashboard.css`
dimuat hanya pada layar dashboard; list table menggunakan editor dan taxonomy
native WordPress ditambah kolom status/filter yang relevan. Panduan akses,
perhitungan, moderasi, XAMPP dan uji lokal: `docs/PANDUAN_DASHBOARD_ADMIN.md`.
Tidak ada fase roadmap atau fitur produksi lain yang ditandai selesai/diubah.
