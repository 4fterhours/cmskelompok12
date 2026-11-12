# Panduan presentasi lima halaman publik

Implementasi ini adalah **presentasi statis**, bukan integrasi konten produksi.
Tema dan plugin tidak diaktifkan otomatis dan perubahan source code ini tidak
membuat atau mengubah halaman dalam database. Seluruh contoh kasus adalah fiksi;
video, podcast, dan PDF bukan tautan ke berkas asli; infografis demonstrasi
dapat dibaca pada halaman; formulir, kuis, polling, pendaftaran,
dan diskusi belum menerima data. Konten bukan nasihat hukum.

## Persiapan di XAMPP

1. Buat backup situs dan database dengan prosedur yang biasa dipakai sebelum
   mengubah pengaturan/halaman melalui admin. Pastikan file tema pada branch PR
   sudah tersedia di `wp-content/themes/edukasi-hukum/` instalasi lokal. Jangan
   hapus tema Variations atau halaman demo yang ada.
2. Di **Pages → All Pages**, cari setiap slug di tabel di bawah, termasuk yang
   berada di Trash dan halaman berinduk. Periksa kontennya dan statusnya. Jangan
   menghapus atau menimpa halaman yang sudah ada. Jika slug telah dipakai atau
   `/media/` bertabrakan dengan arsip/aturan lain, hentikan dan tentukan bersama
   pemilik situs halaman/URL yang akan digunakan. WordPress bisa menambahkan
   `-2`, yang tidak cocok dengan tautan navigasi sumber kode. Permalink yang
   direncanakan adalah halaman tingkat atas, bukan halaman berinduk.
3. Handoff lama mencatat Variations sebagai tema aktif; pengguna telah melaporkan
   kelima halaman tampil di WordPress lokal, tetapi status tema saat ini tidak
   dapat diverifikasi dari sandbox. Untuk melihat tema ini, gunakan
   preview tema `edukasi-hukum` saat login. Untuk publikasi/presentasi aktual,
   pengguna harus memilih sendiri apakah akan mengaktifkan tema melalui
   **Appearance → Themes**. Jangan mengaktifkan plugin atau mengubah permalink
   hanya karena mengikuti panduan ini. Jika tema belum aktif, template tema ini
   tidak otomatis digunakan pada situs publik.

## Membuat atau menetapkan halaman

Pengguna telah melaporkan halaman versi sebelumnya tampil di WordPress lokal.
Jika halaman tersebut sudah tersedia dengan slug dan template yang benar, jangan
membuat duplikat: cukup perbarui file tema, lalu periksa hasilnya. Instruksi
berikut berlaku bila suatu halaman belum tersedia.

Di **Pages → Add New**, buat halaman tingkat atas untuk setiap baris yang
slug-nya tersedia. Isi judul, tetapkan slug persis seperti tabel melalui
pengaturan halaman/permalink, dan pilih template yang cocok di panel **Page →
Template**. Nama menu dapat berbeda menurut versi/bahasa admin. Jika halaman
sudah ada, jangan ubah isinya tanpa memeriksa dan mendapat persetujuan pemilik.

| Judul | Slug | Template yang dipilih | Konten demonstrasi |
|---|---|---|---|
| Bedah Kasus | `bedah-kasus` | Presentasi — Bedah Kasus | Pola `halaman-bedah-kasus`, termasuk detail simulasi pada halaman yang sama |
| Belajar dari Kasus | `belajar-dari-kasus` | Presentasi — Belajar dari Kasus | Pola `halaman-belajar-dari-kasus` |
| Media | `media` | Presentasi — Media | Pola `halaman-media` |
| Diskusi & Agenda | `diskusi-agenda` | Presentasi — Diskusi dan Agenda | Pola `halaman-diskusi-agenda` |
| Kontak & Kirim Kasus | `kontak-kirim-kasus` | Presentasi — Kontak dan Kirim Kasus | Pola `halaman-kontak-kirim-kasus` |

**Isi editor halaman:** biarkan kosong; template memanggil pola di kolom kanan
secara langsung, bukan blok Post Content, sehingga tidak perlu menempelkan
konten. Teks yang dimasukkan ke editor halaman tidak ditampilkan oleh template
ini. Pola juga tersedia lewat inserter sebagai bahan guna ulang di halaman atau
template lain yang memang menampilkan Post Content; jangan menyisipkannya ke
halaman dengan template di atas karena tidak akan ditampilkan. Untuk mengubah
isi presentasi, edit pola/template di Site Editor atau source dengan hati-hati.
Terbitkan hanya setelah diperiksa pemilik situs. Slug yang cocok juga memilih
`page-{slug}.html` melalui hierarki template WP jika template lain belum dipilih.
Jika halaman belum terbit atau slug berbeda, tautan navbar akan belum sampai.

WordPress dapat menyimpan salinan template atau template part yang disunting di
database dan mendahulukannya atas file tema. Jika perubahan tidak muncul, periksa
**Appearance → Editor → Templates / Template Parts** dan navigasi yang sudah
disimpan. Jangan mereset atau menghapus kustomisasi tanpa backup dan izin pemilik.
Bila permalink atau konflik slug menghalangi URL di tabel, sesuaikan penugasan
halaman dan tautan di editor/site sesuai keputusan pemilik; dokumentasikan
perubahan tersebut. Jangan menganggap URL arsip CPT sama dengan halaman ini.

## Checklist pengujian lokal

- [ ] Periksa lima URL di atas, Beranda, navbar, footer, tombol, dan anchor
      kategori setelah halaman benar-benar dibuat dan diterbitkan.
