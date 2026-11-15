# Checklist uji lokal — edukasi-hukum-core

**Belum dijalankan.** Lakukan di salinan scratch XAMPP dengan database terpisah,
backup terverifikasi, akun uji dan data fiktif saja. Aktivasi/deaktivasi dan
pembuatan konten mengubah database/aturan rewrite: lakukan hanya setelah
mendapat persetujuan untuk lingkungan uji. Jangan aktifkan tema kustom atau
menghapus/mengubah halaman demo. Catat versi WP/PHP, hasil dan error setiap uji.
Plugin lain atau role kustom dapat mengubah capability dan perilaku REST.
Jangan menggunakan data pribadi nyata atau lampiran sensitif: attachment biasa
belum diproteksi. Jalankan lint lokal sebelum aktivasi:

```powershell
Get-ChildItem wp-content/plugins/edukasi-hukum-core -Recurse -Filter *.php | ForEach-Object { & C:\Xampp\php\php.exe -l $_.FullName }
```

## Setup dan capability

- [ ] Cadangkan instalasi; buat scratch terpisah dan pastikan Variations tetap aktif.
- [ ] Catat rewrite dan daftar halaman/slug demo sebelum aktivasi; jangan hapus.
- [ ] Buat akun uji Administrator, Editor, Author, Contributor, Subscriber.
- [ ] Aktifkan plugin hanya pada scratch; pastikan admin/editor mendapat capability
  `edit_eh_usulan_items`, `edit_others_eh_usulan_items`, `publish_eh_usulan_items`,
  `read_private_eh_usulan_items`, serta edit/delete private, published, others
  dan delete umum. Role lain tidak boleh memilikinya. Pastikan tidak ada role
  atau plugin lain yang secara eksplisit memberi capability tersebut.
- [ ] Buat usulan fiktif dengan status draft, private dan publish, termasuk
  usulan yang author-nya masing-masing Author dan Contributor. Catat ID.
- [ ] Administrator dan Editor: daftar, buka, buat, edit, hapus dan akses semua
  status/milik pengguna lain dari admin dan REST; Gutenberg memuat dan menyimpan.
- [ ] Author, Contributor dan Subscriber: tidak ada menu/daftar usulan; URL admin
  edit/list langsung ditolak, termasuk untuk usulan milik sendiri maupun orang
  lain dan untuk setiap status. Jangan hanya menguji item milik orang lain.
- [ ] Anonim: URL single/query, pencarian, REST daftar dan detail usulan tidak
  mengungkap isi untuk semua status; uji juga author, contributor, subscriber.
- [ ] REST `/wp-json/wp/v2/usulan-kasus`, `/{id}`, `/{id}/revisions`, parameter
  context/status/search dan metode baca/tulis: role tanpa hak ditolak; Editor dan
  Administrator dapat menggunakan aksi yang diizinkan. Uji permintaan batch dan
  `_embed` bila tersedia. Gunakan nonce REST autentik untuk akun yang login.
- [ ] Periksa REST `/wp-json/wp/v2/bidang_hukum?post={id-usulan}` untuk setiap
  role dan status: hubungan term usulan tidak boleh terlihat tanpa hak. Term umum
  tetap publik. Uji bahwa menerbitkan usulan dengan term yang hanya dipakai di
  usulan tidak menaikkan hitungan publik term; periksa juga archive dan REST.

## Gutenberg, URL dan rewrite

- [ ] Empat CPT dan empat taxonomy muncul sesuai role; Gutenberg terbuka untuk
  CPT yang diizinkan, menyimpan judul/konten dan taxonomy serta memuat ulang.
- [ ] Buat konten fiktif terbit di kasus, media-edukasi dan agenda. Uji arsip dan
  single masing-masing di `/cms/kasus/`, `/cms/media-edukasi/`, `/cms/agenda/`.
- [ ] Uji arsip taxonomy `/cms/bidang-hukum/`, `/cms/topik/`,
  `/cms/jenis-media/`, `/cms/status-kasus/` dengan slug term fiktif. Tidak ada
  awalan `/blog/`; permalink post bawaan tetap mengikuti struktur `/blog/...`.
- [ ] Bandingkan semua base di atas dengan slug dan URL halaman demo yang sudah
  ada; buka keduanya dan periksa 404/redirect/isi yang salah. Catat konflik,
  jangan hapus/rename demo sebagai solusi tanpa persetujuan.
- [ ] Nonaktifkan plugin pada scratch, periksa rewrite tersimpan tidak memuat
  permastruct CPT/taxonomy plugin dan URL tidak lagi melayani konten plugin.
  Periksa bahwa konten dan capability tidak dihapus; aktifkan kembali, pastikan
  URL bekerja dan capability tidak terduplikasi. Pastikan tidak ada flush pada
  request biasa berdasarkan kode/log uji.

## Komentar dan moderasi

- [ ] Pada kasus dan media, aktifkan komentar untuk item uji; kirim komentar
  sebagai pengunjung dan pengguna login sesuai pengaturan situs. Pastikan form
  dan daftar komentar ditampilkan oleh tema aktif jika tema mendukungnya.
- [ ] Atur moderasi di scratch, kirim komentar dan pastikan menunggu persetujuan
  sesuai pengaturan WordPress; uji approve, spam dan trash di admin. Jangan
  menganggap dukungan CPT otomatis mengubah pengaturan moderasi global.
- [ ] Catat 404, permission error tak terduga, warning PHP dan perbedaan perilaku.
  Jangan menandai Fase 2 selesai sebelum uji dan field yang diwajibkan tersedia.
