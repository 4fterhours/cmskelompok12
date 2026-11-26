<?php
/**
 * Utilitas migrasi sekali-pakai — logika murni (tanpa WordPress).
 *
 * File ini TIDAK memanggil fungsi WordPress apa pun sehingga dapat diuji
 * tanpa instalasi WP (lihat tests/). Semua keputusan kebijakan migrasi
 * (CPT yang diizinkan, penolakan localhost, PDF tanpa URL eksternal tetap
 * Draft, status_kasus tidak diisi otomatis, agenda wr4 dikecualikan,
 * komentar tidak diimpor) ditegakkan di sini dan dipakai ulang oleh
 * migrate.php (CLI) maupun dry-run-web.php (browser).
 *
 * @package Edukasi_Hukum_Migration
 */

if ( ! defined( 'EH_MIG_LOADED' ) ) {
	define( 'EH_MIG_LOADED', true );
}

/**
 * Tipe konten yang boleh dimigrasi. Agenda, usulan-kasus, eh_pertanyaan,
 * attachment, page, dan tipe lain selalu ditolak.
 *
 * @return string[]
 */
function eh_mig_allowed_types() {
	return array( 'media-edukasi', 'kasus', 'post' );
}

/**
 * Slug jenis_media kanonis (sesuai default-terms.php + media-jenis-media.php).
 *
 * @return string[]
 */
function eh_mig_allowed_jenis() {
	return array( 'video', 'pdf', 'infografis', 'artikel', 'podcast', 'foto' );
}

/**
 * Judul/slug agenda yang dikecualikan secara eksplisit.
 *
 * @return string[]
 */
function eh_mig_denied_agenda() {
	return array( 'wr4' );
}

/**
 * Pemetaan replace eksplisit: lima Post pengujian di situs target boleh
 * ditimpa oleh lima tulisan sumber.
 *
 * Ini SATU-SATUNYA pengecualian kebijakan insert-only. Setiap entri mengikat
 * satu item sumber (dicocokkan lewat judul) ke satu post target yang sudah
 * ada. Sebelum replace, migrator memverifikasi kondisi target secara exact:
 * ID, post_type, judul saat ini, dan slug saat ini. Bila satu saja tidak
 * cocok, replace DIBLOKIR (tidak ada tebakan, tidak ada pencarian pengganti).
 *
 * Field:
 *  - target_id    ID post target yang dipertahankan.
 *  - target_type  post_type target (hanya `post`).
 *  - target_title Judul target yang harus cocok persis saat ini.
 *  - target_slug  Slug target yang harus cocok persis saat ini.
 *  - source_title Judul item sumber (pembanding, tanpa beda huruf besar/kecil).
 *  - new_slug     Slug hasil replace; empat slug angka diganti slug terbaca.
 *
 * @return array[]
 */
function eh_mig_replace_map() {
	return array(
		array(
			'target_id'    => 47,
			'target_type'  => 'post',
			'target_title' => 'Hukum Pidana',
			'target_slug'  => 'hukum-pidana',
			'source_title' => 'HUKUM PIDANA',
			'new_slug'     => 'hukum-pidana',
		),
		array(
			'target_id'    => 49,
			'target_type'  => 'post',
			'target_title' => '1',
			'target_slug'  => '1',
			'source_title' => 'HUKUM PERDATA',
			'new_slug'     => 'hukum-perdata-pengantar',
		),
		array(
			'target_id'    => 51,
			'target_type'  => 'post',
			'target_title' => '2',
			'target_slug'  => '2',
			// Judul aktual di manifest sumber (bukan singkatan "HUKUM ITE");
			// pemetaan sengaja sempit agar tidak mencocokkan judul lain.
			'source_title' => 'HUKUM INFORMASI DAN TRANSAKSI ELEKTRONIK (ITE)',
			'new_slug'     => 'hukum-ite-pengantar',
		),
		array(
			'target_id'    => 53,
			'target_type'  => 'post',
			'target_title' => '3',
			'target_slug'  => '3',
			'source_title' => 'HUKUM PERLINDUNGAN KONSUMEN',
			'new_slug'     => 'hukum-konsumen-pengantar',
		),
		array(
			'target_id'    => 55,
			'target_type'  => 'post',
			'target_title' => '4',
			'target_slug'  => '4',
			'source_title' => 'HUKUM KETENAGAKERJAAN',
			'new_slug'     => 'hukum-ketenagakerjaan-pengantar',
		),
	);
}

/**
 * Kunci pembanding judul: huruf kecil, spasi dirapikan.
 *
 * Hanya untuk mencocokkan item sumber dengan pemetaan replace; verifikasi
 * kondisi target tetap memakai perbandingan persis (string ===).
 *
 * @param string $text Judul.
 * @return string
 */
function eh_mig_replace_key( $text ) {
	$text = strtolower( trim( (string) $text ) );
	$text = preg_replace( '/\s+/u', ' ', $text );
	return (string) $text;
}

/**
 * Cari pemetaan replace untuk satu plan item (null bila bukan target replace).
 *
 * Pencocokan hanya lewat judul item sumber dan hanya untuk tipe `post`;
 * item di luar lima pemetaan selalu mengikuti kebijakan insert-only.
 *
 * @param array $plan Plan hasil eh_mig_validate_manifest()['items'].
 * @return array|null Entri eh_mig_replace_map() atau null.
 */
function eh_mig_replace_match( $plan ) {
	if ( ! is_array( $plan ) || empty( $plan['normalized'] ) ) {
		return null;
	}
	$type = isset( $plan['normalized']['source_type'] ) ? (string) $plan['normalized']['source_type'] : '';
	if ( 'post' !== $type ) {
		return null;
	}
	$title = isset( $plan['normalized']['title'] ) ? (string) $plan['normalized']['title'] : ( isset( $plan['title'] ) ? (string) $plan['title'] : '' );
	$key   = eh_mig_replace_key( $title );
	if ( '' === $key ) {
		return null;
	}
	foreach ( eh_mig_replace_map() as $map ) {
		if ( eh_mig_replace_key( $map['source_title'] ) === $key ) {
			return $map;
		}
	}
	return null;
}

/**
 * Terapkan pemetaan replace pada plans (logika murni, tanpa menulis apa pun).
 *
 * Untuk setiap item yang cocok dengan pemetaan:
 *  - target harus ada, bertipe sama, dan judul + slug saat ini harus cocok
 *    PERSIS dengan pemetaan; bila tidak, aksi menjadi `error` (diblokir);
 *  - identitas sumber yang sudah terpasang di target membuat item
 *    `skip-already-imported` (idempoten; cadangan asli tidak ditimpa);
 *  - identitas sumber lain yang sudah ada di target memblokir replace;
 *  - slug item diganti `new_slug` (empat slug angka menjadi slug terbaca);
 *  - aksi menjadi `would-replace` dengan `target_id` = ID target dipertahankan.
 *
 * @param array $plans Plans hasil eh_mig_validate_manifest()['items'].
 * @param array $existing Daftar konten target [{id, type, slug, title, identity}].
 * @return array Plans yang diperbarui.
 */
