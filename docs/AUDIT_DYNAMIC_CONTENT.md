# Audit & Implementasi — Penyelesaian CMS Dynamic Content

> Tanggal: 2026-11-23 · Branch: `arena/fa29e138-cmskelompok12` (dari `main` @ `9ae6481`)
> Status: **menunggu review — jangan di-merge sebelum diperiksa.**
> Lingkup: tema `edukasi-hukum` + plugin `edukasi-hukum-core` saja. Tidak ada
> perubahan pada `wp-admin/**`, `wp-includes/**`, `wp-config.php`, tema
> `variations`, plugin pihak ketiga, `.htaccess`, atau `wp-content/uploads/**`.

## 1. Ringkasan

Seluruh bagian yang sebelumnya memakai konten demo/hardcode kini membaca data
WordPress yang sudah ada (CPT `kasus`, `media-edukasi`, `agenda`, `post` dan
taxonomy `bidang_hukum`, `jenis_media`, `status_kasus`, `topik`). **Tidak ada
CPT atau taxonomy baru**; hanya istilah bawaan yang disemai ke taxonomy yang
sudah ada. Query publik selalu `post_status = publish`, sehingga Draft, Pending,
Private, dan Trash tidak pernah tampil — termasuk lewat filter, pencarian, dan
URL langsung.

Perubahan desain dibatasi pada penambahan komponen yang dibutuhkan data nyata
(filter bar, empty state, kartu ber-gambar, pagination). Selector Motion V2,
token warna, tipografi, dan tata letak lama tidak diubah; aturan
`prefers-reduced-motion` diperluas ke komponen baru.

## 2. Bagian yang sebelumnya statis / demo

| Halaman | Bagian | Kondisi di `main` | Sumber data sekarang |
|---|---|---|---|
| `/media/` | **Galeri Multimedia** | 4 kartu demo (`Video · CONTOH`, dst.) + 5 kartu infografis statis | `[eh_media_gallery]` → CPT `media-edukasi` (publish) |
| `/media/` | **Kategori Media** | Tautan `#video/#infografis` (anchor), tidak memfilter | `[eh_media_categories]` → taxonomy `jenis_media`, `?jenis=<slug>` |
| `/media/` | alur infografis | 4 langkah editorial | **tetap editorial** (lihat § 6) |
| `/bedah-kasus/` | **Bedah Kasus Terbaru** | 5 kartu demo + tautan `#ite`, `#konsumen`, dst. (anchor mati) | `[eh_kasus_archive]` → CPT `kasus` (publish), filter + cari |
| `/bedah-kasus/` | kasus unggulan | `Contoh Pilihan: Perjalanan Sengketa Kontrak Proyek Renovasi Rumah` | kasus terbaru berstatus publish (di dalam `[eh_kasus_archive]`) |
| `/bedah-kasus/` | filter bidang | anchor `#perdata`, `#pidana`, … | `?bidang=<slug>` divalidasi ke `bidang_hukum` |
| `/bedah-kasus/` | filter status | tidak ada | `?status=<slug>` divalidasi ke `status_kasus` |
| `/bedah-kasus/` | pencarian | tidak ada | `?cari=` (judul/isi) |
| `/bedah-kasus/` | simulasi kasus | `#contoh-detail`, teks "belum tersedia untuk ilustrasi ini" | **tetap editorial**, anchor `#simulasi-detail`, label SIMULASI |
| Beranda | **Sedang Dibahas** | 4 judul `Contoh: …` + badge bidang statis | `[eh_sedang_dibahas]` → komentar `approved` pada konten `publish` |
| Beranda | **Kasus Pilihan** | 3 kartu demo (`Contoh Pilihan`, `Contoh: …`) | `[eh_kasus_pilihan]` → CPT `kasus` (publish) |
| Beranda | **Kasus Terbaru** | 3 kartu demo (`Contoh Bedah: …`) | Query Loop `postType=kasus` + `[eh_case_card_media]` |
| Beranda | **Galeri Media (ringkas)** | 3 kartu demo (`Contoh Video/Infografis`) | `[eh_home_media]` → 3 `media-edukasi` terbaru |
| Beranda | statistik platform | angka statis | `[eh_platform_stats]` → hitung CPT/taxonomy |
| Beranda | chips kategori | tautan `#…` | `?bidang=` + `[eh_bidang_hukum_links]` |
| `/diskusi-agenda/` | **Sedang Dibahas** | 2 kartu `TOPIK CONTOH` + "Diskusi dan moderasi komentar belum tersedia di halaman demonstrasi ini" | `[eh_sedang_dibahas]` + pemberitahuan moderasi |
| `/diskusi-agenda/` | agenda | Query Loop `agenda` (sudah benar) | tidak diubah; hanya dipastikan tetap publish-only |
| `/belajar-dari-kasus/`, `belajar` | label simulasi | "Contoh" tanpa penanda simulasi | label `SIMULASI` eksplisit; Query Loop `post` tetap |
| `/kasus/…`, `/media-edukasi/…`, `/agenda/…` | detail | tidak ada template khusus (fallback `single.html`) | `single-kasus.html`, `single-media-edukasi.html`, `single-agenda.html` |
| arsip `kasus` | daftar | `archive.html` generik | Query Loop `kasus` + `[eh_case_card_media]` + pagination |
| footer | tautan bidang hukum | daftar statis | `[eh_bidang_hukum_links style="list"]` |

