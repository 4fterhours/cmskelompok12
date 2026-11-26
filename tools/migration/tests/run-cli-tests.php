<?php
/**
 * Pengujian end-to-end alur CLI memakai stub WordPress in-memory.
 *
 * Tidak menyentuh WordPress/database nyata. Mencakup: dry-run tanpa tulis,
 * import Draft, idempotensi, konflik slug, penolakan non-admin, filter
 * bertahap, rollback dry-run vs execute, dan proteksi existing.
 *
 * Jalankan: php tools/migration/tests/run-cli-tests.php
 *
 * @package Edukasi_Hukum_Migration
 */

require_once __DIR__ . '/wp-stubs.php';
require_once dirname( __DIR__ ) . '/lib/EhMigCli.php';
require_once dirname( __DIR__ ) . '/lib/EhMigWp.php';

$GLOBALS['eh_c'] = array( 'pass' => 0, 'fail' => 0, 'failures' => array() );

/**
 * @param bool $cond Kondisi.
 * @param string $label Nama.
 * @param string $detail Detail.
 * @return void
 */
function c_assert( $cond, $label, $detail = '' ) {
	if ( $cond ) {
		$GLOBALS['eh_c']['pass']++;
		return;
	}
	$GLOBALS['eh_c']['fail']++;
	$GLOBALS['eh_c']['failures'][] = $label . ( '' !== $detail ? ' — ' . $detail : '' );
}

/**
 * @param mixed $expected Harapan.
 * @param mixed $actual Aktual.
 * @param string $label Nama.
 * @return void
 */
