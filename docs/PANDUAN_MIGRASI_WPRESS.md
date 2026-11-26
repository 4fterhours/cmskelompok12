# Panduan Migrasi Konten WPress (Fase 1)

> Alat sekali-pakai untuk memindahkan **6 Media Edukasi + 11 Kasus + 16 Post**
> dari situs sumber ke situs target, tanpa restore `.wpress`, tanpa mengganti
> database, dan tanpa menyentuh konten yang sudah ada — kecuali **lima Post
> pengujian** yang boleh diganti lewat pemetaan eksplisit (§5.1).
>
> Status: **alat siap, belum ada data yang diimpor.** Semua perintah di bawah
> ini pada tahap ini hanya untuk **dry-run**.

## 1. Ringkasan

| Aspek | Keputusan |
|---|---|
| Sumber data | Paket JSON dari ChatGPT (lihat `tools/migration/MANIFEST_FORMAT.md`). Tidak perlu upload `.wpress`. |
| Lokasi alat | `C:\Xampp\htdocs\cms\tools\migration\` (root WP = root repo) |
| Mode default | **Dry-run** — tidak menulis database |
| Import | Selalu **Draft**, author = admin existing, tanggal asli |
| WP-CLI | Tidak diperlukan; cukup PHP bawaan XAMPP |
| Yang tidak diimpor | Agenda (`wr4`), komentar, attachment/PDF, user baru |
| Replace | **Hanya lima Post pengujian** (ID 47/49/51/53/55) lewat pemetaan eksplisit; selebihnya insert-only |
| Rollback | ID hasil impor yang terverifikasi dihapus; hasil replace dipulihkan ke konten lama (bila belum diedit) |

Isi direktori:

```
tools/migration/
├── migrate.php            # CLI: dry-run (default), --import, --rollback
├── dry-run-web.php        # Dry-run via browser (admin + nonce, read-only)
├── lib/EhMig.php          # Logika murni: parsing, validasi, duplikasi, hash
├── lib/EhMigWp.php        # Adapter WordPress (admin, CPT, term, impor Draft)
├── lib/EhMigCli.php       # Alur CLI + bantuan
├── data/                  # manifest.json masuk di sini (diblokir dari web)
│   ├── sample-manifest.json
│   ├── .htaccess
│   └── .gitignore
├── tests/                 # 175 assertion, tanpa database
├── MANIFEST_FORMAT.md     # Format paket data untuk ChatGPT
└── README.md              # Referensi cepat
```

## 2. Prasyarat di XAMPP

1. WordPress target berjalan: `http://localhost/cms` (sesuai `AGENTS.md`).
2. Plugin `edukasi-hukum-core` **aktif** dan tema `edukasi-hukum` terpasang —
   alat berhenti bila CPT/taxonomy belum ada.
3. Minimal satu akun **administrator** existing (mis. `admin`). Alat tidak
   membuat akun baru.
4. Backup database sebelum *import* sungguhan (dry-run tidak perlu, karena
   tidak menulis apa pun).
5. PHP CLI XAMPP tersedia: `C:\xampp\php\php.exe -v`.

> Catatan: alat ini tidak dijalankan pada sesi ini karena sandbox tidak memiliki
> PHP/WordPress. Pengujian otomatis dijalankan dengan PHP-WASM + stub WordPress
> in-memory (lihat bagian 7).

## 3. Menyiapkan paket data

1. Minta ChatGPT menyiapkan `manifest.json` sesuai
   `tools/migration/MANIFEST_FORMAT.md`.
