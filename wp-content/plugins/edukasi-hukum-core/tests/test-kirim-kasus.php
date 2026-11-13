<?php
/** Isolated behavioral tests with WordPress stubs, not a WordPress integration test. */
define( 'ABSPATH', __DIR__ );
define( 'MINUTE_IN_SECONDS', 60 );
$GLOBALS['transients'] = array();
$GLOBALS['inserted']   = array();
$GLOBALS['meta']       = array();
$GLOBALS['actions']    = array();
$GLOBALS['options']    = array();
$GLOBALS['schedules']  = array();
$GLOBALS['terms']      = array();
$GLOBALS['term_posts'] = array();
$GLOBALS['schedule_failure'] = false;
$GLOBALS['insert_failure'] = false;
$GLOBALS['meta_failures'] = array();
$GLOBALS['deleted_posts'] = array();
$GLOBALS['delete_failure'] = false;
$GLOBALS['can_manage'] = true;
/** Minimal atomic-delete stand-in, not a real database test. */
class Test_WPDB {
	public $options = 'wp_options';
	public function prepare( $sql, $key, $now ) { return array( $sql, $key, $now ); }
	public function query( $args ) {
		list( $sql, $key, $now ) = $args;
		check( str_contains( $sql, 'DELETE FROM wp_options' ) && str_contains( $sql, 'option_value > %d' ), 'atomic expiry delete' );
		if ( isset( $GLOBALS['options'][ $key ] ) && $GLOBALS['options'][ $key ] > $now ) {
			unset( $GLOBALS['options'][ $key ] );
			return 1;
		}
		return 0;
	}
}
$GLOBALS['wpdb'] = new Test_WPDB();
function add_option( $key, $value, $deprecated, $autoload ) { if ( isset( $GLOBALS['options'][ $key ] ) ) { return false; } $GLOBALS['options'][ $key ] = $value; return true; }
function delete_option( $key ) { unset( $GLOBALS['options'][ $key ] ); }
function wp_cache_delete( $key, $group ) {}
function wp_schedule_single_event( $time, $hook, $args ) { if ( $GLOBALS['schedule_failure'] ) { return false; } $GLOBALS['schedules'][] = array( $time, $hook, $args ); return true; }
function add_action( $hook, $callback ) { $GLOBALS['actions'][ $hook ] = $callback; }
function add_filter( ...$args ) {}
function add_meta_box( ...$args ) {}
function __( $text, $domain = '' ) { return $text; }
function esc_html__( $text, $domain = '' ) { return htmlspecialchars( $text, ENT_QUOTES ); }
function esc_html_e( $text, $domain = '' ) { echo esc_html__( $text, $domain ); }
function esc_html( $text ) { return htmlspecialchars( $text, ENT_QUOTES ); }
function esc_attr( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES ); }
function esc_textarea( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES ); }
function selected( $a, $b ) { echo $a === $b ? 'selected' : ''; }
function get_the_date( $format, $post_id ) { return '2026-11-13'; }
function wp_nonce_field( $action, $name ) { echo '<input name="' . esc_attr( $name ) . '">'; }
function register_post_type( $name, $args ) { $GLOBALS['type'] = array( $name, $args ); }
function get_userdata( $id ) { return isset( $GLOBALS['roles'][ $id ] ) ? (object) array( 'roles' => $GLOBALS['roles'][ $id ] ) : false; }
function current_user_can( $cap ) { return $GLOBALS['can_manage']; }
function wp_is_post_autosave( $id ) { return false; }
function wp_is_post_revision( $id ) { return false; }
function get_post_meta( $id, $key, $single ) { return $GLOBALS['meta'][ $id ][ $key ] ?? ''; }
function metadata_exists( $type, $id, $key ) { return array_key_exists( $key, $GLOBALS['meta'][ $id ] ?? array() ); }
function update_post_meta( $id, $key, $value ) { if ( in_array( $key, $GLOBALS['meta_failures'], true ) ) { return false; } $GLOBALS['meta'][ $id ][ $key ] = $value; return true; }
function wp_delete_post( $post_id, $force = false ) { if ( $GLOBALS['delete_failure'] ) { return false; } $GLOBALS['deleted_posts'][] = array( $post_id, $force ); return true; }
function wp_unslash( $text ) { return stripslashes( $text ); }
function wp_slash( $text ) { return addslashes( $text ); }
function sanitize_text_field( $text ) { return trim( strip_tags( $text ) ); }
function sanitize_textarea_field( $text ) { return trim( strip_tags( $text ) ); }
function sanitize_email( $email ) { $email = trim( strip_tags( $email ) ); return filter_var( $email, FILTER_VALIDATE_EMAIL ) ? $email : ''; }
function is_email( $email ) { return (bool) filter_var( $email, FILTER_VALIDATE_EMAIL ); }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\\-]/', '', strtolower( $value ) ); }
function wp_verify_nonce( $nonce, $action ) { return 'good' === $nonce; }
function wp_salt( $type ) { return 'test-salt'; }
function get_transient( $key ) { return $GLOBALS['transients'][ $key ] ?? false; }
function set_transient( $key, $value, $ttl ) { $GLOBALS['transients'][ $key ] = $value; $GLOBALS['ttl'] = $ttl; }
function delete_transient( $key ) { unset( $GLOBALS['transients'][ $key ] ); }
function wp_insert_post( $post, $error ) { $GLOBALS['inserted'][] = $post; return $GLOBALS['insert_failure'] ? false : 456; }
function is_wp_error( $result ) { return false; }
function term_exists( $name, $taxonomy ) { return $GLOBALS['terms'][ $name ] ?? 0; }
function wp_insert_term( $name, $taxonomy ) { $id = count( $GLOBALS['terms'] ) + 1; $GLOBALS['terms'][ $name ] = $id; return array( 'term_id' => $id ); }
function wp_set_post_terms( $post_id, $terms, $taxonomy, $append ) { $GLOBALS['term_posts'][ $post_id ] = $terms; return true; }
function absint( $n ) { return abs( (int) $n ); }
function get_post_type( $id ) { return 42 === $id ? 'page' : 'post'; }
function get_post_status( $id ) { return 'publish'; }
function get_permalink( $id ) { return 'https://example.test/cms/kontak-kirim-kasus/'; }
function home_url( $path ) { return 'https://example.test/cms/'; }
function wp_validate_redirect( $url, $fallback ) { return $url; }
function add_query_arg( $key, $value, $url ) { return $url . '?' . $key . '=' . $value; }
function wp_safe_redirect( $url, $code ) { throw new Exception( $code . ' ' . $url ); }
function check( $condition, $message ) { if ( ! $condition ) { throw new Exception( 'FAIL: ' . $message ); } }
require dirname( __DIR__ ) . '/includes/post-types/usulan-kasus.php';
require dirname( __DIR__ ) . '/includes/kirim-kasus.php';

