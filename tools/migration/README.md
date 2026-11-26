# Alat Migrasi Edukasi Hukum (sekali-pakai)

Utilitas untuk memindahkan konten dari situs sumber ke situs target **tanpa**
restore `.wpress`, tanpa mengganti database, dan tanpa menimpa konten existing —
kecuali **lima Post pengujian** yang boleh diganti lewat pemetaan eksplisit.

- **Default aman:** menjalankan `migrate.php` tanpa `--import` = **dry-run**.
- **Import selalu Draft**, tidak pernah publish otomatis.
- **Insert-only**, kecuali lima replace eksplisit (ID 47/49/51/53/55) yang
  memverifikasi ID + post_type + judul + slug target lebih dulu.
- **Tanpa WP-CLI** — cukup PHP bawaan XAMPP.
- **Tanpa sideload** PDF/attachment, tanpa URL localhost publik, tanpa user baru.

Runbook lengkap (XAMPP, langkah per langkah): `docs/PANDUAN_MIGRASI_WPRESS.md`.
Format paket data untuk ChatGPT: `MANIFEST_FORMAT.md`.

## Mulai cepat

```powershell
cd C:\Xampp\htdocs\cms
C:\xampp\php\php.exe tools\migration\migrate.php --manifest=tools\migration\data\manifest.json --as-user=admin
```

Tanpa argumen `--import`, perintah di atas hanya menulis rencana JSON ke
`tools/migration/data/result-*.json`.

## Perintah

| Perintah | Efek |
|---|---|
| `--manifest=PATH --as-user=LOGIN` | Dry-run (default). Tidak menulis DB. |
| `--import` | Buat konten baru sebagai **Draft**; lewati yang sudah ada. Lima Post pengujian di-replace (ID dipertahankan). |
| `--only=TYPE` | Filter `media-edukasi` / `kasus` / `post`. |
| `--source-id=ID` | Proses satu item. |
| `--limit=N --offset=N` | Import bertahap. |
| `--result=PATH` | Lokasi manifest hasil (default `data/result-<waktu>.json`). |
| `--rollback --result=PATH` | Rollback **dry-run**: daftar kandidat hapus. |
| `--rollback --result=PATH --execute` | Hapus post hasil impor; pulihkan konten lama hasil replace (bila belum diedit). |
| `--wp-load=PATH` | Path `wp-load.php` bila tidak dijalankan dari root WP. |
| `--help` | Bantuan. |

Mode lain yang tidak sah (mis. `--execute` tanpa `--import`/`--rollback`)
ditolak dengan exit code 1.

## Replace lima Post pengujian

`eh_mig_replace_map()` (`lib/EhMig.php`) adalah satu-satunya pengecualian
insert-only. Pemetaan tetap (bukan dari manifest):

| Target | Harus cocok persis saat ini | Sumber (judul) | Slug hasil |
|---|---|---|---|
| `47` | post · `Hukum Pidana` · `hukum-pidana` | HUKUM PIDANA | `hukum-pidana` |
| `49` | post · `1` · `1` | HUKUM PERDATA | `hukum-perdata-pengantar` |
| `51` | post · `2` · `2` | HUKUM INFORMASI DAN TRANSAKSI ELEKTRONIK (ITE) | `hukum-ite-pengantar` |
| `53` | post · `3` · `3` | HUKUM PERLINDUNGAN KONSUMEN | `hukum-konsumen-pengantar` |
| `55` | post · `4` · `4` | HUKUM KETENAGAKERJAAN | `hukum-ketenagakerjaan-pengantar` |

- Judul sumber harus sama dengan judul aktual manifest (singkatan seperti
  `HUKUM ITE` tidak dicocokkan).
- Mismatch satu field saja → entri `error`, konten target tidak disentuh.
- ID dipertahankan, hasil **Draft**, featured image tidak diganti.
- Konten lama dicadangkan (`_eh_migration_replace_backup`) dan dipulihkan oleh
  rollback selama hasil migrasi belum diedit pengguna.

## Pengujian

```powershell
C:\xampp\php\php.exe tools\migration\tests\run-tests.php       # logika murni
C:\xampp\php\php.exe tools\migration\tests\run-cli-tests.php   # alur CLI + stub WP
```

```powershell
C:\xampp\php\php.exe tools\migration\tests\run-web-tests.php       # otorisasi, nonce, anti-traversal, read-only
C:\xampp\php\php.exe tools\migration\tests\run-renderer-test.php    # bukti perilaku podcast YouTube di tema
```

Tanpa PHP terpasang: `npm install --no-save php-wasm && node tools/migration/tests/run-node.cjs`
(set `PHP_VERSION=8.1` untuk menguji dengan PHP 8.1).

Hasil rujukan: **620 assertion lulus, 0 gagal** (183 logika + 367 CLI + 70 web) + 5 uji renderer podcast, pada
PHP 8.1.28 (PHP-WASM) dan PHP 8.4, tanpa database.

## Struktur

```
migrate.php        CLI
dry-run-web.php    Dry-run browser (admin + nonce, read-only)
lib/EhMig.php      Logika murni: validasi, kebijakan, ekstraksi YouTube, hash
lib/EhMigWp.php    Adapter WordPress: admin, CPT/taxonomy, term, impor Draft
lib/EhMigCli.php   Alur CLI
lib/EhMigWeb.php   Otorisasi, resolusi manifest anti-traversal, rencana read-only
data/              manifest.json (diblokir .htaccess, di-.gitignore)
tests/             Pengujian + stub WordPress in-memory
```

## Keamanan

- CLI: `--as-user` harus login `administrator` existing.
- Web: login admin + nonce `eh_mig_dryrun`; tidak ada jalur impor via browser.
- `data/.htaccess` menolak akses publik ke manifest & hasil.
- `tools/migration/.htaccess` menolak akses web ke `migrate.php` dan `lib/*`.
- Rollback hanya menyentuh post yang meta identitas sumbernya cocok; entri replace dipulihkan (bukan dihapus) dari cadangan konten lama.
- Featured image tidak pernah diganti oleh migrator.

## Kebijakan yang ditegakkan alat

| Kebijakan | Implementasi |
|---|---|
| Agenda `wr4` dikecualikan | `eh_mig_denied_agenda()`; tipe `agenda` selalu `skip-agenda`/`skip-type`. |
| Komentar tidak diimpor | Field `comments` diabaikan + peringatan; tidak masuk manifest hasil. |
| Posts tetap `post` | Kategori `artikel` hanya peringatan, bukan konversi. |
| `jenis_media` tunggal & kanonis | Wajib tepat satu dari `video/pdf/infografis/artikel/podcast/foto`. |
| YouTube → `eh_link_materi` | Ekstraksi blok embed/iframe/youtu.be; URL kanonis `watch?v=`. |
| Podcast YouTube ber-CTA | `expected_cta: "Tonton Podcast"` di manifest hasil. |
| PDF tanpa URL eksternal | `blocked: true`, tetap Draft, tanpa localhost, tanpa sideload. |
| `status_kasus` | Selalu dikosongkan, tidak diisi otomatis. |
| Metadata kasus | Hanya `eh_instansi`/`eh_tahun`/`eh_nomor_perkara` eksplisit. |
| Tanggal asli | `date` wajib `Y-m-d H:i:s`, dipakai apa adanya. |
| Tanpa user baru | Hanya admin existing. |
| Idempoten | Identitas `tipe:source_id` + meta `_eh_migration_source_*`. |
| Tidak menimpa | Insert-only; slug bentrok = `skip-conflict-slug`. |
