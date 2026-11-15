# Implementasi FigCraft — WordPress / XAMPP

Implementasi ini mempertahankan WordPress Block Theme/FSE di
`wp-content/themes/edukasi-hukum/`. Template dan pattern mengambil data dinamis
dari WordPress. Contoh artikel, kasus, media, agenda, pertanyaan, dan teks hukum
dari FigCraft tidak dimasukkan sebagai konten publik yang dikodekan.

## Sumber desain dan area kerja

- Visual: `docs/design-handoff/Untitled.figcraft`.
- Ukuran, token, daftar frame dan perilaku: `docs/design-handoff/DESIGN_HANDOFF.md`.
- Token proyek: `docs/DESIGN_SYSTEM.md`.
- Tema: `wp-content/themes/edukasi-hukum/` — theme.json, parts, templates,
  PHP patterns, CSS, self-hosted font files.
- Plugin `wp-content/plugins/edukasi-hukum-core/` tidak diubah. Formulir
  pengiriman kasus dan pertanyaan tetap memakai shortcode/handler yang telah
  tersedia; privasi, moderasi, polling, penyimpanan, taksonomi dan admin tetap
  mengikuti implementation plugin yang ada.
- Variations tidak disentuh. Pengguna mengonfirmasi bahwa brief FigCraft dan
  `edukasi-hukum` menjadi target kerja; keputusan tersebut menggantikan catatan
  proyek yang lebih lama.

## Sumber konten dinamis

| Area | Query/data |
|---|---|
| Beranda, tulisan terbaru | Tiga `post` publik terbaru, urut tanggal menurun |
| Beranda / arsip Bedah Kasus | CPT `kasus`, taxonomy `bidang_hukum`; sembilan per halaman pada arsip |
| Belajar dari Kasus | `post` publik, sembilan per halaman dan pagination WordPress |
| Media | CPT `media-edukasi`, taxonomy `jenis_media` |
| Diskusi & Agenda | CPT publik `agenda`; formulir pertanyaan privat yang sudah ada |
| Detail artikel/kasus/media/agenda | Judul, excerpt, istilah, tanggal, gambar unggulan dan isi dari post aktif |
| Kontak & Kirim Kasus | Shortcode formulir existing; tidak ada pemrosesan baru di tema |

Query Loop publik tetap memakai WordPress dan status publish secara default.
Tidak ada CPT, taxonomy, struktur database atau isi CMS yang dibuat/dihapus di
repositori ini.

## Pengujian lokal XAMPP (manual oleh pemilik)

Sandbox ini tidak memiliki akses langsung ke `C:\xampp\htdocs\cms`, PHP CLI,
WP-CLI, atau browser Chromium. Karena itu pemeriksaan berikut belum dijalankan
oleh agent. Setelah perubahan tema tersedia di XAMPP:

1. Pastikan backup rutin tersedia. Jangan mengubah database, menghapus halaman,
   mengganti permalink, atau mengaktifkan tema/plugin tanpa keputusan pemilik.
2. Preview tema `edukasi-hukum` saat login. Buka Beranda, Bedah Kasus, Belajar dari
   Kasus, Media, Diskusi & Agenda, Kontak & Kirim Kasus, serta satu post, kasus,
   media, dan agenda jika datanya sudah berstatus publish.
3. Uji lebar 375/390 px, 768 px, 1024 px, dan 1280/1440 px. Periksa menu overlay,
   overflow horizontal, grid, lebar formulir, panjang baris, fokus/keyboard,
   skip-link, kontras, pagination dan featured image.
4. Dengan plugin aktif, pastikan `[eh_case_form]` dan `[eh_question_form]` tetap
   menggunakan handler, nonce, validasi, serta pesan yang sudah ada. Jangan
   mengirim data nyata saat pengujian. Polling yang tersedia bersifat lokal, bukan
   hasil global.
5. Jalankan `C:\Xampp\php\php.exe -l` pada setiap file PHP yang diubah dan
   periksa log WordPress yang sudah dikonfigurasi. Jangan ubah `wp-config.php`
   tanpa persetujuan.
6. Pastikan Query Loop hanya menampilkan konten publik yang sudah diterbitkan;
   judul, isi, tanggal, istilah, dan pagination harus sesuai data WordPress.

## Pemeriksaan otomatis di repositori

Jalankan test Python/Node yang tersedia dan laporkan hasil aktual. Test statis
bukan pengganti rendering WordPress. Jangan menyatakan uji HTTP, browser atau
XAMPP berhasil bila memang belum dijalankan.
