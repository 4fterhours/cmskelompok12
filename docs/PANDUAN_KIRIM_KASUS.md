# Formulir Kirim Kasus

Fitur ini memakai CPT `usulan-kasus` yang sudah ada di plugin
`edukasi-hukum-core`; tidak ada penyimpanan kedua. Pengecualian urutan roadmap
telah disetujui pengguna; status fase tidak berubah dan fitur lain tidak
dimulai. PR #1 tidak dipakai. Render frontend, pengiriman, peran dan
anti-publikasi diuji di WordPress sementara terisolasi; XAMPP, akses per peran
dengan akun nyata dan tampilan browser **masih perlu diuji lokal**.

## Audit CPT sebelum perubahan

Konfigurasi lama `usulan-kasus` belum aman untuk kiriman publik: REST aktif
(`show_in_rest = true`), kapabilitas memakai `post` standar (Author dapat
membuat/mengedit konten sendiri), dan dukungan `author`/`custom-fields`/
`revisions` tidak diperlukan. PR ini memperketat konfigurasi yang sama:
tidak publik, tidak queryable, tidak di pencarian/REST, kapabilitas khusus
`eh_manage_case_submissions` yang hanya diberikan kepada Administrator dan
Editor, serta penolakan status publish/future. Entri lama yang mungkin sudah
ada tidak diubah atau dihapus; periksa di dashboard lokal sebelum memakai
fitur.

## Aktivasi lokal