eh_core_register_usulan_kasus();
$type_args = $GLOBALS['type'][1];
check( 'usulan-kasus' === $GLOBALS['type'][0], 'reused CPT' );
foreach ( array( 'public', 'publicly_queryable', 'show_in_rest', 'query_var', 'rewrite', 'has_archive' ) as $flag ) { check( false === $type_args[ $flag ], $flag ); }
check( true === $type_args['exclude_from_search'] && true === $type_args['show_ui'], 'private admin UI' );
check( 'do_not_allow' === $type_args['capabilities']['publish_posts'], 'cannot publish' );
foreach ( $type_args['capabilities'] as $cap ) { check( in_array( $cap, array( 'do_not_allow', 'eh_manage_case_submissions' ), true ), 'capabilities isolated' ); }
check( ! in_array( 'author', $type_args['supports'], true ) && ! in_array( 'custom-fields', $type_args['supports'], true ), 'no author/custom-fields support' );
$GLOBALS['roles'] = array( 1 => array( 'administrator' ), 2 => array( 'editor' ), 3 => array( 'author' ), 4 => array( 'contributor' ), 5 => array( 'subscriber' ), 6 => array( 'other' ) );
foreach ( array( 1, 2 ) as $id ) { check( array( 'edit_others_posts' ) === eh_core_case_submission_capability( array(), 'eh_manage_case_submissions', $id ), 'admin/editor access' ); }
foreach ( array( 0, 3, 4, 5, 6 ) as $id ) { check( array( 'do_not_allow' ) === eh_core_case_submission_capability( array(), 'eh_manage_case_submissions', $id ), 'other role denied' ); }
foreach ( array( 'publish', 'future' ) as $status ) { check( 'pending' === eh_core_case_prevent_publication( array( 'post_type' => 'usulan-kasus', 'post_status' => $status ) )['post_status'], 'publication blocked' ); }
check( 'pending' === eh_core_case_prevent_publication( array( 'post_type' => 'usulan-kasus', 'post_status' => 'pending' ) )['post_status'], 'pending allowed' );
check( isset( $GLOBALS['actions']['admin_post_eh_submit_case'], $GLOBALS['actions']['admin_post_nopriv_eh_submit_case'] ), 'both routes' );
check( array( 'menunggu', 'revisi', 'ditolak', 'disetujui' ) === array_keys( eh_core_case_moderation_statuses() ), 'moderation statuses' );
check( array( 'pidana', 'perdata', 'ite', 'konsumen', 'ketenagakerjaan' ) === array_keys( eh_core_case_fields() ), 'allowed fields' );

