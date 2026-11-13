# Formulir pertanyaan Diskusi & Agenda

Fitur ini dibuat sebagai pengecualian terbatas yang disetujui pengguna; bukan
forum komentar, bukan form kirim kasus, dan tidak mengubah rencana polling global
atau status fase roadmap. PR #1 tidak diperlukan. Render frontend dan pengiriman
diuji di WordPress sementara terisolasi; XAMPP, akses per peran dan tampilan
browser **masih perlu diuji lokal**.

## Aktivasi lokal

1. Cadangkan situs dan database menggunakan prosedur biasa. Pastikan file PR ini
   tersedia di `C:\Xampp\htdocs\cms\wp-content\plugins\edukasi-hukum-core\`
   dan `...\themes\edukasi-hukum\`. Plugin dan tema tidak diaktifkan otomatis.
2. Di `http://localhost/cms/wp-admin/`, buka **Plugins → Installed Plugins**,
   lalu aktifkan **Edukasi Hukum Core**. Tidak perlu mengubah `wp-config.php`,
   `.htaccess`, atau database secara manual. Aktivasi plugin menggunakan hook
   rewrite yang sudah ada; pastikan izin file seperti konfigurasi WordPress biasa.
3. Gunakan tema **Edukasi Hukum** (aktifkan sendiri lewat **Appearance → Themes**
   jika memang dikehendaki). Pastikan halaman Diskusi & Agenda yang sudah ada
   diterbitkan dan memakai template **Presentasi — Diskusi dan Agenda**. Jangan
   membuat duplikat atau mengganti konten tanpa memeriksa slug/template. Jika
   Site Editor menyimpan template/pola lama di database, file baru mungkin tidak
   tampil; periksa terlebih dahulu, jangan reset kustomisasi tanpa backup/izin.
   Filter tema merender blok `core/shortcode` yang isinya tepat
   `[eh_question_form]` saat pattern dipanggil oleh template FSE; shortcode
   lainnya tidak dijalankan oleh filter ini.
4. Buka halaman dan bagian **Punya pertanyaan?**. Jika plugin tidak aktif, pesan
   tidak tersedia menggantikan formulir. Formulir usulan kasus tetap nonaktif.
5. Kecualikan URL halaman ini **dan query string-nya** dari seluruh full-page
   cache/CDN/proxy. Kode mengirim header no-cache dan `DONOTCACHEPAGE`, tetapi
   cache di depan WordPress bisa menjawab sebelum kode berjalan. Nonce tamu yang
   di-cache bisa kedaluwarsa, dan pesan status bisa tertukar antar pengunjung.
   Bersihkan cache sesuai prosedur situs. Uji lagi setelah perubahan cache.

## Pengelolaan dan privasi

- Dashboard **Pertanyaan → Semua Pertanyaan**: entri baru ada di **Pending**
  dengan judul generik; buka untuk membaca/mengubahnya. Admin atau Editor dapat
  mengedit, menyimpan sebagai draft/pending dan memindahkan ke Trash/menghapus
  permanen. Tidak ada alur publikasi: tipe data tidak public-queryable, tidak
  masuk pencarian dan tidak terdaftar di REST; status publish/future ditolak
  atau dikembalikan ke pending. Tidak tersedia tanggapan/notifikasi otomatis.
- `eh_pertanyaan` terpisah dari `usulan-kasus`. Kapabilitasnya hanya diberikan
  kepada peran Administrator atau Editor yang memiliki `edit_others_posts`.
  Akun Author, Contributor, Subscriber, dan pengunjung tidak semestinya bisa
  membaca atau mengelola entri; uji di instalasi aktual dan dengan plugin lain.
- Formulir tidak meminta identitas; minta pengunjung tidak memasukkan data
  pribadi dalam teks. Isi pertanyaan tetap dapat mengandung data pribadi bila
  diketik pengunjung: batasi akses/retensi, hapus sesuai kebijakan situs, lindungi
  backup dan pengaturan log. Administrasi, server, database, dan plugin lain yang
  memiliki akses istimewa tetap dapat mengakses database; jangan anggap terenkripsi.