function eh_mig_apply_replace( $plans, $existing ) {
	if ( ! is_array( $plans ) ) {
		return array();
	}
	$by_id = array();
	foreach ( (array) $existing as $row ) {
		if ( is_array( $row ) && isset( $row['id'] ) ) {
			$by_id[ (int) $row['id'] ] = $row;
		}
	}
	$claimed = array();
	foreach ( $plans as $i => $plan ) {
		if ( ! isset( $plan['action'] ) || 'would-import' !== $plan['action'] || empty( $plan['normalized'] ) ) {
			continue;
		}
		$map = eh_mig_replace_match( $plan );
		if ( null === $map ) {
			continue;
		}
		$target_id = (int) $map['target_id'];
		$type      = (string) $plan['normalized']['source_type'];
		$identity  = (string) $plan['normalized']['identity'];

		if ( $type !== (string) $map['target_type'] ) {
			$plans[ $i ]['action']   = 'error';
			$plans[ $i ]['errors'][] = 'Replace #' . $target_id . ' hanya untuk tipe ' . $map['target_type'] . ' (item ini ' . $type . ') — replace diblokir.';
			continue;
		}
		if ( isset( $claimed[ $target_id ] ) ) {
			$plans[ $i ]['action']   = 'error';
			$plans[ $i ]['errors'][] = 'Target replace #' . $target_id . ' sudah diklaim item lain di manifest — replace diblokir.';
			continue;
		}
		$row = isset( $by_id[ $target_id ] ) ? $by_id[ $target_id ] : null;
		if ( null === $row ) {
			$plans[ $i ]['action']   = 'error';
			$plans[ $i ]['errors'][] = 'Target replace #' . $target_id . ' tidak ditemukan — replace diblokir, tidak ada konten baru dibuat.';
			continue;
		}
		$row_identity = isset( $row['identity'] ) ? (string) $row['identity'] : '';
		// Sudah pernah di-replace oleh sumber yang sama: idempoten, jangan
		// menimpa cadangan konten asli dengan hasil migrasi.
		if ( '' !== $row_identity && $row_identity === $identity ) {
			$plans[ $i ]['action']      = 'skip-already-imported';
			$plans[ $i ]['existing_id'] = $target_id;
			$plans[ $i ]['warnings'][]  = 'Sudah pernah di-replace dari identitas ' . $identity . ' — dilewati (idempoten), cadangan konten lama tetap utuh.';
			continue;
		}
		if ( '' !== $row_identity ) {
			$plans[ $i ]['action']   = 'error';
			$plans[ $i ]['errors'][] = 'Target replace #' . $target_id . ' sudah berisi hasil migrasi lain (' . $row_identity . ') — replace diblokir.';
			continue;
		}
		$mismatch = array();
		if ( isset( $row['type'] ) && (string) $row['type'] !== (string) $map['target_type'] ) {
			$mismatch[] = 'post_type (ditemukan "' . (string) $row['type'] . '")';
		}
		if ( ! isset( $row['title'] ) || (string) $row['title'] !== (string) $map['target_title'] ) {
			$mismatch[] = 'judul (ditemukan "' . ( isset( $row['title'] ) ? (string) $row['title'] : '' ) . '", harus "' . $map['target_title'] . '")';
		}
		if ( ! isset( $row['slug'] ) || (string) $row['slug'] !== (string) $map['target_slug'] ) {
			$mismatch[] = 'slug (ditemukan "' . ( isset( $row['slug'] ) ? (string) $row['slug'] : '' ) . '", harus "' . $map['target_slug'] . '")';
		}
		if ( ! empty( $mismatch ) ) {
			$plans[ $i ]['action']   = 'error';
			$plans[ $i ]['errors'][] = 'Target replace #' . $target_id . ' tidak cocok: ' . implode( '; ', $mismatch ) . ' — replace diblokir, konten target tidak disentuh.';
			continue;
		}

		$claimed[ $target_id ] = true;
		// Slug hasil replace ditetapkan pemetaan (bukan tebakan dari manifest).
		$plans[ $i ]['normalized']['slug'] = (string) $map['new_slug'];
		$plans[ $i ]['normalized']['hash'] = eh_mig_source_hash( $plans[ $i ]['normalized'] );
		$plans[ $i ]['slug']               = (string) $map['new_slug'];
		$plans[ $i ]['action']             = 'would-replace';
		$plans[ $i ]['target_id']          = $target_id;
		$plans[ $i ]['replace']            = array(
			'target_id'    => $target_id,
			'target_type'  => (string) $map['target_type'],
			'target_title' => (string) $map['target_title'],
			'target_slug'  => (string) $map['target_slug'],
			'source_title' => (string) $map['source_title'],
			'new_slug'     => (string) $map['new_slug'],
		);
		$plans[ $i ]['warnings'][]         = 'Replace eksplisit #' . $target_id . ' (ID dipertahankan, hasil Draft, konten lama dicadangkan untuk rollback).';
	}
	return $plans;
}

/**
 * Normalisasi slug mirip sanitize_title(): huruf kecil, non-alnum jadi "-".
 *
 * @param string $slug Raw slug.
 * @return string
 */
function eh_mig_normalize_slug( $slug ) {
	$slug = strtolower( trim( (string) $slug ) );
	$slug = preg_replace( '/[^a-z0-9]+/', '-', $slug );
	$slug = trim( $slug, '-' );
	return $slug;
}

/**
 * Validasi tanggal "Y-m-d H:i:s" (tanggal asli dipertahankan apa adanya).
 *
 * @param string $date Raw tanggal.
 * @return bool
 */
function eh_mig_is_valid_date( $date ) {
	if ( ! is_string( $date ) ) {
		return false;
	}
	$date = trim( $date );
	if ( '' === $date ) {
		return false;
	}
	$ts = strtotime( $date );
	if ( false === $ts ) {
		return false;
	}
	// Harus persis format Y-m-d H:i:s setelah normalisasi.
	return date( 'Y-m-d H:i:s', $ts ) === $date;
}

/**
 * Cek apakah URL memakai host localhost / loopback.
 *
 * @param string $url URL.
 * @return bool
 */
function eh_mig_is_localhost_url( $url ) {
	if ( ! is_string( $url ) || '' === trim( $url ) ) {
		return false;
	}
	$host = strtolower( (string) parse_url( trim( $url ), PHP_URL_HOST ) );
	if ( '' === $host ) {
		return false;
	}
	return in_array( $host, array( 'localhost', '127.0.0.1', '::1', '[::1]' ), true );
}

/**
 * Validasi Link Materi — cermin eh_core_is_valid_link_materi():
 * kosong = valid (opsional), selain itu harus http/https absolut dengan
 * host bertitik. localhost (tanpa titik) selalu ditolak.
 *
 * @param mixed $value Raw value.
 * @return bool
 */
