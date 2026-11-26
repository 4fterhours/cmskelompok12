<?php
/**
 * Stub WordPress minimal untuk pengujian end-to-end alat migrasi.
 *
 * BUKAN WordPress dan tidak boleh dimuat di situs nyata. Tujuannya hanya
 * memverifikasi alur migrate.php (dry-run → import → idempotensi →
 * rollback, termasuk penolakan) tanpa database.
 *
 * @package Edukasi_Hukum_Migration
 */

/**
 * Penyimpanan in-memory pengganti database.
 */
class EH_Test_Store {
	/** @var array<int,array> */
	public static $posts = array();
	/** @var array<int,array<string,mixed>> */
	public static $meta = array();
	/** @var array<int,array<string,int[]>> */
	public static $terms = array();
	/** @var array<string,array<string,int>> taxonomy => slug => term_id */
	public static $term_index = array();
	/** @var int */
	public static $next_id = 1000;
	/** @var int */
	public static $next_term = 500;
	/** @var int */
	public static $current_user = 0;
	/** @var array<int,array{roles:string[]}> */
	public static $users = array(
		1 => array( 'login' => 'admin', 'roles' => array( 'administrator' ) ),
		2 => array( 'login' => 'editor', 'roles' => array( 'editor' ) ),
	);
	/** @var string[] */
	public static $post_types = array( 'post', 'page', 'media-edukasi', 'kasus', 'agenda', 'usulan-kasus', 'attachment' );
	/** @var string[] */
	public static $taxonomies = array( 'category', 'post_tag', 'bidang_hukum', 'jenis_media', 'status_kasus', 'topik' );
	/** @var int */
	public static $deleted = 0;
	/** @var array<int,int> post_id => attachment_id */
	public static $thumbnail = array();

	/**
	 * Reset seluruh state.
	 *
	 * @return void
	 */
	public static function reset() {
		self::$posts       = array();
		self::$meta        = array();
		self::$terms       = array();
		self::$term_index  = array();
		self::$next_id     = 1000;
		self::$next_term   = 500;
		self::$current_user = 0;
		self::$deleted     = 0;
		self::$thumbnail   = array();
	}
}

/**
 * Tambah konten existing (simulasi isi situs target).
 *
 * @param array $data Data post.
 * @return int ID.
 */
function eh_test_add_post( $data ) {
	// ID eksplisit hanya dipakai pengujian (mis. target replace #47); import
	// nyata tidak pernah mengirim ID sehingga selalu memakai ID baru.
	$id = isset( $data['ID'] ) ? (int) $data['ID'] : EH_Test_Store::$next_id++;
	if ( $id >= EH_Test_Store::$next_id ) {
		EH_Test_Store::$next_id = $id + 1;
	}
	// WordPress menjalankan wp_unslash() di wp_insert_post(); stub menirunya
	// agar pengujian dapat membuktikan alat mengirim data ber-slash dengan benar.
	EH_Test_Store::$posts[ $id ] = array(
		'ID'          => $id,
		'post_type'   => isset( $data['post_type'] ) ? $data['post_type'] : 'post',
		'post_status' => isset( $data['post_status'] ) ? $data['post_status'] : 'publish',
		'post_title'  => wp_unslash( isset( $data['post_title'] ) ? $data['post_title'] : '' ),
		'post_name'   => isset( $data['post_name'] ) ? $data['post_name'] : '',
		'post_content' => wp_unslash( isset( $data['post_content'] ) ? $data['post_content'] : '' ),
		'post_excerpt' => wp_unslash( isset( $data['post_excerpt'] ) ? $data['post_excerpt'] : '' ),
		'post_date'    => isset( $data['post_date'] ) ? $data['post_date'] : '2024-01-01 00:00:00',
		// WordPress menyimpan post_date_gmt hasil konversi; stub menirunya.
		'post_date_gmt' => isset( $data['post_date_gmt'] )
			? $data['post_date_gmt']
			: ( isset( $data['post_date'] ) ? get_gmt_from_date( $data['post_date'] ) : '2024-01-01 00:00:00' ),
		'post_author' => isset( $data['post_author'] ) ? (int) $data['post_author'] : 1,
	);
	EH_Test_Store::$meta[ $id ] = array();
	EH_Test_Store::$terms[ $id ] = array();
	return $id;
}

/* ------------------------- Fungsi inti WordPress ------------------------- */

/**
 * @param string $type Tipe post.
 * @return bool
 */
