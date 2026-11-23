<?php
/** Isolated theme case-form tests; not a WordPress or browser integration test. */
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
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\\-]/', '', strtolower( $value ) ); }
function admin_url( $path ) { return 'https://example.test/cms/wp-admin/' . $path; }
function get_queried_object_id() { return 42; }
function wp_nonce_field( $action, $name, $referer ) { echo '<input name="' . esc_attr( $name ) . '" value="nonce">'; }
function check( $condition, $message ) { if ( ! $condition ) { throw new Exception( 'FAIL: ' . $message ); } }
require dirname( __DIR__ ) . '/functions.php';
$inactive = eh_case_form_shortcode();
check( str_contains( $inactive, 'belum tersedia' ) && ! str_contains( $inactive, '<form' ), 'plugin inactive fallback' );
check( str_contains( eh_render_question_shortcode_block( '<p>[eh_case_form]</p>', array( 'innerHTML' => "\n[eh_case_form]\n" ) ), 'belum tersedia' ), 'block fallback' );
foreach ( array( '[other]', '[eh_case_form] [other]', '[eh_case_form x="1"]', '[[eh_case_form]]', '[eh_question_form] [eh_case_form]' ) as $other ) {
	check( 'unchanged' === eh_render_question_shortcode_block( 'unchanged', array( 'innerHTML' => $other ) ), 'other shortcode blocks unchanged' );
}
check( 'unchanged' === eh_render_question_shortcode_block( 'unchanged', array() ), 'missing content unchanged' );
eval( 'function eh_core_submit_case() {} function eh_core_case_fields() { return array( "pidana" => "Pidana", "perdata" => "Perdata", "ite" => "ITE", "konsumen" => "Konsumen", "ketenagakerjaan" => "Ketenagakerjaan" ); } function eh_core_consume_case_receipt( $token ) { if ( isset( $GLOBALS["valid_receipt"] ) && $GLOBALS["valid_receipt"] === $token ) { unset( $GLOBALS["valid_receipt"] ); return true; } return false; }' );
$_GET['eh_case_status'] = 'success';
$form = eh_case_form_shortcode();
check( ! str_contains( $form, 'Usulan terkirim' ), 'status URL alone must not claim success' );
foreach ( array( 'https://example.test/cms/wp-admin/admin-post.php', 'name="eh_case_nonce"', 'name="eh_website"', 'name="eh_case_name"', 'name="eh_case_email"', 'name="eh_case_title"', 'name="eh_case_field"', 'name="eh_case_chronology"', 'name="eh_case_consent"', 'maxlength="5000"', 'name="eh_page_id" value="42"', 'value="pidana"', 'value="perdata"', 'value="ite"', 'value="konsumen"', 'value="ketenagakerjaan"' ) as $needle ) { check( str_contains( $form, $needle ), $needle ); }
check( ! str_contains( $form, 'type="file"' ), 'no attachment field' );
check( ! str_contains( $form, 'name="eh_case_file"' ), 'no attachment input' );
check( str_contains( $form, 'bukan konsultasi hukum' ), 'not legal advice notice' );
check( str_contains( $form, 'tidak menjamin publikasi' ), 'no publication guarantee' );
check( str_contains( $form, 'Saya setuju informasi yang saya kirim diproses untuk peninjauan dan moderasi usulan serta komunikasi terkait' ), 'explicit processing consent' );
check( str_contains( $form, 'bukan persetujuan atau izin publikasi' ), 'explanatory privacy notice denies publication permission' );
check( str_contains( $form, 'bukan izin publikasi' ), 'consent is not publication permission' );
check( str_contains( $form, 'persetujuan publikasi yang terpisah' ), 'separate future publication consent required' );
check( str_contains( eh_render_question_shortcode_block( '[eh_case_form]', array( 'innerHTML' => '[eh_case_form]' ) ), 'class="eh-case-form"' ), 'active block form' );
$_GET['eh_case_receipt'] = 'unknown';
check( ! str_contains( eh_case_form_shortcode(), 'Usulan terkirim' ), 'unknown receipt denied' );
$GLOBALS['valid_receipt'] = 'valid';
$_GET['eh_case_receipt'] = 'valid';
check( str_contains( eh_case_form_shortcode(), 'Usulan terkirim' ), 'valid receipt shows success' );
check( ! str_contains( eh_case_form_shortcode(), 'Usulan terkirim' ), 'receipt cannot be reused' );
unset( $_GET['eh_case_receipt'] );
$_GET['eh_case_status'] = 'field';
check( str_contains( eh_case_form_shortcode(), 'Bidang hukum tidak valid' ), 'error status allowed' );
$_GET['eh_case_status'] = '<script>alert(1)</script>';
check( ! str_contains( eh_case_form_shortcode(), '<script>' ), 'status not reflected' );
echo "PASS: isolated theme case fallback, form, fields, nonce, status, one-use success and subdirectory URL\n";
