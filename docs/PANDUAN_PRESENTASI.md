# Panduan presentasi lima halaman publik

Implementasi ini adalah **presentasi statis**, bukan integrasi konten produksi.
Tema dan plugin tidak diaktifkan otomatis dan perubahan source code ini tidak
membuat atau mengubah halaman dalam database. Seluruh contoh kasus adalah fiksi;
video, podcast, dan PDF bukan tautan ke berkas asli; infografis demonstrasi
dapat dibaca pada halaman; formulir usulan kasus, pendaftaran, dan diskusi
publik belum menerima data. Kuis "Uji Pemahaman" kini interaktif di browser
dengan soal yang didefinisikan di kode tema, bukan dari database. Formulir
pertanyaan di Diskusi & Agenda memerlukan
plugin aktif dan pengujian lokal; lihat `PANDUAN_PERTANYAAN.md`. Polling
demonstrasi hanya menyimpan pilihan di browser pengunjung, tidak mengirim atau
menghitung suara global. Konten bukan nasihat hukum.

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

### `/media/` masih menampilkan kartu demo statis

Gejala: `/media-edukasi/` menampilkan konten terbit, tetapi `/media/` masih
menampilkan kartu demo lama dan tidak memuat materi baru. Periksa di XAMPP:

1. **Tema aktif** — pastikan folder tema yang aktif berisi
   `templates/page-media.html` dan `patterns/halaman-media.php`. Tanpa file
   template ini, hierarki WordPress memakai `page.html` dan merender isi editor
   halaman (kartu demo lama), bukan katalog dinamis.
2. **Template halaman** — buka **Pages → Media** dan pastikan **Template** adalah
   **Presentasi — Media** (atau biarkan default). Isi editor sebaiknya kosong;
   template memanggil pola `halaman-media` dan mengabaikan isi editor.
3. **Cache** — kosongkan cache halaman/plugin dan cache pattern tema
   (deaktivasi-reaktivasi tema, atau hapus transient `wp_theme_files_patterns-*`).
4. **Routing** — pastikan tidak ada folder/file fisik `media/` di root XAMPP
   yang dilayani sebelum WordPress.
5. **Bukti** — bandingkan HTML `/media/` dan `/media-edukasi/`; katalog yang
   benar memuat `eh-media-gallery` dan kartu `eh-media-item`, bukan teks kartu
   demo statis.

Tema kini memasang fallback `template_include` untuk `/media/`: bila
`templates/page-media.html` tidak tersedia, halaman merender pola
`halaman-media` (atau `[eh_media_gallery]` bila pola tidak terdaftar), sehingga
katalog tetap dinamis. Fallback ini tidak menggantikan pemeriksaan deployment
dan template di atas.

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
- [ ] Pastikan formulir usulan kasus tetap nonaktif, formulir pertanyaan diuji sesuai
      `PANDUAN_PERTANYAAN.md`, polling hanya menyimpan
      pilihan lokal tanpa hasil global, dan kartu media tidak berpura-pura diputar.
- [ ] Pastikan kuis "Uji Pemahaman" bisa dipilih, diperiksa, menampilkan feedback,
      dan diulang; tanpa JavaScript pilihan dan tombol tetap nonaktif.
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
| Belajar dari Kasus | `page-belajar-dari-kasus` → `halaman-belajar-dari-kasus` | hero, grid, kartu, badge | Penjelasan pasal, istilah, FAQ, tips, kuis interaktif `[eh_quiz]` (satu soal di kode tema) dan tautan simulasi; query artikel, relasi data dan glosarium terstruktur ditunda |
| Media | `page-media` → `halaman-media` | hero, grid, kartu, media-card | Empat kartu format dan satu infografis demonstrasi native; filter, video/audio, PDF, foto, lightbox, detail media dan koleksi belum tersedia |
| Diskusi & Agenda | `page-diskusi-agenda` → `halaman-diskusi-agenda` | hero, grid, kartu, badge | Agenda dan diskusi contoh, polling lokal, formulir pertanyaan privat dengan plugin (menunggu uji lokal); jadwal riil, registrasi, forum dan perhitungan suara global ditunda |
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
- Infografis menggunakan blok native dan urutan empat langkah. Polling kini
  interaktif secara lokal saja; tidak ada form pengiriman ke server atau hasil
  voting global.
- Jika perubahan source baru tidak terlihat, periksa apakah template/part atau
  pola yang tersimpan di database menimpa versi file; jangan reset atau menghapus
  kustomisasi tanpa backup dan persetujuan pemilik.

## Uji polling lokal di XAMPP

Polling ini adalah demonstrasi sementara: pilihan hanya disimpan di localStorage
untuk origin dan browser tersebut, bukan dihitung bersama pengunjung lain.
Hapus data browser, gunakan browser/profil lain, atau ubah storage secara manual
dapat memungkinkan pemilihan ulang; ini bukan perlindungan anti-manipulasi.

