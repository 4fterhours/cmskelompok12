<?php
/**
 * Dry-run migrasi via browser (admin-only, nonce, read-only).
 *
 * Akses: http://localhost/cms/tools/migration/dry-run-web.php?manifest=manifest.json
 * File manifest dibaca dari tools/migration/data/ (tidak dapat diakses publik
 * karena .htaccess Deny all). Halaman ini TIDAK PERNAH menulis database;
 * impor hanya melalui migrate.php di CLI.
 *
 * @package Edukasi_Hukum_Migration
 */

require_once __DIR__ . '/lib/EhMig.php';
require_once __DIR__ . '/lib/EhMigWp.php';

if ( ! eh_mig_wp_load() ) {
	http_response_code( 500 );
	echo '<p>WordPress tidak ditemukan.</p>';
	exit;
}

if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
	http_response_code( 403 );
	echo '<p>Akses ditolak. Masuk sebagai administrator terlebih dahulu.</p>';
	exit;
}

$manifest_name = isset( $_GET['manifest'] ) ? sanitize_file_name( (string) wp_unslash( $_GET['manifest'] ) ) : 'manifest.json';
if ( '' === $manifest_name || '.' === $manifest_name[0] ) {
	$manifest_name = 'manifest.json';
}
$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
if ( ! wp_verify_nonce( $nonce, 'eh_mig_dryrun' ) ) {
	http_response_code( 403 );
	echo '<p>Nonce tidak valid. Buka halaman ini dari wp-admin atau tambahkan parameter _wpnonce yang valid.</p>';
	$self_url = home_url( '/tools/migration/dry-run-web.php' );
	$link     = wp_nonce_url( add_query_arg( 'manifest', rawurlencode( $manifest_name ), $self_url ), 'eh_mig_dryrun' );
	echo '<p><a href="' . esc_url( $link ) . '">Minta tautan dry-run ber-nonce</a></p>';
	exit;
}

$data_dir = __DIR__ . '/data/';
$manifest_path = $data_dir . $manifest_name;
if ( ! is_file( $manifest_path ) ) {
	http_response_code( 404 );
	echo '<p>Manifest tidak ditemukan: ' . esc_html( $manifest_name ) . '</p>';
	echo '<p>Letakkan file JSON di <code>tools/migration/data/</code> lalu muat ulang.</p>';
	exit;
}

$check = eh_mig_wp_check_cpt_taxonomy();
$raw = file_get_contents( $manifest_path );
$parsed = eh_mig_parse_manifest_json( (string) $raw );
if ( ! $parsed['ok'] ) {
	http_response_code( 400 );
	echo '<p>Manifest tidak valid: ' . esc_html( $parsed['error'] ) . '</p>';
	exit;
}
$validated = eh_mig_validate_manifest( $parsed['data'] );
$plans = eh_mig_detect_duplicates( $validated['items'], eh_mig_wp_list_existing() );
$result = eh_mig_build_result( $plans, 'dry-run', array( 'manifest' => $manifest_name ) );
$result_path = $data_dir . 'result-' . gmdate( 'Ymd-His' ) . '.json';
file_put_contents( $result_path, json_encode( $result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n" );

header( 'Content-Type: text/html; charset=UTF-8' );
echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Dry-run Migrasi</title></head><body>';
echo '<h1>Dry-run Migrasi (read-only)</h1>';
echo '<p>Manifest: <code>' . esc_html( $manifest_name ) . '</code> · Rencana: <code>' . esc_html( basename( $result_path ) ) . '</code></p>';
if ( ! $check['ok'] ) {
	echo '<p><strong>CPT/taxonomy belum lengkap:</strong> ' . esc_html( implode( ', ', $check['missing'] ) ) . '</p>';
}
echo '<table border="1" cellpadding="4" cellspacing="0"><tr><th>Tipe</th><th>Judul</th><th>Slug</th><th>Aksi</th><th>Catatan</th></tr>';
foreach ( $plans as $plan ) {
	echo '<tr><td>' . esc_html( isset( $plan['source_type'] ) ? $plan['source_type'] : '' ) . '</td>';
	echo '<td>' . esc_html( isset( $plan['title'] ) ? $plan['title'] : '' ) . '</td>';
	echo '<td>' . esc_html( isset( $plan['slug'] ) ? $plan['slug'] : '' ) . '</td>';
	echo '<td>' . esc_html( isset( $plan['action'] ) ? $plan['action'] : '' ) . '</td>';
	$notes = array_merge(
		(array) ( isset( $plan['warnings'] ) ? $plan['warnings'] : array() ),
		(array) ( isset( $plan['errors'] ) ? $plan['errors'] : array() )
	);
	echo '<td>' . esc_html( implode( ' | ', $notes ) ) . '</td></tr>';
}
echo '</table>';
echo '<p>Tidak ada data yang ditulis ke database. Jalankan impor via CLI setelah rencana ini direview.</p>';
echo '</body></html>';