1. Cadangkan situs dan database. Pastikan file PR ini tersedia di
   `C:\Xampp\htdocs\cms\wp-content\plugins\edukasi-hukum-core\` dan
   `...\themes\edukasi-hukum\`. Plugin dan tema tidak diaktifkan otomatis.
2. Aktifkan **Edukasi Hukum Core** di **Plugins → Installed Plugins** dan tema
   **Edukasi Hukum** bila dikehendaki. Tidak perlu mengubah `wp-config.php`,
   `.htaccess`, atau database secara manual.
3. Pastikan halaman Kontak & Kirim Kasus yang sudah ada diterbitkan dan
   memakai template **Presentasi — Kontak dan Kirim Kasus**. Jangan membuat
   duplikat atau mengganti konten tanpa memeriksa slug/template. Template/
   pola yang tersimpan di database dapat mengalahkan file; periksa
   terlebih dahulu, jangan reset kustomisasi tanpa backup/izin.
4. Filter tema merender blok `core/shortcode` yang isinya tepat
   `[eh_case_form]` saat pattern dipanggil oleh template FSE; shortcode
   lainnya tidak dijalankan oleh filter ini. Jika plugin tidak aktif, pesan
   "Formulir kirim kasus belum tersedia" menggantikan formulir.
5. Kecualikan URL halaman ini **dan query string-nya** dari seluruh full-page
   cache/CDN/proxy. Kode mengirim header no-cache dan `DONOTCACHEPAGE`,
   tetapi cache di depan WordPress bisa menjawab sebelum kode berjalan.
   Bersihkan cache sesuai prosedur situs.

## Formulir dan privasi

- Field: nama (opsional), email kontak (opsional), judul kasus (wajib),
  bidang hukum (wajib: Pidana, Perdata, ITE, Konsumen, Ketenagakerjaan),
  kronologi singkat (wajib, maks. 5.000 karakter), dan persetujuan
  pemrosesan informasi (wajib, meta `eh_setuju_pengolahan`). Tidak ada unggah
  lampiran pada versi pertama. Checkbox menyatakan pemrosesan informasi untuk
  peninjauan, moderasi, dan komunikasi terkait usulan bila diperlukan.
- Nama dan email hanya digunakan untuk komunikasi terkait usulan dan hanya
  bila diperlukan untuk tindak lanjut. Formulir tidak meminta nomor
  identitas, alamat rumah, atau data sensitif lain; pengunjung diminta tidak
  mencantumkan data pribadi pihak lain.
- Pengiriman bukan konsultasi hukum dan tidak menjamin publikasi. Persetujuan
  pengiriman hanya mencakup pemrosesan informasi untuk peninjauan, moderasi,
  dan komunikasi terkait usulan bila diperlukan; persetujuan ini bukan izin
  atau persetujuan publikasi. Jika usulan kelak dipertimbangkan untuk
  dipublikasikan, diperlukan proses persetujuan publikasi yang terpisah.
  Identitas dan informasi sensitif harus disamarkan sebelum materi
  dipublikasikan.
- Plugin tidak menyimpan IP bersama usulan. Throttle memakai HMAC IP
  `REMOTE_ADDR` bersalt WordPress sebagai kunci transient selama 60 detik;
  pengguna pada NAT yang sama berbagi batas. Transient kedaluwarsa secara
  logis, namun database/object cache dan backup dapat menyimpan nilai
  kedaluwarsa sampai pembersihan; log server/proxy di luar fitur ini mungkin
  tetap merekam IP. Nonce anonim bukan autentikasi atau anti-spam; honeypot
  dan transient hanyalah mitigasi sederhana dan tidak atomik, bukan
  pencegahan spam yang mutlak. Throttle dapat terlewati oleh permintaan
  bersamaan atau terdistribusi, dan bukan pengganti layanan anti-abuse khusus.
- Tidak ada isi usulan di URL atau pesan; setelah POST respons 303 kembali
  ke halaman. Sukses memerlukan token acak 256-bit yang dibuat setelah
  penyimpanan berhasil; server menyimpan hanya hash token dan batas waktunya
  (10 menit) dalam option tanpa autoload, dihapus atomik saat dipakai, dan
  dibersihkan WP-Cron. `?eh_case_status=success` tanpa token tidak
  menghasilkan pesan sukses. Jangan membagikan URL konfirmasi.

## Pengelolaan di dashboard

- **Usulan Kasus → Semua Usulan Kasus**: entri baru berstatus **Pending**
  dengan judul dari pengunjung; kolom Bidang Hukum, Status Moderasi dan
  Tanggal Pengiriman ditampilkan. Buka entri untuk membaca kronologi dan
  data kontak.
- Meta box **Moderasi Usulan**: ubah status menjadi Menunggu Moderasi,
  Perlu Revisi, Ditolak, atau Disetujui untuk Penyuntingan, dan tambahkan
  catatan internal yang tidak terlihat publik. Status "Disetujui untuk
  Penyuntingan" **tidak** mempublikasikan usulan; status post tetap
  non-publik dan upaya menerbitkan/menjadwalkan dikembalikan ke pending.
  Entri dapat dipindah ke Trash/dihapus permanen seperti biasa.
- Hanya Administrator dan Editor yang dapat membaca, mengedit, menghapus,
  atau memoderasi. Author, Contributor, Subscriber dan pengunjung tidak
  semestinya bisa mengakses isi usulan melalui menu, URL langsung,
  pencarian, feed, atau REST API.

## Verifikasi render frontend di XAMPP

Perbarui file tema dan plugin dari PR, lalu kunjungi **halaman frontend**
Kontak & Kirim Kasus yang sudah ada, bukan hanya preview editor. Lihat
sumber/Inspect: teks `[eh_case_form]` tidak boleh muncul dan saat plugin
aktif harus ada `<form class="eh-case-form" ...>` dengan field nama, email,
judul, bidang, kronologi, persetujuan, nonce dan `eh_website`, tanpa input
file. Nonaktifkan plugin sementara melalui **Plugins**, muat ulang, dan
pastikan pesan "Formulir kirim kasus belum tersedia" muncul tanpa form atau
shortcode mentah. Aktifkan kembali plugin setelahnya. Jika situs tidak boleh
mengalami downtime, lakukan pada salinan lokal/staging saja. Jangan ubah isi
halaman atau reset template yang tersimpan di database.

Pemeriksaan HTTP read-only opsional (Python 3, URL sesuaikan halaman aktual):

```text
python wp-content/themes/edukasi-hukum/tests/test-fse-case-frontend.py http://localhost/cms/kontak-kirim-kasus/ --expect active
# Setelah plugin dinonaktifkan sementara:
python wp-content/themes/edukasi-hukum/tests/test-fse-case-frontend.py http://localhost/cms/kontak-kirim-kasus/ --expect inactive
```

## Hasil pengujian terisolasi (sandbox)

Pada WordPress 6.8.3 sementara (Playground, SQLite; respons PHP 8.3.36),
bukan instalasi XAMPP pengguna:

- Frontend template `page-kontak-kirim-kasus.html` dengan plugin aktif
  menghasilkan satu `.eh-case-form` lengkap tanpa shortcode mentah; dengan
  plugin nonaktif menghasilkan fallback tanpa form atau shortcode mentah.
- POST HTTP: nonce salah, honeypot terisi, judul kosong, kronologi kosong,
  bidang tidak valid, email tidak valid, persetujuan kosong dan input
  terlalu panjang ditolak tanpa penyimpanan; pengiriman valid menghasilkan
  redirect 303 dan token sekali pakai; replay token dan status palsu
  ditolak; pengiriman kedua dalam 60 detik terkena throttle.
- Penyimpanan: tepat satu entri `usulan-kasus` pending dengan meta bidang
  (Perdata), status moderasi `menunggu`, dan term taxonomy `bidang_hukum`
  yang dibuat/diisi otomatis. Upaya `wp_update_post` ke publish tetap
  pending.
- Peran (akun uji yang dibuat di situs disposable): Editor dapat mengelola
  dan mengedit entri; Author, Contributor dan Subscriber tidak dapat.
- REST: `/wp-json/wp/v2/usulan-kasus` mengembalikan 404 dan tipe
  `usulan-kasus` tidak terdaftar di `/wp-json/wp/v2/types`; tampilan tunggal
  tidak mengekspos isi.
- Bug yang ditemukan dan diperbaiki selama pengujian: `sanitize_email()`
  WordPress mengembalikan string kosong untuk alamat tidak valid, sehingga
  email tidak valid sempat lolos sebagai "opsional kosong". Handler kini
  menolak nilai mentah non-kosong yang tersanitasi menjadi kosong.

Tes terisolasi (PHP 8+): `php
wp-content/plugins/edukasi-hukum-core/tests/test-kirim-kasus.php` dan `php
wp-content/themes/edukasi-hukum/tests/test-case-form.php`, ditambah tes
pertanyaan PR #5 dan `check-public-pages.py`. Stub hanya memeriksa logika,
bukan WP, database, jaringan, akses peran nyata atau browser. Tes Kirim Kasus
juga memeriksa bahwa persetujuan disimpan hanya di `eh_setuju_pengolahan`
dan tidak membuat metadata izin publikasi. Tes tersebut mensimulasikan
kegagalan tulis setiap metadata penting (termasuk nilai opsional kosong),
memeriksa tidak ada receipt sukses dan usulan parsial dihapus; simulasi
kegagalan penghapusan memastikan entri tetap pending privat serta dicatat
berdasarkan ID saja untuk ditindaklanjuti administrator.

## Checklist uji XAMPP (gunakan teks contoh tanpa data pribadi)

Lakukan di browser tamu/private window dan akun uji Admin, Editor, Author,
Contributor dan Subscriber, di situs lokal, bukan data nyata. Tunggu 60
detik antara pengiriman valid dari jaringan yang sama. Untuk uji server,
gunakan DevTools untuk mengirim ulang POST (Edit and Resend) atau skrip
HTTP lokal dengan nonce valid dari halaman. Jangan ubah DB secara manual.

- [ ] Plugin nonaktif: fallback tanpa form; aktif: form lengkap dan nonce
      tersedia; halaman benar di subdirektori `/cms/`. Tidak ada warning
      PHP. Uji keyboard serta 375, 768 dan 1280 px. Aktifkan plugin kembali
      setelah uji fallback.
- [ ] Kirim judul kosong atau kronologi kosong dengan POST: pesan wajib
      diisi, tidak ada entri. Kirim bidang di luar daftar: pesan bidang
      tidak valid. Kirim email `bukan-email`: pesan format email tidak
      valid. Kirim kronologi 5.001 karakter: pesan batas. Tanpa persetujuan:
      pesan persetujuan wajib.
- [ ] Kirim nonce yang diubah atau honeypot terisi: gagal, tidak ada entri.
- [ ] Kirim usulan valid; cek konfirmasi dan respons 303, refresh tidak
      menghasilkan entri kedua atau mengulangi pesan sukses. Buka URL
      `?eh_case_status=success` tanpa token: pesan sukses tidak muncul.
      Muat ulang URL konfirmasi: token yang telah digunakan tidak lagi
      menampilkan sukses. Cek entri **Pending** di dashboard; bidang,
      tanggal dan status moderasi benar; tidak ada metadata IP dari fitur.
- [ ] Kirim usulan valid lain dalam satu menit dari jaringan yang sama:
      pesan batas, tidak ada entri baru; setelah satu menit dapat mengirim
      lagi.
- [ ] Admin dan Editor dapat membaca, mengubah status moderasi (termasuk
      Disetujui untuk Penyuntingan tanpa mempublikasikan), menambah catatan
      internal, memindah ke Trash dan menghapus entri uji. Uji bahwa upaya
      menerbitkan/menjadwalkan tidak menghasilkan entri published.
- [ ] Sebagai tamu, Author, Contributor dan Subscriber, uji menu, URL edit
      langsung dengan ID entri, URL frontend
      `?p=ID&post_type=usulan-kasus`, pencarian dan feed: isi tidak dapat
      dibaca. Cek `/cms/wp-json/wp/v2/types` serta endpoint
      `/cms/wp-json/wp/v2/usulan-kasus` tanpa login: tipe/daftar tidak
      tersedia. Uji juga setelah plugin dinonaktifkan dan diaktifkan
      kembali; entri harus tetap tidak terbaca publik.
- [ ] Cek formulir tidak meminta lampiran, nomor identitas, alamat rumah,
      atau data sensitif lain; pesan kesalahan tidak menampilkan isi
      kiriman. Jika halaman atau pesan cache bermasalah, selesaikan
      pengecualian cache dan ulangi pengujian.
