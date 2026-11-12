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
