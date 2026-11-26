<?php
/**
 * Adapter WordPress untuk alat migrasi sekali-pakai.
 *
 * File ini HANYA dimuat di lingkungan WordPress (CLI XAMPP atau browser
 * admin). Logika murni ada di EhMig.php agar dapat diuji tanpa WP.
 *
 * Kebijakan yang ditegakkan di sini:
 *  - Memerlukan pengguna admin yang sudah ada (tidak membuat user baru).
 *  - Import selalu sebagai Draft (PDF blocked juga Draft).
 *  - Tidak pernah memperbarui/menghapus konten existing; idempotensi via
 *    meta _eh_migration_source_id + _eh_migration_source_type.
 *  - Tanggal asli dipertahankan; author = admin target.
 *  - status_kasus tidak pernah diisi; komentar tidak diimpor.
 *
 * @package Edukasi_Hukum_Migration
 */

if ( ! defined( 'EH_MIG_LOADED' ) ) {
	require_once __DIR__ . '/EhMig.php';
}

/**
 * Cari wp-load.php secara otomatis dari lokasi file ini.
 *
 * @return string Path wp-load.php atau string kosong.
 */
function eh_mig_wp_find_load() {
	// tools/migration/lib/EhMigWp.php -> ../../.. = root WP (C:\Xampp\htdocs\cms).
	$candidates = array(
		dirname( __FILE__, 4 ) . '/wp-load.php',
		dirname( __FILE__, 3 ) . '/wp-load.php',
		getcwd() . '/wp-load.php',
	);
	foreach ( $candidates as $p ) {
		if ( is_file( $p ) ) {
			return $p;
		}
	}
	return '';
}

/**
 * Muat WordPress. Mengembalikan true bila berhasil.
 *
 * @param string $wp_load Path wp-load.php (opsional, dicari otomatis bila kosong).
 * @return bool
 */
function eh_mig_wp_load( $wp_load = '' ) {
	if ( function_exists( 'wp_insert_post' ) ) {
		return true; // Sudah termuat.
	}
	if ( '' === $wp_load ) {
		$wp_load = eh_mig_wp_find_load();
	}
	if ( '' === $wp_load || ! is_file( $wp_load ) ) {
		return false;
	}
	require_once $wp_load;
	return function_exists( 'wp_insert_post' );
}

/**
 * Verifikasi pengguna admin yang sudah ada dan jadikan current user.
 *
 * @param string $login Login admin target.
 * @return array {ok:bool, user_id:int, error:string}
 */
function eh_mig_wp_require_admin( $login ) {
	$login = trim( (string) $login );
	if ( '' === $login ) {
		return array( 'ok' => false, 'user_id' => 0, 'error' => 'Parameter --as-user wajib diisi (login admin yang sudah ada).' );
	}
	$user = get_user_by( 'login', $login );
	if ( ! $user ) {
		return array( 'ok' => false, 'user_id' => 0, 'error' => 'User "' . $login . '" tidak ditemukan. Alat tidak membuat user baru.' );
	}
	if ( ! in_array( 'administrator', (array) $user->roles, true ) ) {
		return array( 'ok' => false, 'user_id' => 0, 'error' => 'User "' . $login . '" bukan administrator.' );
	}
	wp_set_current_user( (int) $user->ID );
	if ( ! current_user_can( 'manage_options' ) ) {
		return array( 'ok' => false, 'user_id' => 0, 'error' => 'User tidak memiliki kapabilitas manage_options.' );
	}
	return array( 'ok' => true, 'user_id' => (int) $user->ID, 'error' => '' );
}

/**
 * Periksa CPT & taxonomy target.
 *
 * @return array {ok:bool, missing:array[], report:array}
 */
function eh_mig_wp_check_cpt_taxonomy() {
	$missing = array();
	$report  = array();
	foreach ( eh_mig_allowed_types() as $type ) {
		$exists = post_type_exists( $type );
		$report[ 'post_type:' . $type ] = $exists;
		if ( ! $exists ) {
			$missing[] = 'post_type:' . $type;
		}
	}
	foreach ( array( 'jenis_media', 'bidang_hukum', 'status_kasus', 'topik', 'category', 'post_tag' ) as $tax ) {
		$exists = taxonomy_exists( $tax );
		$report[ 'taxonomy:' . $tax ] = $exists;
		if ( ! $exists ) {
			$missing[] = 'taxonomy:' . $tax;
		}
	}
	return array( 'ok' => empty( $missing ), 'missing' => $missing, 'report' => $report );
}