function post_type_exists( $type ) {
	return in_array( $type, EH_Test_Store::$post_types, true );
}

/**
 * @param string $tax Taxonomy.
 * @return bool
 */
function taxonomy_exists( $tax ) {
	return in_array( $tax, EH_Test_Store::$taxonomies, true );
}

/**
 * @param string $login Login.
 * @return object|false
 */
function get_user_by( $field, $value ) {
	foreach ( EH_Test_Store::$users as $id => $u ) {
		if ( 'login' === $field && $u['login'] === $value ) {
			return (object) array( 'ID' => $id, 'roles' => (array) $u['roles'] );
		}
	}
	return false;
}

/**
 * @param int $id User ID.
 * @return void
 */
function wp_set_current_user( $id ) {
	EH_Test_Store::$current_user = (int) $id;
}

/**
 * @param string $cap Capability.
 * @return bool
 */
function current_user_can( $cap ) {
	$id = EH_Test_Store::$current_user;
	if ( ! isset( EH_Test_Store::$users[ $id ] ) ) {
		return false;
	}
	return 'manage_options' === $cap && in_array( 'administrator', EH_Test_Store::$users[ $id ]['roles'], true );
}

/**
 * Simulasi get_posts dengan subset argumen yang dipakai alat migrasi.
 *
 * @param array $args Argumen.
 * @return array
 */
function get_posts( $args = array() ) {
	$type   = isset( $args['post_type'] ) ? $args['post_type'] : 'post';
	$types  = is_array( $type ) ? $type : array( $type );
	$fields = isset( $args['fields'] ) ? $args['fields'] : '';
	$name   = isset( $args['name'] ) ? $args['name'] : '';
	$mq     = isset( $args['meta_query'] ) ? $args['meta_query'] : array();
	$out    = array();
	foreach ( EH_Test_Store::$posts as $id => $post ) {
		if ( ! in_array( $post['post_type'], $types, true ) ) {
			continue;
		}
		if ( '' !== $name && $post['post_name'] !== $name ) {
			continue;
		}
		$match = true;
		foreach ( $mq as $clause ) {
			if ( ! isset( $clause['key'] ) ) {
				continue;
			}
			$val = isset( EH_Test_Store::$meta[ $id ][ $clause['key'] ] ) ? EH_Test_Store::$meta[ $id ][ $clause['key'] ] : null;
			if ( (string) $val !== (string) $clause['value'] ) {
				$match = false;
			}
		}
		if ( ! $match ) {
			continue;
		}
		$out[] = 'ids' === $fields ? $id : (object) $post;
	}
	return $out;
}

/**
 * @param int $id Post ID.
 * @return object|null
 */
function get_post( $id ) {
	return isset( EH_Test_Store::$posts[ $id ] ) ? (object) EH_Test_Store::$posts[ $id ] : null;
}

/**
 * @param int $id Post ID.
 * @param string $key Meta key.
 * @param bool $single Single.
 * @return mixed
 */
function get_post_meta( $id, $key = '', $single = false ) {
	$id = (int) $id;
	// Tanpa key: kembalikan seluruh meta sebagai key => daftar nilai (seperti WP).
	if ( '' === (string) $key ) {
		$all = isset( EH_Test_Store::$meta[ $id ] ) ? (array) EH_Test_Store::$meta[ $id ] : array();
		$out = array();
		foreach ( $all as $k => $v ) {
			$out[ (string) $k ] = array( $v );
		}
		return $out;
	}
	$v = isset( EH_Test_Store::$meta[ $id ][ $key ] ) ? EH_Test_Store::$meta[ $id ][ $key ] : '';
	return $single ? $v : array( $v );
}

/**
 * @param int $id Post ID.
 * @param string $key Meta key.
 * @param mixed $value Value.
 * @return bool
 */
function add_post_meta( $id, $key, $value ) {
	EH_Test_Store::$meta[ $id ][ $key ] = $value;
	return true;
}

/**
 * @param int $id Post ID.
 * @param string $key Meta key.
 * @return bool
 */
function delete_post_meta( $id, $key ) {
	unset( EH_Test_Store::$meta[ $id ][ $key ] );
	return true;
}

/**
 * @param int $id Post ID.
 * @param string $key Meta key.
 * @param mixed $value Value.
 * @return bool
 */
function update_post_meta( $id, $key, $value ) {
	EH_Test_Store::$meta[ $id ][ $key ] = $value;
	return true;
}

