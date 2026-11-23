<?php
/** Isolated theme shortcode tests; not a WordPress or browser integration test. */
define( 'ABSPATH', __DIR__ );
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function add_shortcode( ...$args ) {}
function do_shortcode( $content ) { return $content; }
function __( $text, $domain = '' ) { return $text; }
function esc_html__( $text, $domain = '' ) { return htmlspecialchars( $text, ENT_QUOTES ); }
function esc_html_e( $text, $domain = '' ) { echo esc_html__( $text, $domain ); }
function esc_html( $text ) { return htmlspecialchars( $text, ENT_QUOTES ); }
function esc_attr( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES ); }
function esc_url( $url ) { return htmlspecialchars( $url, ENT_QUOTES ); }
function wp_unslash( $value ) { return stripslashes( $value ); }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $value ) ); }
function admin_url( $path ) { return 'https://example.test/cms/wp-admin/' . $path; }
function get_queried_object_id() { return 42; }
function wp_nonce_field( $action, $name, $referer ) { echo '<input name="' . esc_attr( $name ) . '" value="nonce">'; }
function check( $condition, $message ) { if ( ! $condition ) { throw new Exception( 'FAIL: ' . $message ); } }
require dirname( __DIR__ ) . '/functions.php';
$inactive = eh_question_form_shortcode();
check( str_contains( $inactive, 'belum tersedia' ) && ! str_contains( $inactive, '<form' ), 'plugin inactive fallback' );
check( str_contains( eh_render_question_shortcode_block( '<p>[eh_question_form]</p>', array( 'innerHTML' => "\n[eh_question_form]\n" ) ), 'belum tersedia' ), 'block fallback' );
foreach ( array( '[other]', '[eh_question_form] [other]', '[eh_question_form x="1"]', '[[eh_question_form]]' ) as $other ) {
	check( 'unchanged' === eh_render_question_shortcode_block( 'unchanged', array( 'innerHTML' => $other ) ), 'other shortcode blocks unchanged' );
}
check( 'unchanged' === eh_render_question_shortcode_block( 'unchanged', array() ), 'missing content unchanged' );
eval( 'function eh_core_submit_question() {} function eh_core_consume_question_receipt( $token ) { if ( isset( $GLOBALS["valid_receipt"] ) && $GLOBALS["valid_receipt"] === $token ) { unset( $GLOBALS["valid_receipt"] ); return true; } return false; }' );
$_GET['eh_question_status'] = 'success';
$form = eh_question_form_shortcode();
check( ! str_contains( $form, 'Pertanyaan terkirim' ), 'status URL alone must not claim success' );
foreach ( array( 'https://example.test/cms/wp-admin/admin-post.php', 'name="eh_question_nonce"', 'name="eh_website"', 'name="eh_question"', 'maxlength="2000"', 'name="eh_page_id" value="42"' ) as $needle ) { check( str_contains( $form, $needle ), $needle ); }
check( ! str_contains( $form, 'name="email"' ), 'no personal data field' );
check( str_contains( eh_render_question_shortcode_block( '[eh_question_form]', array( 'innerHTML' => '[eh_question_form]' ) ), 'class="eh-question-form"' ), 'active block form' );
$_GET['eh_question_receipt'] = 'unknown';
check( ! str_contains( eh_question_form_shortcode(), 'Pertanyaan terkirim' ), 'unknown receipt denied' );
$GLOBALS['valid_receipt'] = 'valid';
$_GET['eh_question_receipt'] = 'valid';
check( str_contains( eh_question_form_shortcode(), 'Pertanyaan terkirim' ), 'valid receipt shows success' );
check( ! str_contains( eh_question_form_shortcode(), 'Pertanyaan terkirim' ), 'receipt cannot be reused' );
unset( $_GET['eh_question_receipt'] );
$_GET['eh_question_status'] = 'empty';
check( str_contains( eh_question_form_shortcode(), 'tidak boleh kosong' ), 'error status allowed' );
$_GET['eh_question_status'] = '<script>alert(1)</script>';
check( ! str_contains( eh_question_form_shortcode(), '<script>' ), 'status not reflected' );
echo "PASS: isolated theme fallback, form, nonce field, status, one-use success and subdirectory URL\n";