/**
 * Status post yang diperiksa saat deteksi duplikasi/idempotensi.
 *
 * Termasuk `trash`: post hasil import yang dipindah ke Trash tetap dianggap
 * sudah ada sehingga import ulang tidak membuat duplikat.
 *
 * @return string[]
 */
function eh_mig_wp_all_statuses() {
	return array( 'publish', 'future', 'draft', 'pending', 'private', 'trash', 'auto-draft', 'inherit' );
}

/**
 * Ambil daftar konten target untuk deteksi duplikasi.
 *
 * @param string[] $types Tipe yang dibaca.
 * @return array[] [{id, type, slug, title, identity}]
 */
function eh_mig_wp_list_existing( $types = array() ) {
	if ( empty( $types ) ) {
		$types = eh_mig_allowed_types();
	}
	$out = array();
	foreach ( $types as $type ) {
		$posts = get_posts(
			array(
				'post_type'      => $type,
				'post_status'    => eh_mig_wp_all_statuses(),
				'posts_per_page' => -1,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);
		foreach ( (array) $posts as $post ) {
			$sid  = get_post_meta( $post->ID, '_eh_migration_source_id', true );
			$stype = get_post_meta( $post->ID, '_eh_migration_source_type', true );
			$identity = '';
			if ( '' !== (string) $sid && '' !== (string) $stype ) {
				$identity = (string) $stype . ':' . (string) $sid;
			}
			$out[] = array(
				'id'       => (int) $post->ID,
				'type'     => (string) $post->post_type,
				'slug'     => (string) $post->post_name,
				'title'    => (string) $post->post_title,
				'identity' => $identity,
			);
		}
	}
	return $out;
}

/**
 * Pastikan term ada (buat bila belum ada; tidak pernah rename existing).
 *
 * @param string $taxonomy Nama taxonomy.
 * @param string $slug Slug term.
 * @return array {ok:bool, term_id:int, created:bool, error:string}
 */
function eh_mig_wp_ensure_term( $taxonomy, $slug ) {
	$slug = eh_mig_normalize_slug( $slug );
	if ( '' === $slug ) {
		return array( 'ok' => false, 'term_id' => 0, 'created' => false, 'error' => 'Slug term kosong.' );
	}
	if ( ! taxonomy_exists( $taxonomy ) ) {
		return array( 'ok' => false, 'term_id' => 0, 'created' => false, 'error' => 'Taxonomy "' . $taxonomy . '" tidak ada.' );
	}
	$existing = term_exists( $slug, $taxonomy );
	if ( $existing ) {
		// term_exists() mengembalikan array ['term_id'=>..] (atau int pada
		// beberapa implementasi). Cast langsung array ke int akan menghasilkan 1,
		// sehingga term yang sudah ada bisa salah dipetakan — tangani keduanya.
		$term_id = is_array( $existing )
			? (int) ( isset( $existing['term_id'] ) ? $existing['term_id'] : 0 )
			: (int) $existing;
		if ( $term_id > 0 ) {
			return array( 'ok' => true, 'term_id' => $term_id, 'created' => false, 'error' => '' );
		}
	}
	$name = eh_mig_term_label( $taxonomy, $slug );
	$res  = wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
	if ( is_wp_error( $res ) ) {
		return array( 'ok' => false, 'term_id' => 0, 'created' => false, 'error' => $res->get_error_message() );
	}
	return array( 'ok' => true, 'term_id' => (int) $res['term_id'], 'created' => true, 'error' => '' );
}

/**
 * Impor satu item (selalu Draft). Tidak pernah memperbarui existing.
 *
 * @param array $normalized Item ternormalisasi dari EhMig.php.
 * @param int $author_id ID admin target.
 * @return array {ok:bool, target_id:int, error:string}
 */
function eh_mig_wp_import_item( $normalized, $author_id ) {
	if ( ! is_array( $normalized ) ) {
		return array( 'ok' => false, 'target_id' => 0, 'error' => 'Item tidak valid.' );
	}
	$type = (string) $normalized['source_type'];
	// Idempotensi: jangan buat duplikat bila identitas sudah ada.
	$found = get_posts(
		array(
			'post_type'      => $type,
			'post_status'    => eh_mig_wp_all_statuses(),
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_query'     => array(
				array(
					'key'   => '_eh_migration_source_id',
					'value' => (string) $normalized['source_id'],
				),
				array(
					'key'   => '_eh_migration_source_type',
					'value' => $type,
				),
			),
		)
	);
	if ( ! empty( $found ) ) {
		return array( 'ok' => false, 'target_id' => (int) $found[0], 'error' => 'Sudah pernah diimpor (idempoten).' );
	}
	// Slug bentrok -> jangan timpa.
	$by_slug = get_posts(
		array(
			'post_type'      => $type,
			'post_status'    => eh_mig_wp_all_statuses(),
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'name'           => $normalized['slug'],
		)
	);
	if ( ! empty( $by_slug ) ) {
		return array( 'ok' => false, 'target_id' => (int) $by_slug[0], 'error' => 'Slug sudah dipakai konten lain.' );
	}

	$date = (string) $normalized['date'];
	$postarr = array(
		'post_type'    => $type,
		'post_status'  => 'draft', // Selalu Draft pada tahap pertama.
		'post_title'   => (string) $normalized['title'],
		'post_name'    => (string) $normalized['slug'],
		'post_content' => (string) $normalized['content'],
		'post_excerpt' => (string) $normalized['excerpt'],
		'post_date'    => $date,
		'post_date_gmt' => get_gmt_from_date( $date ),
		'post_author'  => (int) $author_id,
	);
	// wp_insert_post() menjalankan wp_unslash(); tanpa wp_slash() isi Gutenberg
	// yang mengandung `\\` atau `\"` (JSON atribut blok) akan rusak.
	if ( function_exists( 'wp_slash' ) ) {
		$postarr = wp_slash( $postarr );
	}
	$post_id = wp_insert_post( $postarr, true );
	if ( is_wp_error( $post_id ) ) {
		return array( 'ok' => false, 'target_id' => 0, 'error' => $post_id->get_error_message() );
	}
	$post_id = (int) $post_id;

	// Taxonomy (hanya yang diizinkan per tipe; status_kasus tidak pernah diisi).
	$terms = isset( $normalized['terms'] ) && is_array( $normalized['terms'] ) ? $normalized['terms'] : array();
	$map = array();
	if ( 'media-edukasi' === $type ) {
		$map['jenis_media'] = isset( $terms['jenis_media'] ) ? $terms['jenis_media'] : array();
	} elseif ( 'kasus' === $type ) {
		$map['bidang_hukum'] = isset( $terms['bidang_hukum'] ) ? $terms['bidang_hukum'] : array();
	} elseif ( 'post' === $type ) {
		$map['category']  = isset( $terms['category'] ) ? $terms['category'] : array();
		$map['post_tag']  = isset( $terms['post_tag'] ) ? $terms['post_tag'] : array();
		$map['topik']     = isset( $terms['topik'] ) ? $terms['topik'] : array();
		$map['bidang_hukum'] = isset( $terms['bidang_hukum'] ) ? $terms['bidang_hukum'] : array();
	}
	foreach ( $map as $tax => $slugs ) {
		if ( empty( $slugs ) ) {
			continue;
		}
		$ids = array();
		foreach ( $slugs as $slug ) {
			$r = eh_mig_wp_ensure_term( $tax, $slug );
			if ( $r['ok'] ) {
				$ids[] = $r['term_id'];
			}
		}
		if ( ! empty( $ids ) ) {
			wp_set_object_terms( $post_id, $ids, $tax );
		}
	}

	// Meta: Link Materi + meta kasus eksplisit + identitas sumber.
	$meta = isset( $normalized['meta'] ) && is_array( $normalized['meta'] ) ? $normalized['meta'] : array();
	if ( 'media-edukasi' === $type && ! empty( $meta['eh_link_materi'] ) ) {
		update_post_meta( $post_id, 'eh_link_materi', (string) $meta['eh_link_materi'] );
	}
	foreach ( array( 'eh_instansi', 'eh_tahun', 'eh_nomor_perkara' ) as $k ) {
		if ( ! empty( $meta[ $k ] ) ) {
			update_post_meta( $post_id, $k, (string) $meta[ $k ] );
		}
	}
	update_post_meta( $post_id, '_eh_migration_source_id', (string) $normalized['source_id'] );
	update_post_meta( $post_id, '_eh_migration_source_type', $type );
	update_post_meta( $post_id, '_eh_migration_source_hash', (string) $normalized['hash'] );
	// Snapshot field migrasi saat import (judul, isi, excerpt, slug, status,
	// tanggal, author, taxonomy, meta, featured image). Rollback membandingkan
	// snapshot ini dengan kondisi aktual: bila satu field saja berubah, post
	// tidak dihapus.
	// Baca ulang post setelah insert: WordPress dapat menyesuaikan nilai
	// tanggal (mis. post_date_gmt dari zona waktu situs). Snapshot harus
	// merekam nilai yang benar-benar tersimpan, bukan nilai yang dikirim.
	$stored = get_post( $post_id );
	$snapshot = eh_mig_snapshot_build(
		array(
			'post_type'      => $type,
			'post_status'    => (string) ( $stored ? $stored->post_status : get_post_status( $post_id ) ),
			'post_title'     => (string) ( $stored ? $stored->post_title : $normalized['title'] ),
			'post_name'      => (string) ( $stored ? $stored->post_name : $normalized['slug'] ),
			'post_content'   => (string) ( $stored ? $stored->post_content : $normalized['content'] ),
			'post_excerpt'   => (string) ( $stored ? $stored->post_excerpt : $normalized['excerpt'] ),
			'post_date'      => (string) ( $stored ? $stored->post_date : $date ),
			'post_date_gmt'  => (string) ( $stored ? $stored->post_date_gmt : get_gmt_from_date( $date ) ),
			'post_author'    => (int) ( $stored ? $stored->post_author : $author_id ),
			'terms'          => $terms,
			'meta'           => $meta,
			'featured_image' => (int) get_post_thumbnail_id( $post_id ),
		)
	);
	update_post_meta( $post_id, '_eh_migration_target_snapshot', eh_mig_json_stable( $snapshot ) );
	update_post_meta( $post_id, '_eh_migration_target_fingerprint', eh_mig_snapshot_hash( $snapshot ) );

	return array( 'ok' => true, 'target_id' => $post_id, 'error' => '' );
}

