<?php
/**
 * Isolated tests for the Media Edukasi Link Materi field; WordPress APIs are stubbed.
 *
 * Run: php wp-content/plugins/edukasi-hukum-core/tests/test-media-link.php
 *
 * @package Edukasi_Hukum_Core
 */

define( 'ABSPATH', __DIR__ );
define( 'EH_CORE_FILE', dirname( __DIR__ ) . '/edukasi-hukum-core.php' );
define( 'EH_CORE_VERSION', '0.3.0-test' );

$GLOBALS['hooks']       = array();
$GLOBALS['filters']     = array();
$GLOBALS['registered']  = array();
$GLOBALS['meta_boxes']  = array();
$GLOBALS['meta']        = array();
$GLOBALS['can_edit']    = true;
$GLOBALS['nonce']       = 'valid';
$GLOBALS['is_autosave'] = false;
$GLOBALS['is_revision'] = false;

function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) { $GLOBALS['hooks'][ $hook ][] = $callback; }
function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) { $GLOBALS['filters'][ $hook ][] = $callback; }
function __( $text, $domain = '' ) { return $text; }
function _x( $text, $context, $domain = '' ) { return $text; }
function esc_html__( $text, $domain = '' ) { return htmlspecialchars( $text, ENT_QUOTES ); }
function esc_html_e( $text, $domain = '' ) { echo esc_html__( $text, $domain ); }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES ); }
function esc_attr( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES ); }
function esc_url_raw( $url, $protocols = null ) {
	$url = trim( (string) $url );
	if ( preg_match( '/^([a-z][a-z0-9+.\-]*):/i', $url, $m ) ) {
		if ( is_array( $protocols ) && ! in_array( strtolower( $m[1] ), $protocols, true ) ) {
			return '';
		}
	}
	// Mimic core esc_url(): spaces are encoded, not removed, so the host check sees them.
	$url = str_replace( ' ', '%20', $url );
	return preg_replace( '/[^a-z0-9\-._~:\/?#\[\]@!$&\'()*+,;=%]+/i', '', $url );
}
function wp_parse_url( $url ) { return parse_url( $url ); }
function post_type_exists( $type ) { return in_array( $type, array( 'post', 'media-edukasi', 'kasus', 'agenda' ), true ); }
function register_post_meta( $post_type, $meta_key, $args ) { $GLOBALS['registered'][ $post_type . ':' . $meta_key ] = $args; }
function add_meta_box( ...$args ) { $GLOBALS['meta_boxes'][] = $args; }
function get_post_meta( $id, $key, $single ) { return $GLOBALS['meta'][ $id ][ $key ] ?? ''; }
function update_post_meta( $id, $key, $value ) { $GLOBALS['meta'][ $id ][ $key ] = $value; return true; }
function delete_post_meta( $id, $key ) { unset( $GLOBALS['meta'][ $id ][ $key ] ); return true; }
function wp_nonce_field( $action, $name ) { echo '<input type="hidden" name="' . $name . '" value="valid">'; }
function sanitize_key( $key ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) ); }
function wp_unslash( $value ) { return is_string( $value ) ? stripslashes( $value ) : $value; }
function wp_verify_nonce( $nonce, $action ) { return $nonce === $GLOBALS['nonce']; }
function current_user_can( $cap, ...$args ) { return (bool) $GLOBALS['can_edit']; }
function wp_is_post_autosave( $id ) { return (bool) $GLOBALS['is_autosave']; }
function wp_is_post_revision( $id ) { return (bool) $GLOBALS['is_revision']; }
function add_query_arg( $key, $value, $url ) { return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . $key . '=' . $value; }
function remove_query_arg( $key, $url ) { return preg_replace( '/[?&]' . preg_quote( $key, '/' ) . '=[^&]*&?/', '', $url ); }
function taxonomy_exists( $taxonomy ) { return in_array( $taxonomy, array( 'jenis_media', 'status_kasus', 'bidang_hukum' ), true ); }
function term_exists( $slug, $taxonomy ) { return isset( $GLOBALS['terms'][ $taxonomy ][ $slug ] ); }
function wp_insert_term( $name, $taxonomy, $args ) { $GLOBALS['terms'][ $taxonomy ][ $args['slug'] ] = $name; return array( 'term_id' => count( $GLOBALS['terms'][ $taxonomy ] ) ); }
function get_option( $key ) { return $GLOBALS['options'][ $key ] ?? null; }
function update_option( $key, $value, $autoload = null ) { $GLOBALS['options'][ $key ] = $value; return true; }
function print_check( $condition, $message ) { if ( ! $condition ) { throw new Exception( 'FAIL: ' . $message ); } }

class WP_Post {
	public $ID;
	public $post_type;
	public function __construct( $id, $type ) { $this->ID = $id; $this->post_type = $type; }
}

