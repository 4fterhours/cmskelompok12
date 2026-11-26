<?php
/**
 * Logika halaman dry-run web (dipisah dari output HTML agar dapat diuji).
 *
 * Semua fungsi di sini READ-ONLY: tidak ada insert/update/delete maupun
 * tulis meta. Satu-satunya efek samping adalah penulisan file rencana JSON
 * oleh pemanggil (dry-run-web.php), bukan oleh modul ini.
 *
 * @package Edukasi_Hukum_Migration
 */

if ( ! defined( 'EH_MIG_LOADED' ) ) {
	require_once __DIR__ . '/EhMig.php';
}

/**
 * Otorisasi halaman dry-run: harus login, administrator, dan nonce valid.
 *
 * @param bool $logged_in Hasil is_user_logged_in().
 * @param bool $can_manage Hasil current_user_can('manage_options').
 * @param bool $nonce_valid Hasil wp_verify_nonce().
 * @return array{ok:bool,status:int,message:string}
 */
function eh_mig_web_authorize( $logged_in, $can_manage, $nonce_valid ) {
	if ( ! $logged_in || ! $can_manage ) {
		return array( 'ok' => false, 'status' => 403, 'message' => 'Akses ditolak. Masuk sebagai administrator terlebih dahulu.' );
	}
	if ( ! $nonce_valid ) {
		return array( 'ok' => false, 'status' => 403, 'message' => 'Nonce tidak valid. Buka halaman ini dari wp-admin atau gunakan tautan ber-nonce.' );
	}
	return array( 'ok' => true, 'status' => 200, 'message' => '' );
}

/**
 * Resolusi nama manifest di dalam direktori data (anti path traversal).
 *
 * @param string $name Nama file yang sudah disanitasi.
 * @param string $data_dir Direktori data (dengan trailing slash).
 * @return array{ok:bool,status:int,path:string,error:string}
 */
function eh_mig_web_resolve_manifest( $name, $data_dir ) {
	$name = (string) $name;
	if ( '' === $name || '.' === substr( $name, 0, 1 ) || false !== strpos( $name, '/' ) || false !== strpos( $name, '\\' ) ) {
		return array( 'ok' => false, 'status' => 404, 'path' => '', 'error' => 'Nama manifest tidak valid.' );
	}
	$path = rtrim( $data_dir, '/\\' ) . DIRECTORY_SEPARATOR . $name;
	$real_data = realpath( $data_dir );
	$real_file = realpath( $path );
	if ( false === $real_data || false === $real_file ) {
		return array( 'ok' => false, 'status' => 404, 'path' => '', 'error' => 'Manifest tidak ditemukan.' );
	}
	// Pastikan file benar-benar berada di dalam direktori data.
	if ( 0 !== strpos( $real_file, $real_data . DIRECTORY_SEPARATOR ) ) {
		return array( 'ok' => false, 'status' => 404, 'path' => '', 'error' => 'Manifest tidak ditemukan.' );
	}
	return array( 'ok' => true, 'status' => 200, 'path' => $real_file, 'error' => '' );
}

/**
 * Susun rencana dry-run dari isi manifest (tanpa menyentuh database).
 *
 * @param string $raw_json Isi file manifest.
 * @param array $existing Daftar konten target untuk deteksi duplikasi.
 * @param string $manifest_name Nama manifest (untuk jejak audit).
 * @return array{ok:bool,status:int,error:string,plans:array,result:array}
 */
function eh_mig_web_plan( $raw_json, $existing, $manifest_name ) {
	$parsed = eh_mig_parse_manifest_json( $raw_json );
	if ( ! $parsed['ok'] ) {
		return array( 'ok' => false, 'status' => 400, 'error' => $parsed['error'], 'plans' => array(), 'result' => array() );
	}
	$validated = eh_mig_validate_manifest( $parsed['data'] );
	// Pemetaan replace eksplisit diterapkan sebelum deteksi duplikasi agar
	// target replace dikenali (bukan skip-conflict-slug). Tetap read-only.
	$plans     = eh_mig_apply_replace( $validated['items'], $existing );
	$plans     = eh_mig_detect_duplicates( $plans, $existing );
	$result    = eh_mig_build_result( $plans, 'dry-run', array( 'manifest' => $manifest_name ) );
	return array( 'ok' => true, 'status' => 200, 'error' => '', 'plans' => $plans, 'result' => $result );
}