/**
 * Ambil snapshot kondisi aktual sebuah post dari database.
 *
 * Membaca semua field yang ditulis migrator: post fields, taxonomy yang
 * diimpor, meta yang diimpor, dan featured image. Meta identitas migrasi
 * tidak pernah ikut dibaca.
 *
 * @param int $post_id Post ID.
 * @return array|null Snapshot, atau null bila post tidak ada.
 */
function eh_mig_wp_current_snapshot( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post ) {
		return null;
	}
	$type = (string) $post->post_type;

	$terms = array();
	foreach ( eh_mig_snapshot_taxonomies( $type ) as $tax ) {
		$list = get_the_terms( $post_id, $tax );
		$slugs = array();
		if ( is_array( $list ) ) {
			foreach ( $list as $term ) {
				if ( is_object( $term ) && isset( $term->slug ) ) {
					$slugs[] = (string) $term->slug;
				} elseif ( is_string( $term ) ) {
					$slugs[] = $term;
				}
			}
		}
		$terms[ $tax ] = $slugs;
	}

	$meta = array();
	foreach ( eh_mig_snapshot_meta_keys( $type ) as $key ) {
		$value = get_post_meta( $post_id, $key, true );
		$meta[ $key ] = is_scalar( $value ) ? (string) $value : '';
	}

	return eh_mig_snapshot_build(
		array(
			'post_type'      => $type,
			'post_status'    => (string) $post->post_status,
			'post_title'     => (string) $post->post_title,
			'post_name'      => (string) $post->post_name,
			'post_content'   => (string) $post->post_content,
			'post_excerpt'   => (string) $post->post_excerpt,
			'post_date'      => (string) $post->post_date,
			'post_date_gmt'  => isset( $post->post_date_gmt ) ? (string) $post->post_date_gmt : '',
			'post_author'    => (int) $post->post_author,
			'terms'          => $terms,
			'meta'           => $meta,
			'featured_image' => (int) get_post_thumbnail_id( $post_id ),
		)
	);
}

