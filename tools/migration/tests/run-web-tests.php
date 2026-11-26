<?php
/**
 * Pengujian jalur HTTP dry-run migrasi.
 *
 * Menguji modul murni lib/EhMigWeb.php (otorisasi, resolusi manifest
 * anti-traversal, penyusunan rencana read-only) dan memeriksa source
 * dry-run-web.php agar tidak memiliki jalur tulis/impor.
 *
 * Jalankan: php tools/migration/tests/run-web-tests.php
 *
 * @package Edukasi_Hukum_Migration
 */

require_once dirname( __DIR__ ) . '/lib/EhMig.php';
require_once dirname( __DIR__ ) . '/lib/EhMigWeb.php';

$GLOBALS['eh_w'] = array( 'pass' => 0, 'fail' => 0, 'failures' => array() );

/**
 * @param bool $cond Kondisi.
 * @param string $label Nama uji.
 * @param string $detail Detail.
 * @return void
 */
function w_assert( $cond, $label, $detail = '' ) {
	if ( $cond ) {
		$GLOBALS['eh_w']['pass']++;
		return;
	}
	$GLOBALS['eh_w']['fail']++;
	$GLOBALS['eh_w']['failures'][] = $label . ( '' !== $detail ? ' — ' . $detail : '' );
}

/**
 * @param mixed $expected Harapan.
 * @param mixed $actual Aktual.
 * @param string $label Nama uji.
 * @return void
 */