require dirname( __DIR__ ) . '/includes/default-terms.php';
require dirname( __DIR__ ) . '/includes/media-link.php';

/** Default terms: Artikel added, Foto retained for existing content. */
$jenis = eh_core_default_terms()['jenis_media'];
print_check( array( 'video', 'infografis', 'podcast', 'pdf', 'foto', 'artikel' ) === array_keys( $jenis ), 'default jenis_media terms: video, infografis, podcast, pdf, foto, artikel' );
print_check( 'Artikel' === $jenis['artikel'] && 'Foto' === $jenis['foto'], 'Artikel and Foto term labels' );

/** Seeding inserts only missing terms and never removes existing ones. */
$GLOBALS['terms'] = array( 'jenis_media' => array( 'video' => 'Video Lama', 'foto' => 'Foto' ), 'status_kasus' => array(), 'bidang_hukum' => array() );
eh_core_ensure_default_terms();
print_check( 'Video Lama' === $GLOBALS['terms']['jenis_media']['video'], 'existing term names untouched' );
print_check( isset( $GLOBALS['terms']['jenis_media']['artikel'], $GLOBALS['terms']['jenis_media']['foto'], $GLOBALS['terms']['jenis_media']['podcast'] ), 'missing default terms created, foto kept' );
print_check( EH_CORE_VERSION === $GLOBALS['options']['eh_core_terms_version'], 'seed guard records the plugin version' );

/** Meta registration: single string, REST-visible, sanitized, edit-gated. */
print_check( in_array( 'eh_core_register_media_link_meta', $GLOBALS['hooks']['init'], true ), 'meta registration hooked on init' );
eh_core_register_media_link_meta();
$meta_args = $GLOBALS['registered']['media-edukasi:eh_link_materi'] ?? array();
print_check( 'string' === ( $meta_args['type'] ?? '' ) && true === ( $meta_args['show_in_rest'] ?? false ), 'eh_link_materi is a REST-exposed string meta' );
print_check( 'eh_core_sanitize_link_materi' === ( $meta_args['sanitize_callback'] ?? '' ), 'meta uses the URL sanitize callback' );
print_check( 'eh_core_link_materi_auth' === ( $meta_args['auth_callback'] ?? '' ), 'meta uses the edit_post auth callback' );
$GLOBALS['can_edit'] = false;
print_check( false === eh_core_link_materi_auth( true, 'eh_link_materi', 7 ), 'auth callback denies users who cannot edit the post' );
$GLOBALS['can_edit'] = true;

/** URL sanitisation: only absolute http/https URLs survive. */
$valid = array(
	'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
	'http://example.test/materi.pdf',
	'https://vimeo.com/123456789',
	'https://cdn.example.test/audio/episode-1.mp3?download=0#t=30',
	'https://open.spotify.com/episode/6rq6FgQbHpFqYlhD2yqQkJ',
);
foreach ( $valid as $url ) {
	print_check( $url === eh_core_sanitize_link_materi( $url ), 'valid URL kept: ' . $url );
	print_check( true === eh_core_is_valid_link_materi( $url ), 'valid URL accepted: ' . $url );
}
$invalid = array(
	'javascript:alert(1)',
	'data:text/html;base64,PHNjcmlwdD4=',
	'ftp://example.test/file.pdf',
	'//example.test/file.pdf',
	'https:///no-host.pdf',
	'notaurl',
	'https://exa mple.test/x',
	'  ',
);
foreach ( $invalid as $url ) {
	print_check( '' === eh_core_sanitize_link_materi( $url ), 'invalid URL dropped: ' . $url );
	print_check( false === eh_core_is_valid_link_materi( $url ) || '' === trim( $url ), 'invalid URL rejected: ' . $url );
}
print_check( '' === eh_core_sanitize_link_materi( array( 'https://example.test/' ) ), 'non-scalar input dropped' );
print_check( 'https://example.test/a' === eh_core_sanitize_link_materi( '  https://example.test/a  ' ), 'surrounding whitespace trimmed' );

/** Meta box: registered for the media editor and block-editor compatible. */
print_check( in_array( 'eh_core_register_link_materi_meta_box', $GLOBALS['hooks']['add_meta_boxes_media-edukasi'], true ), 'meta box hooked for media-edukasi only' );
eh_core_register_link_materi_meta_box();
$box = end( $GLOBALS['meta_boxes'] );
print_check( 'eh_link_materi' === $box[0] && 'media-edukasi' === $box[3] && 'side' === $box[4], 'meta box id/screen/context' );
print_check( true === ( $box[6]['__block_editor_compatible_meta_box'] ?? false ), 'meta box is block-editor compatible (renders in the editor sidebar)' );

