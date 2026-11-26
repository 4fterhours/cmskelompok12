<?php
/**
 * Dry-run migrasi via browser (admin-only, nonce, read-only).
 *
 * Akses: /tools/migration/dry-run-web.php?manifest=manifest.json&_wpnonce=...
 * Manifest dibaca dari tools/migration/data/ (diblokir .htaccess). Halaman ini
 * TIDAK PERNAH menulis database; impor hanya melalui migrate.php di CLI.
 *
 * @package Edukasi_Hukum_Migration
 */

require_once __DIR__ . '/lib/EhMig.php';
require_once __DIR__ . '/lib/EhMigWp.php';
require_once __DIR__ . '/lib/EhMigWeb.php';

if ( ! eh_mig_wp_load() ) {
	http_response_code( 500 );
	echo '<p>WordPress tidak ditemukan.</p>';
	exit;
}

$manifest_name = isset( $_GET['manifest'] ) ? sanitize_file_name( (string) wp_unslash( $_GET['manifest'] ) ) : 'manifest.json';
if ( '' === $manifest_name || '.' === substr( $manifest_name, 0, 1 ) ) {
	$manifest_name = 'manifest.json';
}
$nonce      = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( (string) wp_unslash( $_GET['_wpnonce'] ) ) : '';
$auth       = eh_mig_web_authorize(
	is_user_logged_in(),
	current_user_can( 'manage_options' ),
	wp_verify_nonce( $nonce, 'eh_mig_dryrun' )
);

if ( ! $auth['ok'] ) {
	http_response_code( $auth['status'] );
	echo '<p>' . esc_html( $auth['message'] ) . '</p>';
	if ( is_user_logged_in() && current_user_can( 'manage_options' ) && '' === $nonce ) {
		$self_url = home_url( '/tools/migration/dry-run-web.php' );
		$link     = wp_nonce_url( add_query_arg( 'manifest', rawurlencode( $manifest_name ), $self_url ), 'eh_mig_dryrun' );
		echo '<p><a href="' . esc_url( $link ) . '">Minta tautan dry-run ber-nonce</a></p>';
	}
	exit;
}

$data_dir = __DIR__ . '/data/';
$resolved = eh_mig_web_resolve_manifest( $manifest_name, $data_dir );
if ( ! $resolved['ok'] ) {
	http_response_code( $resolved['status'] );
	echo '<p>Manifest tidak ditemukan: ' . esc_html( $manifest_name ) . '</p>';
	echo '<p>Letakkan file JSON di <code>tools/migration/data/</code> lalu muat ulang.</p>';
	exit;
}

$check = eh_mig_wp_check_cpt_taxonomy();
$plan  = eh_mig_web_plan( (string) file_get_contents( $resolved['path'] ), eh_mig_wp_list_existing(), $manifest_name );
if ( ! $plan['ok'] ) {
	http_response_code( $plan['status'] );
	echo '<p>Manifest tidak valid: ' . esc_html( $plan['error'] ) . '</p>';
	exit;
}

$result_path = $data_dir . 'result-' . gmdate( 'Ymd-His' ) . '.json';
file_put_contents( $result_path, json_encode( $plan['result'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n" );

header( 'Content-Type: text/html; charset=UTF-8' );
echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Dry-run Migrasi</title></head><body>';
echo '<h1>Dry-run Migrasi (read-only)</h1>';
echo '<p>Manifest: <code>' . esc_html( $manifest_name ) . '</code> · Rencana: <code>' . esc_html( basename( $result_path ) ) . '</code></p>';
if ( ! $check['ok'] ) {
	echo '<p><strong>CPT/taxonomy belum lengkap:</strong> ' . esc_html( implode( ', ', $check['missing'] ) ) . '</p>';
}
echo '<table border="1" cellpadding="4" cellspacing="0"><tr><th>Tipe</th><th>Judul</th><th>Slug</th><th>Aksi</th><th>Status</th><th>Catatan</th></tr>';
foreach ( $plan['plans'] as $item ) {
	$flags = array();
	if ( ! empty( $item['replace'] ) ) {
		$flags[] = 'REPLACE #' . (int) $item['replace']['target_id'];
	}
	if ( ! empty( $item['normalized']['blocked'] ) ) {
		$flags[] = 'BLOCKED/Draft';
	}
	if ( ! empty( $item['normalized']['needs_url_mapping'] ) ) {
		$flags[] = 'Perlu pemetaan URL';
	}
	if ( ! empty( $item['normalized']['expected_cta'] ) ) {
		$flags[] = 'CTA: ' . $item['normalized']['expected_cta'];
	}
	echo '<tr><td>' . esc_html( isset( $item['source_type'] ) ? $item['source_type'] : '' ) . '</td>';
	echo '<td>' . esc_html( isset( $item['title'] ) ? $item['title'] : '' ) . '</td>';
	echo '<td>' . esc_html( isset( $item['slug'] ) ? $item['slug'] : '' ) . '</td>';
	echo '<td>' . esc_html( isset( $item['action'] ) ? $item['action'] : '' ) . '</td>';
	echo '<td>' . esc_html( implode( ', ', $flags ) ) . '</td>';
	$notes = array_merge(
		(array) ( isset( $item['warnings'] ) ? $item['warnings'] : array() ),
		(array) ( isset( $item['errors'] ) ? $item['errors'] : array() )
	);
	echo '<td>' . esc_html( implode( ' | ', $notes ) ) . '</td></tr>';
}
echo '</table>';
echo '<p>Tidak ada data yang ditulis ke database. Jalankan impor via CLI setelah rencana ini direview.</p>';
echo '</body></html>';