function c_same( $expected, $actual, $label ) {
	c_assert( $expected === $actual, $label, 'expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) );
}

/**
 * Jalankan CLI dengan argumen & tangkap output.
 *
 * @param string[] $args Argumen (tanpa nama skrip).
 * @return array {code:int, out:string}
 */
function c_run( $args ) {
	array_unshift( $args, 'migrate.php' );
	$out = '';
	$GLOBALS['eh_mig_capture_stderr'] = true;
	$GLOBALS['eh_mig_stderr'] = array();
	ob_start();
	$code = 0;
	try {
		$code = eh_mig_cli_main( $args );
	} catch ( Exception $e ) {
		$code = 99;
		$out .= 'EXCEPTION: ' . $e->getMessage();
	}
	$out .= (string) ob_get_clean();
	// Pesan error CLI ditangkap terpisah agar dapat diuji.
	$out .= implode( "\n", $GLOBALS['eh_mig_stderr'] );
	$GLOBALS['eh_mig_capture_stderr'] = false;
	return array( 'code' => $code, 'out' => $out );
}

/**
 * Hitung post berdasarkan tipe & status.
 *
 * @param string $type Tipe.
 * @param string $status Status.
 * @return int
 */
function c_count( $type, $status = '' ) {
	$n = 0;
	foreach ( EH_Test_Store::$posts as $p ) {
		if ( $p['post_type'] !== $type ) {
			continue;
		}
		if ( '' !== $status && $p['post_status'] !== $status ) {
			continue;
		}
		$n++;
	}
	return $n;
}

/**
 * Buat manifest sementara.
 *
 * @param array $items Item.
 * @return string Path.
 */
function c_manifest( $items ) {
	$path = sys_get_temp_dir() . '/eh-mig-test-' . substr( md5( (string) mt_rand() ), 0, 8 ) . '.json';
	file_put_contents( $path, json_encode( array( 'version' => 1, 'items' => $items ), JSON_UNESCAPED_SLASHES ) );
	return $path;
}

/**
 * Item manifest.
 *
 * @param array $over Override.
 * @return array
 */
function c_item( $over = array() ) {
	$base = array(
		'source_id'   => 201,
		'source_type' => 'kasus',
		'title'       => 'Kasus Uji',
		'slug'        => 'kasus-uji',
		'content'     => '<!-- wp:paragraph --><p>Isi kasus.</p><!-- /wp:paragraph -->',
		'excerpt'     => '',
		'date'        => '2024-03-04 05:06:07',
		'terms'       => array( 'bidang_hukum' => array( 'pidana' ) ),
		'meta'        => array(),
	);
	return array_merge( $base, $over );
}

$tmproot = sys_get_temp_dir() . '/eh-mig-run-' . substr( md5( (string) mt_rand() ), 0, 8 );
mkdir( $tmproot, 0777, true );

/* ------------------------------------------------------------------ */
/* 1. Dry-run tidak menulis apa pun                                    */
/* ------------------------------------------------------------------ */
EH_Test_Store::reset();
$existing_id = eh_test_add_post(
	array(
		'post_type'   => 'kasus',
		'post_status' => 'publish',
		'post_title'  => 'Kasus Existing',
		'post_name'   => 'kasus-existing',
	)
);
$manifest = c_manifest( array( c_item(), c_item( array( 'source_id' => 202, 'title' => 'Kasus Dua', 'slug' => 'kasus-dua' ) ) ) );
$result_path = $tmproot . '/dry.json';
$before_posts = count( EH_Test_Store::$posts );
$r = c_run( array( '--manifest=' . $manifest, '--as-user=admin', '--result=' . $result_path ) );
c_same( 0, $r['code'], 'Dry-run exit 0' );
c_assert( false !== strpos( $r['out'], 'Mode: dry-run' ), 'Dry-run melaporkan mode dry-run' );
c_assert( false !== strpos( $r['out'], 'Tidak ada data yang ditulis ke database' ), 'Dry-run menyatakan tidak menulis DB' );
c_same( $before_posts, count( EH_Test_Store::$posts ), 'Dry-run tidak menambah post' );
c_assert( is_file( $result_path ), 'Dry-run menulis rencana JSON' );
$plan = json_decode( (string) file_get_contents( $result_path ), true );
c_same( 'dry-run', $plan['mode'], 'Rencana bertanda mode dry-run' );
foreach ( $plan['entries'] as $entry ) {
	c_same( 0, (int) $entry['target_id'], 'Dry-run tanpa target_id untuk ' . $entry['title'] );
}

/* ------------------------------------------------------------------ */
/* 2. Wajib admin yang sudah ada                                       */
/* ------------------------------------------------------------------ */
$r = c_run( array( '--manifest=' . $manifest ) );
c_same( 1, $r['code'], 'Tanpa --as-user ditolak' );
c_assert( false !== strpos( $r['out'], 'wajib diisi' ) || false !== strpos( $r['out'], 'wajib' ), 'Pesan --as-user wajib muncul' );
$r = c_run( array( '--manifest=' . $manifest, '--as-user=tidak-ada' ) );
c_same( 1, $r['code'], 'User tidak ditemukan ditolak' );
c_assert( false !== strpos( $r['out'], 'tidak ditemukan' ), 'Pesan user tidak ditemukan' );
$r = c_run( array( '--manifest=' . $manifest, '--as-user=editor' ) );
c_same( 1, $r['code'], 'Non-admin ditolak' );
c_assert( false !== strpos( $r['out'], 'bukan administrator' ), 'Pesan bukan administrator' );
c_same( 2, count( EH_Test_Store::$users ), 'Tidak ada user baru dibuat' );

/* ------------------------------------------------------------------ */
/* 3. --execute tanpa --import/--rollback ditolak (dry-run default)    */
/* ------------------------------------------------------------------ */
$r = c_run( array( '--manifest=' . $manifest, '--as-user=admin', '--execute' ) );
c_same( 1, $r['code'], '--execute tanpa mode ditolak' );
c_same( $before_posts, count( EH_Test_Store::$posts ), 'Tidak ada post dibuat oleh --execute liar' );

$r = c_run( array( '--help' ) );
c_same( 0, $r['code'], '--help exit 0' );
c_assert( false !== strpos( $r['out'], 'dry-run' ), '--help menjelaskan dry-run' );

/* ------------------------------------------------------------------ */
/* 4. Import: semua Draft, tanggal asli, kategori & meta               */
/* ------------------------------------------------------------------ */
$manifest_import = c_manifest(
	array(
		c_item(),
		c_item( array( 'source_id' => 202, 'title' => 'Hukum Pidana', 'slug' => 'hukum-pidana-a' ) ),
		c_item( array( 'source_id' => 203, 'title' => 'Hukum Pidana', 'slug' => 'hukum-pidana-b' ) ),
		c_item(
			array(
				'source_id'   => 301,
				'source_type' => 'post',
				'title'       => 'Artikel',
				'slug'        => 'artikel',
				'terms'       => array( 'category' => array( 'artikel' ), 'post_tag' => array( 'pidana' ), 'topik' => array( 'pidana' ) ),
			)
		),
		c_item(
			array(
				'source_id'   => 401,
				'source_type' => 'media-edukasi',
				'title'       => 'Podcast',
				'slug'        => 'podcast',
				'terms'       => array( 'jenis_media' => array( 'podcast' ) ),
				'content'     => '<!-- wp:embed {"url":"https://youtu.be/dQw4w9WgXcQ"} --><figure>https://youtu.be/dQw4w9WgXcQ</figure><!-- /wp:embed -->',
			)
		),
		c_item(
			array(
				'source_id'   => 402,
				'source_type' => 'media-edukasi',
				'title'       => 'PDF Lama',
				'slug'        => 'pdf-lama',
				'terms'       => array( 'jenis_media' => array( 'pdf' ) ),
				'content'     => '<!-- wp:file {"href":"http://localhost/edukasihukum/wp-content/uploads/a.pdf"} --><a href="http://localhost/edukasihukum/wp-content/uploads/a.pdf">Unduh</a><!-- /wp:file -->',
			)
		),
		c_item( array( 'source_id' => 901, 'source_type' => 'agenda', 'title' => 'wr4', 'slug' => 'wr4' ) ),
	)
);
$result_import = $tmproot . '/import.json';
$r = c_run( array( '--import', '--manifest=' . $manifest_import, '--as-user=admin', '--result=' . $result_import ) );
c_same( 0, $r['code'], 'Import exit 0' );
c_same( 4, c_count( 'kasus' ), 'Kasus existing + 3 baru' );
c_same( 1, c_count( 'post' ), 'Satu post diimpor' );
c_same( 2, c_count( 'media-edukasi' ), 'Dua media diimpor' );
c_same( 0, c_count( 'agenda' ), 'Agenda wr4 tidak diimpor' );
c_same( 3 + 1 + 2, c_count( 'kasus', 'draft' ) + c_count( 'post', 'draft' ) + c_count( 'media-edukasi', 'draft' ), 'Semua hasil import Draft' );
c_same( 1, c_count( 'kasus', 'publish' ), 'Konten existing tetap publish (tidak diubah)' );

// Tanggal asli & author admin.
$found = null;
foreach ( EH_Test_Store::$posts as $p ) {
	if ( 'kasus-uji' === $p['post_name'] ) {
		$found = $p;
	}
}
c_assert( null !== $found, 'Post hasil import ditemukan' );
c_same( '2024-03-04 05:06:07', $found['post_date'], 'Tanggal asli dipertahankan' );
c_same( 1, $found['post_author'], 'Author = admin existing' );
c_same( 201, (int) EH_Test_Store::$meta[ $found['ID'] ]['_eh_migration_source_id'], 'Meta source_id tersimpan' );
c_same( 'kasus', EH_Test_Store::$meta[ $found['ID'] ]['_eh_migration_source_type'], 'Meta source_type tersimpan' );
c_assert( ! isset( EH_Test_Store::$meta[ $found['ID'] ]['status_kasus'] ), 'status_kasus tidak diisi' );
$bidang = EH_Test_Store::$terms[ $found['ID'] ]['bidang_hukum'] ?? array();
c_same( 1, count( $bidang ), 'bidang_hukum pidana terpasang' );

// Podcast: eh_link_materi dari blok YouTube.
$podcast_id = 0;
foreach ( EH_Test_Store::$posts as $p ) {
	if ( 'podcast' === $p['post_name'] ) {
		$podcast_id = $p['ID'];
	}
}
c_same( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', EH_Test_Store::$meta[ $podcast_id ]['eh_link_materi'], 'Podcast: eh_link_materi dari blok YouTube' );
$rt = json_decode( (string) file_get_contents( $result_import ), true );
$podcast_entry = null;
$pdf_entry = null;
foreach ( $rt['entries'] as $e ) {
	if ( 401 === (int) $e['source_id'] ) {
		$podcast_entry = $e;
	}
	if ( 402 === (int) $e['source_id'] ) {
		$pdf_entry = $e;
	}
}
c_same( 'Tonton Podcast', $podcast_entry['expected_cta'], 'Podcast YouTube ditandai CTA Tonton Podcast' );
c_same( true, $pdf_entry['blocked'], 'PDF tanpa URL eksternal ditandai blocked' );
c_same( '', $pdf_entry['eh_link_materi'] ?? '', 'PDF tidak memakai URL localhost' );
c_same( 'skip-agenda', $rt['entries'][6]['action'], 'Agenda wr4 tercatat skip-agenda' );

// Post: kategori, tag, topik.
$post_id = 0;
foreach ( EH_Test_Store::$posts as $p ) {
	if ( 'artikel' === $p['post_name'] ) {
		$post_id = $p['ID'];
	}
}
c_same( 'post', EH_Test_Store::$posts[ $post_id ]['post_type'], 'Post tetap post meski kategori artikel' );
c_same( 1, count( EH_Test_Store::$terms[ $post_id ]['category'] ), 'Kategori bawaan terpasang' );
c_same( 1, count( EH_Test_Store::$terms[ $post_id ]['post_tag'] ), 'Tag terpasang' );
c_same( 1, count( EH_Test_Store::$terms[ $post_id ]['topik'] ), 'Tag relevan dipetakan ke topik' );

// Tidak ada lampiran/PDF diunggah.
c_same( 0, c_count( 'attachment' ), 'Tidak ada attachment dibuat (tanpa sideload)' );

/* ------------------------------------------------------------------ */
/* 5. Idempotensi: import kedua tidak membuat duplikat                 */
/* ------------------------------------------------------------------ */
$posts_before = count( EH_Test_Store::$posts );
$result_second = $tmproot . '/import-2.json';
$r = c_run( array( '--import', '--manifest=' . $manifest_import, '--as-user=admin', '--result=' . $result_second ) );
c_same( 0, $r['code'], 'Import kedua exit 0' );
c_same( $posts_before, count( EH_Test_Store::$posts ), 'Import kedua tidak menambah post' );
$rt2 = json_decode( (string) file_get_contents( $result_second ), true );
$skipped = 0;
foreach ( $rt2['entries'] as $e ) {
	if ( 'skip-already-imported' === $e['action'] ) {
		$skipped++;
	}
}
c_same( 6, $skipped, 'Enam item terdeteksi sudah diimpor (idempoten)' );

/* ------------------------------------------------------------------ */
/* 6. Konflik slug: konten existing tidak ditimpa                      */
/* ------------------------------------------------------------------ */
$protected_id = eh_test_add_post(
	array(
		'post_type'    => 'kasus',
		'post_status'  => 'publish',
		'post_title'   => 'Konten Publik',
		'post_name'    => 'kasus-publik',
		'post_content' => 'Jangan diubah.',
	)
);
$manifest_conflict = c_manifest( array( c_item( array( 'source_id' => 777, 'title' => 'Serobot', 'slug' => 'kasus-publik' ) ) ) );
$r = c_run( array( '--import', '--manifest=' . $manifest_conflict, '--as-user=admin', '--result=' . $tmproot . '/conflict.json' ) );
c_same( 0, $r['code'], 'Konflik slug bukan kegagalan fatal' );
c_same( 'Jangan diubah.', EH_Test_Store::$posts[ $protected_id ]['post_content'], 'Konten existing tidak ditimpa' );
c_same( 'publish', EH_Test_Store::$posts[ $protected_id ]['post_status'], 'Status existing tidak diubah' );
$rc = json_decode( (string) file_get_contents( $tmproot . '/conflict.json' ), true );
c_same( 'skip-conflict-slug', $rc['entries'][0]['action'], 'Konflik slug dilaporkan' );

/* ------------------------------------------------------------------ */
/* 7. Import bertahap: --only, --limit, --offset                       */
/* ------------------------------------------------------------------ */
$manifest_stage = c_manifest(
	array(
		c_item( array( 'source_id' => 801, 'title' => 'Bertahap 1', 'slug' => 'bertahap-1' ) ),
		c_item( array( 'source_id' => 802, 'title' => 'Bertahap 2', 'slug' => 'bertahap-2' ) ),
		c_item( array( 'source_id' => 803, 'title' => 'Bertahap 3', 'slug' => 'bertahap-3' ) ),
	)
);
$r = c_run( array( '--import', '--manifest=' . $manifest_stage, '--as-user=admin', '--only=kasus', '--limit=1', '--offset=1', '--result=' . $tmproot . '/stage.json' ) );
c_same( 0, $r['code'], 'Import bertahap exit 0' );
c_assert( false !== strpos( $r['out'], 'Item: 1' ), 'Filter menghasilkan satu item' );
c_assert( null !== EH_Test_Store::$posts ? true : true, 'State terbaca' );
$names = array();
foreach ( EH_Test_Store::$posts as $p ) {
	$names[] = $p['post_name'];
}
c_assert( in_array( 'bertahap-2', $names, true ), 'Offset melewati item pertama' );
c_assert( ! in_array( 'bertahap-1', $names, true ), 'Item offset tidak diimpor' );
c_assert( ! in_array( 'bertahap-3', $names, true ), 'Limit membatasi jumlah item' );

$r = c_run( array( '--import', '--manifest=' . $manifest_stage, '--as-user=admin', '--only=agenda', '--result=' . $tmproot . '/bad.json' ) );
c_same( 1, $r['code'], '--only tipe terlarang ditolak' );

/* ------------------------------------------------------------------ */
/* 8. Rollback: dry-run default, execute hanya ID terverifikasi        */
/* ------------------------------------------------------------------ */
$final_result = json_decode( (string) file_get_contents( $result_import ), true );
$imported_ids = array();
foreach ( $final_result['entries'] as $e ) {
	if ( 'imported' === $e['action'] && (int) $e['target_id'] > 0 ) {
		$imported_ids[] = (int) $e['target_id'];
	}
}
c_same( 6, count( $imported_ids ), 'Enam post hasil import tercatat di manifest' );
$count_before_rb = count( EH_Test_Store::$posts );
$r = c_run( array( '--rollback', '--result=' . $result_import, '--as-user=admin' ) );
c_same( 0, $r['code'], 'Rollback dry-run exit 0' );
c_assert( false !== strpos( $r['out'], 'dry-run' ), 'Rollback default dry-run' );
c_same( $count_before_rb, count( EH_Test_Store::$posts ), 'Rollback dry-run tidak menghapus apa pun' );

// Entri yang identitasnya tidak cocok tidak boleh ikut terhapus.
$tampered = $tmproot . '/tampered.json';
$fake = $final_result;
$fake['entries'][] = array( 'source_id' => 555, 'source_type' => 'kasus', 'title' => 'Bukan Hasil', 'target_id' => $existing_id );
file_put_contents( $tampered, json_encode( $fake ) );
$r = c_run( array( '--rollback', '--result=' . $tampered, '--as-user=admin', '--execute' ) );
c_same( 0, $r['code'], 'Rollback execute exit 0' );
c_assert( isset( EH_Test_Store::$posts[ $existing_id ] ), 'Konten existing yang tidak cocok identitas tidak dihapus' );
foreach ( $imported_ids as $id ) {
	c_assert( ! isset( EH_Test_Store::$posts[ $id ] ), 'Post hasil import #' . $id . ' terhapus' );
}
c_same( 6, EH_Test_Store::$deleted, 'Hanya enam hasil import dihapus; konten existing aman' );

/* ------------------------------------------------------------------ */
/* 8b. Rollback TIDAK menghapus konten yang sudah diedit pengguna      */
/* ------------------------------------------------------------------ */
EH_Test_Store::reset();
$manifest_edit = c_manifest(
	array(
		c_item( array( 'source_id' => 601, 'title' => 'Akan Diedit', 'slug' => 'akan-diedit' ) ),
		c_item( array( 'source_id' => 602, 'title' => 'Tidak Diedit', 'slug' => 'tidak-diedit' ) ),
	)
);
$result_edit = $tmproot . '/import-edit.json';
$r = c_run( array( '--import', '--manifest=' . $manifest_edit, '--as-user=admin', '--result=' . $result_edit ) );
c_same( 0, $r['code'], 'Import untuk uji edit exit 0' );

$edited_id   = 0;
$unedited_id = 0;
$re_import_result = array();
foreach ( EH_Test_Store::$posts as $p ) {
	if ( 'akan-diedit' === $p['post_name'] ) {
		$edited_id = $p['ID'];
	}
	if ( 'tidak-diedit' === $p['post_name'] ) {
		$unedited_id = $p['ID'];
	}
}
c_assert( $edited_id > 0 && $unedited_id > 0, 'Dua post hasil import ditemukan' );
c_assert(
	'' !== (string) get_post_meta( $edited_id, '_eh_migration_target_fingerprint', true ),
	'Sidik jari konten tersimpan saat import'
);

// Pengguna membuka post dan mengedit isinya (mis. menambah paragraf).
EH_Test_Store::$posts[ $edited_id ]['post_content'] .= "\n<!-- wp:paragraph --><p>Tambahan editor.</p><!-- /wp:paragraph -->";

// Import ulang: post yang diedit tetap dikenali (tidak membuat duplikat).
$r = c_run( array( '--import', '--manifest=' . $manifest_edit, '--as-user=admin', '--result=' . $tmproot . '/import-edit-2.json' ) );
c_same( 0, $r['code'], 'Import ulang setelah edit exit 0' );
c_same( 2, count( EH_Test_Store::$posts ), 'Import ulang tidak membuat duplikat' );
c_assert(
	false !== strpos( EH_Test_Store::$posts[ $edited_id ]['post_content'], 'Tambahan editor.' ),
	'Hasil edit pengguna tidak ditimpa oleh import ulang'
);

// Rollback: hanya yang belum diedit yang dihapus.
$r = c_run( array( '--rollback', '--result=' . $result_edit, '--as-user=admin' ) );
c_same( 0, $r['code'], 'Rollback dry-run setelah edit exit 0' );
c_assert( false !== strpos( $r['out'], 'DILEWATI' ), 'Rollback melaporkan entri yang dilewati' );
c_assert( false !== strpos( $r['out'], 'sudah diedit setelah import' ), 'Alasan pelewatan: konten diedit' );

$r = c_run( array( '--rollback', '--result=' . $result_edit, '--as-user=admin', '--execute' ) );
c_same( 0, $r['code'], 'Rollback execute setelah edit exit 0' );
c_assert( isset( EH_Test_Store::$posts[ $edited_id ] ), 'Post yang diedit pengguna TIDAK dihapus' );
c_assert( ! isset( EH_Test_Store::$posts[ $unedited_id ] ), 'Post yang tidak diedit dihapus' );
c_assert( false !== strpos( $r['out'], '1 dihapus' ), 'Ringkasan rollback: 1 dihapus' );

/* ------------------------------------------------------------------ */
/* 8c. Idempotensi tetap berlaku untuk post yang dipindah ke Trash     */
/* ------------------------------------------------------------------ */
EH_Test_Store::reset();
$manifest_trash = c_manifest( array( c_item( array( 'source_id' => 701, 'title' => 'Masuk Trash', 'slug' => 'masuk-trash' ) ) ) );
$result_trash = $tmproot . '/import-trash.json';
$r = c_run( array( '--import', '--manifest=' . $manifest_trash, '--as-user=admin', '--result=' . $result_trash ) );
c_same( 0, $r['code'], 'Import untuk uji Trash exit 0' );

$trash_id = 0;
foreach ( EH_Test_Store::$posts as $p ) {
	if ( 'masuk-trash' === $p['post_name'] ) {
		$trash_id = $p['ID'];
	}
}
EH_Test_Store::$posts[ $trash_id ]['post_status'] = 'trash';

$r = c_run( array( '--import', '--manifest=' . $manifest_trash, '--as-user=admin', '--result=' . $tmproot . '/import-trash-2.json' ) );
c_same( 0, $r['code'], 'Import ulang setelah Trash exit 0' );
c_same( 1, count( EH_Test_Store::$posts ), 'Post di Trash tetap dikenali (tanpa duplikat)' );
$rt_trash = json_decode( (string) file_get_contents( $tmproot . '/import-trash-2.json' ), true );
c_same( 'skip-already-imported', $rt_trash['entries'][0]['action'], 'Post di Trash => skip-already-imported' );

/* ------------------------------------------------------------------ */
/* 8d. Isi Gutenberg dengan backslash/JSON tidak korup saat import      */
/* ------------------------------------------------------------------ */
EH_Test_Store::reset();
$json_content = '<!-- wp:paragraph {"metadata":{"name":"A\\"B\\\\C"}} --><p>Kutipan "dan" backslash \\ tetap.</p><!-- /wp:paragraph -->';
$manifest_json = c_manifest( array( c_item( array( 'source_id' => 801, 'title' => 'JSON Blok', 'slug' => 'json-blok', 'content' => $json_content ) ) ) );
$r = c_run( array( '--import', '--manifest=' . $manifest_json, '--as-user=admin', '--result=' . $tmproot . '/import-json.json' ) );
c_same( 0, $r['code'], 'Import konten ber-backslash exit 0' );
$json_id = 0;
foreach ( EH_Test_Store::$posts as $p ) {
	if ( 'json-blok' === $p['post_name'] ) {
		$json_id = $p['ID'];
	}
}
c_same( $json_content, EH_Test_Store::$posts[ $json_id ]['post_content'], 'Isi Gutenberg identik setelah import (tanpa korupsi slash)' );

/* ------------------------------------------------------------------ */
/* 8e. Manifest & result di LUAR document root (wajib didukung)         */
/* ------------------------------------------------------------------ */
EH_Test_Store::reset();
$outside_dir = $tmproot . '/private-migration';
mkdir( $outside_dir, 0777, true );
$outside_manifest = $outside_dir . '/manifest.json';
file_put_contents(
	$outside_manifest,
	json_encode(
		array(
			'version' => 1,
			'items'   => array( c_item( array( 'source_id' => 901, 'title' => 'Dari Luar Root', 'slug' => 'dari-luar-root' ) ) ),
		),
		JSON_UNESCAPED_SLASHES
	)
);
$outside_result = $outside_dir . '/result.json';
$r = c_run( array( '--import', '--manifest=' . $outside_manifest, '--as-user=admin', '--result=' . $outside_result ) );
c_same( 0, $r['code'], 'Manifest di luar document root dapat dibaca' );
c_assert( is_file( $outside_result ), 'Manifest hasil dapat ditulis di luar document root' );
c_assert( false === strpos( (string) file_get_contents( $outside_result ), '/wp-content/uploads' ), 'Result tidak menyentuh uploads' );
$found_outside = false;
foreach ( EH_Test_Store::$posts as $p ) {
	if ( 'dari-luar-root' === $p['post_name'] ) {
		$found_outside = true;
	}
}
c_assert( $found_outside, 'Item dari manifest luar root berhasil diimpor (Draft)' );

// Rollback juga harus bekerja dengan result di luar root.
$r = c_run( array( '--rollback', '--result=' . $outside_result, '--as-user=admin', '--execute' ) );
c_same( 0, $r['code'], 'Rollback dari result luar root exit 0' );
c_same( 0, count( EH_Test_Store::$posts ), 'Post hasil import luar root dihapus oleh rollback' );

/* ------------------------------------------------------------------ */
/* 8f. Jalur manifest tidak memakai HTTP (hanya path filesystem)        */
/* ------------------------------------------------------------------ */
$r = c_run( array( '--manifest=http://localhost/cms/manifest.json', '--as-user=admin' ) );
c_same( 1, $r['code'], 'Manifest berupa URL HTTP ditolak (bukan is_file)' );

/* ------------------------------------------------------------------ */
/* 8g. Snapshot rollback: setiap field yang diubah pengguna => dilewati */
/* ------------------------------------------------------------------ */
EH_Test_Store::reset();

$snapshot_items = array(
	c_item( array( 'source_id' => 1101, 'title' => 'Utuh', 'slug' => 'utuh', 'excerpt' => 'Ringkasan' ) ),
	c_item( array( 'source_id' => 1102, 'title' => 'Judul Berubah', 'slug' => 'judul-berubah', 'excerpt' => 'Ringkasan' ) ),
	c_item( array( 'source_id' => 1103, 'title' => 'Taxonomy Berubah', 'slug' => 'taxonomy-berubah', 'excerpt' => 'Ringkasan' ) ),
	c_item( array( 'source_id' => 1104, 'title' => 'Excerpt Berubah', 'slug' => 'excerpt-berubah', 'excerpt' => 'Ringkasan' ) ),
	c_item( array( 'source_id' => 1105, 'title' => 'Slug Berubah', 'slug' => 'slug-berubah', 'excerpt' => 'Ringkasan' ) ),
	c_item( array( 'source_id' => 1106, 'title' => 'Status Berubah', 'slug' => 'status-berubah', 'excerpt' => 'Ringkasan' ) ),
	c_item( array( 'source_id' => 1107, 'title' => 'Featured Berubah', 'slug' => 'featured-berubah', 'excerpt' => 'Ringkasan' ) ),
	c_item(
		array(
			'source_id'   => 1108,
			'source_type' => 'media-edukasi',
			'title'       => 'Link Materi Berubah',
			'slug'        => 'link-materi-berubah',
			'terms'       => array( 'jenis_media' => array( 'video' ) ),
			'content'     => '<!-- wp:embed {"url":"https://youtu.be/dQw4w9WgXcQ"} --><figure>https://youtu.be/dQw4w9WgXcQ</figure><!-- /wp:embed -->',
		)
	),
	c_item( array( 'source_id' => 1109, 'title' => 'Detik Berubah', 'slug' => 'detik-berubah', 'excerpt' => 'Ringkasan' ) ),
	c_item( array( 'source_id' => 1110, 'title' => 'GMT Berubah', 'slug' => 'gmt-berubah', 'excerpt' => 'Ringkasan' ) ),
);
$manifest_snapshot = c_manifest( $snapshot_items );
$result_snapshot = $tmproot . '/import-snapshot.json';
$r = c_run( array( '--import', '--manifest=' . $manifest_snapshot, '--as-user=admin', '--result=' . $result_snapshot ) );
c_same( 0, $r['code'], 'Import 10 item untuk uji snapshot exit 0' );
c_same( 10, count( EH_Test_Store::$posts ), 'Sepuluh post hasil import' );

$ids = array();
foreach ( EH_Test_Store::$posts as $p ) {
	$ids[ $p['post_name'] ] = $p['ID'];
}

// Snapshot tersimpan memuat seluruh field yang dikelola migrator.
$snapshot_utuh = json_decode( (string) get_post_meta( $ids['utuh'], '_eh_migration_target_snapshot', true ), true );
c_same( true, is_array( $snapshot_utuh ), 'Snapshot tersimpan berupa JSON' );
foreach ( eh_mig_snapshot_fields() as $field ) {
	c_assert( array_key_exists( $field, $snapshot_utuh ), 'Snapshot memuat field: ' . $field );
}
c_assert( ! array_key_exists( '_eh_migration_source_id', $snapshot_utuh ), 'Snapshot tidak memuat metadata identitas migrasi' );
c_assert( ! array_key_exists( '_eh_migration_target_fingerprint', $snapshot_utuh ), 'Snapshot tidak memuat fingerprint itu sendiri' );
c_same( 'draft', $snapshot_utuh['post_status'], 'Snapshot mencatat status Draft saat import' );
c_same( '0', $snapshot_utuh['featured_image'], 'Snapshot mencatat featured image kosong' );
c_same( array( 'pidana' ), $snapshot_utuh['terms']['bidang_hukum'], 'Snapshot mencatat taxonomy yang diimpor' );

/* --- Simulasi perubahan oleh pengguna (satu field per post) --- */
// 1. judul
EH_Test_Store::$posts[ $ids['judul-berubah'] ]['post_title'] = 'Judul Diedit Pengguna';
// 2. taxonomy
EH_Test_Store::$terms[ $ids['taxonomy-berubah'] ]['bidang_hukum'][] = 999;
// 3. excerpt
EH_Test_Store::$posts[ $ids['excerpt-berubah'] ]['post_excerpt'] = 'Ringkasan yang diedit.';
// 4. slug
EH_Test_Store::$posts[ $ids['slug-berubah'] ]['post_name'] = 'slug-baru-dari-pengguna';
// 5. status
EH_Test_Store::$posts[ $ids['status-berubah'] ]['post_status'] = 'publish';
// 6. featured image
EH_Test_Store::$thumbnail[ $ids['featured-berubah'] ] = 4242;
// 7. Link Materi
EH_Test_Store::$meta[ $ids['link-materi-berubah'] ]['eh_link_materi'] = 'https://example.org/materi-baru';
// 8. detik post_date (jam & menit sama)
EH_Test_Store::$posts[ $ids['detik-berubah'] ]['post_date'] = '2024-03-04 05:06:00';
// 9. post_date_gmt (post_date tetap)
EH_Test_Store::$posts[ $ids['gmt-berubah'] ]['post_date_gmt'] = '2024-03-03 21:06:00';

// "utuh" sengaja tidak diubah.

/* --- Rollback dry-run: laporkan alasan per item --- */
$r = c_run( array( '--rollback', '--result=' . $result_snapshot, '--as-user=admin' ) );
c_same( 0, $r['code'], 'Rollback dry-run exit 0' );
c_assert( false !== strpos( $r['out'], 'Rollback (dry-run): 1 post terverifikasi.' ), 'Hanya satu post terverifikasi (yang utuh)' );
c_assert( false !== strpos( $r['out'], 'judul' ), 'Alasan: judul berubah' );
c_assert( false !== strpos( $r['out'], 'taxonomy' ), 'Alasan: taxonomy berubah' );
c_assert( false !== strpos( $r['out'], 'excerpt' ), 'Alasan: excerpt berubah' );
c_assert( false !== strpos( $r['out'], 'slug' ), 'Alasan: slug berubah' );
c_assert( false !== strpos( $r['out'], 'status publikasi' ), 'Alasan: status berubah' );
c_assert( false !== strpos( $r['out'], 'featured image' ), 'Alasan: featured image berubah' );
c_assert( false !== strpos( $r['out'], 'Link Materi' ), 'Alasan: Link Materi berubah' );
c_assert( false !== strpos( $r['out'], 'tanggal' ), 'Alasan: tanggal (detik/gmt) berubah' );

/* --- Rollback execute: hanya yang utuh yang dihapus --- */
$r = c_run( array( '--rollback', '--result=' . $result_snapshot, '--as-user=admin', '--execute' ) );
c_same( 0, $r['code'], 'Rollback execute exit 0' );
c_assert( false !== strpos( $r['out'], '1 dihapus' ), 'Tepat satu post dihapus' );
c_assert( ! isset( EH_Test_Store::$posts[ $ids['utuh'] ] ), 'Konten tanpa perubahan dihapus' );

foreach ( array( 'judul-berubah', 'taxonomy-berubah', 'excerpt-berubah', 'slug-berubah', 'status-berubah', 'featured-berubah', 'link-materi-berubah', 'detik-berubah', 'gmt-berubah' ) as $slug_edit ) {
	c_assert( isset( EH_Test_Store::$posts[ $ids[ $slug_edit ] ] ), 'Konten yang diedit tetap ada: ' . $slug_edit );
}

// Perubahan pengguna tetap utuh.
c_same( 'Judul Diedit Pengguna', EH_Test_Store::$posts[ $ids['judul-berubah'] ]['post_title'], 'Judul hasil edit tidak diubah rollback' );
c_same( 'publish', EH_Test_Store::$posts[ $ids['status-berubah'] ]['post_status'], 'Status hasil edit tidak diubah rollback' );
c_same( 'https://example.org/materi-baru', EH_Test_Store::$meta[ $ids['link-materi-berubah'] ]['eh_link_materi'], 'Link Materi hasil edit tidak diubah rollback' );
c_same( 4242, EH_Test_Store::$thumbnail[ $ids['featured-berubah'] ], 'Featured image hasil edit tidak diubah rollback' );
c_same( '2024-03-04 05:06:00', EH_Test_Store::$posts[ $ids['detik-berubah'] ]['post_date'], 'post_date hasil edit (detik) tidak diubah rollback' );
c_same( '2024-03-03 21:06:00', EH_Test_Store::$posts[ $ids['gmt-berubah'] ]['post_date_gmt'], 'post_date_gmt hasil edit tidak diubah rollback' );

/* ------------------------------------------------------------------ */
/* 8h. Snapshot: perbandingan field (unit)                             */
/* ------------------------------------------------------------------ */
$base_snapshot = eh_mig_snapshot_build(
	array(
		'post_type'    => 'kasus',
		'post_status'  => 'draft',
		'post_title'   => 'Kasus',
		'post_name'    => 'kasus',
		'post_content' => 'Isi',
		'post_excerpt' => 'Ringkas',
		'post_date'    => '2024-05-06 07:08:09',
		'post_date_gmt' => '2024-05-05 23:08:09',
		'post_author'  => 1,
		'terms'        => array( 'bidang_hukum' => array( 'ite', 'pidana' ) ),
		'meta'         => array( 'eh_tahun' => '2023' ),
		'featured_image' => 0,
	)
);
c_same( array(), eh_mig_snapshot_diff( $base_snapshot, $base_snapshot ), 'Snapshot identik => tanpa perbedaan' );

$same_reordered = eh_mig_snapshot_build(
	array(
		'post_type'    => 'kasus',
		'post_status'  => 'draft',
		'post_title'   => 'Kasus',
		'post_name'    => 'kasus',
		'post_content' => 'Isi',
		'post_excerpt' => 'Ringkas',
		'post_date'    => '2024-05-06 07:08:09',
		'post_date_gmt' => '2024-05-05 23:08:09',
		'post_author'  => 1,
		// Urutan term dibalik + duplikat: bukan perubahan semantik.
		'terms'        => array( 'bidang_hukum' => array( 'pidana', 'ite', 'pidana' ) ),
		'meta'         => array( 'eh_tahun' => '2023' ),
		'featured_image' => 0,
	)
);
c_same( array(), eh_mig_snapshot_diff( $base_snapshot, $same_reordered ), 'Urutan/duplikat term bukan perubahan' );

// Snapshot dibangun ulang lewat builder (bukan diedit langsung) agar
// normalisasi tanggal benar-benar diuji.
$date_identical = eh_mig_snapshot_build(
	array(
		'post_type'      => 'kasus',
		'post_status'    => 'draft',
		'post_title'     => 'Kasus',
		'post_name'      => 'kasus',
		'post_content'   => 'Isi',
		'post_excerpt'   => 'Ringkas',
		'post_date'      => '2024-05-06 07:08:09',
		'post_date_gmt'  => '2024-05-05 23:08:09',
		'post_author'    => 1,
		'terms'          => array( 'bidang_hukum' => array( 'ite', 'pidana' ) ),
		'meta'           => array( 'eh_tahun' => '2023' ),
		'featured_image' => 0,
	)
);
c_same( array(), eh_mig_snapshot_diff( $base_snapshot, $date_identical ), 'Snapshot tanggal identik (detik ikut) => tanpa perbedaan' );

// Detik berubah (jam/menit sama) HARUS terdeteksi.
$date_seconds = eh_mig_snapshot_build(
	array(
		'post_type'      => 'kasus',
		'post_status'    => 'draft',
		'post_title'     => 'Kasus',
		'post_name'      => 'kasus',
		'post_content'   => 'Isi',
		'post_excerpt'   => 'Ringkas',
		'post_date'      => '2024-05-06 07:08:00',
		'post_date_gmt'  => '2024-05-05 23:08:09',
		'post_author'    => 1,
		'terms'          => array( 'bidang_hukum' => array( 'ite', 'pidana' ) ),
		'meta'           => array( 'eh_tahun' => '2023' ),
		'featured_image' => 0,
	)
);
c_same( array( 'post_date' ), eh_mig_snapshot_diff( $base_snapshot, $date_seconds ), 'Perubahan detik post_date terdeteksi' );

// post_date_gmt berubah (post_date sama) HARUS terdeteksi.
$gmt_changed = eh_mig_snapshot_build(
	array(
		'post_type'      => 'kasus',
		'post_status'    => 'draft',
		'post_title'     => 'Kasus',
		'post_name'      => 'kasus',
		'post_content'   => 'Isi',
		'post_excerpt'   => 'Ringkas',
		'post_date'      => '2024-05-06 07:08:09',
		'post_date_gmt'  => '2024-05-05 23:08:00',
		'post_author'    => 1,
		'terms'          => array( 'bidang_hukum' => array( 'ite', 'pidana' ) ),
		'meta'           => array( 'eh_tahun' => '2023' ),
		'featured_image' => 0,
	)
);
c_same( array( 'post_date_gmt' ), eh_mig_snapshot_diff( $base_snapshot, $gmt_changed ), 'Perubahan post_date_gmt terdeteksi' );

// Snapshot v1 (tanpa post_date_gmt) di-upgrade, bukan dianggap rusak.
$v1 = eh_mig_snapshot_upgrade( array( 'post_type' => 'kasus', 'post_date' => '2024-05-06 07:08' ) );
c_same( 1, $v1['version'], 'Snapshot v1 terdeteksi sebagai versi 1' );
c_same( '', $v1['snapshot']['post_date_gmt'], 'Snapshot v1 mendapat post_date_gmt kosong (tidak ditebak)' );
c_same( eh_mig_snapshot_version(), $v1['snapshot']['snapshot_version'], 'Snapshot v1 di-upgrade ke versi saat ini' );

// Perubahan tanggal (hari berbeda) harus terdeteksi.
$date_changed = eh_mig_snapshot_build(
	array(
		'post_type'    => 'kasus',
		'post_status'  => 'draft',
		'post_title'   => 'Kasus',
		'post_name'    => 'kasus',
		'post_content' => 'Isi',
		'post_excerpt' => 'Ringkas',
		'post_date'    => '2024-05-07 07:08:09',
		'post_date_gmt' => '2024-05-06 23:08:09',
		'post_author'  => 1,
		'terms'        => array( 'bidang_hukum' => array( 'ite', 'pidana' ) ),
		'meta'         => array( 'eh_tahun' => '2023' ),
		'featured_image' => 0,
	)
);
c_same( array( 'post_date', 'post_date_gmt' ), eh_mig_snapshot_diff( $base_snapshot, $date_changed ), 'Perubahan tanggal (post_date + gmt) terdeteksi' );

$changed_title = $base_snapshot;
$changed_title['post_title'] = 'Kasus Baru';
c_same( array( 'post_title' ), eh_mig_snapshot_diff( $base_snapshot, $changed_title ), 'Perubahan judul terdeteksi' );

$changed_tax = $base_snapshot;
$changed_tax['terms']['bidang_hukum'] = array( 'pidana' );
c_same( array( 'terms' ), eh_mig_snapshot_diff( $base_snapshot, $changed_tax ), 'Perubahan taxonomy terdeteksi' );

$changed_meta = $base_snapshot;
$changed_meta['meta']['eh_tahun'] = '2024';
c_same( array( 'meta' ), eh_mig_snapshot_diff( $base_snapshot, $changed_meta ), 'Perubahan metadata terdeteksi' );

$changed_image = $base_snapshot;
$changed_image['featured_image'] = '99';
c_same( array( 'featured_image' ), eh_mig_snapshot_diff( $base_snapshot, $changed_image ), 'Perubahan featured image terdeteksi' );

c_same(
	true,
	in_array( 'post_status', eh_mig_snapshot_diff( $base_snapshot, array_merge( $base_snapshot, array( 'post_status' => 'publish' ) ) ), true ),
	'Perubahan status terdeteksi'
);
c_same(
	true,
	in_array( 'post_author', eh_mig_snapshot_diff( $base_snapshot, array_merge( $base_snapshot, array( 'post_author' => '5' ) ) ), true ),
	'Perubahan author terdeteksi'
);

/* ------------------------------------------------------------------ */
/* 8i. Snapshot rusak / asing => rollback menolak menghapus            */
/* ------------------------------------------------------------------ */
EH_Test_Store::reset();
$manifest_broken = c_manifest( array( c_item( array( 'source_id' => 1201, 'title' => 'Snapshot Rusak', 'slug' => 'snapshot-rusak' ) ) ) );
$result_broken = $tmproot . '/import-broken.json';
c_run( array( '--import', '--manifest=' . $manifest_broken, '--as-user=admin', '--result=' . $result_broken ) );
$broken_id = 0;
foreach ( EH_Test_Store::$posts as $p ) {
	if ( 'snapshot-rusak' === $p['post_name'] ) {
		$broken_id = $p['ID'];
	}
}
EH_Test_Store::$meta[ $broken_id ]['_eh_migration_target_snapshot'] = 'bukan-json';
$r = c_run( array( '--rollback', '--result=' . $result_broken, '--as-user=admin', '--execute' ) );
c_same( 0, $r['code'], 'Rollback dengan snapshot rusak tidak gagal fatal' );
c_assert( isset( EH_Test_Store::$posts[ $broken_id ] ), 'Snapshot rusak => post tidak dihapus' );
c_assert( false !== strpos( $r['out'], 'snapshot import rusak' ), 'Alasan: snapshot rusak dilaporkan' );

// Fingerprint diubah manual (tidak konsisten dengan snapshot) => tolak.
EH_Test_Store::$meta[ $broken_id ]['_eh_migration_target_snapshot'] = eh_mig_json_stable( eh_mig_snapshot_build( array( 'post_type' => 'kasus', 'post_title' => 'Snapshot Rusak' ) ) );
EH_Test_Store::$meta[ $broken_id ]['_eh_migration_target_fingerprint'] = str_repeat( 'a', 64 );
$r = c_run( array( '--rollback', '--result=' . $result_broken, '--as-user=admin', '--execute' ) );
c_assert( isset( EH_Test_Store::$posts[ $broken_id ] ), 'Fingerprint tidak konsisten => post tidak dihapus' );
c_assert( false !== strpos( $r['out'], 'snapshot import tidak konsisten' ), 'Alasan: snapshot tidak konsisten' );

/* ------------------------------------------------------------------ */
/* 8j. Post tanpa snapshot (hasil import versi lama) => tidak dihapus  */
/* ------------------------------------------------------------------ */
EH_Test_Store::reset();
$legacy_id = eh_test_add_post( array( 'post_type' => 'kasus', 'post_status' => 'draft', 'post_title' => 'Legacy', 'post_name' => 'legacy' ) );
update_post_meta( $legacy_id, '_eh_migration_source_id', '1999' );
update_post_meta( $legacy_id, '_eh_migration_source_type', 'kasus' );
$legacy_result = $tmproot . '/legacy.json';
file_put_contents(
	$legacy_result,
	json_encode(
		array(
			'version' => 1,
			'mode'    => 'import',
			'entries' => array(
				array( 'source_id' => 1999, 'source_type' => 'kasus', 'title' => 'Legacy', 'target_id' => $legacy_id, 'action' => 'imported' ),
			),
		)
	)
);
$r = c_run( array( '--rollback', '--result=' . $legacy_result, '--as-user=admin', '--execute' ) );
c_same( 0, $r['code'], 'Rollback legacy exit 0' );
c_assert( isset( EH_Test_Store::$posts[ $legacy_id ] ), 'Post tanpa snapshot tidak dihapus' );
c_assert( false !== strpos( $r['out'], 'snapshot import tidak tersedia' ), 'Alasan: snapshot tidak tersedia' );

/* ------------------------------------------------------------------ */
/* 9. Manifest rusak / tidak ada ditolak rapi                          */
/* ------------------------------------------------------------------ */
$r = c_run( array( '--import', '--manifest=' . $tmproot . '/tidak-ada.json', '--as-user=admin' ) );
c_same( 1, $r['code'], 'Manifest tidak ada ditolak' );
$bad = $tmproot . '/bad.json';
file_put_contents( $bad, '{"items": [' );
$r = c_run( array( '--import', '--manifest=' . $bad, '--as-user=admin' ) );
c_same( 1, $r['code'], 'Manifest JSON rusak ditolak' );

$r = c_run( array( '--rollback', '--as-user=admin' ) );
c_same( 1, $r['code'], 'Rollback tanpa --result ditolak' );

/* ------------------------------------------------------------------ */
/* 10. CPT/taxonomy hilang => berhenti sebelum menulis                 */
/* ------------------------------------------------------------------ */
EH_Test_Store::$taxonomies = array( 'category' );
$manifest_cpt = c_manifest( array( c_item( array( 'source_id' => 990, 'slug' => 'cpt-hilang' ) ) ) );
$before_cpt = count( EH_Test_Store::$posts );
$r = c_run( array( '--import', '--manifest=' . $manifest_cpt, '--as-user=admin', '--result=' . $tmproot . '/cpt.json' ) );
c_same( 1, $r['code'], 'CPT/taxonomy tidak lengkap ditolak' );
c_assert( false !== strpos( $r['out'], 'belum lengkap' ), 'Pesan CPT/taxonomy belum lengkap' );
c_same( $before_cpt, count( EH_Test_Store::$posts ), 'Tidak ada post ditulis saat CPT hilang' );

/* ------------------------------------------------------------------ */
/* 11. Replace eksplisit: lima Post pengujian                          */
/* ------------------------------------------------------------------ */

/**
 * Siapkan lima Post pengujian (ID 47/49/51/53/55) lengkap dengan konten lama.
 *
 * @return array<int,array> Data lama untuk pembanding rollback.
 */
function c_replace_setup() {
	EH_Test_Store::reset();
	EH_Test_Store::$taxonomies = array( 'category', 'post_tag', 'bidang_hukum', 'jenis_media', 'status_kasus', 'topik' );
	$rows = array(
		47 => array( 'title' => 'Hukum Pidana', 'slug' => 'hukum-pidana', 'kategori' => 'kategori-lama-pidana' ),
		49 => array( 'title' => '1', 'slug' => '1', 'kategori' => 'kategori-lama-perdata' ),
		51 => array( 'title' => '2', 'slug' => '2', 'kategori' => 'kategori-lama-ite' ),
		53 => array( 'title' => '3', 'slug' => '3', 'kategori' => 'kategori-lama-konsumen' ),
		55 => array( 'title' => '4', 'slug' => '4', 'kategori' => 'kategori-lama-kerja' ),
	);
	$old = array();
	foreach ( $rows as $id => $row ) {
		$content = 'Isi pengujian lama #' . $id;
		$excerpt = 'Ringkasan lama #' . $id;
		eh_test_add_post(
			array(
				'ID'           => $id,
				'post_type'    => 'post',
				'post_status'  => 'publish',
				'post_title'   => $row['title'],
				'post_name'    => $row['slug'],
				'post_content' => $content,
				'post_excerpt' => $excerpt,
				'post_date'    => '2023-02-03 04:05:06',
				'post_author'  => 2,
			)
		);
		$term = eh_mig_wp_ensure_term( 'category', $row['kategori'] );
		wp_set_object_terms( $id, array( $term['term_id'] ), 'category' );
		update_post_meta( $id, 'eh_catatan_lama', 'catatan lama #' . $id );
		EH_Test_Store::$thumbnail[ $id ] = 900 + $id;
		$old[ $id ] = array(
			'title'    => $row['title'],
			'slug'     => $row['slug'],
			'kategori' => $row['kategori'],
			'content'  => $content,
			'excerpt'  => $excerpt,
			'thumb'    => 900 + $id,
		);
	}
	return $old;
}

/**
 * Manifest lima item replace + dua item insert-only (kontrol).
 *
 * @return string Path manifest.
 */
function c_replace_manifest() {
	$items = array(
		c_item(
			array(
				'source_id'   => 7101,
				'source_type' => 'post',
				'title'       => 'HUKUM PIDANA',
				'slug'        => 'hukum-pidana',
				'content'     => '<!-- wp:paragraph --><p>Isi baru pidana.</p><!-- /wp:paragraph -->',
				'excerpt'     => 'Ringkasan baru pidana',
				'date'        => '2024-07-08 09:10:11',
				'terms'       => array( 'category' => array( 'pidana-baru' ), 'bidang_hukum' => array( 'pidana' ) ),
			)
		),
		c_item(
			array(
				'source_id'   => 7102,
				'source_type' => 'post',
				'title'       => 'HUKUM PERDATA',
				'slug'        => 'hukum-perdata',
				'content'     => '<!-- wp:paragraph --><p>Isi baru perdata.</p><!-- /wp:paragraph -->',
				'excerpt'     => 'Ringkasan baru perdata',
				'date'        => '2024-07-08 09:10:11',
				'terms'       => array( 'category' => array( 'perdata-baru' ), 'bidang_hukum' => array( 'perdata' ) ),
			)
		),
		c_item(
			array(
				'source_id'   => 7103,
				'source_type' => 'post',
				// Judul & slug aktual dari manifest sumber: slug "2" sama dengan
				// slug target #51, sehingga tanpa replace akan menjadi konflik.
				'title'       => 'HUKUM INFORMASI DAN TRANSAKSI ELEKTRONIK (ITE)',
				'slug'        => '2',
				'content'     => '<!-- wp:paragraph --><p>Isi baru ite.</p><!-- /wp:paragraph -->',
				'excerpt'     => 'Ringkasan baru ite',
				'date'        => '2024-07-08 09:10:11',
				'terms'       => array( 'category' => array( 'ite-baru' ), 'bidang_hukum' => array( 'ite' ) ),
			)
		),
		c_item(
			array(
				'source_id'   => 7104,
				'source_type' => 'post',
				'title'       => 'HUKUM PERLINDUNGAN KONSUMEN',
				'slug'        => 'hukum-konsumen',
				'content'     => '<!-- wp:paragraph --><p>Isi baru konsumen.</p><!-- /wp:paragraph -->',
				'excerpt'     => 'Ringkasan baru konsumen',
				'date'        => '2024-07-08 09:10:11',
				'terms'       => array( 'category' => array( 'konsumen-baru' ), 'bidang_hukum' => array( 'konsumen' ) ),
			)
		),
		c_item(
			array(
				'source_id'   => 7105,
				'source_type' => 'post',
				'title'       => 'HUKUM KETENAGAKERJAAN',
				'slug'        => 'hukum-ketenagakerjaan',
				'content'     => '<!-- wp:paragraph --><p>Isi baru ketenagakerjaan.</p><!-- /wp:paragraph -->',
				'excerpt'     => 'Ringkasan baru ketenagakerjaan',
				'date'        => '2024-07-08 09:10:11',
				'terms'       => array( 'category' => array( 'kerja-baru' ), 'bidang_hukum' => array( 'ketenagakerjaan' ) ),
			)
		),
		c_item( array( 'source_id' => 7201, 'source_type' => 'kasus', 'title' => 'Kasus Baru', 'slug' => 'kasus-baru' ) ),
		c_item( array( 'source_id' => 7202, 'source_type' => 'post', 'title' => 'Artikel Baru', 'slug' => 'artikel-baru' ) ),
	);
	return c_manifest( $items );
}

// --- Dry-run: lima would-replace, dua would-import, tanpa tulis DB ---
$old_replace = c_replace_setup();
$manifest_replace = c_replace_manifest();
$dry_replace = $tmproot . '/replace-dry.json';
$r = c_run( array( '--manifest=' . $manifest_replace, '--as-user=admin', '--result=' . $dry_replace ) );
c_same( 0, $r['code'], 'Dry-run replace exit 0' );
c_assert( false !== strpos( $r['out'], 'would-replace: 5' ), 'Dry-run melaporkan would-replace: 5' );
c_assert( false !== strpos( $r['out'], 'would-import: 2' ), 'Dry-run melaporkan would-import: 2' );
c_assert( false !== strpos( $r['out'], 'skip-conflict-slug: 0' ), 'Tidak ada skip-conflict-slug' );
c_assert( false !== strpos( $r['out'], 'error: 0' ), 'Tidak ada error' );
c_assert( false !== strpos( $r['out'], 'REPLACE #49' ), 'Dry-run menandai target replace #49' );
c_same( 5, count( EH_Test_Store::$posts ), 'Dry-run replace tidak menambah/mengubah post' );
c_same( 'Hukum Pidana', EH_Test_Store::$posts[47]['post_title'], 'Judul target belum diubah saat dry-run' );
c_same( '', (string) ( EH_Test_Store::$meta[47]['_eh_migration_source_id'] ?? '' ), 'Belum ada meta migrasi saat dry-run' );
$rt_dry = json_decode( (string) file_get_contents( $dry_replace ), true );
$dry_targets = array();
foreach ( $rt_dry['entries'] as $entry ) {
	if ( 'would-replace' === $entry['action'] ) {
		$dry_targets[] = (int) $entry['target_id'];
	}
}
c_same( array( 47, 49, 51, 53, 55 ), $dry_targets, 'Rencana dry-run memuat lima target replace' );
c_same( true, $rt_dry['entries'][1]['replaced'], 'Entri rencana bertanda replaced' );

// --- Import: ID dipertahankan, hasil Draft, taxonomy & tanggal baru ---
$import_replace = $tmproot . '/replace-import.json';
$r = c_run( array( '--import', '--manifest=' . $manifest_replace, '--as-user=admin', '--result=' . $import_replace ) );
c_same( 0, $r['code'], 'Import replace exit 0' );
c_assert( false !== strpos( $r['out'], '5 Diganti (Draft, ID dipertahankan)' ), 'Ringkasan import melaporkan lima diganti' );
c_same( 7, count( EH_Test_Store::$posts ), 'Lima target dipertahankan + dua insert baru' );
foreach ( $old_replace as $id => $before ) {
	c_assert( isset( EH_Test_Store::$posts[ $id ] ), 'Target #' . $id . ' masih ada (ID dipertahankan)' );
	c_same( 'post', EH_Test_Store::$posts[ $id ]['post_type'], 'Target #' . $id . ' tetap post' );
	c_same( 'draft', EH_Test_Store::$posts[ $id ]['post_status'], 'Target #' . $id . ' tetap Draft' );
	c_same( '2024-07-08 09:10:11', EH_Test_Store::$posts[ $id ]['post_date'], 'Target #' . $id . ' memakai tanggal sumber' );
	c_same( 1, EH_Test_Store::$posts[ $id ]['post_author'], 'Target #' . $id . ' author = admin target' );
	c_same( $before['thumb'], EH_Test_Store::$thumbnail[ $id ], 'Featured image #' . $id . ' tidak diganti' );
	c_same( 'catatan lama #' . $id, EH_Test_Store::$meta[ $id ]['eh_catatan_lama'], 'Meta lain #' . $id . ' tidak dihapus' );
}
c_same( 'HUKUM PERDATA', EH_Test_Store::$posts[49]['post_title'], 'Judul target #49 diganti judul sumber' );
c_same(
	'HUKUM INFORMASI DAN TRANSAKSI ELEKTRONIK (ITE)',
	EH_Test_Store::$posts[51]['post_title'],
	'Judul target #51 diganti judul sumber aktual (ITE)'
);
c_same( 'hukum-perdata-pengantar', EH_Test_Store::$posts[49]['post_name'], 'Slug angka "1" diganti slug terbaca' );
c_same( 'hukum-ite-pengantar', EH_Test_Store::$posts[51]['post_name'], 'Slug angka "2" diganti slug terbaca' );
c_same( 'hukum-konsumen-pengantar', EH_Test_Store::$posts[53]['post_name'], 'Slug angka "3" diganti slug terbaca' );
c_same( 'hukum-ketenagakerjaan-pengantar', EH_Test_Store::$posts[55]['post_name'], 'Slug angka "4" diganti slug terbaca' );
c_same( 'hukum-pidana', EH_Test_Store::$posts[47]['post_name'], 'Slug #47 tetap hukum-pidana' );
c_same( '<!-- wp:paragraph --><p>Isi baru perdata.</p><!-- /wp:paragraph -->', EH_Test_Store::$posts[49]['post_content'], 'Isi #49 diganti isi sumber' );
c_same( 'Ringkasan baru perdata', EH_Test_Store::$posts[49]['post_excerpt'], 'Excerpt #49 diganti' );
$terms_49 = get_the_terms( 49, 'category' );
c_same( 1, count( (array) $terms_49 ), 'Taxonomy #49 diganti (bukan ditambah)' );
c_same( 'perdata-baru', $terms_49[0]->slug, 'Kategori baru #49 terpasang' );
c_same( 1, count( (array) get_the_terms( 49, 'bidang_hukum' ) ), 'bidang_hukum #49 terpasang' );
c_same( '7102', (string) EH_Test_Store::$meta[49]['_eh_migration_source_id'], 'Identitas sumber #49 tersimpan' );
c_assert( ! empty( EH_Test_Store::$meta[49]['_eh_migration_replace_backup'] ), 'Cadangan konten lama #49 tersimpan' );
c_assert( ! empty( EH_Test_Store::$meta[49]['_eh_migration_target_snapshot'] ), 'Snapshot hasil #49 tersimpan' );
$backup_49 = json_decode( (string) EH_Test_Store::$meta[49]['_eh_migration_replace_backup'], true );
c_same( '1', $backup_49['post']['post_title'], 'Cadangan memuat judul lama #49' );
c_same( '1', $backup_49['post']['post_name'], 'Cadangan memuat slug lama #49' );
c_same( 'publish', $backup_49['post']['post_status'], 'Cadangan memuat status lama #49' );
c_same( '2023-02-03 04:05:06', $backup_49['post']['post_date'], 'Cadangan memuat tanggal lama #49' );
c_same( 2, (int) $backup_49['post']['post_author'], 'Cadangan memuat author lama #49' );
c_same( 949, (int) $backup_49['featured_image'], 'Cadangan memuat featured image lama #49' );
c_same( 'catatan lama #49', $backup_49['meta']['eh_catatan_lama'][0], 'Cadangan memuat metadata lama #49' );
c_same( 1, count( $backup_49['terms']['category'] ), 'Cadangan memuat taxonomy lama #49' );
$rt_import = json_decode( (string) file_get_contents( $import_replace ), true );
$replaced_entries = array();
foreach ( $rt_import['entries'] as $entry ) {
	if ( 'replaced' === $entry['action'] ) {
		$replaced_entries[] = (int) $entry['target_id'];
	}
}
c_same( array( 47, 49, 51, 53, 55 ), $replaced_entries, 'Manifest hasil mencatat lima replaced' );
$inserted_posts = array();
foreach ( EH_Test_Store::$posts as $id => $post ) {
	if ( in_array( $post['post_name'], array( 'kasus-baru', 'artikel-baru' ), true ) ) {
		$inserted_posts[] = $id;
	}
}
c_same( 2, count( $inserted_posts ), 'Dua item di luar mapping tetap diimpor sebagai baru' );
foreach ( $inserted_posts as $new_id ) {
	c_same( 'draft', EH_Test_Store::$posts[ $new_id ]['post_status'], 'Item insert-only tetap Draft' );
}

// --- Idempotensi: backup asli tidak tertimpa saat import diulang ---
$backup_before_rerun = (string) EH_Test_Store::$meta[49]['_eh_migration_replace_backup'];
$r = c_run( array( '--import', '--manifest=' . $manifest_replace, '--as-user=admin', '--result=' . $tmproot . '/replace-import-2.json' ) );
c_same( 0, $r['code'], 'Import replace kedua exit 0' );
c_same( 7, count( EH_Test_Store::$posts ), 'Import kedua tidak menambah post' );
$rt_rerun = json_decode( (string) file_get_contents( $tmproot . '/replace-import-2.json' ), true );
$skipped_rerun = 0;
foreach ( $rt_rerun['entries'] as $entry ) {
	if ( 'skip-already-imported' === $entry['action'] ) {
		$skipped_rerun++;
	}
}
c_same( 7, $skipped_rerun, 'Import kedua: lima replace + dua insert dilewati (idempoten)' );
c_same( $backup_before_rerun, (string) EH_Test_Store::$meta[49]['_eh_migration_replace_backup'], 'Cadangan konten lama tidak ditimpa hasil migrasi' );

// --- Validasi target salah => replace diblokir, konten tidak disentuh ---
$old_block = c_replace_setup();
$manifest_block = c_replace_manifest();
EH_Test_Store::$posts[47]['post_title'] = 'Hukum Pidana Diedit';
$r = c_run( array( '--manifest=' . $manifest_block, '--as-user=admin', '--result=' . $tmproot . '/replace-block-dry.json' ) );
c_same( 0, $r['code'], 'Dry-run dengan target tidak cocok tetap exit 0' );
c_assert( false !== strpos( $r['out'], 'tidak cocok' ), 'Dry-run melaporkan target tidak cocok' );
$rt_block_dry = json_decode( (string) file_get_contents( $tmproot . '/replace-block-dry.json' ), true );
c_same( 'error', $rt_block_dry['entries'][0]['action'], 'Target #47 tidak cocok => error, bukan would-replace' );
c_same( 4, count( array_keys( array_filter( $rt_block_dry['entries'], function ( $e ) {
	return 'would-replace' === $e['action'];
} ) ) ), 'Empat target lain tetap would-replace' );

$r = c_run( array( '--import', '--manifest=' . $manifest_block, '--as-user=admin', '--result=' . $tmproot . '/replace-block-import.json' ) );
c_same( 1, $r['code'], 'Import dengan satu target tidak cocok exit 1' );
c_same( 'Hukum Pidana Diedit', EH_Test_Store::$posts[47]['post_title'], 'Target #47 tidak disentuh saat blokir' );
c_same( 'publish', EH_Test_Store::$posts[47]['post_status'], 'Status #47 tidak disentuh saat blokir' );
c_same( 'Isi pengujian lama #47', EH_Test_Store::$posts[47]['post_content'], 'Isi #47 tidak disentuh saat blokir' );
c_same( '', (string) ( EH_Test_Store::$meta[47]['_eh_migration_source_id'] ?? '' ), 'Tidak ada meta migrasi di #47' );
c_same( 'HUKUM PERDATA', EH_Test_Store::$posts[49]['post_title'], 'Target lain yang valid tetap diganti' );
c_same( 'draft', EH_Test_Store::$posts[49]['post_status'], 'Target lain tetap Draft' );

// --- Judul sumber yang diperluas tidak boleh mengganti mapping sempit ---
// Regresi: singkatan "HUKUM ITE" (judul lama) BUKAN judul sumber aktual.
// Item seperti ini tidak boleh menjadi replace; tetap insert-only dan, karena
// slug manifest "2" sama dengan slug target #51, berakhir skip-conflict-slug.
$old_ite = c_replace_setup();
$manifest_ite_short = c_manifest(
	array(
		c_item(
			array(
				'source_id'   => 7301,
				'source_type' => 'post',
				'title'       => 'HUKUM ITE',
				'slug'        => '2',
				'content'     => '<!-- wp:paragraph --><p>Isi ITE versi singkat.</p><!-- /wp:paragraph -->',
				'date'        => '2024-07-08 09:10:11',
			)
		),
	)
);
$result_ite_short = $tmproot . '/replace-ite-short.json';
$r = c_run( array( '--manifest=' . $manifest_ite_short, '--as-user=admin', '--result=' . $result_ite_short ) );
c_same( 0, $r['code'], 'Dry-run singkatan lama exit 0' );
c_assert( false !== strpos( $r['out'], 'would-replace: 0' ), 'Singkatan lama tidak menghasilkan replace' );
c_assert( false !== strpos( $r['out'], 'would-import: 0' ), 'Singkatan lama tidak diimpor sebagai konten baru' );
c_assert( false !== strpos( $r['out'], 'skip-conflict-slug: 1' ), 'Singkatan lama berakhir skip-conflict-slug (tidak menimpa)' );
c_assert( false !== strpos( $r['out'], 'error: 0' ), 'Singkatan lama bukan error' );
$rt_ite_short = json_decode( (string) file_get_contents( $result_ite_short ), true );
c_same( 'skip-conflict-slug', $rt_ite_short['entries'][0]['action'], 'Entri singkatan lama tetap skip-conflict-slug' );
c_same( false, isset( $rt_ite_short['entries'][0]['replaced'] ), 'Singkatan lama tidak ditandai replace' );
c_same( '2', EH_Test_Store::$posts[51]['post_title'], 'Target #51 tidak disentuh oleh judul singkat' );
c_same( '2', EH_Test_Store::$posts[51]['post_name'], 'Slug target #51 tidak disentuh oleh judul singkat' );
c_same( 'publish', EH_Test_Store::$posts[51]['post_status'], 'Status target #51 tidak disentuh oleh judul singkat' );
c_same( '', (string) ( EH_Test_Store::$meta[51]['_eh_migration_source_id'] ?? '' ), 'Tidak ada meta migrasi di target #51' );

// Judul aktual dengan kondisi target yang tidak persis tetap diblokir.
EH_Test_Store::$posts[51]['post_title'] = 'Judul Target Berubah';
$manifest_ite_actual = c_manifest(
	array(
		c_item(
			array(
				'source_id'   => 7302,
				'source_type' => 'post',
				'title'       => 'HUKUM INFORMASI DAN TRANSAKSI ELEKTRONIK (ITE)',
				'slug'        => '2',
				'content'     => '<!-- wp:paragraph --><p>Isi ITE.</p><!-- /wp:paragraph -->',
				'date'        => '2024-07-08 09:10:11',
			)
		),
	)
);
$result_ite_actual = $tmproot . '/replace-ite-actual.json';
$r = c_run( array( '--manifest=' . $manifest_ite_actual, '--as-user=admin', '--result=' . $result_ite_actual ) );
c_same( 0, $r['code'], 'Dry-run ITE dengan target berubah exit 0' );
c_assert( false !== strpos( $r['out'], 'would-replace: 0' ), 'Target #51 tidak cocok => tidak ada replace' );
$rt_ite_actual = json_decode( (string) file_get_contents( $result_ite_actual ), true );
c_same( 'error', $rt_ite_actual['entries'][0]['action'], 'Target #51 berubah => error (validasi exact)' );
c_assert( false !== strpos( implode( ' ', $rt_ite_actual['entries'][0]['errors'] ), 'tidak cocok' ), 'Alasan target #51 tidak cocok dilaporkan' );
c_same( 'Judul Target Berubah', EH_Test_Store::$posts[51]['post_title'], 'Target #51 berubah tidak disentuh' );
c_same( '', (string) ( EH_Test_Store::$meta[51]['_eh_migration_source_id'] ?? '' ), 'Tidak ada meta migrasi setelah blokir ITE' );

// --- Rollback: pulihkan konten pengujian lama (ID tetap), hapus insert baru ---
$old_restore = c_replace_setup();
$manifest_restore = c_replace_manifest();
$result_restore = $tmproot . '/replace-restore.json';
c_run( array( '--import', '--manifest=' . $manifest_restore, '--as-user=admin', '--result=' . $result_restore ) );
$r = c_run( array( '--rollback', '--result=' . $result_restore, '--as-user=admin' ) );
c_same( 0, $r['code'], 'Rollback replace dry-run exit 0' );
c_assert( false !== strpos( $r['out'], '7 post terverifikasi' ), 'Rollback mengenali lima replace + dua insert' );
c_assert( false !== strpos( $r['out'], '[post] HUKUM PIDANA (target #47) [dipulihkan]' ), 'Dry-run menandai entri yang akan dipulihkan' );
c_same( 'HUKUM PERDATA', EH_Test_Store::$posts[49]['post_title'], 'Dry-run rollback belum memulihkan apa pun' );

$r = c_run( array( '--rollback', '--result=' . $result_restore, '--as-user=admin', '--execute' ) );
c_same( 0, $r['code'], 'Rollback replace execute exit 0' );
c_assert( false !== strpos( $r['out'], '5 dipulihkan, 2 dihapus, 0 gagal.' ), 'Ringkasan rollback: lima dipulihkan, dua dihapus' );
foreach ( $old_restore as $id => $before ) {
	c_assert( isset( EH_Test_Store::$posts[ $id ] ), 'Konten pengujian #' . $id . ' dipulihkan (tidak dihapus)' );
	c_same( $before['title'], EH_Test_Store::$posts[ $id ]['post_title'], 'Judul lama #' . $id . ' dipulihkan' );
	c_same( $before['slug'], EH_Test_Store::$posts[ $id ]['post_name'], 'Slug lama #' . $id . ' dipulihkan' );
	c_same( 'publish', EH_Test_Store::$posts[ $id ]['post_status'], 'Status lama #' . $id . ' dipulihkan' );
	c_same( '2023-02-03 04:05:06', EH_Test_Store::$posts[ $id ]['post_date'], 'Tanggal lama #' . $id . ' dipulihkan' );
	c_same( 2, EH_Test_Store::$posts[ $id ]['post_author'], 'Author lama #' . $id . ' dipulihkan' );
	c_same( $before['content'], EH_Test_Store::$posts[ $id ]['post_content'], 'Isi lama #' . $id . ' dipulihkan' );
	c_same( $before['excerpt'], EH_Test_Store::$posts[ $id ]['post_excerpt'], 'Excerpt lama #' . $id . ' dipulihkan' );
	c_same( $before['thumb'], EH_Test_Store::$thumbnail[ $id ], 'Featured image #' . $id . ' utuh' );
	c_same( 'catatan lama #' . $id, EH_Test_Store::$meta[ $id ]['eh_catatan_lama'], 'Metadata lama #' . $id . ' dipulihkan' );
	c_same( '', (string) ( EH_Test_Store::$meta[ $id ]['_eh_migration_source_id'] ?? '' ), 'Meta migrasi #' . $id . ' dibersihkan' );
	c_same( '', (string) ( EH_Test_Store::$meta[ $id ]['_eh_migration_replace_backup'] ?? '' ), 'Cadangan #' . $id . ' dibersihkan' );
	$terms_old = get_the_terms( $id, 'category' );
	c_same( 1, count( (array) $terms_old ), 'Taxonomy lama #' . $id . ' dipulihkan' );
	c_same( $before['kategori'], $terms_old[0]->slug, 'Kategori lama #' . $id . ' dipulihkan' );
}
c_same( 5, count( EH_Test_Store::$posts ), 'Hanya lima konten pengujian tersisa (insert baru dihapus)' );

// --- Konten hasil replace sudah diedit pengguna => rollback melewatinya ---
c_replace_setup();
$manifest_edit = c_replace_manifest();
$result_edit = $tmproot . '/replace-edit.json';
c_run( array( '--import', '--manifest=' . $manifest_edit, '--as-user=admin', '--result=' . $result_edit ) );
EH_Test_Store::$posts[49]['post_content'] = 'Isi hasil migrasi yang diedit pengguna.';
$r = c_run( array( '--rollback', '--result=' . $result_edit, '--as-user=admin', '--execute' ) );
c_same( 0, $r['code'], 'Rollback dengan konten diedit exit 0' );
c_assert( false !== strpos( $r['out'], 'konten sudah diedit' ), 'Alasan konten diedit dilaporkan' );
c_assert( false !== strpos( $r['out'], '4 dipulihkan' ), 'Empat target yang belum diedit dipulihkan' );
c_same( 'HUKUM PERDATA', EH_Test_Store::$posts[49]['post_title'], 'Konten diedit tidak dihapus/dipulihkan paksa' );
c_same( 'Isi hasil migrasi yang diedit pengguna.', EH_Test_Store::$posts[49]['post_content'], 'Hasil edit pengguna dipertahankan' );
c_same( 'draft', EH_Test_Store::$posts[49]['post_status'], 'Status hasil edit pengguna dipertahankan' );
c_assert( ! empty( EH_Test_Store::$meta[49]['_eh_migration_source_id'] ), 'Meta migrasi konten diedit dibiarkan (audit)' );
c_same( 'Hukum Pidana', EH_Test_Store::$posts[47]['post_title'], 'Target #47 yang utuh dipulihkan' );
c_same( 'hukum-pidana', EH_Test_Store::$posts[47]['post_name'], 'Slug #47 utuh dipulihkan' );

/* ------------------------------------------------------------------ */
/* Ringkasan                                                           */
/* ------------------------------------------------------------------ */
$t = $GLOBALS['eh_c'];
echo 'Test CLI migrasi: ' . $t['pass'] . ' lulus, ' . $t['fail'] . " gagal.\n";
if ( $t['fail'] > 0 ) {
	foreach ( $t['failures'] as $f ) {
		echo ' GAGAL: ' . $f . "\n";
	}
	exit( 1 );
}
echo "Semua pengujian CLI lolos (stub in-memory, tanpa database).\n";
exit( 0 );