/** Moderation save: nonce + capability + sanitization. */
$post = (object) array( 'ID' => 456, 'post_type' => 'usulan-kasus' );
$_POST = array( 'eh_case_moderation_nonce' => 'good', 'eh_status_moderasi' => 'disetujui', 'eh_catatan_internal' => '  <b>Periksa privasi</b>  ' );
eh_core_save_case_moderation( 456, $post );
check( 'disetujui' === get_post_meta( 456, 'eh_status_moderasi', true ), 'moderation status saved' );
check( 'Periksa privasi' === get_post_meta( 456, 'eh_catatan_internal', true ), 'internal notes sanitized' );
$_POST['eh_case_moderation_nonce'] = 'wrong';
eh_core_save_case_moderation( 456, $post );
check( 'disetujui' === get_post_meta( 456, 'eh_status_moderasi', true ), 'bad nonce ignored' );
$GLOBALS['can_manage'] = false;
$_POST['eh_case_moderation_nonce'] = 'good';
$_POST['eh_status_moderasi'] = 'ditolak';
eh_core_save_case_moderation( 456, $post );
check( 'disetujui' === get_post_meta( 456, 'eh_status_moderasi', true ), 'capability required' );
$GLOBALS['can_manage'] = true;
$_POST['eh_status_moderasi'] = 'publish';
eh_core_save_case_moderation( 456, $post );
check( 'menunggu' === get_post_meta( 456, 'eh_status_moderasi', true ), 'invalid status falls back' );
$_POST = array();