1. Pasang perubahan source tema di XAMPP tanpa membuat ulang halaman yang sudah
   ada. Buka halaman **Diskusi & Agenda** di `http://localhost/cms/diskusi-agenda/`
   dan buka bagian polling. Pastikan halaman memakai template tema yang sesuai.
2. Di sesi browser yang belum memiliki pilihan, pastikan tombol **Kirim Suara**
   nonaktif. Pilih salah satu dari tiga opsi dan pastikan tombol menjadi aktif.
3. Klik tombol: periksa konfirmasi dan opsi terpilih, serta pastikan pilihan dan
   tombol tidak bisa digunakan lagi melalui tampilan normal. Segarkan halaman;
   pilihan yang sama dan konfirmasi harus tetap muncul. Periksa juga tab kedua.
4. Dengan alat pengembang browser, buka Application/Storage → Local Storage untuk
   origin situs. Untuk mengulang pengujian saja, hapus **hanya** entri yang
   kuncinya diawali `eh-poll-opini-kasus-v1:`, lalu muat ulang halaman. Jangan
   hapus seluruh data situs yang mungkin diperlukan untuk login atau fitur lain.
5. Coba setiap opsi, navigasi menggunakan keyboard, dan ukuran 375, 768, serta
   1280 px; periksa Console untuk error JavaScript. Uji juga browser yang memblokir
   penyimpanan: pesan kesalahan harus muncul tanpa konfirmasi palsu. Jika
   JavaScript tidak berjalan, polling tetap nonaktif dengan penjelasan.
6. Jika UI lama muncul, periksa cache dan template/part/pola yang telah disimpan
   di database sebelum melakukan perubahan apa pun; jangan reset kustomisasi
   tanpa backup dan persetujuan pemilik. Jangan mengaktifkan plugin atau migrasi.

Pengujian otomatis opsional menggunakan Node dan `jsdom` yang dipasang di direktori
terpisah, bukan pada theme: `NODE_PATH=<node_modules> node --test
wp-content/themes/edukasi-hukum/tests/local-poll.test.cjs`. Uji enqueue terisolasi:
`php wp-content/themes/edukasi-hukum/tests/check-poll-enqueue.php`. Tes ini
bukan pengganti pengujian pada instalasi WordPress dan browser lokal.

## Uji kuis interaktif di XAMPP

Kuis "Uji Pemahaman" di `/belajar-dari-kasus/` dirender oleh shortcode
`[eh_quiz]` (`includes/quiz.php`). Soal, pilihan, kunci jawaban, dan penjelasan
didefinisikan sebagai data PHP di `eh_quiz_questions()` dan dapat ditambah atau
diganti lewat filter `eh_quiz_questions`; tidak ada tabel database, endpoint,
atau pustaka baru. Pemeriksaan berjalan di browser, sehingga kunci jawaban
dikirim ke halaman melalui `wp_localize_script()` dan dapat dibaca lewat
View Source. Kuis ini untuk latihan mandiri, bukan ujian yang harus terlindungi
dari kecurangan.

1. Buka `http://localhost/cms/belajar-dari-kasus/` dan gulir ke bagian
   **Uji pemahaman**. Sebelum ada pilihan, tombol **Periksa Jawaban** nonaktif.
2. Pilih satu jawaban: pilihan ditandai dan masih dapat diganti sebelum
   dikirim. Tekan **Periksa Jawaban**.
3. Jawaban benar menampilkan "Benar" beserta penjelasan. Jawaban salah
   menampilkan "Belum tepat", jawaban yang benar, dan penjelasan. Pilihan
   terkunci setelah diperiksa.
4. Tekan **Coba Lagi**: pilihan, status, dan feedback kembali seperti semula.
5. Uji dengan keyboard (Tab, panah, Enter/Space) serta pada 375, 768, dan
   1280 px; periksa Console untuk error JavaScript. Tanpa JavaScript, pilihan
   dan tombol tetap nonaktif dengan keterangan.
6. Menambah soal: tambahkan array soal pada `eh_quiz_questions()` atau lewat
   filter `eh_quiz_questions` dengan struktur `id`, `question`, `options`
   (`a`, `b`, `c`, …), `correct`, `explanation`. Soal yang tidak valid dibuang.
   Progres, skor, dan hasil akhir hanya muncul bila ada lebih dari satu soal.

Pengujian otomatis opsional: `php wp-content/themes/edukasi-hukum/tests/check-quiz.php`
dan `NODE_PATH=<node_modules> node --test wp-content/themes/edukasi-hukum/tests/quiz.test.cjs`
(jsdom dipasang di direktori terpisah, bukan pada theme). Tes ini bukan pengganti
pengujian pada instalasi WordPress dan browser lokal.