/**
 * Label manusiawi untuk field snapshot yang berubah.
 *
 * @param string $field Nama field snapshot.
 * @return string
 */
function eh_mig_snapshot_field_label( $field ) {
	$map = array(
		'post_type'      => 'tipe konten',
		'post_status'    => 'status publikasi',
		'post_title'     => 'judul',
		'post_name'      => 'slug',
		'post_content'   => 'isi konten',
		'post_excerpt'   => 'excerpt',
		'post_date'      => 'tanggal',
		'post_date_gmt'  => 'tanggal (GMT)',
		'post_author'    => 'author',
		'terms'          => 'taxonomy',
		'meta'           => 'metadata (mis. Link Materi)',
		'featured_image' => 'featured image',
	);
	return isset( $map[ $field ] ) ? $map[ $field ] : $field;
}

/**
 * Periksa kelayakan rollback satu entri (tanpa menghapus).
 *
 * Kriteria aman dihapus:
 *  1. target_id > 0 dan post masih ada;
 *  2. meta _eh_migration_source_id/_type cocok dengan entri manifest;
 *  3. snapshot saat import (_eh_migration_target_snapshot) identik dengan
 *     kondisi aktual untuk SEMUA field yang ditulis migrator (judul, isi,
 *     excerpt, slug, status, post_date sampai detik, post_date_gmt, author,
 *     tipe, taxonomy, meta, featured image) — satu field berubah berarti entri
 *     TIDAK dihapus;
 *  4. sidik jari (_eh_migration_target_fingerprint) konsisten dengan snapshot;
 *  5. tidak punya turunan/relasi lain (parent) — dijaga di sisi pemanggil.
 *
 * @param array $entry Entri result manifest.
 * @return array {ok:bool, reason:string}
 */
