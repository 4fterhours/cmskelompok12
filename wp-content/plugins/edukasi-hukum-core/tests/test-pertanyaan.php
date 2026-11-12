<?php
/** Isolated behavioral tests with WordPress stubs, not a WordPress integration test. */
define( 'ABSPATH', __DIR__ );
define( 'MINUTE_IN_SECONDS', 60 );
$GLOBALS['transients'] = array();
$GLOBALS['inserted']   = array();
$GLOBALS['actions']    = array();
function add_action( $hook, $callback ) { $GLOBALS['actions'][ $hook ] = $callback; }
function add_filter( ...$args ) {}
function __( $text, $domain = '' ) { return $text; }
function register_post_type( $name, $args ) { $GLOBALS['type'] = array( $name, $args ); }
function get_userdata( $id ) { return isset( $GLOBALS['roles'][ $id ] ) ? (object) array( 'roles' => $GLOBALS['roles'][ $id ] ) : false; }
function wp_unslash( $text ) { return stripslashes( $text ); }
function wp_slash( $text ) { return addslashes( $text ); }
function sanitize_text_field( $text ) { return trim( strip_tags( $text ) ); }
function sanitize_textarea_field( $text ) { return trim( strip_tags( $text ) ); }
function wp_verify_nonce( $nonce, $action ) { return 'good' === $nonce; }
function wp_salt( $type ) { return 'test-salt'; }
function get_transient( $key ) { return $GLOBALS['transients'][ $key ] ?? false; }
function set_transient( $key, $value, $ttl ) { $GLOBALS['transients'][ $key ] = $value; $GLOBALS['ttl'] = $ttl; }
function delete_transient( $key ) { unset( $GLOBALS['transients'][ $key ] ); }
function wp_insert_post( $post, $error ) { $GLOBALS['inserted'][] = $post; return $GLOBALS['insert_failure'] ? false : 123; }
function is_wp_error( $result ) { return false; }
function absint( $n ) { return abs( (int) $n ); }
function get_post_type( $id ) { return 42 === $id ? 'page' : 'post'; }
function get_post_status( $id ) { return 'publish'; }
function get_permalink( $id ) { return 'https://example.test/cms/diskusi-agenda/'; }
function home_url( $path ) { return 'https://example.test/cms/'; }
function wp_validate_redirect( $url, $fallback ) { return $url; }
function add_query_arg( $key, $value, $url ) { return $url . '?' . $key . '=' . $value; }
function wp_safe_redirect( $url, $code ) { throw new Exception( $code . ' ' . $url ); }
function check( $condition, $message ) { if ( ! $condition ) { throw new Exception( 'FAIL: ' . $message ); } }
require dirname( __DIR__ ) . '/includes/pertanyaan.php';

eh_core_register_pertanyaan();
$type_args = $GLOBALS['type'][1];
check( 'eh_pertanyaan' === $GLOBALS['type'][0], 'separate type' );
foreach ( array( 'public', 'publicly_queryable', 'show_in_rest', 'query_var', 'rewrite', 'has_archive' ) as $flag ) { check( false === $type_args[ $flag ], $flag ); }
check( true === $type_args['exclude_from_search'] && true === $type_args['show_ui'], 'private admin UI' );
check( 'do_not_allow' === $type_args['capabilities']['publish_posts'], 'cannot publish' );
foreach ( $type_args['capabilities'] as $cap ) { check( in_array( $cap, array( 'do_not_allow', 'eh_manage_questions' ), true ), 'capabilities isolated' ); }
$GLOBALS['roles'] = array( 1 => array( 'administrator' ), 2 => array( 'editor' ), 3 => array( 'author' ), 4 => array( 'subscriber' ), 5 => array( 'other' ) );
foreach ( array( 1, 2 ) as $id ) { check( array( 'edit_others_posts' ) === eh_core_question_capability( array(), 'eh_manage_questions', $id ), 'admin/editor access' ); }
foreach ( array( 0, 3, 4, 5 ) as $id ) { check( array( 'do_not_allow' ) === eh_core_question_capability( array(), 'eh_manage_questions', $id ), 'other role denied' ); }
foreach ( array( 'publish', 'future' ) as $status ) { check( 'pending' === eh_core_question_prevent_publication( array( 'post_type' => 'eh_pertanyaan', 'post_status' => $status ) )['post_status'], 'publication blocked' ); }
check( 'trash' === eh_core_question_prevent_publication( array( 'post_type' => 'eh_pertanyaan', 'post_status' => 'trash' ) )['post_status'], 'trash allowed' );
check( isset( $GLOBALS['actions']['admin_post_eh_submit_question'], $GLOBALS['actions']['admin_post_nopriv_eh_submit_question'] ), 'both routes' );