- [ ] Periksa header/footer yang digunakan adalah versi tema terkini, bukan
      kustomisasi database yang lebih lama; skip link mencapai konten utama.
- [ ] Periksa bahwa template yang benar terpilih dan contoh tetap tampil saat
      konten editor kosong. Tidak ada konten demo yang tertimpa.
- [ ] Uji tampilan 375, 768, dan 1280 px: grid, navigasi, fokus keyboard,
      keterbacaan, anchor, dan tidak ada overflow horizontal.
- [ ] Pastikan semua konten fiktif berlabel, tidak ada detail/kutipan ahli atau
      tautan media palsu, dan informasi yang belum diketahui tetap ditandai sebagai belum diumumkan.
- [ ] Pastikan form dinonaktifkan dan tidak mengirim/menyimpan apa pun, polling
      tidak menerima suara, dan kartu media tidak berpura-pura dapat diputar.
- [ ] Cek PHP lint dengan `C:\Xampp\php\php.exe -l <file>` pada setiap pattern PHP
      yang diubah, dan cek tidak ada warning di halaman. Jangan mengubah
      `wp-config.php` tanpa persetujuan spesifik.

Uji statis tambahan dari root repo, dengan PHP dan Python tersedia:
`python wp-content/themes/edukasi-hukum/tests/check-public-pages.py`.
Atur `EH_PHP` jika executable PHP tidak ada di PATH. Uji ini memakai stub
`home_url` untuk simulasi `/cms/`; ia bukan pengganti WordPress atau browser.

## Jejak rancangan dan batas cakupan

| Blueprint | Template → pola | Komponen design system | Tercakup / ditunda |
|---|---|---|---|
| Bedah Kasus | `page-bedah-kasus` → `halaman-bedah-kasus` | hero, grid, kartu, badge, storyline, angka editorial | Lima bidang & satu simulasi terstruktur; filter/pencarian nyata, arsip/single CPT, komentar, metadata riil, pendapat pakar, preseden dan polling ditunda/TBD |
| Belajar dari Kasus | `page-belajar-dari-kasus` → `halaman-belajar-dari-kasus` | hero, grid, kartu, badge | Penjelasan pasal, istilah, FAQ, tips, kuis statis dan tautan simulasi; query artikel, relasi data dan glosarium terstruktur ditunda |
| Media | `page-media` → `halaman-media` | hero, grid, kartu, media-card | Empat kartu format dan satu infografis demonstrasi native; filter, video/audio, PDF, foto, lightbox, detail media dan koleksi belum tersedia |
| Diskusi & Agenda | `page-diskusi-agenda` → `halaman-diskusi-agenda` | hero, grid, kartu, badge | Agenda dan diskusi contoh, tata tertib, polling dan bidang pertanyaan statis; jadwal riil, registrasi, moderasi, pengiriman dan vote ditunda |
| Kontak & Kirim Kasus | `page-kontak-kirim-kasus` → `halaman-kontak-kirim-kasus` | hero, grid, kartu, badge | Form nonaktif, FAQ, informasi konsultasi, kontak/sosial TBD; form kontak, penyimpanan privat, lampiran, notifikasi dan kurasi belum ada |

Palet/font dan breakpoint memakai token/komponen yang sudah ada di tema; field
contoh dan susunan langkah kasus memperluas CSS `eh-`, bukan sistem baru. CSS
menetapkan grid 3/2/1 di breakpoint 1024/640, tetapi belum diuji di browser.
Design system menyebut mobile nav sebagai wrap (§5) sekaligus hamburger (§7);
implementasi saat ini mempertahankan nav wrap yang sudah ada. Pilihan final dan
uji aksesibilitas mobile perlu diputuskan setelah presentasi.

Roadmap mendahulukan Fase 2 sebelum Fase 3–4; permintaan deadline pengguna
mengesampingkan **urutan tampilan demonstrasi saja**, bukan menyatakan fitur
backend atau fase dependensi selesai. Handoff lama menyebut Fase 2 berikutnya,
sedangkan sebagian registrasi CPT/taxonomy sudah ada di `main`; belum diverifikasi
atau dilengkapi di sesi ini. Blueprint dan dokumen teknis juga masih memuat
beberapa TBD lama, padahal handoff mencatat keputusan polling custom dan forum
komentar native. Implementasi demo tidak mengubah keputusan tersebut.

## Catatan polish presentasi

- Pengguna melaporkan kelima halaman versi sebelumnya sudah tampil di WordPress
  lokal. Penyempurnaan berikutnya tetap harus diuji ulang di browser dan WordPress
  lokal, termasuk label menu yang lebih panjang dan form nonaktif.
- Sesuai instruksi presentasi terbaru, galeri utama menampilkan Video, Infografis,
  Podcast, dan PDF. `SITE_BLUEPRINT.md` dan `CONTENT_MODEL.md` masih mencantumkan
  Foto untuk rancangan fitur media produksi; foto tidak dihapus dari rancangan
  data, hanya tidak diprioritaskan pada demo ini. Podcast/PDF adalah format demo,
  bukan penambahan taxonomy atau konten aktual.
- Infografis menggunakan blok native dan urutan empat langkah; polling berupa
  pilihan visual noninteraktif. Tidak ada form aktif atau hasil voting.
- Jika perubahan source baru tidak terlihat, periksa apakah template/part atau
  pola yang tersimpan di database menimpa versi file; jangan reset atau menghapus
  kustomisasi tanpa backup dan persetujuan pemilik.