function eh_mig_wp_rollback_check( $entry ) {
	$target_id = isset( $entry['target_id'] ) ? (int) $entry['target_id'] : 0;
	if ( $target_id <= 0 ) {
		return array( 'ok' => false, 'reason' => 'target_id tidak valid' );
	}
	$post = get_post( $target_id );
	if ( ! $post ) {
		return array( 'ok' => false, 'reason' => 'post tidak ditemukan' );
	}
	$sid      = (string) get_post_meta( $target_id, '_eh_migration_source_id', true );
	$stype    = (string) get_post_meta( $target_id, '_eh_migration_source_type', true );
	$exp_id   = isset( $entry['source_id'] ) ? (string) $entry['source_id'] : '';
	$exp_type = isset( $entry['source_type'] ) ? (string) $entry['source_type'] : '';
	if ( $sid !== $exp_id || $stype !== $exp_type ) {
		return array( 'ok' => false, 'reason' => 'identitas sumber tidak cocok' );
	}
	// Snapshot lengkap saat import (disimpan sebagai JSON) + sidik jarinya.
	$stored_json = (string) get_post_meta( $target_id, '_eh_migration_target_snapshot', true );
	$fingerprint = (string) get_post_meta( $target_id, '_eh_migration_target_fingerprint', true );
	if ( '' === $stored_json || '' === $fingerprint ) {
		return array(
			'ok'     => false,
			'reason' => 'snapshot import tidak tersedia (post ini bukan hasil import versi ini)',
			'changed' => array(),
		);
	}
	$expected = json_decode( $stored_json, true );
	if ( ! is_array( $expected ) ) {
		return array( 'ok' => false, 'reason' => 'snapshot import rusak', 'changed' => array() );
	}
	// Snapshot versi lama (sebelum post_date_gmt & presisi detik) di-upgrade
	// agar tetap dapat dibandingkan dengan skema saat ini.
	$upgraded = eh_mig_snapshot_upgrade( $expected );
	$expected = $upgraded['snapshot'];
	// Pastikan sidik jari tersimpan memang turunan dari snapshot tersimpan
	// (mendeteksi snapshot yang diubah manual di database).
	if ( ! hash_equals( $fingerprint, hash( 'sha256', eh_mig_json_stable( $expected ) ) ) ) {
		return array( 'ok' => false, 'reason' => 'snapshot import tidak konsisten', 'changed' => array() );
	}
	$current = eh_mig_wp_current_snapshot( $target_id );
	if ( null === $current ) {
		return array( 'ok' => false, 'reason' => 'snapshot aktual tidak dapat dibaca', 'changed' => array() );
	}
	$changed = eh_mig_snapshot_diff( $expected, $current );
	if ( ! empty( $changed ) ) {
		$labels = array();
		foreach ( $changed as $field ) {
			$labels[] = eh_mig_snapshot_field_label( $field );
		}
		return array(
			'ok'      => false,
			'reason'  => 'konten sudah diedit setelah import (' . implode( ', ', $labels ) . ')',
			'changed' => $changed,
		);
	}
	return array( 'ok' => true, 'reason' => '', 'changed' => array() );
}

/**
 * Verifikasi entri rollback: post ada, identitas cocok, dan belum diedit.
 *
 * @param array $entry Entri result manifest.
 * @return bool
 */
function eh_mig_wp_verify_rollback_entry( $entry ) {
	$check = eh_mig_wp_rollback_check( $entry );
	return ! empty( $check['ok'] );
}

/**
 * Hapus satu entri rollback (hanya bila verifikasi lolos).
 *
 * @param array $entry Entri result manifest.
 * @return array {ok:bool, error:string}
 */
function eh_mig_wp_rollback_entry( $entry ) {
	if ( ! eh_mig_wp_verify_rollback_entry( $entry ) ) {
		return array( 'ok' => false, 'error' => 'Verifikasi identitas gagal — tidak dihapus.' );
	}
	$target_id = (int) $entry['target_id'];
	$res = wp_delete_post( $target_id, true );
	if ( ! $res ) {
		return array( 'ok' => false, 'error' => 'Gagal menghapus post ' . $target_id . '.' );
	}
	return array( 'ok' => true, 'error' => '' );
}