function eh_mig_is_valid_link_materi( $value ) {
	if ( ! is_scalar( $value ) ) {
		return false;
	}
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return true;
	}
	$parts = parse_url( $value );
	if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
		return false;
	}
	if ( ! in_array( strtolower( (string) $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
		return false;
	}
	if ( eh_mig_is_localhost_url( $value ) ) {
		return false;
	}
	return 1 === preg_match( '/^[a-z0-9]([a-z0-9\-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9\-]*[a-z0-9])?)+$/i', (string) $parts['host'] );
}

/**
 * Sanitasi Link Materi: kembalikan URL valid atau string kosong.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function eh_mig_sanitize_link_materi( $value ) {
	if ( ! is_scalar( $value ) ) {
		return '';
	}
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return '';
	}
	if ( ! eh_mig_is_valid_link_materi( $value ) ) {
		return '';
	}
	return $value;
}

/**
 * Ekstrak semua URL YouTube dari konten Gutenberg.
 *
 * Mendukung blok embed ({"url":"..."}), iframe embed, dan tautan
 * youtube.com / youtu.be / youtube-nocookie.com dalam bentuk watch,
 * embed, shorts, live, atau youtu.be. Mengembalikan URL kanonis
 * https://www.youtube.com/watch?v=ID (ID 11 karakter).
 *
 * @param string $content post_content Gutenberg.
 * @return string[] Daftar URL kanonis (unik, urut kemunculan).
 */
function eh_mig_extract_youtube_urls( $content ) {
	if ( ! is_string( $content ) || '' === trim( $content ) ) {
		return array();
	}
	$found = array();
	// 1) Blok embed: <!-- wp:embed {"url":"https://..."} -->
	if ( preg_match_all( '/<!--\s*wp:embed\s*(\{.*?\})\s*-->/s', $content, $m ) ) {
		foreach ( $m[1] as $json ) {
			$data = json_decode( $json, true );
			if ( is_array( $data ) && ! empty( $data['url'] ) && is_string( $data['url'] ) ) {
				$canon = eh_mig_canonical_youtube( $data['url'] );
				if ( '' !== $canon ) {
					$found[] = $canon;
				}
			}
		}
	}
	// 2) URL YouTube mentah di mana pun dalam konten (iframe, href, teks).
	if ( preg_match_all( '#https?://[^\s"\'<>]+#i', $content, $m2 ) ) {
		foreach ( $m2[0] as $raw ) {
			$canon = eh_mig_canonical_youtube( $raw );
			if ( '' !== $canon ) {
				$found[] = $canon;
			}
		}
	}
	// Unik, pertahankan urutan pertama.
	$out = array();
	foreach ( $found as $u ) {
		if ( ! in_array( $u, $out, true ) ) {
			$out[] = $u;
		}
	}
	return $out;
}

/**
 * URL YouTube kanonis pertama dari konten, atau string kosong.
 *
 * @param string $content post_content Gutenberg.
 * @return string
 */
function eh_mig_first_youtube( $content ) {
	$urls = eh_mig_extract_youtube_urls( $content );
	return empty( $urls ) ? '' : $urls[0];
}

/**
 * Ubah URL YouTube apa pun menjadi URL watch kanonis, atau '' bila bukan
 * YouTube / ID tidak valid.
 *
 * @param string $url Raw URL.
 * @return string
 */
function eh_mig_canonical_youtube( $url ) {
	if ( ! is_string( $url ) || '' === trim( $url ) ) {
		return '';
	}
	$url = trim( $url );
	$parts = parse_url( $url );
	if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
		return '';
	}
	$host  = strtolower( (string) $parts['host'] );
	$path  = (string) ( isset( $parts['path'] ) ? $parts['path'] : '' );
	$query = array();
	if ( ! empty( $parts['query'] ) ) {
		parse_str( (string) $parts['query'], $query );
	}
	$id = '';
	if ( 'youtu.be' === $host ) {
		$id = trim( $path, '/' );
		// youtu.be/ID?t=.. — ambil segmen pertama saja.
		$id = explode( '/', $id );
		$id = $id[0];
	} elseif ( preg_match( '/(^|\.)youtube(-nocookie)?\.com$/', $host ) ) {
		if ( preg_match( '#^/(?:embed|shorts|live|v|e)/([A-Za-z0-9_\-]{11})#', $path, $m ) ) {
			$id = $m[1];
		} elseif ( isset( $query['v'] ) && is_string( $query['v'] ) ) {
			$id = $query['v'];
		}
	}
	if ( 1 !== preg_match( '/^[A-Za-z0-9_\-]{11}$/', $id ) ) {
		return '';
	}
	return 'https://www.youtube.com/watch?v=' . $id;
}

/**
 * Cek apakah konten mengandung URL localhost (blok file lama, gambar, dll.).
 *
 * @param string $content post_content.
 * @return bool
 */
function eh_mig_contains_localhost( $content ) {
	return ! empty( eh_mig_find_local_urls( $content ) );
}

/**
 * Kumpulkan URL lokal (loopback) di konten agar dapat dipetakan/ditinjau.
 *
 * Mendeteksi host localhost/127.0.0.1/::1, termasuk subdirektori lama seperti
 * `http://localhost/edukasihukum/...`. URL yang tidak dapat diakses dari situs
 * target tidak pernah dipakai sebagai URL publik.
 *
 * @param string $content post_content.
 * @return string[] Daftar URL unik (urut kemunculan).
 */
function eh_mig_find_local_urls( $content ) {
	if ( ! is_string( $content ) || '' === trim( $content ) ) {
		return array();
	}
	$found = array();
	if ( preg_match_all( '#https?://(?:localhost|127\.0\.0\.1|\[::1\])(?::\d+)?[^\s"\'<>)\]]*#i', $content, $m ) ) {
		foreach ( $m[0] as $url ) {
			$url = rtrim( $url, '.,;' );
			if ( '' !== $url && ! in_array( $url, $found, true ) ) {
				$found[] = $url;
			}
		}
	}
	return $found;
}

/**
 * Ubah URL lokal menjadi path relatif situs (pemetaan yang dapat diperiksa).
 *
 * `http://localhost/edukasihukum/wp-content/uploads/a.pdf` -> `/wp-content/...`
 * Path hasil tidak pernah dijadikan URL absolut publik oleh alat ini; nilainya
 * hanya untuk pelaporan agar pengguna dapat memetakan sendiri.
 *
 * @param string $url URL lokal.
 * @return string Path relatif (selalu diawali "/") atau string kosong.
 */
function eh_mig_suggest_mapped_path( $url ) {
	$parts = parse_url( (string) $url );
	if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
		return '';
	}
	$path = isset( $parts['path'] ) ? (string) $parts['path'] : '';
	if ( '' === $path ) {
		return '';
	}
	$segments = array_values( array_filter( explode( '/', $path ), 'strlen' ) );
	if ( empty( $segments ) ) {
		return '/';
	}
	// Buang segmen pertama bila itu nama folder instalasi lama (bukan wp-content).
	if ( 'wp-content' !== $segments[0] && count( $segments ) > 1 ) {
		array_shift( $segments );
	}
	return '/' . implode( '/', $segments );
}