## 3. Sumber data WordPress yang digunakan

| Sumber | Dipakai untuk | Catatan |
|---|---|---|
| CPT `kasus` | Bedah Kasus, Kasus Pilihan, Kasus Terbaru, kartu terkait, arsip | `publish` saja; thumbnail dari featured image; excerpt dari post excerpt |
| CPT `media-edukasi` | Galeri Multimedia, Beranda, detail media, arsip jenis/CPT | `publish` saja; tautan dari `eh_link_materi` (Link Materi) → fallback meta lama/attachment; render per jenis (video/PDF/infografis/artikel/podcast) |
| CPT `agenda` | Diskusi & Agenda, detail agenda | tidak diubah strukturnya |
| `post` | Sedang Dibahas, Belajar dari Kasus, detail artikel | Query Loop native |
| Taxonomy `bidang_hukum` | badge kasus, filter `?bidang=`, chips Beranda, footer | istilah tervalidasi; istilah tak dikenal → empty state |
| Taxonomy `jenis_media` | filter `?jenis=`, chip kategori, kelas kartu, arsip `taxonomy-jenis_media.html` | Video/Infografis/Podcast/PDF/Foto/Artikel (Foto dipertahankan untuk konten lama) |
| Taxonomy `status_kasus` | filter `?status=` | Putusan/Banding/Kasasi |
| Taxonomy `topik` | detail & arsip `post` | tidak diubah |
| Komentar native | Sedang Dibahas | hanya `comment_approved = 1` pada konten `publish`; jumlah = `get_comments_number()` |
| Featured image / attachment | kartu, detail, unduhan | Media Library; fallback berlabel, bukan gambar palsu |
| Meta `eh_link_materi` (Link Materi, meta box + `register_post_meta`, hanya http/https), `eh_video_url`, `eh_jenis_media`, `eh_instansi`, `eh_tahun`, `eh_nomor_perkara`, `eh_mulai`, `eh_selesai`, `eh_lokasi`, `eh_mode`, `eh_durasi` | detail kartu/single | dibaca dengan `get_post_meta`, di-escape saat output |

Tidak ada query SQL langsung ke tabel konten; semuanya memakai `WP_Query`,
`get_posts()`, `get_terms()`, dan API komentar WordPress. Satu-satunya
`$wpdb` yang dipakai adalah `wp_count_posts()`/`wp_count_terms()` melalui API.

## 4. File yang diubah

**Tema `wp-content/themes/edukasi-hukum/`**

- `functions.php` — memuat `includes/dynamic-content.php`; filter `render_block`
  meng-ekspansi shortcode `[eh_*]` **hanya jika shortcode tersebut terdaftar**
  (blok `core/shortcode` di template/pattern dilewati `the_content`, sehingga
  tanpa filter ini shortcode tampil mentah).
- `includes/dynamic-content.php` — **baru** (1.154 baris): 15 shortcode
  `eh_media_categories`, `eh_media_gallery`, `eh_home_media`, `eh_kasus_archive`,
  `eh_kasus_pilihan`, `eh_sedang_dibahas`, `eh_platform_stats`,
  `eh_bidang_hukum_links`, `eh_kasus_meta`, `eh_single_featured_image`,
  `eh_kasus_terkait`, `eh_media_source`, `eh_media_archive`,
  `eh_media_catalog_link`, `eh_agenda_meta`, `eh_case_card_media`; helper
  filter/pagination/empty state; helper render per jenis (provider whitelist
  YouTube/Vimeo/Spotify/SoundCloud, file langsung, `noopener noreferrer`).
- `assets/css/eh-styles.css` — bagian 10 baru (filter, empty state, kartu
  ber-gambar, meta detail, pagination, galeri, responsif, reduced-motion).
