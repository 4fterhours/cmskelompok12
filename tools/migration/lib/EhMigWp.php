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
 *  - Konten existing TIDAK PERNAH diperbarui/dihapus, kecuali lima replace
 *    eksplisit di eh_mig_replace_map(). Replace memverifikasi ID, post_type,
 *    judul, dan slug target secara persis, menyimpan cadangan lengkap konten
 *    lama, dan tetap menghasilkan Draft. Idempotensi via meta
 *    _eh_migration_source_id + _eh_migration_source_type.
 *  - Tanggal asli dipertahankan; author = admin target.
 *  - Featured image tidak pernah diganti oleh migrator.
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
 * Peta taxonomy yang dikelola migrator untuk satu tipe konten.
 *
 * @param string $type Tipe post.
 * @param array $terms Terms ternormalisasi (tax => slug[]).
 * @return array tax => slug[].
 */
function eh_mig_wp_type_term_map( $type, $terms ) {
	$terms = is_array( $terms ) ? $terms : array();
	$map   = array();
	if ( 'media-edukasi' === $type ) {
		$map['jenis_media'] = isset( $terms['jenis_media'] ) ? $terms['jenis_media'] : array();
	} elseif ( 'kasus' === $type ) {
		$map['bidang_hukum'] = isset( $terms['bidang_hukum'] ) ? $terms['bidang_hukum'] : array();
	} elseif ( 'post' === $type ) {
		$map['category']     = isset( $terms['category'] ) ? $terms['category'] : array();
		$map['post_tag']     = isset( $terms['post_tag'] ) ? $terms['post_tag'] : array();
		$map['topik']        = isset( $terms['topik'] ) ? $terms['topik'] : array();
		$map['bidang_hukum'] = isset( $terms['bidang_hukum'] ) ? $terms['bidang_hukum'] : array();
	}
	return $map;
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
	$map   = eh_mig_wp_type_term_map( $type, $terms );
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
 * Meta yang tidak pernah dicadangkan, dipulihkan, atau dihapus oleh rollback.
 *
 * Termasuk meta internal WordPress (revisi/lock/slug lama) dan seluruh meta
 * milik alat migrasi ini agar rollback tidak merusak jejak audit.
 *
 * @return string[]
 */
function eh_mig_wp_preserved_meta_keys() {
	return array(
		'_eh_migration_source_id',
		'_eh_migration_source_type',
		'_eh_migration_source_hash',
		'_eh_migration_target_snapshot',
		'_eh_migration_target_fingerprint',
		'_eh_migration_replace_backup',
		'_eh_migration_replace_backup_hash',
		'_edit_lock',
		'_edit_last',
		'_wp_old_slug',
		'_wp_old_date',
		'_wp_old_status',
	);
}

/**
 * Semua metadata post yang bukan milik alat migrasi / internal WordPress.
 *
 * @param int $post_id Post ID.
 * @return array<string,array> meta_key => daftar nilai (urut tersimpan).
 */
function eh_mig_wp_all_meta( $post_id ) {
	$all = get_post_meta( $post_id );
	$out = array();
	foreach ( (array) $all as $key => $values ) {
		$key = (string) $key;
		if ( '' === $key || 0 === strpos( $key, '_eh_migration_' ) || in_array( $key, eh_mig_wp_preserved_meta_keys(), true ) ) {
			continue;
		}
		$list = array();
		foreach ( (array) $values as $value ) {
			if ( is_array( $value ) ) {
				$list[] = $value;
			} elseif ( is_scalar( $value ) || null === $value ) {
				$list[] = (string) $value;
			}
		}
		$out[ $key ] = $list;
	}
	return $out;
}

/**
 * Semua term (ID) yang terpasang pada post, per taxonomy tipe tersebut.
 *
 * @param int $post_id Post ID.
 * @param string $post_type Tipe post.
 * @return array<string,int[]>
 */
function eh_mig_wp_all_terms( $post_id, $post_type ) {
	$out = array();
	foreach ( (array) get_object_taxonomies( (string) $post_type ) as $tax ) {
		$ids = wp_get_object_terms( (int) $post_id, (string) $tax, array( 'fields' => 'ids' ) );
		$out[ (string) $tax ] = is_wp_error( $ids ) ? array() : array_values( array_map( 'intval', (array) $ids ) );
	}
	return $out;
}

/**
 * Cadangkan seluruh konten lama sebuah post sebelum replace.
 *
 * Cadangan memuat field post (judul, isi, excerpt, slug, status, tanggal,
 * author, tipe), seluruh taxonomy, seluruh metadata non-migrasi, featured
 * image, dan snapshot kanonis 12-field. Rollback memakai cadangan ini untuk
 * memulihkan konten pengujian lama.
 *
 * @param int $post_id Post ID.
 * @return array|null Cadangan, atau null bila post tidak ada.
 */
function eh_mig_wp_replace_backup( $post_id ) {
	$post = get_post( (int) $post_id );
	if ( ! $post ) {
		return null;
	}
	$type   = (string) $post->post_type;
	$fields = array();
	foreach ( array( 'post_type', 'post_status', 'post_title', 'post_name', 'post_content', 'post_excerpt', 'post_date', 'post_date_gmt' ) as $key ) {
		$fields[ $key ] = isset( $post->$key ) ? (string) $post->$key : '';
	}
	$fields['post_author'] = (int) $post->post_author;

	return array(
		'backup_version' => 1,
		'post_id'        => (int) $post_id,
		'post'           => $fields,
		'terms'          => eh_mig_wp_all_terms( (int) $post_id, $type ),
		'meta'           => eh_mig_wp_all_meta( (int) $post_id ),
		'featured_image' => (int) get_post_thumbnail_id( (int) $post_id ),
		'snapshot'       => eh_mig_wp_current_snapshot( (int) $post_id ),
	);
}

/**
 * Verifikasi kondisi target replace secara PERSIS (ID, post_type, judul, slug).
 *
 * @param int $target_id ID target.
 * @param array $replace Entri pemetaan replace.
 * @return array {ok:bool, reason:string}
 */
function eh_mig_wp_target_matches( $target_id, $replace ) {
	$target_id = (int) $target_id;
	if ( $target_id <= 0 ) {
		return array( 'ok' => false, 'reason' => 'target_id tidak valid' );
	}
	if ( ! is_array( $replace ) ) {
		return array( 'ok' => false, 'reason' => 'pemetaan replace tidak valid' );
	}
	$post = get_post( $target_id );
	if ( ! $post ) {
		return array( 'ok' => false, 'reason' => 'post target tidak ditemukan' );
	}
	$mismatch = array();
	if ( ! isset( $replace['target_type'] ) || (string) $post->post_type !== (string) $replace['target_type'] ) {
		$mismatch[] = 'post_type';
	}
	if ( ! isset( $replace['target_title'] ) || (string) $post->post_title !== (string) $replace['target_title'] ) {
		$mismatch[] = 'judul';
	}
	if ( ! isset( $replace['target_slug'] ) || (string) $post->post_name !== (string) $replace['target_slug'] ) {
		$mismatch[] = 'slug';
	}
	if ( ! empty( $mismatch ) ) {
		return array( 'ok' => false, 'reason' => 'kondisi target tidak cocok (' . implode( ', ', $mismatch ) . ')' );
	}
	return array( 'ok' => true, 'reason' => '' );
}

/**
 * Replace satu item ke post target yang sudah ada (ID dipertahankan).
 *
 * Alur:
 *  1. verifikasi ulang target tepat sebelum menulis (ID, post_type, judul,
 *     slug saat ini) — mismatch = blokir tanpa mengubah apa pun;
 *  2. tolak bila identitas sumber lain sudah terpasang di target; identitas
 *     yang sama = idempoten (tidak menimpa cadangan asli);
 *  3. tolak bila slug hasil sudah dipakai post lain;
 *  4. cadangkan konten lama lengkap (field, taxonomy, meta, featured image);
 *  5. perbarui field post (tetap Draft), taxonomy sesuai kebijakan migrasi,
 *     dan metadata identitas + snapshot hasil baru;
 *  6. featured image TIDAK disentuh.
 *
 * @param array $normalized Item ternormalisasi dari EhMig.php.
 * @param int $author_id ID admin target.
 * @param array $replace Entri pemetaan replace (dari eh_mig_apply_replace()).
 * @return array {ok:bool, target_id:int, error:string, skipped:bool}
 */
function eh_mig_wp_replace_item( $normalized, $author_id, $replace ) {
	if ( ! is_array( $normalized ) || ! is_array( $replace ) ) {
		return array( 'ok' => false, 'target_id' => 0, 'error' => 'Item replace tidak valid.', 'skipped' => false );
	}
	$target_id = isset( $replace['target_id'] ) ? (int) $replace['target_id'] : 0;
	$type      = isset( $normalized['source_type'] ) ? (string) $normalized['source_type'] : '';
	if ( 'post' !== $type || ( isset( $replace['target_type'] ) && 'post' !== (string) $replace['target_type'] ) ) {
		return array( 'ok' => false, 'target_id' => $target_id, 'error' => 'Replace hanya diizinkan untuk tipe post.', 'skipped' => false );
	}
	if ( ! get_post( $target_id ) ) {
		return array( 'ok' => false, 'target_id' => $target_id, 'error' => 'Replace diblokir: post target tidak ditemukan.', 'skipped' => false );
	}

	// Idempotensi diperiksa lebih dulu: target yang sudah di-replace dari
	// sumber yang sama tidak di-replace ulang (cadangan asli tetap utuh).
	$sid   = (string) get_post_meta( $target_id, '_eh_migration_source_id', true );
	$stype = (string) get_post_meta( $target_id, '_eh_migration_source_type', true );
	if ( '' !== $sid || '' !== $stype ) {
		if ( $sid === (string) $normalized['source_id'] && $stype === $type ) {
			return array( 'ok' => true, 'target_id' => $target_id, 'error' => '', 'skipped' => true );
		}
		return array( 'ok' => false, 'target_id' => $target_id, 'error' => 'Replace diblokir: target sudah berisi hasil migrasi lain (' . $stype . ':' . $sid . ').', 'skipped' => false );
	}

	$match = eh_mig_wp_target_matches( $target_id, $replace );
	if ( ! $match['ok'] ) {
		return array( 'ok' => false, 'target_id' => $target_id, 'error' => 'Replace diblokir: ' . $match['reason'] . '.', 'skipped' => false );
	}

	$new_slug = isset( $normalized['slug'] ) && '' !== (string) $normalized['slug']
		? (string) $normalized['slug']
		: ( isset( $replace['new_slug'] ) ? (string) $replace['new_slug'] : '' );
	$by_slug  = get_posts(
		array(
			'post_type'      => $type,
			'post_status'    => eh_mig_wp_all_statuses(),
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'name'           => $new_slug,
		)
	);
	foreach ( (array) $by_slug as $other_id ) {
		if ( (int) $other_id !== $target_id ) {
			return array( 'ok' => false, 'target_id' => $target_id, 'error' => 'Slug "' . $new_slug . '" sudah dipakai post lain — replace diblokir.', 'skipped' => false );
		}
	}

	$backup = eh_mig_wp_replace_backup( $target_id );
	if ( ! is_array( $backup ) ) {
		return array( 'ok' => false, 'target_id' => $target_id, 'error' => 'Cadangan konten lama gagal dibuat — replace dibatalkan.', 'skipped' => false );
	}
	$backup_json = eh_mig_json_stable( $backup );
	$date        = (string) $normalized['date'];
	$postarr     = array(
		'ID'            => $target_id,
		'post_type'     => 'post',
		'post_status'   => 'draft', // Hasil replace tetap Draft untuk review.
		'post_title'    => (string) $normalized['title'],
		'post_name'     => $new_slug,
		'post_content'  => (string) $normalized['content'],
		'post_excerpt'  => (string) $normalized['excerpt'],
		'post_date'     => $date,
		'post_date_gmt' => get_gmt_from_date( $date ),
		'post_author'   => (int) $author_id,
	);
	if ( function_exists( 'wp_slash' ) ) {
		$postarr = wp_slash( $postarr );
	}
	$updated = wp_update_post( $postarr, true );
	if ( is_wp_error( $updated ) ) {
		return array( 'ok' => false, 'target_id' => $target_id, 'error' => $updated->get_error_message(), 'skipped' => false );
	}
	if ( 0 === (int) $updated ) {
		return array( 'ok' => false, 'target_id' => $target_id, 'error' => 'Gagal memperbarui post ' . $target_id . '.', 'skipped' => false );
	}

	// Taxonomy: hasil replace menggantikan taxonomy lama sesuai kebijakan
	// migrasi untuk tipe post (termasuk mengosongkan yang tidak ada di sumber).
	$terms = isset( $normalized['terms'] ) && is_array( $normalized['terms'] ) ? $normalized['terms'] : array();
	foreach ( eh_mig_wp_type_term_map( $type, $terms ) as $tax => $slugs ) {
		$ids = array();
		foreach ( (array) $slugs as $slug ) {
			$r = eh_mig_wp_ensure_term( $tax, $slug );
			if ( $r['ok'] ) {
				$ids[] = $r['term_id'];
			}
		}
		wp_set_object_terms( $target_id, $ids, $tax );
	}

	$meta = isset( $normalized['meta'] ) && is_array( $normalized['meta'] ) ? $normalized['meta'] : array();
	if ( 'kasus' === $type ) {
		foreach ( array( 'eh_instansi', 'eh_tahun', 'eh_nomor_perkara' ) as $k ) {
			if ( ! empty( $meta[ $k ] ) ) {
				update_post_meta( $target_id, $k, (string) $meta[ $k ] );
			}
		}
	}
	update_post_meta( $target_id, '_eh_migration_source_id', (string) $normalized['source_id'] );
	update_post_meta( $target_id, '_eh_migration_source_type', $type );
	update_post_meta( $target_id, '_eh_migration_source_hash', (string) $normalized['hash'] );

	// Cadangan konten lama disimpan sebelum/sesudah update dalam satu blok
	// meta agar rollback dapat memulihkannya.
	update_post_meta( $target_id, '_eh_migration_replace_backup', $backup_json );
	update_post_meta( $target_id, '_eh_migration_replace_backup_hash', hash( 'sha256', $backup_json ) );

	// Snapshot hasil replace (kondisi aktual setelah update) untuk mendeteksi
	// suntingan pengguna sebelum rollback.
	$snapshot = eh_mig_wp_current_snapshot( $target_id );
	update_post_meta( $target_id, '_eh_migration_target_snapshot', eh_mig_json_stable( $snapshot ) );
	update_post_meta( $target_id, '_eh_migration_target_fingerprint', hash( 'sha256', eh_mig_json_stable( $snapshot ) ) );

	return array( 'ok' => true, 'target_id' => $target_id, 'error' => '', 'skipped' => false );
}

/**
 * Apakah entri rollback adalah hasil replace (bukan hasil insert)?
 *
 * @param array $entry Entri result manifest.
 * @return bool
 */
function eh_mig_wp_is_replace_entry( $entry ) {
	if ( ! is_array( $entry ) ) {
		return false;
	}
	if ( ! empty( $entry['replaced'] ) ) {
		return true;
	}
	$target_id = isset( $entry['target_id'] ) ? (int) $entry['target_id'] : 0;
	if ( $target_id > 0 ) {
		return '' !== (string) get_post_meta( $target_id, '_eh_migration_replace_backup', true );
	}
	return false;
}

/**
 * Pulihkan konten lama dari cadangan replace (ID target dipertahankan).
 *
 * Pemanggil wajib lebih dulu memverifikasi identitas & memastikan konten
 * hasil migrasi belum diedit (eh_mig_wp_rollback_check()).
 *
 * @param array $entry Entri result manifest.
 * @return array {ok:bool, error:string}
 */
function eh_mig_wp_restore_replace( $entry ) {
	$target_id = isset( $entry['target_id'] ) ? (int) $entry['target_id'] : 0;
	if ( $target_id <= 0 || ! get_post( $target_id ) ) {
		return array( 'ok' => false, 'error' => 'Post target tidak ditemukan — tidak dipulihkan.' );
	}
	$raw  = (string) get_post_meta( $target_id, '_eh_migration_replace_backup', true );
	$hash = (string) get_post_meta( $target_id, '_eh_migration_replace_backup_hash', true );
	if ( '' === $raw || '' === $hash ) {
		return array( 'ok' => false, 'error' => 'Cadangan replace tidak tersedia — tidak dipulihkan.' );
	}
	if ( ! hash_equals( $hash, hash( 'sha256', $raw ) ) ) {
		return array( 'ok' => false, 'error' => 'Cadangan replace tidak konsisten — tidak dipulihkan.' );
	}
	$backup = json_decode( $raw, true );
	if ( ! is_array( $backup ) || ! isset( $backup['post'] ) || ! is_array( $backup['post'] ) || 1 !== (int) ( isset( $backup['backup_version'] ) ? $backup['backup_version'] : 0 ) ) {
		return array( 'ok' => false, 'error' => 'Cadangan replace rusak — tidak dipulihkan.' );
	}

	$postarr = array( 'ID' => $target_id );
	foreach ( array( 'post_type', 'post_status', 'post_title', 'post_name', 'post_content', 'post_excerpt', 'post_date', 'post_date_gmt' ) as $key ) {
		if ( isset( $backup['post'][ $key ] ) ) {
			$postarr[ $key ] = (string) $backup['post'][ $key ];
		}
	}
	$postarr['post_author'] = isset( $backup['post']['post_author'] ) ? (int) $backup['post']['post_author'] : 0;
	if ( function_exists( 'wp_slash' ) ) {
		$postarr = wp_slash( $postarr );
	}
	$updated = wp_update_post( $postarr, true );
	if ( is_wp_error( $updated ) ) {
		return array( 'ok' => false, 'error' => $updated->get_error_message() );
	}
	if ( 0 === (int) $updated ) {
		return array( 'ok' => false, 'error' => 'Gagal memulihkan field post ' . $target_id . '.' );
	}

	// Taxonomy: kembalikan tepat seperti cadangan (termasuk mengosongkan).
	$backup_terms = isset( $backup['terms'] ) && is_array( $backup['terms'] ) ? $backup['terms'] : array();
	$post_type    = isset( $backup['post']['post_type'] ) ? (string) $backup['post']['post_type'] : 'post';
	foreach ( (array) get_object_taxonomies( $post_type ) as $tax ) {
		$ids = isset( $backup_terms[ $tax ] ) ? array_values( array_map( 'intval', (array) $backup_terms[ $tax ] ) ) : array();
		wp_set_object_terms( $target_id, $ids, $tax );
	}

	// Metadata: pulihkan nilai persis untuk key yang ada di cadangan. Key yang
	// ditambahkan pengguna setelah replace tidak dihapus (bukan bagian konten
	// lama dan bukan field yang dikelola migrator).
	$backup_meta = isset( $backup['meta'] ) && is_array( $backup['meta'] ) ? $backup['meta'] : array();
	foreach ( $backup_meta as $key => $values ) {
		delete_post_meta( $target_id, (string) $key );
		foreach ( (array) $values as $value ) {
			add_post_meta( $target_id, (string) $key, $value );
		}
	}

	// Featured image: kembalikan seperti cadangan (termasuk menghapus bila dulu
	// tidak ada). Migrator sendiri tidak pernah menggantinya.
	$thumb = isset( $backup['featured_image'] ) ? (int) $backup['featured_image'] : 0;
	if ( $thumb > 0 ) {
		set_post_thumbnail( $target_id, $thumb );
	} else {
		delete_post_thumbnail( $target_id );
	}

	// Bersihkan jejak migrasi: post kembali menjadi konten pengujian biasa.
	foreach ( eh_mig_wp_preserved_meta_keys() as $key ) {
		if ( 0 === strpos( $key, '_eh_migration_' ) ) {
			delete_post_meta( $target_id, $key );
		}
	}
	return array( 'ok' => true, 'error' => '' );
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
 * Jalankan satu entri rollback (hanya bila verifikasi lolos).
 *
 * Entri hasil insert dihapus; entri hasil replace dipulihkan ke konten lama
 * dengan ID yang sama. Entri yang kontennya sudah diedit pengguna tidak
 * pernah disentuh (verifikasi gagal lebih dulu).
 *
 * @param array $entry Entri result manifest.
 * @return array {ok:bool, error:string, restored:bool}
 */
function eh_mig_wp_rollback_entry( $entry ) {
	if ( ! eh_mig_wp_verify_rollback_entry( $entry ) ) {
		return array( 'ok' => false, 'error' => 'Verifikasi identitas gagal — tidak dihapus.', 'restored' => false );
	}
	$target_id = (int) $entry['target_id'];
	if ( eh_mig_wp_is_replace_entry( $entry ) ) {
		$restore = eh_mig_wp_restore_replace( $entry );
		if ( ! $restore['ok'] ) {
			return array( 'ok' => false, 'error' => $restore['error'], 'restored' => false );
		}
		return array( 'ok' => true, 'error' => '', 'restored' => true );
	}
	$res = wp_delete_post( $target_id, true );
	if ( ! $res ) {
		return array( 'ok' => false, 'error' => 'Gagal menghapus post ' . $target_id . '.', 'restored' => false );
	}
	return array( 'ok' => true, 'error' => '', 'restored' => false );
}