/**
 * Daftar field post yang dibandingkan saat rollback.
 *
 * Hanya field yang ditulis migrator (lihat eh_mig_wp_import_item()). Kunci
 * `featured_image` selalu ada meski migrator tidak menyetelnya, agar featured
 * image yang ditambahkan pengguna setelah import terdeteksi sebagai perubahan.
 * Metadata identitas migrasi & sidik jari sendiri TIDAK termasuk.
 *
 * @return string[]
 */
function eh_mig_snapshot_fields() {
	return array(
		'post_type',
		'post_status',
		'post_title',
		'post_name',
		'post_content',
		'post_excerpt',
		'post_date',
		'post_date_gmt',
		'post_author',
		'terms',
		'meta',
		'featured_image',
	);
}

/**
 * Taxonomy yang ditulis migrator, per tipe konten.
 *
 * @param string $type Tipe post.
 * @return string[]
 */
function eh_mig_snapshot_taxonomies( $type ) {
	if ( 'media-edukasi' === $type ) {
		return array( 'jenis_media' );
	}
	if ( 'kasus' === $type ) {
		return array( 'bidang_hukum' );
	}
	if ( 'post' === $type ) {
		return array( 'category', 'post_tag', 'topik', 'bidang_hukum' );
	}
	return array();
}

/**
 * Key meta yang ditulis migrator untuk tipe tertentu.
 *
 * @param string $type Tipe post.
 * @return string[]
 */
function eh_mig_snapshot_meta_keys( $type ) {
	if ( 'media-edukasi' === $type ) {
		return array( 'eh_link_materi' );
	}
	if ( 'kasus' === $type ) {
		return array( 'eh_instansi', 'eh_tahun', 'eh_nomor_perkara' );
	}
	return array();
}

/**
 * Versi skema snapshot pada meta _eh_migration_target_snapshot.
 *
 * - 1: field awal (post_date dipotong ke menit, tanpa post_date_gmt).
 * - 2: post_date presisi detik + post_date_gmt.
 *
 * @return int
 */
function eh_mig_snapshot_version() {
	return 2;
}

/**
 * Upgrade snapshot versi lama agar dapat dibandingkan dengan skema saat ini.
 *
 * Snapshot v1 tidak memiliki post_date_gmt dan menyimpan post_date sampai
 * menit. Nilai yang tidak ada diisi string kosong (bukan ditebak) agar
 * perbedaan tetap terdeteksi; sidik jari versi lama otomatis tidak cocok,
 * sehingga rollback menolak menghapus dan pengguna dapat memeriksa manual.
 *
 * @param array $snapshot Snapshot tersimpan.
 * @return array {snapshot:array, version:int}
 */
function eh_mig_snapshot_upgrade( $snapshot ) {
	$version = isset( $snapshot['snapshot_version'] ) ? (int) $snapshot['snapshot_version'] : 1;
	$out     = $snapshot;
	if ( ! isset( $out['post_date_gmt'] ) ) {
		$out['post_date_gmt'] = '';
	}
	$out['snapshot_version'] = eh_mig_snapshot_version();
	return array( 'snapshot' => $out, 'version' => $version );
}

/**
 * Normalisasi nilai snapshot menjadi bentuk stabil (string/list/map).
 *
 * @param mixed $value Nilai.
 * @return mixed
 */
function eh_mig_snapshot_normalize( $value ) {
	if ( is_bool( $value ) ) {
		return $value ? '1' : '0';
	}
	if ( is_int( $value ) || is_float( $value ) ) {
		return (string) $value;
	}
	if ( is_array( $value ) ) {
		$is_list = array_keys( $value ) === range( 0, count( $value ) - 1 );
		if ( $is_list ) {
			$out = array();
			foreach ( $value as $v ) {
				$out[] = eh_mig_snapshot_normalize( $v );
			}
			// Urutan tidak bermakna untuk term/meta multi-nilai.
			sort( $out, SORT_STRING );
			return array_values( array_unique( $out, SORT_STRING ) );
		}
		$out = array();
		foreach ( $value as $k => $v ) {
			$out[ (string) $k ] = eh_mig_snapshot_normalize( $v );
		}
		ksort( $out );
		return $out;
	}
	return (string) $value;
}

/**
 * Susun snapshot field migrasi (untuk import maupun rollback).
 *
 * Snapshot TIDAK memuat meta identitas migrasi (`_eh_migration_*`) maupun
 * sidik jari, sehingga perbandingan hanya melihat perubahan yang dibuat
 * pengguna pada field yang dikelola migrator.
 *
 * @param array $data {
 *     @type string $post_type
 *     @type string $post_status
 *     @type string $post_title
 *     @type string $post_name
 *     @type string $post_content
 *     @type string $post_excerpt
 *     @type string $post_date
 *     @type string $post_date_gmt
 *     @type int    $post_author
 *     @type array  $terms          tax => slug[]
 *     @type array  $meta           meta_key => value
 *     @type int    $featured_image attachment ID (0 = tanpa)
 * }
 * @return array Snapshot ternormalisasi.
 */
function eh_mig_snapshot_build( $data ) {
	$type   = isset( $data['post_type'] ) ? (string) $data['post_type'] : '';
	$terms  = isset( $data['terms'] ) && is_array( $data['terms'] ) ? $data['terms'] : array();
	$meta   = isset( $data['meta'] ) && is_array( $data['meta'] ) ? $data['meta'] : array();

	$term_snapshot = array();
	foreach ( eh_mig_snapshot_taxonomies( $type ) as $tax ) {
		$slugs = isset( $terms[ $tax ] ) && is_array( $terms[ $tax ] ) ? $terms[ $tax ] : array();
		$clean = array();
		foreach ( $slugs as $slug ) {
			$slug = eh_mig_normalize_slug( (string) $slug );
			if ( '' !== $slug ) {
				$clean[] = $slug;
			}
		}
		$clean = array_values( array_unique( $clean, SORT_STRING ) );
		sort( $clean, SORT_STRING );
		$term_snapshot[ $tax ] = $clean;
	}

	$meta_snapshot = array();
	foreach ( eh_mig_snapshot_meta_keys( $type ) as $key ) {
		$value = isset( $meta[ $key ] ) ? $meta[ $key ] : '';
		$meta_snapshot[ $key ] = (string) ( is_scalar( $value ) ? $value : '' );
	}

	$post_date = isset( $data['post_date'] ) ? (string) $data['post_date'] : '';

	return array(
		'snapshot_version' => eh_mig_snapshot_version(),
		'post_type'      => $type,
		'post_status'    => isset( $data['post_status'] ) ? (string) $data['post_status'] : '',
		'post_title'     => isset( $data['post_title'] ) ? (string) $data['post_title'] : '',
		'post_name'      => eh_mig_normalize_slug( isset( $data['post_name'] ) ? (string) $data['post_name'] : '' ),
		'post_content'   => isset( $data['post_content'] ) ? (string) $data['post_content'] : '',
		'post_excerpt'   => isset( $data['post_excerpt'] ) ? (string) $data['post_excerpt'] : '',
		// Tanggal disimpan apa adanya sampai detik (tanpa menambah/membulatkan
		// detik) agar perbandingan sama dengan nilai yang benar-benar disimpan
		// WordPress. post_date_gmt ikut dibandingkan.
		'post_date'      => $post_date,
		'post_date_gmt'  => isset( $data['post_date_gmt'] ) ? (string) $data['post_date_gmt'] : '',
		'post_author'    => isset( $data['post_author'] ) ? (string) (int) $data['post_author'] : '0',
		'terms'          => $term_snapshot,
		'meta'           => $meta_snapshot,
		'featured_image' => isset( $data['featured_image'] ) ? (string) (int) $data['featured_image'] : '0',
	);
}