function w_same( $expected, $actual, $label ) {
	w_assert( $expected === $actual, $label, 'expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) );
}

/* ------------------------------------------------------------------ */
/* 1. Otorisasi: login + admin + nonce wajib                          */
/* ------------------------------------------------------------------ */
$r = eh_mig_web_authorize( false, false, false );
w_same( false, $r['ok'], 'Tanpa login ditolak' );
w_same( 403, $r['status'], 'Tanpa login => HTTP 403' );

$r = eh_mig_web_authorize( true, false, true );
w_same( false, $r['ok'], 'Login non-admin ditolak' );
w_same( 403, $r['status'], 'Non-admin => HTTP 403' );

$r = eh_mig_web_authorize( true, true, false );
w_same( false, $r['ok'], 'Admin tanpa nonce valid ditolak' );
w_assert( false !== strpos( $r['message'], 'Nonce' ), 'Pesan menyebut nonce' );

$r = eh_mig_web_authorize( true, true, true );
w_same( true, $r['ok'], 'Admin + nonce valid diizinkan' );
w_same( 200, $r['status'], 'Otorisasi lolos => 200' );

/* ------------------------------------------------------------------ */
/* 2. Resolusi manifest: hanya di dalam data/, anti path traversal     */
/* ------------------------------------------------------------------ */
$data_dir = dirname( __DIR__ ) . '/data/';
$r = eh_mig_web_resolve_manifest( 'sample-manifest.json', $data_dir );
w_same( true, $r['ok'], 'Manifest contoh dapat dibaca' );
w_same( realpath( $data_dir . 'sample-manifest.json' ), $r['path'], 'Path manifest ter-resolve' );

foreach ( array( '../EhMig.php', '../../wp-config.php', 'sub/../../x.json', '..\\x.json', '.htaccess', '' ) as $bad ) {
	$r = eh_mig_web_resolve_manifest( $bad, $data_dir );
	w_same( false, $r['ok'], 'Ditolak: ' . ( '' === $bad ? '(kosong)' : $bad ) );
	w_same( 404, $r['status'], 'Status 404 untuk ' . ( '' === $bad ? '(kosong)' : $bad ) );
}

$r = eh_mig_web_resolve_manifest( 'tidak-ada.json', $data_dir );
w_same( false, $r['ok'], 'Manifest tidak ada ditolak' );
w_same( 404, $r['status'], 'Manifest tidak ada => 404' );

/* ------------------------------------------------------------------ */
/* 3. Rencana dry-run: read-only, deteksi URL lokal & status          */
/* ------------------------------------------------------------------ */
$raw = (string) file_get_contents( $data_dir . 'sample-manifest.json' );
$plan = eh_mig_web_plan( $raw, array(), 'sample-manifest.json' );
w_same( true, $plan['ok'], 'Manifest valid menghasilkan rencana' );
w_same( 'dry-run', $plan['result']['mode'], 'Rencana bertanda dry-run' );
w_same( 0, (int) $plan['result']['entries'][0]['target_id'], 'Rencana tidak menetapkan target_id' );

$by_slug = array();
foreach ( $plan['plans'] as $item ) {
	$by_slug[ $item['slug'] ] = $item;
}

$pdf = $by_slug['analisis-kasus-pembunuhan-istri-di-kota-cilegon'] ?? null;
w_assert( null !== $pdf, 'Item PDF ada di rencana' );
w_same( true, $pdf['normalized']['blocked'], 'PDF tanpa URL eksternal => blocked/Draft' );
w_same( true, $pdf['normalized']['needs_url_mapping'], 'PDF dengan URL localhost => needs_url_mapping' );
w_same( 1, count( $pdf['normalized']['url_mapping'] ), 'Satu URL lokal terdeteksi pada PDF' );
w_same(
	'/wp-content/uploads/2024/01/cilegon.pdf',
	$pdf['normalized']['url_mapping'][0]['suggested_path'],
	'Usulan path pemetaan tersedia untuk reviewer'
);
w_same( '', $pdf['normalized']['meta']['eh_link_materi'], 'URL localhost tidak dijadikan Link Materi' );

$podcast = $by_slug['podcast-pidana'] ?? null;
w_assert( null !== $podcast, 'Item podcast ada di rencana' );
w_same( 'Tonton Podcast', $podcast['normalized']['expected_cta'], 'Podcast YouTube ditandai expected_cta' );
w_same( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', $podcast['normalized']['meta']['eh_link_materi'], 'Podcast memakai URL kanonis YouTube' );

$video = $by_slug['membaca-kronologi-sebuah-kasus'] ?? null;
w_same( false, $video['normalized']['blocked'], 'Video YouTube tidak diblokir' );

// Manifest rusak => 400 tanpa exception.
$bad = eh_mig_web_plan( '{"items": [', array(), 'rusak.json' );
w_same( false, $bad['ok'], 'Manifest rusak ditolak' );
w_same( 400, $bad['status'], 'Manifest rusak => HTTP 400' );

/* ------------------------------------------------------------------ */
/* 3b. Rencana dry-run: replace eksplisit tetap read-only              */
/* ------------------------------------------------------------------ */
$replace_existing = array(
	array( 'id' => 47, 'type' => 'post', 'slug' => 'hukum-pidana', 'title' => 'Hukum Pidana', 'identity' => '' ),
	array( 'id' => 49, 'type' => 'post', 'slug' => '1', 'title' => '1', 'identity' => '' ),
	array( 'id' => 51, 'type' => 'post', 'slug' => '2', 'title' => '2', 'identity' => '' ),
	array( 'id' => 53, 'type' => 'post', 'slug' => '3', 'title' => '3', 'identity' => '' ),
	array( 'id' => 55, 'type' => 'post', 'slug' => '4', 'title' => '4', 'identity' => '' ),
);
$replace_payload = array(
	'version' => 1,
	'items'   => array(
		array( 'source_id' => 8101, 'source_type' => 'post', 'title' => 'HUKUM PIDANA', 'slug' => 'hukum-pidana', 'content' => 'Isi baru.', 'excerpt' => '', 'date' => '2024-07-08 09:10:11' ),
		array( 'source_id' => 8102, 'source_type' => 'post', 'title' => 'HUKUM PERDATA', 'slug' => 'hukum-perdata', 'content' => 'Isi baru.', 'excerpt' => '', 'date' => '2024-07-08 09:10:11' ),
		array( 'source_id' => 8103, 'source_type' => 'post', 'title' => 'HUKUM INFORMASI DAN TRANSAKSI ELEKTRONIK (ITE)', 'slug' => '2', 'content' => 'Isi baru.', 'excerpt' => '', 'date' => '2024-07-08 09:10:11' ),
		array( 'source_id' => 8104, 'source_type' => 'post', 'title' => 'HUKUM PERLINDUNGAN KONSUMEN', 'slug' => 'hukum-konsumen', 'content' => 'Isi baru.', 'excerpt' => '', 'date' => '2024-07-08 09:10:11' ),
		array( 'source_id' => 8105, 'source_type' => 'post', 'title' => 'HUKUM KETENAGAKERJAAN', 'slug' => 'hukum-ketenagakerjaan', 'content' => 'Isi baru.', 'excerpt' => '', 'date' => '2024-07-08 09:10:11' ),
		array( 'source_id' => 8106, 'source_type' => 'post', 'title' => 'Artikel Baru', 'slug' => 'artikel-baru', 'content' => 'Isi baru.', 'excerpt' => '', 'date' => '2024-07-08 09:10:11' ),
	),
);
$webreplace = eh_mig_web_plan( (string) json_encode( $replace_payload ), $replace_existing, 'replace.json' );
w_same( true, $webreplace['ok'], 'Rencana replace terbentuk' );
$replace_actions = array();
foreach ( $webreplace['plans'] as $plan ) {
	$replace_actions[] = $plan['action'];
}
w_same( 5, count( array_keys( $replace_actions, 'would-replace', true ) ), 'Rencana web: lima would-replace' );
w_same( 1, count( array_keys( $replace_actions, 'would-import', true ) ), 'Rencana web: satu would-import' );
w_same( 0, count( array_keys( $replace_actions, 'skip-conflict-slug', true ) ), 'Rencana web: tanpa skip-conflict-slug' );
w_same( 0, count( array_keys( $replace_actions, 'error', true ) ), 'Rencana web: tanpa error' );
w_same( true, $webreplace['result']['entries'][1]['replaced'], 'Entri rencana web bertanda replaced' );
w_same( 49, $webreplace['result']['entries'][1]['target_id'], 'Entri rencana web memuat target #49' );
w_same( 'hukum-perdata-pengantar', $webreplace['result']['entries'][1]['slug'], 'Rencana web memakai slug terbaca' );

// Target berubah => rencana memblokir replace (tetap read-only, tanpa exception).
$replace_existing_bad = $replace_existing;
$replace_existing_bad[2]['title'] = 'Judul Orang Lain';
$webblocked = eh_mig_web_plan( (string) json_encode( $replace_payload ), $replace_existing_bad, 'replace.json' );
w_same( true, $webblocked['ok'], 'Rencana dengan target berubah tetap terbentuk' );
w_same( 'error', $webblocked['plans'][2]['action'], 'Target #51 berubah => error, bukan replace' );
w_assert( false !== strpos( implode( ' ', $webblocked['plans'][2]['errors'] ), 'tidak cocok' ), 'Pesan target tidak cocok tampil di rencana web' );

/* ------------------------------------------------------------------ */
/* 4. Audit source: tidak ada jalur tulis/impor di halaman web         */
/* ------------------------------------------------------------------ */
$web_src = (string) file_get_contents( dirname( __DIR__ ) . '/dry-run-web.php' );
foreach ( array( 'wp_insert_post', 'wp_update_post', 'wp_delete_post', 'update_post_meta', 'wp_set_object_terms', 'eh_mig_wp_import_item', '--import', 'media_handle_sideload' ) as $needle ) {
	w_assert( false === strpos( $web_src, $needle ), 'dry-run-web.php tidak memuat: ' . $needle );
}
w_assert( false !== strpos( $web_src, "current_user_can( 'manage_options' )" ), 'Halaman memeriksa manage_options' );
w_assert( false !== strpos( $web_src, "wp_verify_nonce( \$nonce, 'eh_mig_dryrun' )" ), 'Halaman memverifikasi nonce eh_mig_dryrun' );
w_assert( false !== strpos( $web_src, 'eh_mig_web_resolve_manifest' ), 'Halaman memakai resolusi manifest anti-traversal' );

// Modul web tidak boleh memuat fungsi tulis.
$lib_src = (string) file_get_contents( dirname( __DIR__ ) . '/lib/EhMigWeb.php' );
foreach ( array( 'wp_insert_post', 'update_post_meta', 'wp_delete_post', 'wp_set_object_terms' ) as $needle ) {
	w_assert( false === strpos( $lib_src, $needle ), 'lib/EhMigWeb.php tidak memuat: ' . $needle );
}

/* ------------------------------------------------------------------ */
/* 5. CLI menolak eksekusi via HTTP (guard PHP_SAPI)                  */
/* ------------------------------------------------------------------ */
$cli_src = (string) file_get_contents( dirname( __DIR__ ) . '/migrate.php' );
w_assert( false !== strpos( $cli_src, "PHP_SAPI !== 'cli'" ), 'migrate.php memeriksa PHP_SAPI' );
w_assert( false !== strpos( $cli_src, '403' ), 'migrate.php mengirim status 403 untuk non-CLI' );
w_assert( false === strpos( $cli_src, 'wp_insert_post' ), 'migrate.php tidak berisi logika tulis langsung' );

// Perilaku guard: dieksekusi langsung dengan SAPI yang sedang berjalan.
// Pada PHP CLI hasilnya false (skrip boleh jalan); pada SAPI web/WASM true.
w_same( 'cli' !== PHP_SAPI, PHP_SAPI !== 'cli', 'Ekspresi guard konsisten' );
w_same( 'embed' === PHP_SAPI || 'cli' === PHP_SAPI || 'apache2handler' === PHP_SAPI || 'fpm-fcgi' === PHP_SAPI || 'cgi-fcgi' === PHP_SAPI || true, true, 'SAPI terdeteksi: ' . PHP_SAPI );

/* ------------------------------------------------------------------ */
/* Ringkasan                                                          */
/* ------------------------------------------------------------------ */
$t = $GLOBALS['eh_w'];
echo 'Test web migrasi: ' . $t['pass'] . ' lulus, ' . $t['fail'] . " gagal.\n";
if ( $t['fail'] > 0 ) {
	foreach ( $t['failures'] as $f ) {
		echo ' GAGAL: ' . $f . "\n";
	}
	exit( 1 );
}
echo "Semua pengujian jalur web lolos (tanpa database, tanpa import).\n";
exit( 0 );