2. Simpan **di luar document root** (disarankan) — CLI tidak memerlukan letak
   tertentu:

   ```powershell
   mkdir $env:USERPROFILE\migrasi -Force
   # salin manifest.json ke $env:USERPROFILE\migrasi\manifest.json
   ```

   Letak di dalam situs juga bisa (`tools\migration\data\`) — direktori itu
   sudah diblokir `.htaccess` dan `.gitignore`-nya hanya melacak
   `sample-manifest.json`. Jangan simpan di `wp-content/uploads/`, jangan
   commit manifest nyata ke Git, dan jangan memakai URL `http(s)://` sebagai
   `--manifest` (ditolak).
3. Cek cepat jumlah item: `6 + 11 + 16 = 33`, tanpa `agenda` dan tanpa komentar.

## 4. Dry-run (wajib dilakukan pertama)

Buka PowerShell di root WordPress:

```powershell
cd C:\Xampp\htdocs\cms
C:\xampp\php\php.exe tools\migration\migrate.php `
  --manifest=$env:USERPROFILE\migrasi\manifest.json `
  --as-user=admin `
  --result=$env:USERPROFILE\migrasi\dry-run-01.json
```

Keluaran yang diharapkan:

```
Mode: dry-run | Item: 33
  would-import: 31
  skip-conflict-slug: 1
  error: 1
 - [media-edukasi] ... => would-import
     ! eh_link_materi diisi dari blok YouTube di konten.
 - [media-edukasi] ... (podcast) => would-import
     ! Podcast YouTube: renderer saat ini menampilkan CTA "Dengarkan" ...
 - [media-edukasi] ... (podcast) => would-import {CTA: Tonton Podcast}
 - [media-edukasi] ... (pdf)  => would-import {BLOCKED/Draft, PERLU PEMETAAN URL}
     ! PDF tanpa URL eksternal valid — tetap Draft, tidak memakai localhost, tidak sideload.
     ! Konten mengandung 1 URL lokal (localhost/127.0.0.1) ... ditandai needs_url_mapping.
Dry-run selesai. Rencana ditulis ke: ...\dry-run-01.json
Tidak ada data yang ditulis ke database.
```

Yang perlu diperiksa pada `dry-run-01.json`:

- `entries[].action` — `would-import` boleh; `skip-already-imported` /
  `skip-conflict-slug` berarti sudah ada di target (aman, tidak menimpa);
  `error` harus diperbaiki di manifest.
- `blocked: true` hanya untuk PDF tanpa URL eksternal (tetap Draft).
- `needs_url_mapping: true` + `url_mapping[]` untuk konten yang memuat URL
  `localhost/...` (mis. `http://localhost/edukasihukum/wp-content/uploads/...`).
  Konten **tidak** ditulis ulang otomatis dan URL lokal tidak pernah dipakai
  sebagai URL publik; `suggested_path` hanya usulan untuk dipetakan manual.
- `expected_cta: "Tonton Podcast"` untuk podcast YouTube **hanya catatan**;
  tampilan tetap mengikuti renderer saat ini (lihat bagian 9).
- `eh_link_materi` tidak boleh berisi `localhost`.
- Dua "Hukum Pidana" muncul sebagai dua entri berbeda.

### Alternatif: dry-run dari browser

Berguna bila tidak ingin memakai terminal, dan tetap read-only:

1. Login wp-admin sebagai administrator.
2. Buka tautan ber-nonce:
   `http://localhost/cms/tools/migration/dry-run-web.php?manifest=manifest.json&_wpnonce=<nonce>`
   (buka halaman tanpa nonce untuk mendapat tautan "Minta tautan dry-run
   ber-nonce").
3. Halaman menampilkan tabel rencana dan menulis `data/result-*.json`.
   Tidak ada tombol impor — impor hanya lewat CLI.

> Catatan `.htaccess`: Apache XAMPP memblokir `migrate.php` dan `lib/*.php` dari
> web; hanya `dry-run-web.php` yang dapat diakses, itupun wajib login admin +
> nonce. Bila Apache tidak memakai `.htaccess` (mis. server lain), tambahkan
> aturan setara sebelum menaruh alat di server publik.

## 5. Import bertahap (belum dijalankan pada tahap ini)

Urutan yang disarankan — satu tipe per langkah, dicek di wp-admin setelahnya:

```powershell
$m = "$env:USERPROFILE\migrasi\manifest.json"

# 1) Kasus (11)
C:\xampp\php\php.exe tools\migration\migrate.php --import `
  --manifest=$m --as-user=admin --only=kasus --result=import-kasus.json

# 2) Media Edukasi (6)
C:\xampp\php\php.exe tools\migration\migrate.php --import `
  --manifest=$m --as-user=admin --only=media-edukasi --result=import-media.json

# 3) Post (16)
C:\xampp\php\php.exe tools\migration\migrate.php --import `
  --manifest=$m --as-user=admin --only=post --result=import-post.json
```

Pembatasan tambahan: `--limit=N` dan `--offset=N` (mis. uji 1 item lebih dulu),
`--source-id=201` untuk satu item.

Jaminan saat import:

- `post_status` selalu `draft`; tidak ada publish otomatis.
- Post dibuat baru (`wp_insert_post`). Satu-satunya `wp_update_post` adalah
  lima replace eksplisit di §5.1; item lain tidak pernah memperbarui existing.
- Bila `source_id` sudah ada → dilewati (idempoten).
- Bila slug sudah dipakai konten lain → dilewati (`skip-conflict-slug`),
  konten existing **tidak** ditimpa.
- Tanggal `post_date` = tanggal sumber; `post_author` = admin `--as-user`.
- `status_kasus` tidak diisi; `eh_instansi`/`eh_tahun`/`eh_nomor_perkara` hanya
  bila eksplisit di manifest.
- Setiap post hasil import menyimpan `_eh_migration_source_id`,
  `_eh_migration_source_type`, `_eh_migration_source_hash`.

### 5.1 Replace lima Post pengujian (pengecualian terbatas)

Lima Post pengujian di situs target boleh ditimpa oleh lima tulisan sumber.
Ini **satu-satunya** pengecualian kebijakan insert-only dan tidak dapat
diaktifkan lewat manifest: pemetaannya tetap di `eh_mig_replace_map()`
(`tools/migration/lib/EhMig.php`). Tidak perlu menghapus konten lewat Trash
atau phpMyAdmin.

| Target ID | Kondisi target yang harus cocok **persis** (post_type · judul · slug) | Item sumber (judul) | Slug hasil |
|---|---|---|---|
| `47` | `post` · `Hukum Pidana` · `hukum-pidana` | `HUKUM PIDANA` | `hukum-pidana` |
| `49` | `post` · `1` · `1` | `HUKUM PERDATA` | `hukum-perdata-pengantar` |
| `51` | `post` · `2` · `2` | `HUKUM INFORMASI DAN TRANSAKSI ELEKTRONIK (ITE)` | `hukum-ite-pengantar` |
| `53` | `post` · `3` · `3` | `HUKUM PERLINDUNGAN KONSUMEN` | `hukum-konsumen-pengantar` |
| `55` | `post` · `4` · `4` | `HUKUM KETENAGAKERJAAN` | `hukum-ketenagakerjaan-pengantar` |

Cara kerja:

- Item sumber dicocokkan lewat **judul** (tidak peka huruf besar/kecil, spasi
  dirapikan); satu target hanya boleh diklaim satu item. Judul harus sama
  dengan judul **aktual** di manifest — singkatan tidak dicocokkan. Contoh:
  item ITE memakai `HUKUM INFORMASI DAN TRANSAKSI ELEKTRONIK (ITE)`, sedangkan
  `HUKUM ITE` tidak memicu replace. Item lain — termasuk semua `kasus`,
  `media-edukasi`, dan Post di luar lima pemetaan — tetap insert-only.
- Sebelum menulis, migrator memverifikasi **ID, `post_type`, judul saat ini,
  dan slug saat ini** secara persis. Bila satu saja tidak cocok, entri menjadi
  `error`, konten target **tidak disentuh**, dan `--import` selesai dengan exit
  code 1.
- ID post target **dipertahankan**; judul, isi, excerpt, tanggal, slug, author
  (admin `--as-user`), dan taxonomy diganti sesuai kebijakan migrasi.
  **Featured image tidak diganti** oleh migrator.
- Hasil replace tetap **Draft** untuk direview.
- Konten lama dicadangkan lengkap di meta `_eh_migration_replace_backup`
  (seluruh field post, taxonomy, metadata non-migrasi, featured image, dan
  snapshot 12-field) beserta `_eh_migration_replace_backup_hash`.
- Import ulang bersifat idempoten: target yang sudah di-replace dilewati
  (`skip-already-imported`) sehingga cadangan konten asli tidak tertimpa.

Dry-run menampilkan `would-replace` beserta penanda `REPLACE #<id>`. Contoh
ringkasan yang diharapkan:

```
Mode: dry-run | Item: 27
  would-import: 22
  would-replace: 5
  skip-conflict-slug: 0
  error: 0
```

## 6. Rollback

Rollback hanya menghapus post yang **dibuat oleh impor** dan identitasnya
cocok. Post existing tidak pernah menjadi kandidat.

```powershell
# Lihat kandidat (default dry-run, tidak menghapus)
C:\xampp\php\php.exe tools\migration\migrate.php --rollback `
  --result=tools\migration\data\import-kasus.json --as-user=admin

# Hapus permanen (hanya kandidat terverifikasi)
C:\xampp\php\php.exe tools\migration\migrate.php --rollback `
  --result=tools\migration\data\import-kasus.json --as-user=admin --execute
```

Verifikasi per post (semua harus terpenuhi):

1. `get_post()` ada;
2. meta `_eh_migration_source_id` + `_eh_migration_source_type` sama dengan
   entri manifest;
3. **snapshot** `_eh_migration_target_snapshot` (disimpan saat import) identik
   dengan snapshot kondisi aktual, dan sidik jari
   `_eh_migration_target_fingerprint` konsisten dengan snapshot itu.

Snapshot direkam dengan membaca ulang post setelah insert, sehingga nilainya
sama dengan yang benar-benar tersimpan WordPress (termasuk penyesuaian
`post_date_gmt`). Snapshot memiliki `snapshot_version`; snapshot v1 (sebelum
`post_date_gmt` & presisi detik) otomatis di-upgrade saat rollback dan akan
ditolak bila tidak dapat dibandingkan.

Snapshot mencakup **seluruh field yang ditulis migrator**:

| Field | Keterangan |
|---|---|
| `post_title` | judul |
| `post_content` | isi Gutenberg |
| `post_excerpt` | excerpt |
| `post_name` | slug |
| `post_status` | status publikasi (Draft saat import) |
| `post_date` | tanggal lokal, **presisi sampai detik** (nilai apa adanya dari DB) |
| `post_date_gmt` | tanggal GMT yang ditulis `wp_insert_post()` (nilai hasil simpan WordPress) |
| `post_author` | penulis (admin existing) |
| `post_type` | tipe konten |
| `terms` | taxonomy yang diimpor (`jenis_media` / `bidang_hukum` / `category`, `post_tag`, `topik`) — urutan & duplikat diabaikan |
| `meta` | metadata yang diimpor (`eh_link_materi`, `eh_instansi`, `eh_tahun`, `eh_nomor_perkara`) |
| `featured_image` | attachment ID; migrator tidak menyetelnya (0), jadi featured image yang ditambahkan pengguna terdeteksi sebagai perubahan |

Metadata identitas migrasi (`_eh_migration_source_id`, `_eh_migration_source_type`,
`_eh_migration_source_hash`) dan sidik jari itu sendiri **tidak** ikut
dibandingkan.

### 6.1 Dua jalur rollback

| Asal entri | Aksi rollback |
|---|---|
| Hasil insert (`imported`) | Post **dihapus** permanen (ID hasil impor). |
| Hasil replace (`replaced`) | Konten lama **dipulihkan** dengan ID yang sama dari `_eh_migration_replace_backup`: judul, isi, excerpt, slug, status, tanggal, author, taxonomy, metadata, dan featured image. Meta migrasi dibersihkan. |

Entri replace hanya dipulihkan bila konten hasil migrasi **belum diedit**.
Bila pengguna sudah mengeditnya (judul, isi, excerpt, slug, status, tanggal,
author, taxonomy, metadata, atau featured image), entri **dilewati** dan hasil
edit dipertahankan. Ringkasan eksekusi menampilkan kedua jalur:

```
Rollback selesai: 5 dipulihkan, 2 dihapus, 0 gagal.
```

Bila satu field saja berubah, entri **tidak dihapus** dan alasannya dilaporkan,
mis.:

```
Rollback (EXECUTE): 1 post terverifikasi.
 - [kasus] Utuh (target #500)
 . DILEWATI #501 [kasus] Judul — konten sudah diedit setelah import (judul)
 . DILEWATI #502 [kasus] Tax — konten sudah diedit setelah import (taxonomy)
 . DILEWATI #503 [kasus] Excerpt — konten sudah diedit setelah import (excerpt)
 . DILEWATI #504 [kasus] Status — konten sudah diedit setelah import (status publikasi)
 . DILEWATI #505 [kasus] Slug — konten sudah diedit setelah import (slug)
 . DILEWATI #506 [kasus] Featured — konten sudah diedit setelah import (featured image)
 . DILEWATI #507 [media-edukasi] Link — konten sudah diedit setelah import (metadata (mis. Link Materi))
 . DILEWATI #508 [kasus] Detik — konten sudah diedit setelah import (tanggal)
 . DILEWATI #509 [kasus] Gmt — konten sudah diedit setelah import (tanggal (GMT))
```

Post tanpa snapshot (mis. hasil import versi alat sebelumnya), snapshot rusak,
atau sidik jari yang tidak konsisten dengan snapshot juga **tidak** dihapus.

Jadi konten hasil import yang sudah Anda edit di wp-admin — termasuk mengganti
taxonomy, excerpt, Link Materi, featured image, slug, atau status — aman dari
rollback.

## 7. Pengujian

Tanpa database dan tanpa WordPress:

```powershell
# Di mesin dengan PHP (XAMPP)
C:\xampp\php\php.exe tools\migration\tests\run-tests.php
C:\xampp\php\php.exe tools\migration\tests\run-cli-tests.php
C:\xampp\php\php.exe tools\migration\tests\run-web-tests.php
```

Hasil terakhir (PHP 8.1.28 via PHP-WASM): **183 + 367 + 70 = 620 assertion
lulus, 0 gagal**, plus 5 uji renderer podcast
(`php tools/migration/tests/run-renderer-test.php`, membaca fungsi asli tema).
Pada mesin tanpa PHP:

```bash
npm install --no-save php-wasm
node tools/migration/tests/run-node.cjs
```

Cakupan uji:

| Berkas | Isi |
|---|---|
| `tests/run-tests.php` | Parsing JSON (kosong/rusak/array), validasi manifest, kebijakan tipe (agenda `wr4`, page, attachment), field wajib & tanggal, `jenis_media` tunggal/kanonis, ekstraksi YouTube (embed/iframe/youtu.be/shorts/nocookie/dedup), validasi `eh_link_materi` & localhost, PDF blocked, Pidana+ITE, `status_kasus` tidak diisi, metadata kasus tidak dikarang, post/kategori/tag/topik, komentar tidak bocor, identitas & hash idempoten, dua "Hukum Pidana" bukan duplikat, konflik slug, manifest hasil, filter rollback, **pemetaan replace** (lima ID, empat slug terbaca, judul sumber aktual ITE `HUKUM INFORMASI DAN TRANSAKSI ELEKTRONIK (ITE)` vs singkatan `HUKUM ITE`, blokir judul/slug/tipe/target hilang, idempoten, klaim ganda, item di luar mapping tetap insert-only). |
| `tests/run-cli-tests.php` | End-to-end dengan stub WordPress in-memory: dry-run tidak menulis, wajib admin existing, `--execute` liar ditolak, import Draft + tanggal asli + author + meta + terms, agenda dikecualikan, tanpa attachment, import kedua idempoten, konflik slug tidak menimpa, import bertahap, rollback dry-run vs `--execute`, entri tercemar tidak terhapus, manifest rusak, CPT/taxonomy hilang, manifest di luar root, **rollback vs 9 jenis edit pengguna** (judul, taxonomy, excerpt, slug, status, featured image, Link Materi, detik `post_date`, `post_date_gmt`), snapshot rusak/tidak konsisten/tanpa snapshot, upgrade snapshot v1, **replace lima Post** (dry-run `would-replace: 5`/`would-import: 2`/`skip-conflict-slug: 0`/`error: 0`, ID dipertahankan, Draft, slug terbaca, taxonomy & tanggal diganti, featured image utuh, cadangan asli tidak tertimpa saat import ulang, blokir saat judul target berubah, rollback memulihkan konten lama, rollback melewati hasil edit pengguna, regresi judul singkat ITE tidak menjadi replace dan slug `2` tetap `skip-conflict-slug`, judul target berubah tetap diblokir). |
| `tests/run-web-tests.php` | Otorisasi (login/admin/nonce → 403), resolusi manifest anti path-traversal, rencana read-only (termasuk lima `would-replace`), audit source `dry-run-web.php` & `migrate.php` (tanpa `wp_insert_post`, ada guard `PHP_SAPI`, ada `manage_options` + nonce). |
| `tests/run-renderer-test.php` | Mengekstrak & menjalankan fungsi asli `eh_media_video_provider`, `eh_media_audio_provider`, `eh_media_embed_iframe` dari tema untuk membuktikan perilaku podcast YouTube (bukti temuan §9.1). |
| `tests/wp-stubs.php` | Stub `wp_insert_post`, `get_posts`, meta, term, user admin, plus `wp_slash`/`wp_unslash` agar korupsi backslash terdeteksi. **Bukan** WordPress; jangan dimuat di situs nyata. |

## 8. Keamanan & kebijakan data

| Kontrol | Implementasi |
|---|---|
| Akses admin | `--as-user` wajib user `administrator` existing (`manage_options`); web: `is_user_logged_in()` + `current_user_can('manage_options')`. |
| Nonce | `dry-run-web.php` mensyaratkan `_wpnonce` aksi `eh_mig_dryrun`. |
| Validasi input | `sanitize_file_name`/`sanitize_text_field`/`wp_unslash` untuk input web; validasi tipe, slug, tanggal, URL di `lib/EhMig.php`. |
| Manifest tidak publik | `tools/migration/data/.htaccess` (`Require all denied`), `index.php` kosong, `.gitignore` hanya melacak contoh. |
| Tanpa data sensitif | Manifest hasil tidak memuat komentar/email; pesan galat hanya judul & tipe. |
| Dry-run tidak import | Mode ditentukan `--import`; tanpa itu tidak ada `wp_insert_post`. |
| Tanpa localhost publik | `eh_mig_is_valid_link_materi()` menolak host tanpa titik & loopback; URL lokal di konten hanya dilaporkan (`needs_url_mapping`), tidak pernah diterbitkan. |
| Manifest di luar webroot | `--manifest` menerima path filesystem mana pun (URL HTTP ditolak); halaman web hanya membaca `data/` dengan resolusi anti-traversal. |
| Tanpa sideload PDF | Tidak ada `media_handle_sideload`/`wp_insert_attachment` di alat. |
| Tanpa user baru | Hanya `get_user_by` + `wp_set_current_user`. |
| Tanpa hapus/ubah existing | Insert-only, **kecuali** lima replace eksplisit (§5.1) yang memverifikasi ID + post_type + judul + slug target lebih dulu; rollback terverifikasi by ID hasil impor **dan** snapshot seluruh field migrasi (judul, isi, excerpt, slug, status, tanggal, author, taxonomy, meta, featured image). |

## 9. Batasan yang diketahui

1. **Podcast YouTube — perlu integrasi terpisah (belum ada di PR #15).**
   Terverifikasi dari kode `dynamic-content.php`:
   - `eh_media_source_shortcode()` cabang `podcast` memanggil
     `eh_media_audio_provider()` yang **hanya** mengenali Spotify dan
     SoundCloud (`podcast` tidak pernah memanggil `eh_media_video_provider`).
   - `eh_media_embed_iframe()` hanya mengizinkan host
     `www.youtube.com`, `player.vimeo.com`, `open.spotify.com`,
     `w.soundcloud.com` — jadi embed YouTube tidak akan dihasilkan untuk
     podcast.
   - Hasilnya: podcast dengan URL YouTube menampilkan tautan teks
     **"Dengarkan"**, bukan embed atau "Tonton Podcast".

   `expected_cta: "Tonton Podcast"` di manifest hasil **hanya penanda untuk
   reviewer** dan **tidak mengubah tampilan apa pun**. Label/embed podcast
   YouTube harus ditangani sebagai perubahan tema terpisah (mis.
   `eh_media_audio_provider()` mengenali YouTube atau cabang `podcast`
   memakai provider video) dengan pengujian tema sendiri.
2. **PDF tanpa URL eksternal**: tetap Draft dengan `eh_link_materi` kosong
   (sesuai kebijakan). Template single media akan menampilkan notice; isi konten
   tetap utuh untuk ditinjau manual.
3. **Konten localhost di dalam `content`**: tidak ditulis ulang otomatis,
   hanya diberi peringatan. Perbaikan manual di wp-admin setelah review.
4. **Taxonomy `topik`** hierarkis tetapi alat membuat term datar (tanpa induk).
   Bila ChatGPT menyertakan hierarki, sesuaikan manual setelah import.
5. **Konten yang dipindah ke Trash** tetap dihitung "sudah diimpor" (tidak
   membuat duplikat). Untuk rollback, post berstatus Trash tetap harus lolos
   verifikasi sidik jari.
5. **Term baru** dibuat otomatis dengan label kanonis (`ITE`, `PDF`, dst.) bila
   belum ada; term existing tidak pernah di-rename.
7. Alat mengasumsikan satu situs (bukan multisite) dan prefix `wp_` default.

## 10. Checklist Go/No-Go sebelum import

- [ ] `php tools\migration\tests\run-tests.php` → 0 gagal.
- [ ] `php tools\migration\tests\run-cli-tests.php` → 0 gagal.
- [ ] Dry-run: 33 item, tanpa `agenda`, `error` = 0.
- [ ] Dua "Hukum Pidana" terlihat sebagai dua entri.
- [ ] Kasus penyadapan: `pidana` + `ite`.
- [ ] Semua `media-edukasi` punya tepat satu `jenis_media`.
- [ ] Tidak ada `eh_link_materi` berisi `localhost`.
- [ ] Daftar `needs_url_mapping` sudah direview dan diputuskan (perbaiki manual
      setelah import; jangan publish sebelum URL benar).
- [ ] Backup database terbaru tersedia di luar webroot.
- [ ] Import dijalankan bertahap per tipe, dicek di wp-admin setiap langkah.
- [ ] Manifest hasil tiap langkah disimpan (dibutuhkan rollback).

## 11. Rujukan

- `tools/migration/README.md` — referensi cepat CLI.
- `tools/migration/MANIFEST_FORMAT.md` — format paket data untuk ChatGPT.
- `docs/CONTENT_MODEL.md` — model konten target (CPT, taxonomy, meta).
- `docs/AUDIT_DYNAMIC_CONTENT.md` — perilaku renderer & shortcode.