/**
 * Hash snapshot (SHA-256 hex) dari data post apa pun.
 *
 * @param array $data Data sebagaimana eh_mig_snapshot_build().
 * @return string
 */
function eh_mig_snapshot_hash( $data ) {
	return hash( 'sha256', eh_mig_json_stable( eh_mig_snapshot_build( $data ) ) );
}

/**
 * Bandingkan snapshot tersimpan (saat import) dengan kondisi aktual.
 *
 * @param array $expected Snapshot saat import.
 * @param array $actual Snapshot aktual.
 * @return string[] Daftar field yang berubah (kosong = identik).
 */
function eh_mig_snapshot_diff( $expected, $actual ) {
	$expected = eh_mig_snapshot_normalize( $expected );
	$actual   = eh_mig_snapshot_normalize( $actual );
	$changed  = array();
	$fields   = array_unique( array_merge( array_keys( $expected ), array_keys( $actual ) ) );
	foreach ( $fields as $field ) {
		$e = isset( $expected[ $field ] ) ? $expected[ $field ] : null;
		$a = isset( $actual[ $field ] ) ? $actual[ $field ] : null;
		if ( eh_mig_json_stable( $e ) !== eh_mig_json_stable( $a ) ) {
			$changed[] = (string) $field;
		}
	}
	return $changed;
}

/**
 * Sidik jari lama (judul + isi) — dipertahankan hanya untuk kompatibilitas
 * manifest hasil versi sebelumnya. Rollback memakai eh_mig_snapshot_hash().
 *
 * @param string $title Judul post.
 * @param string $content Isi post.
 * @return string SHA-256 hex.
 */
function eh_mig_post_fingerprint( $title, $content ) {
	return hash( 'sha256', (string) $title . "\n" . (string) $content );
}

/**
 * Identitas sumber untuk idempotensi: "tipe:source_id".
 *
 * @param array $item Item manifest ternormalisasi.
 * @return string
 */
function eh_mig_source_identity( $item ) {
	$type = isset( $item['source_type'] ) ? (string) $item['source_type'] : '';
	$id   = isset( $item['source_id'] ) ? (string) $item['source_id'] : '';
	return $type . ':' . $id;
}

/**
 * Hash konten untuk deteksi perubahan sumber (bukan untuk update otomatis).
 *
 * @param array $item Item manifest ternormalisasi.
 * @return string SHA-256 hex.
 */
function eh_mig_source_hash( $item ) {
	$terms = isset( $item['terms'] ) && is_array( $item['terms'] ) ? $item['terms'] : array();
	$sorted_terms = array();
	foreach ( $terms as $tax => $slugs ) {
		$list = array_values( array_unique( (array) $slugs ) );
		sort( $list, SORT_STRING );
		$sorted_terms[ $tax ] = $list;
	}
	$meta = isset( $item['meta'] ) && is_array( $item['meta'] ) ? $item['meta'] : array();
	ksort( $meta );
	$canonical = array(
		'title'   => isset( $item['title'] ) ? (string) $item['title'] : '',
		'slug'    => isset( $item['slug'] ) ? (string) $item['slug'] : '',
		'content' => isset( $item['content'] ) ? (string) $item['content'] : '',
		'excerpt' => isset( $item['excerpt'] ) ? (string) $item['excerpt'] : '',
		'date'    => isset( $item['date'] ) ? (string) $item['date'] : '',
		'terms'   => $sorted_terms,
		'meta'    => $meta,
	);
	return hash( 'sha256', eh_mig_json_stable( $canonical ) );
}

/**
 * Label tampilan kanonis untuk slug term yang dikenal, agar alat tidak
 * mengarang nama (mis. "Ite" untuk ITE).
 *
 * @param string $taxonomy Taxonomy.
 * @param string $slug Slug.
 * @return string Label.
 */
function eh_mig_term_label( $taxonomy, $slug ) {
	$map = array(
		'pidana'          => 'Pidana',
		'perdata'         => 'Perdata',
		'ite'             => 'ITE',
		'konsumen'        => 'Konsumen',
		'ketenagakerjaan' => 'Ketenagakerjaan',
		'video'           => 'Video',
		'podcast'         => 'Podcast',
		'pdf'             => 'PDF',
		'infografis'      => 'Infografis',
		'artikel'         => 'Artikel',
		'foto'            => 'Foto',
		'putusan'         => 'Putusan',
		'banding'         => 'Banding',
		'kasasi'          => 'Kasasi',
	);
	$slug = eh_mig_normalize_slug( $slug );
	if ( isset( $map[ $slug ] ) ) {
		return $map[ $slug ];
	}
	return ucwords( str_replace( '-', ' ', $slug ) );
}

/**
 * JSON encode stabil untuk hash (key diurutkan rekursif).
 *
 * @param mixed $value Nilai.
 * @return string
 */
function eh_mig_json_stable( $value ) {
	if ( is_array( $value ) ) {
		// List vs map: list dipertahankan urutannya.
		$is_list = array_keys( $value ) === range( 0, count( $value ) - 1 );
		if ( $is_list ) {
			$parts = array();
			foreach ( $value as $v ) {
				$parts[] = eh_mig_json_stable( $v );
			}
			return '[' . implode( ',', $parts ) . ']';
		}
		ksort( $value );
		$parts = array();
		foreach ( $value as $k => $v ) {
			$parts[] = json_encode( (string) $k ) . ':' . eh_mig_json_stable( $v );
		}
		return '{' . implode( ',', $parts ) . '}';
	}
	return json_encode( $value );
}

/**
 * Parse JSON manifest dari string.
 *
 * @param string $json Raw JSON.
 * @return array {ok:bool, data:array|null, error:string}
 */
function eh_mig_parse_manifest_json( $json ) {
	if ( ! is_string( $json ) || '' === trim( $json ) ) {
		return array( 'ok' => false, 'data' => null, 'error' => 'Manifest kosong.' );
	}
	$data = json_decode( $json, true );
	if ( null === $data && JSON_ERROR_NONE !== json_last_error() ) {
		return array( 'ok' => false, 'data' => null, 'error' => 'JSON tidak valid: ' . json_last_error_msg() );
	}
	if ( ! is_array( $data ) ) {
		return array( 'ok' => false, 'data' => null, 'error' => 'Manifest harus berupa objek JSON.' );
	}
	return array( 'ok' => true, 'data' => $data, 'error' => '' );
}