/**
 * @param string $slug Slug.
 * @param string $tax Taxonomy.
 * @return array|false
 */
function term_exists( $slug, $tax ) {
	// Kosongkan dulu agar nilai balik selalu array utuh (PHP 8.1 tidak lagi
	// mendukung konversi array->int seperti PHP 7).
	$out = array();
	if ( isset( EH_Test_Store::$term_index[ $tax ][ $slug ] ) ) {
		$out = array( 'term_id' => EH_Test_Store::$term_index[ $tax ][ $slug ] );
	}
	return $out;
}

/**
 * @param string $name Nama.
 * @param string $tax Taxonomy.
 * @param array $args Args.
 * @return array
 */
function wp_insert_term( $name, $tax, $args = array() ) {
	$slug = isset( $args['slug'] ) ? $args['slug'] : $name;
	$id   = EH_Test_Store::$next_term++;
	EH_Test_Store::$term_index[ $tax ][ $slug ] = $id;
	return array( 'term_id' => $id );
}

/**
 * @param int $id Post ID.
 * @param int[] $terms Term IDs.
 * @param string $tax Taxonomy.
 * @return bool
 */
function wp_set_object_terms( $id, $terms, $tax ) {
	EH_Test_Store::$terms[ $id ][ $tax ] = array_map( 'intval', (array) $terms );
	return true;
}

/**
 * Kembalikan term sebagai objek dengan properti slug (mirip WordPress).
 *
 * @param int $id Post ID.
 * @param string $tax Taxonomy.
 * @return array|false
 */
function get_the_terms( $id, $tax ) {
	if ( empty( EH_Test_Store::$terms[ $id ][ $tax ] ) ) {
		return false;
	}
	$out = array();
	foreach ( EH_Test_Store::$terms[ $id ][ $tax ] as $term_id ) {
		$slug = 'term-' . $term_id;
		foreach ( EH_Test_Store::$term_index as $tax_name => $slugs ) {
			if ( $tax_name !== $tax ) {
				continue;
			}
			foreach ( $slugs as $s => $tid ) {
				if ( (int) $tid === (int) $term_id ) {
					$slug = (string) $s;
				}
			}
		}
		$out[] = (object) array( 'term_id' => (int) $term_id, 'slug' => $slug, 'name' => $slug );
	}
	return $out;
}

/**
 * Featured image (thumbnail) per post.
 *
 * @param int $id Post ID.
 * @return int Attachment ID (0 = tanpa).
 */
function get_post_thumbnail_id( $id = 0 ) {
	return isset( EH_Test_Store::$thumbnail[ $id ] ) ? (int) EH_Test_Store::$thumbnail[ $id ] : 0;
}

/**
 * Status post.
 *
 * @param int $id Post ID.
 * @return string|false
 */
function get_post_status( $id = 0 ) {
	return isset( EH_Test_Store::$posts[ $id ] ) ? (string) EH_Test_Store::$posts[ $id ]['post_status'] : false;
}

/**
 * Cermin wp_slash(): tambahkan escape sebelum masuk wp_insert_post().
 *
 * @param mixed $value Nilai.
 * @return mixed
 */
function wp_slash( $value ) {
	if ( is_array( $value ) ) {
		$slashed = array();
		foreach ( $value as $k => $v ) {
			$slashed[ $k ] = wp_slash( $v );
		}
		return $slashed;
	}
	return is_string( $value ) ? addslashes( $value ) : $value;
}

/**
 * Cermin wp_unslash().
 *
 * @param mixed $value Nilai.
 * @return mixed
 */
function wp_unslash( $value ) {
	if ( is_array( $value ) ) {
		$out = array();
		foreach ( $value as $k => $v ) {
			$out[ $k ] = wp_unslash( $v );
		}
		return $out;
	}
	return is_string( $value ) ? stripslashes( $value ) : $value;
}

/**
 * @param string $date Tanggal lokal.
 * @return string
 */
function get_gmt_from_date( $date ) {
	$ts = strtotime( $date . ' UTC' );
	return gmdate( 'Y-m-d H:i:s', $ts );
}

/**
 * @param array $postarr Data post.
 * @param bool $wp_error Tidak dipakai.
 * @return int
 */
function wp_insert_post( $postarr, $wp_error = false ) {
	return eh_test_add_post( $postarr );
}