/** Exercise the actual handler, intercepting the redirect before exit. */
function submit( $overrides = array(), $method = 'POST' ) {
	$_POST = array_merge( array( 'eh_question_nonce' => 'good', 'eh_question' => 'Apa itu mediasi?', 'eh_website' => '', 'eh_page_id' => '42' ), $overrides );
	$_SERVER['REQUEST_METHOD'] = $method;
	$_SERVER['REMOTE_ADDR'] = '192.0.2.1';
	try { eh_core_submit_question(); } catch ( Exception $e ) { return $e->getMessage(); }
	throw new Exception( 'Missing redirect' );
}
function status_is( $expected, $result ) { check( str_contains( $result, '303 https://example.test/cms/diskusi-agenda/?eh_question_status=' . $expected . '#pertanyaan' ), $expected . ': ' . $result ); }
$GLOBALS['insert_failure'] = false;
status_is( 'invalid', submit( array(), 'GET' ) );
status_is( 'nonce', submit( array( 'eh_question_nonce' => 'wrong' ) ) );
status_is( 'invalid', submit( array( 'eh_website' => 'spam' ) ) );
status_is( 'invalid', submit( array( 'eh_website' => array() ) ) );
status_is( 'empty', submit( array( 'eh_question' => '  <b></b>  ' ) ) );
status_is( 'length', submit( array( 'eh_question' => str_repeat( 'x', 2001 ) ) ) );
status_is( 'length', submit( array( 'eh_question' => str_repeat( 'é', 2001 ) ) ) );
status_is( 'length', submit( array( 'eh_question' => str_repeat( 'x', 16001 ) ) ) );
check( count( $GLOBALS['inserted'] ) === 0, 'invalid submissions not stored' );
status_is( 'success', submit( array( 'eh_question' => '<b>Apa</b> itu mediasi?' ) ) );
$post = $GLOBALS['inserted'][0];
check( 'Apa itu mediasi?' === $post['post_content'], 'sanitized content' );
check( 'pending' === $post['post_status'] && 'eh_pertanyaan' === $post['post_type'] && 0 === $post['post_author'], 'pending and anonymous' );
check( 'closed' === $post['comment_status'] && 'closed' === $post['ping_status'], 'comments closed' );
check( 60 === $GLOBALS['ttl'] && ! str_contains( implode( '', array_keys( $GLOBALS['transients'] ) ), '192.0.2.1' ), 'temporary digest' );
status_is( 'rate', submit() );
check( count( $GLOBALS['inserted'] ) === 1, 'throttle' );
$GLOBALS['transients'] = array();
$GLOBALS['insert_failure'] = true;
status_is( 'unavailable', submit() );
check( empty( $GLOBALS['transients'] ), 'failed insert releases throttle' );
$GLOBALS['insert_failure'] = false;
status_is( 'success', submit( array( 'eh_question' => str_repeat( 'é', 2000 ) ) ) );
check( count( $GLOBALS['inserted'] ) === 3, 'Unicode boundary accepted' );
echo "PASS: isolated question type, role mapping, publication guard, validation, spam, throttling, storage and PRG\n";