/**
 * Validasi & normalisasi satu item manifest.
 *
 * Mengembalikan plan per item:
 *  - action: would-import | skip-agenda | skip-type | error
 *  - errors/warnings: daftar pesan (tanpa data sensitif)
 *  - normalized: item yang siap diimpor (bila action = would-import)
 *
 * Kebijakan yang ditegakkan di sini:
 *  - Hanya media-edukasi/kasus/post; agenda wr4 selalu skip.
 *  - media-edukasi wajib tepat satu jenis_media kanonis.
 *  - Video/Podcast: eh_link_materi diambil dari manifest atau diekstrak
 *    dari blok YouTube di konten. Podcast YouTube ditandai expected_cta.
 *  - PDF tanpa URL eksternal valid tetap Draft + blocked (tidak pernah
 *    memakai localhost, tidak pernah sideload).
 *  - status_kasus diabaikan (sumber tidak menyediakannya).
 *  - instansi/tahun/nomor hanya diteruskan bila eksplisit di manifest.
 *  - Komentar diabaikan.
 *
 * @param array $raw Item mentah dari manifest.
 * @return array Plan item.
 */
function eh_mig_validate_item( $raw ) {
	$errors   = array();
	$warnings = array();
	if ( ! is_array( $raw ) ) {
		return array(
			'action'   => 'error',
			'errors'   => array( 'Item bukan objek.' ),
			'warnings' => array(),
			'normalized' => null,
		);
	}

	$source_id   = isset( $raw['source_id'] ) ? $raw['source_id'] : null;
	$source_type = isset( $raw['source_type'] ) ? trim( (string) $raw['source_type'] ) : '';
	$title       = isset( $raw['title'] ) ? trim( (string) $raw['title'] ) : '';
	$slug_raw    = isset( $raw['slug'] ) ? (string) $raw['slug'] : '';
	$slug        = eh_mig_normalize_slug( $slug_raw );
	$content     = isset( $raw['content'] ) ? (string) $raw['content'] : '';
	$excerpt     = isset( $raw['excerpt'] ) ? (string) $raw['excerpt'] : '';
	$date        = isset( $raw['date'] ) ? trim( (string) $raw['date'] ) : '';
	$terms       = isset( $raw['terms'] ) && is_array( $raw['terms'] ) ? $raw['terms'] : array();
	$meta        = isset( $raw['meta'] ) && is_array( $raw['meta'] ) ? $raw['meta'] : array();

	// --- Identitas & tipe ---
	if ( null === $source_id || '' === (string) $source_id ) {
		$errors[] = 'source_id wajib diisi (identitas idempotensi).';
	}
	if ( '' === $source_type ) {
		$errors[] = 'source_type wajib diisi.';
	}
	// Agenda wr4 dikecualikan secara eksplisit.
	if ( 'agenda' === $source_type ) {
		$lower_title = strtolower( $title );
		$lower_slug  = strtolower( $slug );
		if ( in_array( $lower_title, eh_mig_denied_agenda(), true ) || in_array( $lower_slug, eh_mig_denied_agenda(), true ) ) {
			return array(
				'action'     => 'skip-agenda',
				'errors'     => array(),
				'warnings'   => array( 'Agenda wr4 dikecualikan — tidak diimpor.' ),
				'normalized' => null,
				'source_id'  => $source_id,
				'source_type' => $source_type,
				'title'      => $title,
				'slug'       => $slug,
			);
		}
		// Agenda lain juga tidak didukung alat ini.
		return array(
			'action'     => 'skip-type',
			'errors'     => array(),
			'warnings'   => array( 'Tipe agenda tidak didukung alat migrasi ini.' ),
			'normalized' => null,
			'source_id'  => $source_id,
			'source_type' => $source_type,
			'title'      => $title,
			'slug'       => $slug,
		);
	}
	if ( ! in_array( $source_type, eh_mig_allowed_types(), true ) ) {
		return array(
			'action'     => 'skip-type',
			'errors'     => array(),
			'warnings'   => array( 'Tipe "' . $source_type . '" tidak diizinkan (hanya media-edukasi, kasus, post).' ),
			'normalized' => null,
			'source_id'  => $source_id,
			'source_type' => $source_type,
			'title'      => $title,
			'slug'       => $slug,
		);
	}

	// --- Field wajib ---
	if ( '' === $title ) {
		$errors[] = 'title wajib diisi.';
	}
	if ( '' === $slug ) {
		$errors[] = 'slug wajib diisi dan harus menghasilkan slug valid.';
	}
	if ( ! eh_mig_is_valid_date( $date ) ) {
		$errors[] = 'date wajib berformat Y-m-d H:i:s (tanggal asli dipertahankan).';
	}

	// --- Komentar tidak diimpor ---
	if ( isset( $raw['comments'] ) ) {
		$warnings[] = 'Field comments diabaikan — komentar tidak diimpor.';
	}

	// --- Normalisasi terms ---
	$norm_terms = array(
		'jenis_media'  => array(),
		'bidang_hukum' => array(),
		'status_kasus' => array(),
		'topik'        => array(),
		'category'     => array(),
		'post_tag'     => array(),
	);
	foreach ( array_keys( $norm_terms ) as $tax ) {
		if ( isset( $terms[ $tax ] ) && is_array( $terms[ $tax ] ) ) {
			foreach ( $terms[ $tax ] as $t ) {
				$s = eh_mig_normalize_slug( (string) $t );
				if ( '' !== $s && ! in_array( $s, $norm_terms[ $tax ], true ) ) {
					$norm_terms[ $tax ][] = $s;
				}
			}
		}
	}

	// status_kasus tidak pernah diisi otomatis (sumber tidak menyediakannya).
	if ( ! empty( $norm_terms['status_kasus'] ) ) {
		$warnings[] = 'status_kasus diabaikan — sumber tidak menyediakan status; tidak diisi otomatis.';
		$norm_terms['status_kasus'] = array();
	}

	// --- Normalisasi meta (hanya key yang dikenal) ---
	$norm_meta = array();
	// eh_link_materi hanya untuk media-edukasi.
	if ( 'media-edukasi' === $source_type ) {
		$raw_link = isset( $meta['eh_link_materi'] ) ? $meta['eh_link_materi'] : '';
		$link     = eh_mig_sanitize_link_materi( $raw_link );
		if ( '' !== trim( (string) $raw_link ) && '' === $link ) {
			$warnings[] = 'eh_link_materi tidak valid (bukan http/https absolut atau localhost) — dikosongkan.';
		}
		$norm_meta['eh_link_materi'] = $link;
	}
	// Meta kasus hanya diteruskan bila eksplisit & non-kosong.
	if ( 'kasus' === $source_type ) {
		foreach ( array( 'eh_instansi', 'eh_tahun', 'eh_nomor_perkara' ) as $k ) {
			if ( isset( $meta[ $k ] ) && is_string( $meta[ $k ] ) && '' !== trim( $meta[ $k ] ) ) {
				$norm_meta[ $k ] = trim( $meta[ $k ] );
			}
		}
	}

	// --- Kebijakan per tipe ---
	$jenis = '';
	$expected_cta = '';
	$blocked = false;
	if ( 'media-edukasi' === $source_type ) {
		$jenis_list = $norm_terms['jenis_media'];
		if ( 0 === count( $jenis_list ) ) {
			$errors[] = 'media-edukasi wajib memiliki tepat satu jenis_media.';
		} elseif ( count( $jenis_list ) > 1 ) {
			$errors[] = 'media-edukasi harus memiliki tepat satu jenis_media (ditemukan ' . count( $jenis_list ) . ').';
		} else {
			$jenis = $jenis_list[0];
			if ( ! in_array( $jenis, eh_mig_allowed_jenis(), true ) ) {
				$errors[] = 'jenis_media "' . $jenis . '" tidak kanonis (video, pdf, infografis, artikel, podcast, foto).';
			}
		}
		// Video/Podcast: ekstrak YouTube dari blok bila link kosong.
		if ( in_array( $jenis, array( 'video', 'podcast' ), true ) && '' === $norm_meta['eh_link_materi'] ) {
			$yt = eh_mig_first_youtube( $content );
			if ( '' !== $yt ) {
				$norm_meta['eh_link_materi'] = $yt;
				$warnings[] = 'eh_link_materi diisi dari blok YouTube di konten.';
			} else {
				$warnings[] = 'Tidak ditemukan URL YouTube di konten — Link Materi tetap kosong, perlu dilengkapi manual.';
			}
		}
		// Podcast YouTube: CTA yang diharapkan.
		if ( 'podcast' === $jenis && '' !== $norm_meta['eh_link_materi'] ) {
			$canon = eh_mig_canonical_youtube( $norm_meta['eh_link_materi'] );
			if ( '' !== $canon ) {
				$expected_cta = 'Tonton Podcast';
				$warnings[] = 'Podcast YouTube: renderer saat ini menampilkan CTA "Dengarkan" (tautan eksternal). Label "Tonton Podcast"/embed adalah tindak lanjut renderer, bukan blokir impor.';
			}
		}
		// PDF tanpa URL eksternal valid tetap Draft + blocked.
		if ( 'pdf' === $jenis && '' === $norm_meta['eh_link_materi'] ) {
			$blocked = true;
			$warnings[] = 'PDF tanpa URL eksternal valid — tetap Draft, tidak memakai localhost, tidak sideload.';
		}
	} elseif ( 'post' === $source_type ) {
		// Jangan mengubah tipe hanya karena kategori "artikel".
		if ( in_array( 'artikel', $norm_terms['category'], true ) ) {
			$warnings[] = 'Kategori "artikel" tidak mengubah tipe — tetap post.';
		}
	}

	// URL lokal (localhost/127.0.0.1) di konten: tidak dapat diakses dari target.
	// Tidak ditulis ulang otomatis dan tidak dijadikan URL publik; item ditandai
	// needs_url_mapping agar wajib ditinjau sebelum publish.
	$local_urls  = eh_mig_find_local_urls( $content );
	$url_mapping = array();
	if ( ! empty( $local_urls ) ) {
		foreach ( $local_urls as $local_url ) {
			$url_mapping[] = array(
				'from'         => $local_url,
				'suggested_path' => eh_mig_suggest_mapped_path( $local_url ),
			);
		}
		$warnings[] = 'Konten mengandung ' . count( $local_urls ) . ' URL lokal (localhost/127.0.0.1) yang tidak dapat diakses dari situs target — ditandai needs_url_mapping, wajib dipetakan manual sebelum publish.';
	}

	if ( ! empty( $errors ) ) {
		return array(
			'action'     => 'error',
			'errors'     => $errors,
			'warnings'   => $warnings,
			'normalized' => null,
			'source_id'  => $source_id,
			'source_type' => $source_type,
			'title'      => $title,
			'slug'       => $slug,
		);
	}

	$normalized = array(
		'source_id'   => $source_id,
		'source_type' => $source_type,
		'title'       => $title,
		'slug'        => $slug,
		'content'     => $content,
		'excerpt'     => $excerpt,
		'date'        => $date,
		'terms'       => $norm_terms,
		'meta'        => $norm_meta,
		'jenis'       => $jenis,
		'expected_cta' => $expected_cta,
		'blocked'     => $blocked,
		'needs_url_mapping' => ! empty( $url_mapping ),
		'url_mapping' => $url_mapping,
	);
	$normalized['identity'] = eh_mig_source_identity( $normalized );
	$normalized['hash']     = eh_mig_source_hash( $normalized );

	return array(
		'action'     => 'would-import',
		'errors'     => array(),
		'warnings'   => $warnings,
		'normalized' => $normalized,
		'source_id'  => $source_id,
		'source_type' => $source_type,
		'title'      => $title,
		'slug'       => $slug,
	);
}