/**
 * Cermin wp_update_post() untuk subset field yang ditulis migrator.
 *
 * Teks di-unslash seperti WordPress asli (wp_update_post menjalankan
 * wp_unslash()), sehingga data ber-slash dari alat tidak korup.
 *
 * @param array $postarr Data post (wajib ID).
 * @param bool $wp_error Tidak dipakai.
 * @return int ID post, atau 0 bila post tidak ada.
 */
function wp_update_post( $postarr, $wp_error = false ) {
	$id = isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;
	if ( $id <= 0 || ! isset( EH_Test_Store::$posts[ $id ] ) ) {
		return 0;
	}
	foreach ( array( 'post_title', 'post_content', 'post_excerpt' ) as $k ) {
		if ( isset( $postarr[ $k ] ) ) {
			EH_Test_Store::$posts[ $id ][ $k ] = wp_unslash( (string) $postarr[ $k ] );
		}
	}
	foreach ( array( 'post_type', 'post_status', 'post_name', 'post_date', 'post_date_gmt' ) as $k ) {
		if ( isset( $postarr[ $k ] ) ) {
			EH_Test_Store::$posts[ $id ][ $k ] = (string) $postarr[ $k ];
		}
	}
	if ( isset( $postarr['post_author'] ) ) {
		EH_Test_Store::$posts[ $id ]['post_author'] = (int) $postarr['post_author'];
	}
	// WordPress menghitung ulang GMT bila post_date berubah tanpa post_date_gmt.
	if ( isset( $postarr['post_date'] ) && ! isset( $postarr['post_date_gmt'] ) ) {
		EH_Test_Store::$posts[ $id ]['post_date_gmt'] = get_gmt_from_date( (string) $postarr['post_date'] );
	}
	return $id;
}

/**
 * Daftar taxonomy terdaftar untuk sebuah tipe post (subset situs target).
 *
 * @param string $type Tipe post.
 * @return string[]
 */
function get_object_taxonomies( $type, $output = 'names' ) {
	$map = array(
		'post'          => array( 'category', 'post_tag', 'topik', 'bidang_hukum' ),
		'kasus'         => array( 'bidang_hukum', 'status_kasus' ),
		'media-edukasi' => array( 'jenis_media', 'topik' ),
	);
	return isset( $map[ $type ] ) ? $map[ $type ] : array();
}

/**
 * @param int $id Post ID.
 * @param string $tax Taxonomy.
 * @param array $args Argumen (fields=ids didukung).
 * @return array
 */
function wp_get_object_terms( $id, $tax, $args = array() ) {
	$ids = isset( EH_Test_Store::$terms[ (int) $id ][ $tax ] ) ? (array) EH_Test_Store::$terms[ (int) $id ][ $tax ] : array();
	$ids = array_values( array_map( 'intval', $ids ) );
	if ( isset( $args['fields'] ) && 'ids' === $args['fields'] ) {
		return $ids;
	}
	$out = array();
	foreach ( $ids as $term_id ) {
		$out[] = (object) array( 'term_id' => $term_id, 'slug' => 'term-' . $term_id, 'name' => 'term-' . $term_id );
	}
	return $out;
}

/**
 * @param int $id Post ID.
 * @param int $attachment_id Attachment ID.
 * @return bool
 */
function set_post_thumbnail( $id, $attachment_id ) {
	EH_Test_Store::$thumbnail[ (int) $id ] = (int) $attachment_id;
	return true;
}

/**
 * @param int $id Post ID.
 * @return bool
 */
function delete_post_thumbnail( $id ) {
	unset( EH_Test_Store::$thumbnail[ (int) $id ] );
	return true;
}

/**
 * @param int $id Post ID.
 * @param bool $force Force.
 * @return bool
 */
function wp_delete_post( $id, $force = false ) {
	unset( EH_Test_Store::$posts[ $id ], EH_Test_Store::$meta[ $id ], EH_Test_Store::$terms[ $id ] );
	EH_Test_Store::$deleted++;
	return true;
}

/**
 * @param mixed $thing Nilai.
 * @return bool
 */
function is_wp_error( $thing ) {
	return false;
}

/* ------------------------------ Utilities -------------------------------- */

/**
 * Tangkap output sebuah pemanggilan (echo) dan kembalikan sebagai string.
 *
 * @param callable $fn Fungsi.
 * @return string
 */
function eh_test_capture( $fn ) {
	ob_start();
	$fn();
	return (string) ob_get_clean();
}
