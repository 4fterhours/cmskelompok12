# Panduan Dashboard Admin/CMS Edukasi Hukum

PR #7 menyusun ulang navigasi pengelolaan di wp-admin dan menambahkan ringkasan
konten. Implementasi memakai post type, taxonomy, editor, dan moderasi yang
sudah tersedia. Tidak ada CPT, tabel, atau penyimpanan baru; status fase roadmap
dan rencana fitur produksi tidak diubah.

## Akses dan navigasi

1. Aktifkan plugin **Edukasi Hukum Core** melalui **Plugins → Installed Plugins**.
2. Masuk sebagai **Administrator** atau **Editor**. Menu **Edukasi Hukum** berisi:
   - **Ringkasan** — enam angka dari data WordPress dan tautan ke daftar terkait.
   - **Artikel Edukasi** — daftar `post` WordPress standar; tidak membuat CPT artikel.
   - **Bedah Kasus** — CPT `kasus`.
   - **Media Edukasi** — CPT `media-edukasi`.
   - **Agenda Kegiatan** — CPT `agenda`.
   - **Pertanyaan Pengunjung** — CPT privat `eh_pertanyaan`.
   - **Usulan Kasus** — CPT privat `usulan-kasus`.
3. Klik judul daftar untuk mengedit; gunakan **Tambah Baru** yang tersedia oleh
   editor native WordPress untuk membuat konten. Pengelolaan kategori, bidang,
   jenis media, status kasus dan metadata tetap memakai UI WordPress yang sudah ada.

Menu dashboard memakai kapabilitas `eh_view_editorial_dashboard` yang dipetakan
hanya kepada role Administrator dan Editor; tidak memakai `manage_options` sebagai
satu-satunya gate. Pertanyaan dan usulan tetap dilindungi kapabilitas khusus yang
sudah ada. Author, Contributor, Subscriber dan tamu tidak dapat membuka daftar
atau detail privat tersebut. Kapabilitas konten publik lainnya tetap mengikuti
WordPress dan CPT masing-masing.

## Memahami hitungan

- **Artikel Edukasi**, **Bedah Kasus**, **Media Edukasi**, dan **Agenda Kegiatan**
  dihitung melalui `wp_count_posts()` atas post type masing-masing. Status sampah,
  inherit dan auto-draft tidak dihitung; status konten tersimpan lain termasuk
  draft dihitung. Hasil mengikuti konten yang boleh dibaca pengguna aktif.
- **Pertanyaan Menunggu Pemeriksaan** adalah jumlah pertanyaan privat dengan
  post status `pending`.
- **Usulan Kasus Menunggu Moderasi** adalah jumlah `usulan-kasus` berstatus post
  `pending` dengan metadata moderasi `eh_status_moderasi=menunggu`.
- Semua angka diambil saat halaman ringkasan dimuat, bukan angka statis. Kartu
  dapat diklik untuk membuka daftar pengelolaan. Total artikel memakai seluruh
  post standar yang sesuai definisi di atas, tidak hanya satu kategori tertentu.

## Daftar, bidang, dan status

Kolom judul dan tanggal bawaan WordPress dipertahankan. Artikel, kasus, media,
dan agenda menampilkan kolom **Status Konten**. Taxonomy yang telah terpasang
menampilkan kolom kategori/bidang/jenis media bawaan. Filter daftar memakai
status konten; filter taxonomy hanya muncul bila taxonomy memang terpasang pada
tipe konten tersebut. Usulan kasus memiliki filter bidang hukum dan status
moderasi. Pertanyaan memperlihatkan **Status Pemeriksaan** dan dapat difilter
berdasarkan status WordPress (utamanya Menunggu Pemeriksaan).

## Moderasi dan privasi

- Pertanyaan pengunjung tetap di CPT privat `eh_pertanyaan`, post status awal
  `pending`, tidak tersedia di REST/pencarian publik, dan publish/future tetap
  dicegah. Tidak ada fitur publikasi otomatis atau alat baru yang menampilkan
  isi pertanyaan.
- Usulan kasus tetap di CPT privat `usulan-kasus`. Pada layar edit, gunakan
  meta box **Moderasi Usulan** untuk memilih **Menunggu Moderasi**, **Perlu Revisi**,
  **Ditolak**, atau **Disetujui untuk Penyuntingan**, dan mengisi catatan internal.
  Catatan internal tetap meta privat admin, bukan kolom publik.
- **Disetujui untuk Penyuntingan** hanya status moderasi. Post tetap non-publik;
  pengaman CPT tetap menolak status publish/future. Tidak dibuat alur publikasi baru.

## Uji lokal XAMPP

Lakukan di salinan/staging lokal yang aman. Jangan mengubah database manual atau
menghapus/mengedit konten demo yang sudah ada. Buat akun uji berperan Administrator,
Editor, Author, Contributor dan Subscriber melalui wp-admin bila diperlukan.

1. Buat backup lokal; pasang versi PR #7 pada direktori plugin kustom dan aktifkan
   **Edukasi Hukum Core**. Tidak ada migrasi skema atau rewrite flush baru.
2. Buka `http://localhost/cms/wp-admin/` sebagai Administrator dan Editor.
   Pastikan menu Edukasi Hukum dan keenam kartu tampil. Cocokkan angka dengan tab
   daftar post WordPress dan status pending yang terlihat di daftar privat.
3. Klik setiap kartu/menu dan pastikan URL menuju list yang sesuai; pada Artikel
   Edukasi buat/edit satu draft contoh melalui editor native, lalu pastikan kolom
   status dan bidang hukum dapat dipakai. Hapus draft uji hanya melalui UI WordPress
   bila memang dibuat khusus untuk uji.
4. Uji daftar kasus, media dan agenda: buka/edit melalui UI native, periksa tanggal,
   status, dan kolom taxonomy yang tersedia. Terapkan filter bidang/jenis dan status.
5. Uji pertanyaan dan usulan dengan teks uji non-sensitif. Pastikan status pertanyaan
   terlihat, daftar usulan bisa difilter bidang/status moderasi, dan catatan internal
   hanya ada pada editor usulan privat.
6. Pilih **Disetujui untuk Penyuntingan** lalu simpan usulan. Pastikan post tetap
   `pending`/privat, tidak muncul di halaman publik, pencarian atau REST. Pastikan
   Author, Contributor dan Subscriber mendapat penolakan saat membuka URL admin
   langsung maupun menu daftar pertanyaan/usulan.
7. Uji layout admin pada lebar 375 px, 768 px dan 1280 px. CSS plugin mengatur grid
   kartu 1/2/3 kolom sesuai ukuran; sidebar dan tabel mengikuti perilaku responsif
   bawaan wp-admin.

## Tes terisolasi di repository

Tes dashboard menggunakan stub API WordPress; ini bukan pengganti uji XAMPP:

```text
php wp-content/plugins/edukasi-hukum-core/tests/test-admin-dashboard.php
php wp-content/plugins/edukasi-hukum-core/tests/test-pertanyaan.php
php wp-content/plugins/edukasi-hukum-core/tests/test-kirim-kasus.php
```