/** Exercise the actual handler, intercepting the redirect before exit. */
function submit( $overrides = array(), $method = 'POST' ) {
	$_POST = array_merge( array(
		'eh_case_nonce' => 'good', 'eh_case_title' => 'Contoh judul kasus', 'eh_case_field' => 'pidana',
		'eh_case_chronology' => 'Kronologi contoh tanpa data pribadi.', 'eh_case_consent' => '1',
		'eh_case_name' => '', 'eh_case_email' => '', 'eh_website' => '', 'eh_page_id' => '42',
	), $overrides );
	$_SERVER['REQUEST_METHOD'] = $method;
	$_SERVER['REMOTE_ADDR'] = '192.0.2.10';
	try { eh_core_submit_case(); } catch ( Exception $e ) { return $e->getMessage(); }
	throw new Exception( 'Missing redirect' );
}
function status_is( $expected, $result ) { check( str_contains( $result, '303 https://example.test/cms/kontak-kirim-kasus/?eh_case_status=' . $expected . '#usulan' ), $expected . ': ' . $result ); }
status_is( 'invalid', submit( array(), 'GET' ) );
status_is( 'nonce', submit( array( 'eh_case_nonce' => 'wrong' ) ) );
status_is( 'invalid', submit( array( 'eh_website' => 'spam' ) ) );
status_is( 'invalid', submit( array( 'eh_website' => array() ) ) );
status_is( 'empty', submit( array( 'eh_case_title' => '  <b></b>  ' ) ) );
status_is( 'empty', submit( array( 'eh_case_chronology' => '   ' ) ) );
status_is( 'field', submit( array( 'eh_case_field' => 'keluarga' ) ) );
status_is( 'field', submit( array( 'eh_case_field' => '' ) ) );
status_is( 'email', submit( array( 'eh_case_email' => 'bukan-email' ) ) );
status_is( 'length', submit( array( 'eh_case_title' => str_repeat( 'x', 201 ) ) ) );
status_is( 'length', submit( array( 'eh_case_chronology' => str_repeat( 'x', 5001 ) ) ) );
status_is( 'length', submit( array( 'eh_case_chronology' => str_repeat( 'é', 5001 ) ) ) );
status_is( 'length', submit( array( 'eh_case_name' => str_repeat( 'x', 121 ) ) ) );
status_is( 'consent', submit( array( 'eh_case_consent' => '' ) ) );
check( count( $GLOBALS['inserted'] ) === 0, 'invalid submissions not stored' );
check( empty( $GLOBALS['options'] ), 'no receipt before successful insert' );
$redirect = submit( array( 'eh_case_name' => '  <b>Anon</b>  ', 'eh_case_email' => 'contoh@example.test', 'eh_case_title' => '<b>Judul</b> contoh' ) );
check( 1 === preg_match( '/^303 https:\\/\\/example\\.test\\/cms\\/kontak-kirim-kasus\\/\\?eh_case_receipt=([a-f0-9]{64})#usulan$/', $redirect, $matches ), 'success redirect only contains random receipt' );
$receipt = $matches[1];
$key = 'eh_c_receipt_' . hash( 'sha256', $receipt );
check( isset( $GLOBALS['options'][ $key ] ) && $GLOBALS['options'][ $key ] > time() && $GLOBALS['options'][ $key ] <= time() + 600, 'receipt expiry' );
check( count( $GLOBALS['schedules'] ) === 1 && $GLOBALS['schedules'][0][2] === array( $key ), 'cleanup scheduled without bearer token' );
check( ! eh_core_consume_case_receipt( str_repeat( '0', 64 ) ), 'unknown receipt rejected' );
check( ! eh_core_consume_case_receipt( 'invalid' ), 'malformed receipt rejected' );
$post = $GLOBALS['inserted'][0];
check( 'Judul contoh' === $post['post_title'], 'sanitized title' );
check( 'Kronologi contoh tanpa data pribadi.' === $post['post_content'], 'sanitized chronology' );
check( 'pending' === $post['post_status'] && 'usulan-kasus' === $post['post_type'] && 0 === $post['post_author'], 'pending private entry' );
check( 'closed' === $post['comment_status'] && 'closed' === $post['ping_status'], 'comments closed' );
check( 'Anon' === get_post_meta( 456, 'eh_pengirim_nama', true ), 'name meta' );
check( 'contoh@example.test' === get_post_meta( 456, 'eh_pengirim_kontak', true ), 'contact meta' );
check( 'Pidana' === get_post_meta( 456, 'eh_bidang_hukum', true ), 'field meta' );
check( '1' === get_post_meta( 456, 'eh_setuju_pengolahan', true ), 'processing consent meta' );
check( ! metadata_exists( 'post', 456, 'eh_setuju_publikasi' ), 'no implied publication consent meta' );
check( 'menunggu' === get_post_meta( 456, 'eh_status_moderasi', true ), 'initial moderation status' );
check( isset( $GLOBALS['term_posts'][456] ), 'taxonomy term assigned' );
check( 60 === $GLOBALS['ttl'] && ! str_contains( implode( '', array_keys( $GLOBALS['transients'] ) ), '192.0.2.10' ), 'temporary digest, no IP stored' );
$stored = json_encode( $GLOBALS['meta'] );
check( ! str_contains( $stored, '192.0.2.10' ), 'IP not stored with submission' );
status_is( 'rate', submit() );
check( count( $GLOBALS['inserted'] ) === 1, 'throttle' );
$GLOBALS['transients'] = array();
$GLOBALS['insert_failure'] = true;
status_is( 'unavailable', submit() );
check( empty( $GLOBALS['transients'] ), 'failed insert releases throttle' );
$GLOBALS['insert_failure'] = false;
check( count( $GLOBALS['options'] ) === 1, 'failed insert created no new receipt' );
$redirect = submit( array( 'eh_case_chronology' => str_repeat( 'é', 5000 ) ) );
check( preg_match( '/eh_case_receipt=([a-f0-9]{64})/', $redirect, $matches ) === 1, 'Unicode boundary accepted' );
check( count( $GLOBALS['inserted'] ) === 3, 'Unicode boundary inserted' );
$expired = $matches[1];
$expired_key = 'eh_c_receipt_' . hash( 'sha256', $expired );
$GLOBALS['options'][ $expired_key ] = time() - 1;
check( ! eh_core_consume_case_receipt( $expired ), 'expired receipt rejected' );
eh_core_expire_case_receipt( $expired_key );
check( ! isset( $GLOBALS['options'][ $expired_key ] ), 'expired receipt cleaned up' );
check( eh_core_consume_case_receipt( $receipt ), 'valid receipt consumed once' );
check( ! eh_core_consume_case_receipt( $receipt ), 'receipt cannot be reused' );
check( empty( $GLOBALS['options'] ), 'all receipts consumed' );
$GLOBALS['transients'] = array();
$GLOBALS['schedule_failure'] = true;
status_is( 'confirmation', submit() );
check( empty( $GLOBALS['options'] ), 'failed receipt setup cleaned up' );
$GLOBALS['schedule_failure'] = false;

