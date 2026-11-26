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
