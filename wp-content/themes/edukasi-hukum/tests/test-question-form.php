<?php
/** Isolated theme shortcode tests; not a WordPress or browser integration test. */
define( 'ABSPATH', __DIR__ );
function add_action( ...$args ) {}
function add_shortcode( ...$args ) {}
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
eval( 'function eh_core_submit_question() {}' );
$_GET['eh_question_status'] = 'success';
$form = eh_question_form_shortcode();
foreach ( array( 'https://example.test/cms/wp-admin/admin-post.php', 'name="eh_question_nonce"', 'name="eh_website"', 'name="eh_question"', 'maxlength="2000"', 'name="eh_page_id" value="42"', 'menunggu moderasi' ) as $needle ) { check( str_contains( $form, $needle ), $needle ); }
check( ! str_contains( $form, 'name="email"' ), 'no personal data field' );
$_GET['eh_question_status'] = '<script>alert(1)</script>';
check( ! str_contains( eh_question_form_shortcode(), '<script>' ), 'status not reflected' );
echo "PASS: isolated theme fallback, form, nonce field, status and subdirectory URL\n";