- Plugin tidak menyimpan IP di entri. Throttle memakai HMAC IP `REMOTE_ADDR`
  bersalt WordPress sebagai kunci transient selama 60 detik; pengguna pada NAT
  yang sama berbagi batas. Transient kedaluwarsa secara logis, namun database
  atau object cache dan backup dapat menyimpan nilai kedaluwarsa sampai pembersihan;
  log server/proxy di luar fitur ini mungkin tetap merekam IP. Nonce anonim bukan
  autentikasi atau anti-spam, honeypot dan transient hanyalah mitigasi sederhana;
  transient tidak atomik dan batas bisa dilewati pada permintaan serentak, IP
  berubah, cache flush, atau banyak sumber. Konfigurasi proxy dapat membuat
  `REMOTE_ADDR` adalah IP proxy sehingga semua pengguna berbagi batas. Sebelum
  produksi tentukan proteksi dan retensi sesuai infrastruktur/kebijakan privasi.
- Tidak ada teks pertanyaan di URL atau pesan; setelah POST respons 303 kembali
  ke halaman. Input yang gagal tidak dipulihkan demi menghindari pemantulan teks;
  simpan sendiri teks nonpribadi jika ingin mengulang. Pesan status pada URL
  tidak memantulkan isi pertanyaan atau data pribadi. Sukses memerlukan token
  acak 256-bit yang dibuat setelah `wp_insert_post` berhasil; server menyimpan
  hanya hash token dan batas waktunya dalam option tanpa autoload. Penggunaan
  menghapus option secara atomik; token berlaku 10 menit dan tidak dapat dipakai
  ulang. WP-Cron menghapus token yang tidak dipakai setelah kedaluwarsa; jika
  cron tidak berjalan, pembersihan fisiknya tertunda meskipun token tetap tidak
  berlaku. Redirect mengandung token pembawa yang bisa muncul di riwayat atau
  log URL: jangan membagikan URL tersebut. Jika token gagal dibuat, pertanyaan
  mungkin sudah tersimpan dan pesan meminta agar tidak langsung mengirim ulang.
  Konfirmasi bukan pengganti pemeriksaan dashboard.

## Verifikasi render frontend di XAMPP

Perbarui file tema dan plugin dari PR, lalu kunjungi **halaman frontend** Diskusi
& Agenda yang sudah ada, bukan hanya preview editor atau `the_content`. Lihat
sumber/Inspect: teks `[eh_question_form]` tidak boleh muncul dan saat plugin
aktif harus ada `<form class="eh-question-form" ...>` dengan input nonce dan
`eh_website`. Nonaktifkan plugin sementara melalui **Plugins**, muat ulang,
dan pastikan pesan "Formulir pertanyaan belum tersedia" muncul tanpa form atau
shortcode mentah. Aktifkan kembali plugin setelahnya. Jika situs tidak boleh
mengalami downtime, lakukan pada salinan lokal/staging saja. Jangan ubah isi
halaman atau reset template yang tersimpan di database.

Pemeriksaan HTTP read-only opsional (Python 3, URL sesuaikan halaman aktual):

```text
python wp-content/themes/edukasi-hukum/tests/test-fse-frontend.py http://localhost/cms/diskusi-agenda/ --expect active
# Setelah plugin dinonaktifkan sementara:
python wp-content/themes/edukasi-hukum/tests/test-fse-frontend.py http://localhost/cms/diskusi-agenda/ --expect inactive
```

Pada sandbox terisolasi, frontend WordPress 6.8.3 (Playground, SQLite; respons
PHP 8.3.36) menghasilkan form dan nonce saat plugin aktif, serta fallback saat
nonaktif; keduanya tanpa shortcode mentah. POST HTTP terpisah lulus untuk nonce
salah, honeypot, kosong, panjang, penyimpanan pending, redirect dan token sekali
pakai. Ini bukan uji instalasi XAMPP atau browser visual pengguna.

