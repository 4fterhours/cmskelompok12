<?php
/**
 * Fungsi tema Edukasi Hukum.
 *
 * @package Edukasi_Hukum
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Menyiapkan dukungan tema block dan gaya editor.
 *
 * @return void
 */
function eh_theme_setup() {
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/eh-styles.css' );
}
add_action( 'after_setup_theme', 'eh_theme_setup' );

/**
 * Memuat stylesheet tema di front end.
 *
 * @return void
 */
function eh_enqueue_styles() {
	$stylesheet_path = get_stylesheet_directory() . '/assets/css/eh-styles.css';
	$version         = file_exists( $stylesheet_path ) ? filemtime( $stylesheet_path ) : '0.1.0';

	wp_enqueue_style(
		'eh-theme',
		get_stylesheet_directory_uri() . '/assets/css/eh-styles.css',
		array(),
		$version
	);
}
add_action( 'wp_enqueue_scripts', 'eh_enqueue_styles' );

/**
 * Mendaftarkan kategori pola khusus tema.
 *
 * @return void
 */
function eh_register_pattern_categories() {
	register_block_pattern_category(
		'edukasi-hukum',
		array(
			'label'       => __( 'Edukasi Hukum', 'edukasi-hukum' ),
			'description' => __( 'Pola halaman untuk platform Edukasi Hukum.', 'edukasi-hukum' ),
		)
	);
}
add_action( 'init', 'eh_register_pattern_categories', 9 );

/**
 * Memuat polling lokal hanya pada halaman publik Diskusi & Agenda.
 *
 * @return void
 */
function eh_enqueue_local_poll() {
	if ( is_admin() || ! is_page() || ( ! is_page( 'diskusi-agenda' ) && ! is_page_template( 'page-diskusi-agenda' ) ) ) {
		return;
	}

	$script_path = get_stylesheet_directory() . '/assets/js/eh-local-poll.js';
	$version     = file_exists( $script_path ) ? filemtime( $script_path ) : '0.1.0';

	wp_enqueue_script(
		'eh-local-poll',
		get_stylesheet_directory_uri() . '/assets/js/eh-local-poll.js',
		array(),
		$version,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	wp_localize_script(
		'eh-local-poll',
		'ehLocalPoll',
		array(
			'storageKey' => 'eh-poll-opini-kasus-v1:' . home_url( '/' ),
			'ready'      => __( 'Pilih satu jawaban untuk mengaktifkan tombol Kirim Suara.', 'edukasi-hukum' ),
			'saved'      => __( 'Pilihan Anda tersimpan di browser ini: %s. Pilihan ini tidak dihitung secara global.', 'edukasi-hukum' ),
			'error'      => __( 'Pilihan tidak dapat dibaca atau disimpan di browser ini. Periksa izin penyimpanan browser dan coba muat ulang halaman.', 'edukasi-hukum' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'eh_enqueue_local_poll' );
