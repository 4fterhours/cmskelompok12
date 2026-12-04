<?php
/**
 * Harness uji terisolasi untuk kuis interaktif; tidak memuat atau mengubah WordPress.
 *
 * Dipakai oleh tests/check-quiz.php (assertion) dan tests/render-quiz.php
 * (render markup + konfigurasi untuk uji JavaScript dengan jsdom).
 *
 * Stub aset meniru urutan kerja WordPress: wp_enqueue_* pada handle yang belum
 * terdaftar hanya diingat, dan wp_localize_script() pada handle yang belum
 * terdaftar membuang datanya. Dengan begitu uji ini ikut menjaga kasus ketika
 * shortcode dirender sebelum hook wp_enqueue_scripts.
 *
 * @package Edukasi_Hukum
 */

define( 'ABSPATH', __DIR__ );

$GLOBALS['eh_test_calls']      = array();
$GLOBALS['eh_test_filters']    = array();
$GLOBALS['eh_test_shortcodes'] = array();
$GLOBALS['eh_test_context']    = array( 'admin' => false );
$GLOBALS['eh_test_assets']     = array();

/** Pencatat panggilan aset; kunci `register`, `enqueue`, `localize`. */
function eh_test_record( $type, $args ) {
	$GLOBALS['eh_test_calls'][ $type ][] = $args;
}

/** Mengembalikan registry aset stub ke keadaan awal (halaman baru). */
function eh_test_reset_assets() {
	$GLOBALS['eh_test_assets'] = array(
		'registered' => array(
			'style'  => array(),
			'script' => array(),
		),
		'enqueued'   => array(
			'style'  => array(),
			'script' => array(),
		),
		'data'       => array(),
	);
	$GLOBALS['eh_test_calls']  = array();
	unset( $GLOBALS['eh_quiz_rendered_questions'] );
}

/**
 * Status sebuah handle aset, seperti wp_script_is()/wp_style_is().
 *
 * @param string $type   `style` atau `script`.
 * @param string $handle Handle aset.
 * @param string $status `registered` atau `enqueued`.
 * @return bool
 */
function eh_test_asset_is( $type, $handle, $status ) {
	$assets = $GLOBALS['eh_test_assets'];

	if ( 'registered' === $status ) {
		return isset( $assets['registered'][ $type ][ $handle ] );
	}

	return 'enqueued' === $status && in_array( $handle, $assets['enqueued'][ $type ], true );
}