## Checklist uji XAMPP (gunakan teks contoh tanpa data pribadi)

Lakukan di browser tamu/private window dan akun uji Admin, Editor, Author dan
Subscriber, di situs lokal, bukan data nyata. Tunggu 60 detik antara pengiriman
valid dari jaringan yang sama. Form HTML memblokir sebagian input sebelum server;
untuk uji server, gunakan DevTools untuk mengirim ulang POST (Edit and Resend),
atau skrip HTTP lokal dengan nonce valid dari halaman. Jangan ubah DB secara manual.

- [ ] Plugin nonaktif: fallback tanpa form; aktif: form dan nonce tersedia; halaman
      benar di subdirektori `/cms/`. Tidak ada warning PHP. Uji keyboard serta
      375, 768 dan 1280 px. Aktifkan plugin kembali setelah uji fallback.
- [ ] Kirim kosong/spasi atau hanya tag HTML dengan POST: pesan wajib diisi, tidak
      ada entri. Kirim 2.001 karakter dengan POST: pesan batas, tidak ada entri.
      HTML `maxlength` hanya bantuan browser, bukan pengganti uji server.
- [ ] Kirim nonce yang diubah atau kedaluwarsa: pesan sesi tidak valid, tidak ada
      entri. Isi `eh_website` (honeypot) dengan POST: gagal, tidak ada entri.
- [ ] Kirim pertanyaan valid; cek konfirmasi dan respons 303, refresh tidak
      menghasilkan entri kedua atau mengulangi pesan sukses. Buka URL
      `?eh_question_status=success` tanpa token: pesan sukses tidak muncul.
      Salin URL konfirmasi, muat ulang atau buka kembali: token yang telah
      digunakan tidak lagi menampilkan sukses. Untuk uji kedaluwarsa, kirim
      pertanyaan contoh lagi dan tangkap URL `Location` respons 303 tanpa
      mengikutinya (mis. klien HTTP tanpa follow redirect); buka setelah lebih
      dari 10 menit: sukses tidak tampil. Cek entri **Pending** di dashboard;
      teks telah disanitasi, tidak ada metadata identitas atau IP dari fitur.
- [ ] Kirim pertanyaan valid lain dalam satu menit dari jaringan yang sama: pesan
      batas, tidak ada entri baru; setelah satu menit dapat mengirim lagi.
- [ ] Admin dan Editor dapat membaca, mengedit, memindahkan ke Trash dan
      menghapus entri uji. Uji bahwa upaya menerbitkan/menjadwalkan tidak
      menghasilkan entri published. Jangan mempublikasikan pertanyaan uji.
- [ ] Sebagai tamu, Author dan Subscriber, uji menu, URL edit langsung dengan ID
      entri, URL frontend `?p=ID&post_type=eh_pertanyaan`, pencarian dan feed:
      isi tidak dapat dibaca. Cek `/cms/wp-json/wp/v2/types` serta endpoint
      `/cms/wp-json/wp/v2/eh_pertanyaan` tanpa login: tipe/daftar tidak tersedia.
      Uji juga setelah plugin dinonaktifkan dan diaktifkan kembali; entri harus
      tetap tidak terbaca publik. Plugin atau kustomisasi lain dapat mengubah
      perilaku: investigasi setiap kebocoran sebelum menggunakan fitur.
- [ ] Cek formulir tidak meminta nama/email/telepon; pesan kesalahan tidak
      menampilkan isi kiriman. Jika halaman atau pesan cache bermasalah, selesaikan
      pengecualian cache dan ulangi pengujian.

Uji terisolasi tersedia (PHP 8+):
`php wp-content/plugins/edukasi-hukum-core/tests/test-pertanyaan.php` dan
`php wp-content/themes/edukasi-hukum/tests/test-question-form.php`. Stub hanya
memeriksa logika, bukan WP, database, jaringan, akses peran nyata atau browser.