/**
 * Validasi seluruh manifest (top-level + semua item).
 *
 * @param array $data Data manifest ter-parse.
 * @return array {ok:bool, items:array[], errors:array[], warnings:array[]}
 */
function eh_mig_validate_manifest( $data ) {
	$errors   = array();
	$warnings = array();
	if ( ! is_array( $data ) ) {
		return array( 'ok' => false, 'items' => array(), 'errors' => array( 'Manifest bukan objek.' ), 'warnings' => array() );
	}
	if ( ! isset( $data['items'] ) || ! is_array( $data['items'] ) ) {
		return array( 'ok' => false, 'items' => array(), 'errors' => array( 'Manifest wajib memiliki array "items".' ), 'warnings' => array() );
	}
	$items = array();
	$seen_identity = array();
	foreach ( $data['items'] as $idx => $raw ) {
		$plan = eh_mig_validate_item( $raw );
		// Duplikat identitas di dalam manifest itu sendiri.
		if ( 'would-import' === $plan['action'] && isset( $plan['normalized']['identity'] ) ) {
			$idn = $plan['normalized']['identity'];
			if ( isset( $seen_identity[ $idn ] ) ) {
				$plan['action']   = 'error';
				$plan['errors'][] = 'Duplikat source_id di dalam manifest (identitas ' . $idn . ').';
				$plan['normalized'] = null;
			} else {
				$seen_identity[ $idn ] = true;
			}
		}
		$plan['index'] = $idx;
		$items[] = $plan;
	}
	// Duplikat slug di dalam manifest (tipe sama).
	$seen_slug = array();
	foreach ( $items as $i => $plan ) {
		if ( 'would-import' !== $plan['action'] ) {
			continue;
		}
		$key = $plan['normalized']['source_type'] . ':' . $plan['normalized']['slug'];
		if ( isset( $seen_slug[ $key ] ) ) {
			$items[ $i ]['action']   = 'error';
			$items[ $i ]['errors'][] = 'Duplikat slug di dalam manifest untuk tipe ' . $plan['normalized']['source_type'] . '.';
			$items[ $i ]['normalized'] = null;
		} else {
			$seen_slug[ $key ] = true;
		}
	}
	return array( 'ok' => true, 'items' => $items, 'errors' => $errors, 'warnings' => $warnings );
}