- `style.css` — versi tema `0.2.0`.
- `patterns/` — `halaman-media`, `halaman-bedah-kasus`, `kasus-terbaru`,
  `kasus-pilihan`, `kasus-trending`, `hero`, `media`, `kategori`,
  `footer-columns`, `halaman-diskusi-agenda`, `belajar`,
  `halaman-belajar-dari-kasus`.
- `templates/` — baru: `single-kasus.html`, `single-media-edukasi.html`,
  `single-agenda.html`, `taxonomy-jenis_media.html`, `archive-media-edukasi.html`
  (keduanya memakai `[eh_media_archive]`, bukan shortcode di dalam Query Loop
  karena shortcode template dieksekusi setelah loop selesai); diubah:
  `single.html` (generik + `topik`), `archive.html` (Query Loop + pagination).
  `page-media.html` memakai `wp:pattern` `halaman-media`; fallback
  `template_include` di `includes/dynamic-content.php` menjaga `/media/`
  tetap merender katalog dinamis bila template tersebut tidak tersedia.
- `tests/` — `check-public-pages.py` (assertion disesuaikan + larangan
  placeholder), `test-agenda-query.py` (heading `Sedang Dibahas` + larangan
  `TOPIK CONTOH`), `test-case-form.php` / `test-question-form.php` /
  `check-poll-enqueue.php` (stub `do_shortcode`/`add_shortcode`/`add_filter`),
  **baru** `test-dynamic-content-http.py` (11 pemeriksaan HTTP read-only),
  `test-media-helpers.php` (stub WP: URL gate, provider whitelist, render per
  jenis), `test-media-edukasi-http.py` (katalog, lima jenis, published-only,
  arsip) + `fixtures-media-edukasi.php` (fixture sementara, `--cleanup`).

**Plugin `wp-content/plugins/edukasi-hukum-core/`**

- `includes/media-link.php` — **baru**: meta `eh_link_materi` + meta box
  **Link Materi** (kompatibel editor blok), hanya URL http/https.
- `includes/media-jenis-media.php` + `assets/js/media-jenis-media.js` — **baru**:
  panel radio **Jenis Media** di editor blok (tanpa build step) yang menulis ke
  taxonomy `jenis_media` yang sudah ada; panel tag bawaan disembunyikan; aturan
  satu term per konten ditegakkan di server (`set_object_terms`). Registrasi
  taxonomy tidak berubah (non-hierarkis, `show_in_rest`).
- `includes/default-terms.php` — **baru**: menyemai istilah bawaan ke taxonomy
  yang sudah ada saat aktivasi (guard `eh_core_terms_version`), tanpa membuat
  CPT/taxonomy baru.
- `edukasi-hukum-core.php` — versi `0.2.0`, `require` default-terms, panggil
  `eh_core_ensure_default_terms()` saat aktivasi.

## 5. Perilaku empty state & fallback

| Kondisi | Perilaku |
|---|---|
| Belum ada `kasus` publish | "Belum ada kasus yang diterbitkan." + tautan kirim usulan |
| Filter bidang/status tidak cocok | "Tidak ada kasus yang cocok." + reset |
| `?bidang=`/`?status=` tak dikenal | pemberitahuan "Filter tidak dikenal: …" + "Tidak ada kasus untuk filter ini." + reset |
| Belum ada `media-edukasi` publish | "Belum ada media yang diterbitkan." |
| `?jenis=` valid tetapi 0 item | "Belum ada media pada kategori X." + "Lihat semua media" |
| `?jenis=` tak dikenal | pemberitahuan "Filter tidak dikenal" + "Tidak ada media untuk filter ini." + reset (tanpa chip aktif) |
| Belum ada komentar disetujui | "Belum ada pembahasan." |
| Kasus unggulan tanpa pendamping | kartu unggulan tunggal, tanpa kartu kosong |
| Kartu tanpa featured image | placeholder berlabel "Belum ada gambar" (bukan foto palsu) |
| Konten non-publish di URL langsung | 404 (Draft, Pending, Private) |

## 6. Fitur yang sengaja tetap statis

| Fitur | Alasan |
|---|---|
| `#alur-infografis` (4 langkah) di `/media/` | Materi edukasi editorial, bukan data media; tidak dimiliki CPT mana pun |
| `#simulasi-detail` (5 langkah) di `/bedah-kasus/` | Simulasi editorial; diberi label `SIMULASI · KONSUMEN` dan disclaimer agar tidak disangka kasus nyata |
| Materi "Cerita di Sekitar Kita" / simulasi di `belajar` dan `halaman-belajar-dari-kasus` | Diminta tetap editorial dengan label SIMULASI; bagian kasus-driven sudah diarahkan ke CPT `kasus` |
| FAQ, Tips, glosarium | Editorial; struktur CPT belum disepakati (TBD di `CONTENT_MODEL.md`) |
| Kuis "Uji Pemahaman" (`#kuis`) | Bukan lagi statis sejak addendum § 10: shortcode `[eh_quiz]` di tema, soal di kode (filter `eh_quiz_questions`), tanpa CPT/DB |
| Tata tertib & pemberitahuan moderasi di Diskusi & Agenda | Teks kebijakan, bukan data |
| Polling lokal (demonstrasi) | Sistem polling tidak boleh diubah sesuai brief |
| Hero, navigasi, footer non-taxonomy | Elemen desain/branding |

