<?php
/**
 * Isolated enqueue checks using WordPress stubs; does not load or modify WP.
 * Run: php wp-content/themes/edukasi-hukum/tests/check-poll-enqueue.php
 *
 * @package Edukasi_Hukum
 */

define( 'ABSPATH', __DIR__ );
$GLOBALS['eh_test_context'] = array();
$GLOBALS['eh_test_calls']   = array();

function add_action( ...$args ) {} // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
function add_filter( ...$args ) {} // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
function add_shortcode( ...$args ) {} // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
function do_shortcode( $content ) { return $content; }
function is_admin() { return $GLOBALS['eh_test_context']['admin']; }
function is_page( $slug = null ) {
	return $GLOBALS['eh_test_context']['page'] && ( null === $slug || $slug === $GLOBALS['eh_test_context']['slug'] );
}
function is_page_template( $template ) { return $template === $GLOBALS['eh_test_context']['template']; }
function get_stylesheet_directory() { return dirname( __DIR__ ); }
function get_stylesheet_directory_uri() { return 'https://example.test/cms/wp-content/themes/edukasi-hukum'; }
function home_url( $path ) { return 'https://example.test/cms' . $path; }
function __( $text, $domain ) { return $text; } // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
function wp_enqueue_script( ...$args ) { $GLOBALS['eh_test_calls']['enqueue'] = $args; }
function wp_localize_script( ...$args ) { $GLOBALS['eh_test_calls']['localize'] = $args; }

require dirname( __DIR__ ) . '/functions.php';

/** Assert a condition without relying on PHP's configurable assert(). */
function eh_test_expect( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: $message\n" );
		exit( 1 );
	}
}

foreach (
	array(
		array( false, true, 'diskusi-agenda', '', true ),
		array( false, true, 'another-page', 'page-diskusi-agenda', true ),
		array( false, true, 'another-page', '', false ),
		array( true, true, 'diskusi-agenda', '', false ),
		array( false, false, 'diskusi-agenda', 'page-diskusi-agenda', false ),
	) as $scenario
) {
	list( $admin, $page, $slug, $template, $should_enqueue ) = $scenario;
	$GLOBALS['eh_test_context'] = compact( 'admin', 'page', 'slug', 'template' );
	$GLOBALS['eh_test_calls']   = array();
	eh_enqueue_local_poll();
	eh_test_expect( isset( $GLOBALS['eh_test_calls']['enqueue'] ) === $should_enqueue, 'Unexpected enqueue for scenario ' . eh_test_encode( $scenario ) );
	if ( $should_enqueue ) {
		$enqueue  = $GLOBALS['eh_test_calls']['enqueue'];
		$localize = $GLOBALS['eh_test_calls']['localize'];
		eh_test_expect( 'eh-local-poll' === $enqueue[0], 'Incorrect script handle' );
		eh_test_expect( 'defer' === $enqueue[4]['strategy'] && true === $enqueue[4]['in_footer'], 'Script loading strategy' );
		eh_test_expect( 'ehLocalPoll' === $localize[1], 'Incorrect JS config name' );
		eh_test_expect( 'eh-poll-opini-kasus-v1:https://example.test/cms/' === $localize[2]['storageKey'], 'Storage key must include the site URL' );
	}
}
echo "PASS: poll enqueued only on the intended front-end page, including custom template; localized and deferred\n";

/** Encode a scenario for a test failure message. */
function eh_test_encode( $value ) { return json_encode( $value ); }
