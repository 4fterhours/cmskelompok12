<?php
if ( PHP_SAPI !== 'cli' ) { exit; }
require dirname( __DIR__, 2 ) . '/wp-load.php';

$file  = __DIR__ . '/gambar.json';
$apply = in_array( '--apply', $argv, true );
$data  = is_file( $file ) ? json_decode( file_get_contents( $file ), true ) : null;
if ( ! is_array( $data ) ) { exit( "File JSON tidak terbaca.\n" ); }

global $wpdb;
$total = $written = $skipped = 0;
foreach ( $data as $item ) {
	$total++;
	$slug = isset( $item['slug'] ) ? (string) $item['slug'] : '';
	$url  = isset( $item['url'] ) ? (string) $item['url'] : '';
	$id   = $wpdb->get_var( $wpdb->prepare(
		"SELECT ID FROM {$wpdb->posts} WHERE post_type='post' AND post_name=%s AND post_status IN ('draft','publish','pending','private') LIMIT 1",
		$slug
	) );
	if ( ! $id ) { echo "DILEWATI (slug tidak ada): $slug\n"; $skipped++; continue; }
	$scheme = wp_parse_url( $url, PHP_URL_SCHEME );
	$safe   = esc_url_raw( $url );
	if ( '' === $safe || ! in_array( strtolower( (string) $scheme ), array( 'http', 'https' ), true ) ) {
		echo "DILEWATI (url tidak valid): $slug\n";
		$skipped++;
		continue;
	}
	if ( $apply ) {
		update_post_meta( (int) $id, 'eh_gambar_url', $safe );
		echo "DITULIS: $slug (ID $id)\n";
		$written++;
		continue;
	}
	$head = wp_remote_head( $safe, array( 'timeout' => 8 ) );
	if ( is_wp_error( $head ) ) {
		echo "PERINGATAN (HEAD gagal: " . $head->get_error_message() . "): $slug\n";
	} else {
		echo "HEAD {$slug}: " . wp_remote_retrieve_response_code( $head ) . ' ' . wp_remote_retrieve_header( $head, 'content-type' ) . "\n";
	}
	echo "AKAN DITULIS: $slug (ID $id)\n";
	$written++;
}
echo "Selesai: total=$total, ditulis=$written, dilewati=$skipped\n";