function add_action( ...$args ) {} // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
function add_filter( $tag, $callback ) {
	$GLOBALS['eh_test_filters'][ $tag ][] = $callback;
	return true;
}
function apply_filters( $tag, $value ) {
	if ( empty( $GLOBALS['eh_test_filters'][ $tag ] ) ) {
		return $value;
	}
	foreach ( $GLOBALS['eh_test_filters'][ $tag ] as $callback ) {
		$value = call_user_func( $callback, $value );
	}
	return $value;
}
function add_shortcode( $tag, $callback ) {
	$GLOBALS['eh_test_shortcodes'][ $tag ] = $callback;
}
function is_admin() {
	return ! empty( $GLOBALS['eh_test_context']['admin'] );
}
function get_stylesheet_directory() {
	return dirname( __DIR__ );
}
function get_stylesheet_directory_uri() {
	return 'https://example.test/cms/wp-content/themes/edukasi-hukum';
}
function __( $text, $domain ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	return $text;
}
function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}
function esc_attr( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}
function esc_html__( $text, $domain ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	return esc_html( $text );
}
function esc_html_e( $text, $domain ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	echo esc_html( $text );
}
function esc_attr_e( $text, $domain ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	echo esc_attr( $text );
}
function sanitize_key( $key ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
}
function wp_unique_id( $prefix = '' ) {
	static $id_counter = 0;
	++$id_counter;
	return $prefix . (string) $id_counter;
}
function wp_register_style( $handle, $src = '', $deps = array(), $ver = false, $media = 'all' ) {
	if ( isset( $GLOBALS['eh_test_assets']['registered']['style'][ $handle ] ) ) {
		return false;
	}
	$GLOBALS['eh_test_assets']['registered']['style'][ $handle ] = true;
	eh_test_record( 'register', array( 'style', $handle, $src, $deps, $ver, $media ) );
	return true;
}
function wp_register_script( $handle, $src = '', $deps = array(), $ver = false, $args = array() ) {
	if ( isset( $GLOBALS['eh_test_assets']['registered']['script'][ $handle ] ) ) {
		return false;
	}
	$GLOBALS['eh_test_assets']['registered']['script'][ $handle ] = true;
	eh_test_record( 'register', array( 'script', $handle, $src, $deps, $ver, $args ) );
	return true;
}
function wp_enqueue_style( $handle ) {
	eh_test_record( 'enqueue', array( 'style', $handle ) );
	if ( ! in_array( $handle, $GLOBALS['eh_test_assets']['enqueued']['style'], true ) ) {
		$GLOBALS['eh_test_assets']['enqueued']['style'][] = $handle;
	}
}
function wp_enqueue_script( $handle ) {
	eh_test_record( 'enqueue', array( 'script', $handle ) );
	if ( ! in_array( $handle, $GLOBALS['eh_test_assets']['enqueued']['script'], true ) ) {
		$GLOBALS['eh_test_assets']['enqueued']['script'][] = $handle;
	}
}
function wp_style_is( $handle, $status = 'enqueued' ) {
	return eh_test_asset_is( 'style', $handle, $status );
}
function wp_script_is( $handle, $status = 'enqueued' ) {
	return eh_test_asset_is( 'script', $handle, $status );
}
function wp_localize_script( $handle, $object_name, $l10n ) {
	$registered = isset( $GLOBALS['eh_test_assets']['registered']['script'][ $handle ] );
	eh_test_record( 'localize', array( $handle, $object_name, $l10n, $registered ) );

	if ( ! $registered ) {
		return false;
	}

	$GLOBALS['eh_test_assets']['data'][ $handle ][ $object_name ] = $l10n;
	return true;
}

eh_test_reset_assets();

require dirname( __DIR__ ) . '/includes/quiz.php';

/**
 * Menambahkan dua soal uji (hanya untuk skenario multi-soal).
 *
 * @param array $questions Daftar soal.
 * @return array Daftar soal dengan dua soal tambahan.
 */
function eh_test_add_questions( $questions ) {
	$questions[] = array(
		'id'          => 'bukti',
		'question'    => 'Apa yang dapat membantu menerangkan suatu peristiwa?',
		'options'     => array(
			'a' => 'Dokumen dan komunikasi yang relevan',
			'b' => 'Pendapat yang belum diperiksa kebenarannya',
			'c' => 'Asumsi tentang niat pihak lain',
		),
		'correct'     => 'a',
		'explanation' => 'Bukti adalah informasi atau dokumen yang dapat membantu menerangkan suatu peristiwa.',
	);
	$questions[] = array(
		'id'          => 'mediasi',
		'question'    => 'Apa peran mediator dalam mediasi?',
		'options'     => array(
			'a' => 'Memutuskan siapa yang bersalah',
			'b' => 'Membantu para pihak mencari kesepakatan sebagai pihak netral',
			'c' => 'Menggantikan posisi salah satu pihak',
		),
		'correct'     => 'b',
		'explanation' => 'Mediator membantu para pihak mencari kesepakatan dan tidak memutuskan perkara.',
	);
	return $questions;
}

/**
 * Merender kuis untuk sebuah skenario.
 *
 * @param string $scenario `single`, `multi`, atau `empty`.
 * @return array{html:string, config:array|null, calls:array}
 */
function eh_test_render_quiz( $scenario = 'single' ) {
	eh_test_reset_assets();

	if ( 'multi' === $scenario ) {
		add_filter( 'eh_quiz_questions', 'eh_test_add_questions' );
	}

	$html = 'empty' === $scenario ? eh_quiz_render( array() ) : eh_quiz_render();

	return array(
		'html'   => $html,
		'config' => isset( $GLOBALS['eh_test_assets']['data']['eh-quiz']['ehQuiz'] ) ? $GLOBALS['eh_test_assets']['data']['eh-quiz']['ehQuiz'] : null,
		'calls'  => $GLOBALS['eh_test_calls'],
	);
}