/** Meta box output: URL input, stored value escaped, nonce present. */
$GLOBALS['meta'][42] = array( 'eh_link_materi' => 'https://example.test/"onmouseover="x.pdf' );
$post = new WP_Post( 42, 'media-edukasi' );
ob_start();
eh_core_link_materi_meta_box( $post );
$html = (string) ob_get_clean();
print_check( false !== strpos( $html, 'name="eh_link_materi"' ) && false !== strpos( $html, 'type="url"' ), 'field name and url type' );
print_check( false !== strpos( $html, 'name="eh_link_materi_nonce"' ), 'nonce field rendered' );
print_check( false === strpos( $html, '"onmouseover="x' ) && false !== strpos( $html, '&quot;onmouseover=&quot;x' ), 'stored value is escaped on output' );
print_check( false !== strpos( $html, 'Wajib untuk Video, PDF, dan Podcast' ), 'field explains which types require the link' );

/** Save handler: valid stored, invalid rejected with notice flag, empty cleared, other contexts ignored. */
$GLOBALS['meta'][43] = array();
$post = new WP_Post( 43, 'media-edukasi' );
$_POST = array( 'eh_link_materi_nonce' => 'valid', 'eh_link_materi' => 'https://example.test/materi.pdf' );
eh_core_save_link_materi( 43, $post );
print_check( 'https://example.test/materi.pdf' === ( $GLOBALS['meta'][43]['eh_link_materi'] ?? '' ), 'valid link stored on save' );

$GLOBALS['filters'] = array();
$_POST['eh_link_materi'] = 'javascript:alert(1)';
eh_core_save_link_materi( 43, $post );
print_check( 'https://example.test/materi.pdf' === ( $GLOBALS['meta'][43]['eh_link_materi'] ?? '' ), 'invalid link never overwrites the stored value' );
print_check( in_array( 'eh_core_link_materi_error_redirect', $GLOBALS['filters']['redirect_post_location'], true ), 'invalid link flags the redirect for an admin notice' );
print_check( 'post.php?post=43&action=edit&eh_link_materi=invalid' === eh_core_link_materi_error_redirect( 'post.php?post=43&action=edit' ), 'redirect carries the error flag' );

$_POST['eh_link_materi'] = '';
eh_core_save_link_materi( 43, $post );
print_check( ! array_key_exists( 'eh_link_materi', $GLOBALS['meta'][43] ), 'empty link clears the stored value' );

$GLOBALS['meta'][44] = array( 'eh_link_materi' => 'https://keep.example/' );
$post_other = new WP_Post( 44, 'post' );
$_POST['eh_link_materi'] = 'https://changed.example/';
eh_core_save_link_materi( 44, $post_other );
print_check( 'https://keep.example/' === $GLOBALS['meta'][44]['eh_link_materi'], 'non-media posts are ignored' );

$GLOBALS['meta'][45] = array( 'eh_link_materi' => 'https://keep.example/' );
$post_media = new WP_Post( 45, 'media-edukasi' );
$_POST = array( 'eh_link_materi' => 'https://changed.example/' );
eh_core_save_link_materi( 45, $post_media );
print_check( 'https://keep.example/' === $GLOBALS['meta'][45]['eh_link_materi'], 'missing nonce (REST path) leaves saving to the sanitize callback' );

$_POST['eh_link_materi_nonce'] = 'tampered';
eh_core_save_link_materi( 45, $post_media );
print_check( 'https://keep.example/' === $GLOBALS['meta'][45]['eh_link_materi'], 'bad nonce leaves the value untouched' );

$GLOBALS['can_edit'] = false;
$_POST = array( 'eh_link_materi_nonce' => 'valid', 'eh_link_materi' => 'https://changed.example/' );
eh_core_save_link_materi( 45, $post_media );
print_check( 'https://keep.example/' === $GLOBALS['meta'][45]['eh_link_materi'], 'users without edit_post cannot change the link' );
$GLOBALS['can_edit'] = true;

$GLOBALS['is_autosave'] = true;
$_POST = array( 'eh_link_materi_nonce' => 'valid', 'eh_link_materi' => 'https://changed.example/' );
eh_core_save_link_materi( 45, $post_media );
print_check( 'https://keep.example/' === $GLOBALS['meta'][45]['eh_link_materi'], 'autosaves do not persist the link' );
$GLOBALS['is_autosave'] = false;

/** Admin notice appears only when flagged. */
$_GET = array();
ob_start();
eh_core_link_materi_admin_notice();
print_check( '' === ob_get_clean(), 'no notice without the error flag' );
$_GET = array( 'eh_link_materi' => 'invalid' );
ob_start();
eh_core_link_materi_admin_notice();
$notice = (string) ob_get_clean();
print_check( false !== strpos( $notice, 'notice-error' ) && false !== strpos( $notice, 'tidak disimpan' ), 'error notice rendered when flagged' );
$_GET = array();

echo "PASS test-media-link\n";