/**
 * Deteksi duplikasi terhadap konten target yang sudah ada.
 *
 * Aturan:
 *  - Slug sama (tipe sama) + identitas sama  -> already-imported (skip, idempoten).
 *  - Slug sama (tipe sama) + identitas beda  -> conflict-slug (skip, jangan timpa).
 *  - Judul sama + slug beda                  -> warning saja (bukan duplikat;
 *    contoh dua "Hukum Pidana" dengan slug berbeda).
 *
 * @param array $plans Hasil eh_mig_validate_manifest()['items'].
 * @param array $existing Daftar konten target: [{id, type, slug, title, identity}]
 * @return array Plans yang diperbarui dengan field duplikasi.
 */
function eh_mig_detect_duplicates( $plans, $existing ) {
	if ( ! is_array( $plans ) ) {
		return array();
	}
	$by_slug = array();
	$by_title = array();
	$by_identity = array();
	foreach ( (array) $existing as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$type = isset( $row['type'] ) ? (string) $row['type'] : '';
		$slug = isset( $row['slug'] ) ? eh_mig_normalize_slug( (string) $row['slug'] ) : '';
		$title = isset( $row['title'] ) ? trim( (string) $row['title'] ) : '';
		$identity = isset( $row['identity'] ) ? (string) $row['identity'] : '';
		if ( '' !== $type && '' !== $slug ) {
			$by_slug[ $type . ':' . $slug ] = $row;
		}
		if ( '' !== $type && '' !== $title ) {
			// Judul bisa ganda (dua Hukum Pidana) — simpan yang pertama + tandai ganda.
			$tk = $type . ':' . $title;
			if ( ! isset( $by_title[ $tk ] ) ) {
				$by_title[ $tk ] = $row;
			}
		}
		if ( '' !== $identity ) {
			$by_identity[ $identity ] = $row;
		}
	}
	foreach ( $plans as $i => $plan ) {
		if ( ! isset( $plan['action'] ) || 'would-import' !== $plan['action'] || empty( $plan['normalized'] ) ) {
			continue;
		}
		$n = $plan['normalized'];
		$identity = $n['identity'];
		$slug_key = $n['source_type'] . ':' . $n['slug'];
		$title_key = $n['source_type'] . ':' . $n['title'];
		if ( isset( $by_identity[ $identity ] ) ) {
			$plans[ $i ]['action'] = 'skip-already-imported';
			$plans[ $i ]['existing_id'] = isset( $by_identity[ $identity ]['id'] ) ? (int) $by_identity[ $identity ]['id'] : 0;
			$plans[ $i ]['warnings'][] = 'Sudah pernah diimpor (identitas ' . $identity . ') — dilewati (idempoten).';
			continue;
		}
		if ( isset( $by_slug[ $slug_key ] ) ) {
			$plans[ $i ]['action'] = 'skip-conflict-slug';
			$plans[ $i ]['existing_id'] = isset( $by_slug[ $slug_key ]['id'] ) ? (int) $by_slug[ $slug_key ]['id'] : 0;
			$plans[ $i ]['warnings'][] = 'Slug sudah dipakai konten target lain — dilewati (tidak menimpa).';
			continue;
		}
		if ( isset( $by_title[ $title_key ] ) ) {
			$plans[ $i ]['warnings'][] = 'Judul sama dengan konten target (slug berbeda) — bukan duplikat, tetap diimpor.';
		}
	}
	return $plans;
}

/**
 * Filter daftar entri rollback: hanya yang benar-benar hasil impor
 * (target_id > 0) dan identitasnya cocok dengan verifikasi.
 *
 * @param array $entries Entri result manifest [{source_id, source_type, identity, target_id, ...}].
 * @param callable $verify_fn function($entry) -> bool, cek meta di DB.
 * @return array Entri yang aman dihapus.
 */
function eh_mig_filter_rollback( $entries, $verify_fn ) {
	$out = array();
	foreach ( (array) $entries as $e ) {
		if ( ! is_array( $e ) ) {
			continue;
		}
		$target_id = isset( $e['target_id'] ) ? (int) $e['target_id'] : 0;
		if ( $target_id <= 0 ) {
			continue;
		}
		if ( ! is_callable( $verify_fn ) || ! $verify_fn( $e ) ) {
			continue;
		}
		$out[] = $e;
	}
	return $out;
}

/**
 * Bangun manifest hasil (dry-run maupun import).
 *
 * @param array $plans Plans setelah deteksi duplikasi.
 * @param string $mode 'dry-run' atau 'import'.
 * @param array $extra Meta tambahan (manifest path, timestamp, dll.).
 * @return array
 */
function eh_mig_build_result( $plans, $mode, $extra = array() ) {
	$entries = array();
	foreach ( (array) $plans as $plan ) {
		$entry = array(
			'source_id'   => isset( $plan['source_id'] ) ? $plan['source_id'] : null,
			'source_type' => isset( $plan['source_type'] ) ? $plan['source_type'] : '',
			'title'       => isset( $plan['title'] ) ? $plan['title'] : '',
			'slug'        => isset( $plan['slug'] ) ? $plan['slug'] : '',
			'action'      => isset( $plan['action'] ) ? $plan['action'] : 'error',
			'target_id'   => isset( $plan['target_id'] ) ? (int) $plan['target_id'] : 0,
			'errors'      => isset( $plan['errors'] ) ? $plan['errors'] : array(),
			'warnings'    => isset( $plan['warnings'] ) ? $plan['warnings'] : array(),
		);
		if ( ! empty( $plan['replace'] ) ) {
			// Penanda replace dipakai rollback untuk memilih jalur pemulihan
			// (restore konten lama) alih-alih hapus.
			$entry['replaced']       = true;
			$entry['previous_title'] = isset( $plan['replace']['target_title'] ) ? $plan['replace']['target_title'] : '';
			$entry['previous_slug']  = isset( $plan['replace']['target_slug'] ) ? $plan['replace']['target_slug'] : '';
		}
		if ( ! empty( $plan['normalized'] ) ) {
			$entry['identity'] = $plan['normalized']['identity'];
			$entry['hash']     = $plan['normalized']['hash'];
			$entry['jenis']    = $plan['normalized']['jenis'];
			$entry['blocked']  = ! empty( $plan['normalized']['blocked'] );
			$entry['needs_url_mapping'] = ! empty( $plan['normalized']['needs_url_mapping'] );
			if ( ! empty( $plan['normalized']['url_mapping'] ) ) {
				$entry['url_mapping'] = $plan['normalized']['url_mapping'];
			}
			if ( ! empty( $plan['normalized']['expected_cta'] ) ) {
				$entry['expected_cta'] = $plan['normalized']['expected_cta'];
			}
			if ( isset( $plan['normalized']['meta']['eh_link_materi'] ) ) {
				$entry['eh_link_materi'] = $plan['normalized']['meta']['eh_link_materi'];
			}
		}
		$entries[] = $entry;
	}
	$result = array(
		'version'    => 1,
		'mode'       => $mode,
		'generated_at' => gmdate( 'Y-m-d\TH:i:s\Z' ),
		'entries'    => $entries,
	);
	if ( is_array( $extra ) ) {
		foreach ( $extra as $k => $v ) {
			$result[ $k ] = $v;
		}
	}
	return $result;
}