## 7. Hasil pengujian

Runtime: WordPress 6.8.3 + PHP 8.5.12 (WASM) + SQLite, tema & plugin aktif,
permalinks `/%postname%/`. Semua hasil di bawah adalah hasil eksekusi nyata.

### 7.1 Pemeriksaan yang diminta (1–10)

| # | Pemeriksaan | Hasil |
|---|---|---|
| 1 | Media Published tampil di galeri | ✅ 6 kartu `media-edukasi` publish, judul & tautan benar |
| 2 | Featured image tampil dari Dashboard | ✅ `<img>` dari `wp-content/uploads/…`, `alt` terisi; fallback berlabel bila kosong |
| 3 | Filter jenis media benar-benar memfilter | ✅ `?jenis=video` → 2 kartu video; `?jenis=pdf` → 1; `?jenis=foto` → 1; `?jenis=infografis` → 1; `?jenis=podcast` → 1 |
| 4 | Kasus Published tampil | ✅ 6 kartu `kasus` publish di `/bedah-kasus/`, badge `bidang_hukum`, tanggal, excerpt |
| 5 | Filter kategori + status bekerja | ✅ `?bidang=pidana&status=putusan` → 1 kartu; `?bidang=konsumen` → 1; `?cari=sewa` → 1 |
| 6 | Sedang Dibahas tanpa angka/judul demo | ✅ hanya konten dengan komentar `approved` > 0; tidak ada `Contoh:`; judul & jumlah dari data |
| 7 | Agenda tetap tampil | ✅ 6 kartu agenda; detail `/agenda/kelas-hukum-online-kontrak-kerja/` 200 |
| 8 | Draft/Private tersembunyi | ✅ 4 URL draft/private → 404; tidak muncul di listing, filter, pencarian, atau arsip |
| 9 | Detail dapat dibuka | ✅ single `kasus`, `media-edukasi`, `agenda`, `post` → 200 dengan meta & featured image |
| 10 | Tidak ada regresi polling/form/Motion V2 | ✅ 4 opsi polling + tombol `disabled`, nonce form pertanyaan & kasus, CSS Motion V2 + reduced-motion utuh |
| 11 | Konten baru dari Dashboard muncul tanpa ubah kode | ✅ kasus #45, media #47, post #49 (5 komentar) tampil otomatis di arsip, Beranda, dan single |

### 7.2 Empty state & filter tidak valid

| Skenario | Hasil |
|---|---|
| Semua `kasus`/`media-edukasi` di-set draft | ✅ empty state jujur di `/`, `/bedah-kasus/`, `/media/` |
| Semua komentar di-set pending | ✅ "Belum ada pembahasan." di Beranda |
| `?jenis=poster` (kategori ada, 0 item) | ✅ "Belum ada media pada kategori Poster." |
| `?jenis=zzz`, `?bidang=zzz`, `?status=zzz` | ✅ pemberitahuan filter tidak dikenal + empty state + reset |
| `?halaman=2` (di luar rentang) | ✅ 200 + empty state, bukan error |

### 7.3 Suite otomatis

| Tes | Hasil |
|---|---|
| `tests/check-public-pages.py` | PASS (2 baris) |
| `tests/test-dynamic-posts.py` | PASS |
| `tests/test-agenda-query.py` (statis + HTTP) | PASS |
| `tests/test-dynamic-content-http.py` (baru, 11 pemeriksaan) | PASS |
| `tests/test-fse-frontend.py` (plugin aktif) | PASS |
| `tests/test-fse-case-frontend.py` (plugin aktif) | PASS |
| `tests/local-poll.test.cjs` | PASS (9/9, butuh `jsdom`) |
| `tests/test-case-form.php`, `test-question-form.php`, `check-poll-enqueue.php` | PASS |
| Plugin `test-admin-dashboard.php`, `test-kirim-kasus.php`, `test-pertanyaan.php` | PASS |
| `php -l` seluruh file PHP yang diubah | tanpa error sintaks |
| `git diff --check` | bersih |