/** Metadata write failure: no success receipt, partial entry rolled back. */
foreach ( array( 'eh_pengirim_nama', 'eh_pengirim_kontak', 'eh_bidang_hukum', 'eh_setuju_pengolahan', 'eh_status_moderasi' ) as $failed_key ) {
	$GLOBALS['transients'] = array();
	$GLOBALS['meta_failures'] = array( $failed_key );
	$GLOBALS['deleted_posts'] = array();
	$GLOBALS['term_posts'] = array();
	$GLOBALS['meta'][456] = array();
	$GLOBALS['options'] = array();
	$before = count( $GLOBALS['inserted'] );
	status_is( 'unavailable', submit( array( 'eh_case_name' => 'Penguji', 'eh_case_email' => 'penguji@example.test' ) ) );
	check( count( $GLOBALS['inserted'] ) === $before + 1, 'insert attempted before meta failure: ' . $failed_key );
	check( array( array( 456, true ) ) === $GLOBALS['deleted_posts'], 'partial entry force-deleted: ' . $failed_key );
	check( empty( $GLOBALS['options'] ), 'no receipt after meta failure: ' . $failed_key );
	check( empty( $GLOBALS['transients'] ), 'throttle released after meta failure: ' . $failed_key );
	check( empty( $GLOBALS['term_posts'] ), 'taxonomy not assigned after meta failure: ' . $failed_key );
	$GLOBALS['meta_failures'] = array();
}
/** Empty optional values still require a stored metadata row. */
foreach ( array( 'eh_pengirim_nama', 'eh_pengirim_kontak' ) as $empty_meta_key ) {
	$GLOBALS['transients'] = array();
	$GLOBALS['meta_failures'] = array( $empty_meta_key );
	$GLOBALS['deleted_posts'] = array();
	$GLOBALS['meta'][456] = array();
	$GLOBALS['options'] = array();
	status_is( 'unavailable', submit() );
	check( array( array( 456, true ) ) === $GLOBALS['deleted_posts'], 'empty optional metadata failure rolled back: ' . $empty_meta_key );
	check( empty( $GLOBALS['options'] ), 'no receipt for empty optional metadata failure: ' . $empty_meta_key );
	$GLOBALS['meta_failures'] = array();
}
/** Rollback delete itself failing: still no success, entry stays private pending. */
$GLOBALS['transients'] = array();
$GLOBALS['meta_failures'] = array( 'eh_bidang_hukum' );
$GLOBALS['delete_failure'] = true;
$GLOBALS['deleted_posts'] = array();
$GLOBALS['meta'][456] = array();
$GLOBALS['options'] = array();
status_is( 'unavailable', submit() );
$last_post = end( $GLOBALS['inserted'] );
check( 'usulan-kasus' === $last_post['post_type'] && 'pending' === $last_post['post_status'], 'incomplete entry remains private pending if force-delete fails' );
check( empty( $GLOBALS['options'] ), 'no receipt when rollback delete fails' );
check( empty( $GLOBALS['transients'] ), 'throttle released when rollback delete fails' );
check( empty( $GLOBALS['deleted_posts'] ), 'failed delete recorded no deletion' );
$GLOBALS['delete_failure'] = false;
$GLOBALS['meta_failures'] = array();
/** Retry after meta failure succeeds because the throttle was released. */
$GLOBALS['transients'] = array();
$redirect = submit();
check( preg_match( '/eh_case_receipt=([a-f0-9]{64})/', $redirect, $matches ) === 1, 'retry after meta failure succeeds' );
check( eh_core_consume_case_receipt( $matches[1] ), 'retry receipt consumable' );
echo "PASS: isolated case CPT, capabilities, publication guard, moderation, validation, spam, throttling, storage, PRG and one-use receipts\n";
