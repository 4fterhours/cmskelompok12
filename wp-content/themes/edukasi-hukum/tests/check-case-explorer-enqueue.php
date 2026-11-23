<?php
/** Isolated enqueue checks for the Bedah Kasus page and single-case template. */

define( 'ABSPATH', __DIR__ );
$GLOBALS['eh_case_test_context'] = array();
$GLOBALS['eh_case_test_calls']   = array();

function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function add_shortcode( ...$args ) {}
function is_admin() { return $GLOBALS['eh_case_test_context']['admin']; }
function is_page( $slug = null ) {
	return $GLOBALS['eh_case_test_context']['page'] && ( null === $slug || $slug === $GLOBALS['eh_case_test_context']['slug'] );
}
function is_page_template( $template ) { return $template === $GLOBALS['eh_case_test_context']['template']; }
function is_singular( $post_type = '' ) { return $post_type === $GLOBALS['eh_case_test_context']['singular']; }
function get_template_directory() { return dirname( __DIR__ ); }
function get_template_directory_uri() { return 'https://example.test/cms/wp-content/themes/edukasi-hukum'; }
function rest_url( $path ) { return 'https://example.test/cms/wp-json/' . $path; }
function esc_url_raw( $url ) { return $url; }
function __( $text, $domain = '' ) { return $text; }
function wp_enqueue_style( ...$args ) { $GLOBALS['eh_case_test_calls']['style'] = $args; }
function wp_enqueue_script( ...$args ) { $GLOBALS['eh_case_test_calls']['script'] = $args; }
function wp_localize_script( ...$args ) { $GLOBALS['eh_case_test_calls']['localize'] = $args; }

require dirname( __DIR__ ) . '/functions.php';

function eh_case_test_expect( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, 'FAIL: ' . $message . "\n" );
		exit( 1 );
	}
}

$scenarios = array(
	array(
		'name'    => 'explorer page',
		'context' => array( 'admin' => false, 'page' => true, 'slug' => 'bedah-kasus', 'template' => '', 'singular' => '' ),
		'style'   => true,
		'script'  => true,
	),
	array(
		'name'    => 'single case',
		'context' => array( 'admin' => false, 'page' => false, 'slug' => '', 'template' => '', 'singular' => 'kasus' ),
		'style'   => true,
		'script'  => false,
	),
	array(
		'name'    => 'unrelated page',
		'context' => array( 'admin' => false, 'page' => true, 'slug' => 'media', 'template' => '', 'singular' => '' ),
		'style'   => false,
		'script'  => false,
	),
	array(
		'name'    => 'admin Bedah Kasus page',
		'context' => array( 'admin' => true, 'page' => true, 'slug' => 'bedah-kasus', 'template' => '', 'singular' => '' ),
		'style'   => false,
		'script'  => false,
	),
);

foreach ( $scenarios as $scenario ) {
	$GLOBALS['eh_case_test_context'] = $scenario['context'];
	$GLOBALS['eh_case_test_calls']   = array();
	eh_enqueue_case_explorer_assets();
	eh_case_test_expect( isset( $GLOBALS['eh_case_test_calls']['style'] ) === $scenario['style'], $scenario['name'] . ': stylesheet enqueue' );
	eh_case_test_expect( isset( $GLOBALS['eh_case_test_calls']['script'] ) === $scenario['script'], $scenario['name'] . ': script enqueue' );
	eh_case_test_expect( isset( $GLOBALS['eh_case_test_calls']['localize'] ) === $scenario['script'], $scenario['name'] . ': localized explorer config' );
}

echo "PASS: Bedah Kasus stylesheet is loaded on explorer and single-case pages; REST script only on explorer page\n";