Catatan: satu-satunya warning di log runtime berasal dari WordPress core/PHP 8.5
(deprecation `null` array offset, koneksi WordPress.org) dan `imagedestroy()`
saat seeding — bukan dari tema/plugin.

## 8. Tangkapan layar

Tangkapan layar **belum** bisa dihasilkan di lingkungan ini karena sandbox
tidak menyediakan browser/headless (Playwright/Chromium tidak tersedia dan
unduhan binary browser di luar host yang diizinkan). Sebagai gantinya, pratinjau
langsung tersedia dan setiap pemeriksaan di § 7 sudah diverifikasi lewat HTTP.
URL yang perlu difoto saat review:

- `/` — Sedang Dibahas, Kasus Pilihan, Kasus Terbaru, Galeri Media, statistik
- `/bedah-kasus/` — daftar + filter; `?bidang=pidana&status=putusan`; `?bidang=zzz`
- `/media/` — galeri + chip; `?jenis=video`; `?jenis=poster`; `?jenis=zzz`
- `/diskusi-agenda/` — agenda + Sedang Dibahas + polling + form pertanyaan
- `/belajar-dari-kasus/` — label SIMULASI
- `/kasus/sengketa-kontrak-sewa-kios/`, `/media-edukasi/pdf-ringkasan-kasus/`,
  `/agenda/kelas-hukum-online-kontrak-kerja/` — detail
- 375px / 768px / 1280px untuk responsif

## 9. Risiko & tindak lanjut

1. **Istilah lama belum ada.** Konten yang dibuat sebelum perubahan ini belum
   punya istilah taxonomy, sehingga belum ikut difilter (tetap tampil di daftar
   lengkap). Beri istilah dari Dashboard; penyemaian istilah bawaan hanya berjalan
   saat aktivasi plugin dan tidak mengubah konten yang sudah ada.
2. **Konten lama tanpa featured image** menampilkan placeholder berlabel —
   disengaja agar tidak menyamar sebagai foto kasus.
3. **Komentar lama yang belum disetujui** tidak dihitung di Sedang Dibahas;
   setujui lewat Dashboard agar muncul.
4. **`?halaman=` di luar rentang** menampilkan empty state umum. Bila ingin pesan
   khusus "halaman tidak ditemukan", dapat ditambahkan tanpa mengubah struktur.
5. **Screenshot** perlu diambil saat review (lihat § 8).

## 10. Addendum — Kuis interaktif "Uji Pemahaman"

Bagian `#kuis` di `/belajar-dari-kasus/` sebelumnya berupa markup statis dengan
jawaban contoh yang tertanam di teks. Sekarang bagian itu dirender oleh
shortcode `[eh_quiz]` (tema `edukasi-hukum`, `includes/quiz.php`) dengan
`assets/js/eh-quiz.js` dan `assets/css/eh-quiz.css`.

- **Data.** `eh_quiz_questions()` mengembalikan satu soal; soal baru ditambahkan
  lewat filter `eh_quiz_questions`. Soal yang tidak valid (tanpa teks, kurang
  dari dua pilihan, kunci di luar pilihan) dibuang oleh
  `eh_quiz_normalize_questions()`. Tidak ada CPT, tabel, atau endpoint baru.
- **Perilaku.** Pilihan tunggal yang dapat diganti sebelum dikirim; tombol
  "Periksa Jawaban" nonaktif sampai ada pilihan; feedback benar/salah beserta
  penjelasan dan jawaban yang benar; "Coba Lagi" mereset penuh. Kunci jawaban
  dan penjelasan dikirim melalui `wp_localize_script()` sehingga tidak tampil
  sebelum jawaban diperiksa (tetapi dapat dibaca di source halaman).
- **Progres dan skor.** Hanya dirender bila soal lebih dari satu; kuis satu soal
  tidak menampilkan total palsu.
- **Urutan aset.** WordPress merender template block sebelum `wp_head()`
  (`wp-includes/template-canvas.php`), jadi shortcode di dalam template berjalan
  sebelum hook `wp_enqueue_scripts`. Karena `wp_localize_script()` hanya
  menempelkan data pada handle yang sudah terdaftar, kuis mendaftarkan asetnya
  sendiri saat dirender (`eh_register_quiz_assets()` dipanggil dari
  `eh_quiz_enqueue_assets()`). Komponen lain yang memuat aset dari dalam
  shortcode block template perlu melakukan hal yang sama.
- **Pengujian.** `tests/check-quiz.php` (data, markup, kunci tidak bocor,
  enqueue, multi-soal) dan `tests/quiz.test.cjs` (perilaku dengan jsdom).
