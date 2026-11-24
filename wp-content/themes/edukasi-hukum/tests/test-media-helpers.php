<?php
/**
 * Isolated tests for the Media Edukasi renderer helpers; WordPress APIs are stubbed.
 *
 * Run: php wp-content/themes/edukasi-hukum/tests/test-media-helpers.php
 *
 * @package Edukasi_Hukum
 */

define( 'ABSPATH', __DIR__ );
define( 'WPINC', 'wp-includes' );

$GLOBALS['ctx'] = array(
	'post_id'    => 7,
	'title'      => 'Video <Uji>',
	'terms'      => array(),
	'meta'       => array(),
	'thumbnail'  => true,
	'attachments' => array(),
	'post'       => null,
);

function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function is_page( $slug = '' ) { return (bool) $GLOBALS['ctx']['is_page_media']; }
function wp_is_block_theme() { return true; }
function is_embed() { return false; }
class WP_Block_Patterns_Registry {
	public static $pattern = null;
	public static function get_instance() { return new self(); }
	public function get_registered( $slug ) { return self::$pattern; }
}
function __( $text, $domain = '' ) { return $text; }
function esc_html__( $text, $domain = '' ) { return htmlspecialchars( $text, ENT_QUOTES ); }
function esc_attr__( $text, $domain = '' ) { return htmlspecialchars( $text, ENT_QUOTES ); }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES ); }
function esc_attr( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES ); }
function esc_url( $url, $protocols = null ) {
	$url = (string) $url;
	if ( preg_match( '/^([a-z][a-z0-9+.\-]*):/i', $url, $m ) && is_array( $protocols ) && ! in_array( strtolower( $m[1] ), $protocols, true ) ) {
		return '';
	}
	return str_replace( ' ', '%20', htmlspecialchars( preg_replace( '/[^a-z0-9\-._~:\/?#\[\]@!$&\'()*+,;=%]+/i', '', $url ), ENT_QUOTES ) );
}
function esc_url_raw( $url, $protocols = null ) { return html_entity_decode( esc_url( $url, $protocols ), ENT_QUOTES ); }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function get_post_meta( $id, $key, $single ) { return $GLOBALS['ctx']['meta'][ $id ][ $key ] ?? ''; }
function get_the_ID() { return $GLOBALS['ctx']['post_id']; }
function get_the_title( $id = 0 ) { return $GLOBALS['ctx']['title']; }
function get_permalink( $post = 0 ) { return 'https://example.test/media-edukasi/uji/'; }
function get_post( $id ) { return $GLOBALS['ctx']['post']; }
function get_posts( $args ) { return $GLOBALS['ctx']['attachments']; }
function get_post_mime_type( $id ) { return $GLOBALS['ctx']['attachment_mime'][ $id ] ?? ''; }
function wp_get_attachment_url( $id ) { return $GLOBALS['ctx']['attachment_url'][ $id ] ?? 'https://example.test/wp-content/uploads/uji.pdf'; }
function wp_get_attachment_image_url( $id, $size ) { return 'https://example.test/wp-content/uploads/infografis-full.png'; }
function get_the_terms( $id, $taxonomy ) { return $GLOBALS['ctx']['terms'] ? $GLOBALS['ctx']['terms'] : false; }
function is_wp_error( $thing ) { return false; }
function sanitize_title( $title ) { return trim( preg_replace( '/[^a-z0-9\-]+/', '-', strtolower( (string) $title ) ), '-' ); }
function has_post_thumbnail( $id = 0 ) { return (bool) $GLOBALS['ctx']['thumbnail']; }
function get_post_thumbnail_id( $id = 0 ) { return $GLOBALS['ctx']['thumbnail'] ? 99 : 0; }
function get_the_post_thumbnail( $id, $size = 'post-thumbnail', $attrs = array() ) { return '<img src="https://example.test/thumb.png" alt="Alt uji" />'; }
function get_the_post_thumbnail_url( $id, $size = 'post-thumbnail' ) { return $GLOBALS['ctx']['thumbnail'] ? 'https://example.test/thumb.png' : false; }
function get_the_excerpt( $post ) { return 'Ringkas uji.'; }
function wp_strip_all_tags( $text, $remove = false ) { return strip_tags( $text ); }
function strip_shortcodes( $text ) { return $text; }
function wp_trim_words( $text, $length = 55, $more = null ) { return $text; }
function wp_video_shortcode( $atts ) { return '<div class="wp-video"><video class="wp-video-shortcode" src="' . esc_url( $atts['src'] ) . '"></video></div>'; }
function wp_audio_shortcode( $atts ) { return '<div class="wp-audio"><audio class="wp-audio-shortcode" src="' . esc_url( $atts['src'] ) . '"></audio></div>'; }
function print_check( $condition, $message ) { if ( ! $condition ) { throw new Exception( 'FAIL: ' . $message ); } }

class WP_Post {
	public $ID;
	public $post_type;
	public $post_content;
	public $post_excerpt;
	public function __construct( $id, $type = 'media-edukasi', $content = '', $excerpt = '' ) {
		$this->ID           = $id;
		$this->post_type    = $type;
		$this->post_content = $content;
		$this->post_excerpt = $excerpt;
	}
}

require dirname( __DIR__ ) . '/includes/dynamic-content.php';

function reset_ctx( $type = 'video', $link = null, $thumbnail = true ) {
	$GLOBALS['ctx']['post_id']   = 7;
	$GLOBALS['ctx']['title']     = 'Video <Uji>';
	$GLOBALS['ctx']['terms']     = $type ? array( (object) array( 'slug' => $type, 'name' => ucfirst( $type ) ) ) : array();
	$GLOBALS['ctx']['meta']      = array( 7 => array() );
	$GLOBALS['ctx']['thumbnail'] = $thumbnail;
	$GLOBALS['ctx']['attachments'] = array();
	$GLOBALS['ctx']['post']      = new WP_Post( 7, 'media-edukasi', 'Ringkasan', 'Ringkasan' );
	if ( null !== $link ) {
		$GLOBALS['ctx']['meta'][7]['eh_link_materi'] = $link;
	}
}

/** URL gate: only absolute http(s) URLs are ever treated as material links. */
foreach ( array( 'https://example.test/a.mp4', 'http://example.test/a', 'HTTPS://EXAMPLE.TEST/A' ) as $url ) {
	print_check( true === eh_media_is_http_url( $url ), 'http(s) accepted: ' . $url );
}
foreach ( array( 'javascript:alert(1)', 'data:text/html,x', 'ftp://example.test/a', '//example.test/a', 'https:///a', '/relative/a', 'notaurl', '', null, array( 'https://x.test' ) ) as $url ) {
	print_check( false === eh_media_is_http_url( $url ), 'rejected: ' . ( is_scalar( $url ) ? $url : gettype( $url ) ) );
	print_check( '' === eh_media_safe_url( $url ), 'safe_url empty: ' . ( is_scalar( $url ) ? $url : gettype( $url ) ) );
}
print_check( 'https://example.test/a.mp4' === eh_media_safe_url( '  https://example.test/a.mp4  ' ), 'safe_url trims' );

/** Direct-file detection drives the native player decision. */
print_check( true === eh_media_is_direct_file( 'https://cdn.test/a.mp4?x=1', array( 'mp4' ) ), 'mp4 with query is a direct file' );
print_check( true === eh_media_is_direct_file( 'https://cdn.test/a.MP4', array( 'mp4' ) ), 'case-insensitive extension' );
print_check( false === eh_media_is_direct_file( 'https://cdn.test/a.mp4.evil', array( 'mp4' ) ), 'double extension rejected' );
print_check( false === eh_media_is_direct_file( 'https://cdn.test/watch?v=1', array( 'mp4' ) ), 'page URL is not a direct file' );
print_check( false === eh_media_is_direct_file( 'javascript:alert(1)', array( 'mp4' ) ), 'unsafe scheme is not a direct file' );

/** Video provider whitelist. */
$yt = eh_media_video_provider( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=42s' );
print_check( is_array( $yt ) && 'youtube' === $yt['provider'] && 'https://www.youtube.com/embed/dQw4w9WgXcQ' === $yt['embed_url'], 'YouTube watch URL parsed' );
foreach ( array( 'https://youtu.be/dQw4w9WgXcQ', 'https://www.youtube.com/shorts/dQw4w9WgXcQ', 'https://www.youtube.com/embed/dQw4w9WgXcQ?start=5', 'https://youtube-nocookie.com/embed/dQw4w9WgXcQ', 'https://m.youtube.com/watch?v=dQw4w9WgXcQ&list=x' ) as $url ) {
	$p = eh_media_video_provider( $url );
	print_check( is_array( $p ) && 'dQw4w9WgXcQ' === $p['id'] && 'https://www.youtube.com/embed/dQw4w9WgXcQ' === $p['embed_url'], 'YouTube variant parsed: ' . $url );
}
$vm = eh_media_video_provider( 'https://vimeo.com/123456789' );
print_check( is_array( $vm ) && 'vimeo' === $vm['provider'] && 'https://player.vimeo.com/video/123456789' === $vm['embed_url'], 'Vimeo URL parsed' );
$vm2 = eh_media_video_provider( 'https://player.vimeo.com/video/98765?h=abc' );
print_check( is_array( $vm2 ) && '98765' === $vm2['id'], 'Vimeo player URL parsed' );
foreach ( array(
	'https://youtube.com.evil.test/watch?v=dQw4w9WgXcQ',
	'https://evil-youtube.com/watch?v=dQw4w9WgXcQ',
	'https://www.youtube.com/watch?v=short',
	'https://www.youtube.com/',
	'https://www.youtube.com/channel/UC123',
	'https://evil.test/watch?v=dQw4w9WgXcQ',
	'https://vimeo.com/abc',
	'https://vimeo.com/',
	'https://vimeo.com.evil.test/123',
	'https://example.test/?next=https://youtu.be/dQw4w9WgXcQ',
) as $url ) {
	print_check( null === eh_media_video_provider( $url ), 'not a whitelisted video provider: ' . $url );
}

/** Audio provider whitelist. */
$sp = eh_media_audio_provider( 'https://open.spotify.com/episode/6rq6FgQbHpFqYlhD2yqQkJ?si=abc' );
print_check( is_array( $sp ) && 'spotify' === $sp['provider'] && 'https://open.spotify.com/embed/episode/6rq6FgQbHpFqYlhD2yqQkJ' === $sp['embed_url'], 'Spotify episode parsed' );
$sp2 = eh_media_audio_provider( 'https://spotify.com/track/4uLU6hMCjMI75M1A2tKUQC' );
print_check( is_array( $sp2 ) && 'https://open.spotify.com/embed/track/4uLU6hMCjMI75M1A2tKUQC' === $sp2['embed_url'], 'Spotify track parsed' );
$sc = eh_media_audio_provider( 'https://soundcloud.com/user-name/episode-12' );
print_check( is_array( $sc ) && 'soundcloud' === $sc['provider'] && 0 === strpos( $sc['embed_url'], 'https://w.soundcloud.com/player/?url=' ), 'SoundCloud track parsed' );
foreach ( array(
	'https://open.spotify.com/playlist/37i9dQZF1DXcBWIGoYBM5M',
	'https://open.spotify.com/',
	'https://open.spotify.com.evil.test/episode/abc',
	'https://soundcloud.com/you/uploads',
	'https://soundcloud.com',
	'https://example.test/episode.mp3',
	'javascript:alert(1)',
) as $url ) {
	print_check( null === eh_media_audio_provider( $url ), 'not a whitelisted audio provider: ' . $url );
}

/** Embed iframe: https-only src, lazy, escaped title. */
$iframe = eh_media_embed_iframe( 'https://www.youtube.com/embed/dQw4w9WgXcQ', 'Video <Uji>' );
print_check( false !== strpos( $iframe, 'src="https://www.youtube.com/embed/dQw4w9WgXcQ"' ), 'iframe src built from parser' );
print_check( false !== strpos( $iframe, 'loading="lazy"' ) && false !== strpos( $iframe, 'referrerpolicy="strict-origin-when-cross-origin"' ) && false !== strpos( $iframe, 'allowfullscreen' ), 'iframe is lazy with referrer policy and fullscreen' );
print_check( false !== strpos( $iframe, 'title="Video &lt;Uji&gt;"' ), 'iframe title escaped' );
print_check( '' === eh_media_embed_iframe( 'http://www.youtube.com/embed/dQw4w9WgXcQ', 'x' ), 'http embed rejected' );
print_check( '' === eh_media_embed_iframe( 'javascript:alert(1)', 'x' ), 'unsafe embed rejected' );
print_check( '' === eh_media_embed_iframe( 'https://evil.test/embed', 'x' ), 'non-whitelisted https host never reaches an iframe' );
print_check( '' === eh_media_embed_iframe( 'https://www.youtube.com.evil.test/embed/x', 'x' ), 'look-alike embed host rejected' );

/** External links: new tab, noopener noreferrer, escaped, unsafe dropped. */
$link = eh_media_external_link( 'https://example.test/materi.pdf', 'Buka <Materi>' );
print_check( false !== strpos( $link, 'target="_blank"' ) && false !== strpos( $link, 'rel="noopener noreferrer"' ), 'external link is noopener noreferrer' );
print_check( false !== strpos( $link, 'Buka &lt;Materi&gt;' ), 'link label escaped' );
print_check( '' === eh_media_external_link( 'javascript:alert(1)', 'x' ), 'unsafe link dropped' );

/** Type detection and labels, including Artikel and legacy Foto. */
foreach ( array( 'video', 'infografis', 'podcast', 'pdf', 'artikel', 'foto' ) as $slug ) {
	reset_ctx( $slug );
	print_check( $slug === eh_media_type( 7 ), 'taxonomy term detected: ' . $slug );
	print_check( ucfirst( 'pdf' === $slug ? 'PDF' : $slug ) === eh_media_type_label( $slug ), 'label for ' . $slug );
}
reset_ctx( 'poster' );
print_check( 'poster' === eh_media_type( 7 ) && 'Media' === eh_media_type_label( eh_media_type( 7 ) ), 'unknown term falls back to slug + generic label' );
reset_ctx( '' );
$GLOBALS['ctx']['meta'][7]['eh_jenis_media'] = 'Artikel Lama';
print_check( 'artikel' === eh_media_type( 7 ), 'legacy eh_jenis_media meta fallback recognises artikel' );
reset_ctx( '' );
print_check( 'media' === eh_media_type( 7 ), 'no term and no meta yields generic type' );

/** Source resolution: Link Materi wins, legacy meta and attachments remain readable, unsafe values skipped. */
reset_ctx( 'video', 'https://example.test/materi.mp4' );
$GLOBALS['ctx']['meta'][7]['eh_video_url'] = 'https://legacy.test/old.mp4';
print_check( 'https://example.test/materi.mp4' === eh_media_source_url( 7, 'video' ), 'Link Materi takes priority over legacy meta' );
reset_ctx( 'video', 'javascript:alert(1)' );
$GLOBALS['ctx']['meta'][7]['eh_video_url'] = 'https://legacy.test/old.mp4';
print_check( 'https://legacy.test/old.mp4' === eh_media_source_url( 7, 'video' ), 'unsafe Link Materi falls back to legacy meta' );
reset_ctx( 'video', '' );
$GLOBALS['ctx']['meta'][7]['eh_video_url'] = 'javascript:alert(1)';
print_check( '' === eh_media_source_url( 7, 'video' ), 'unsafe legacy meta ignored' );
reset_ctx( 'pdf', '' );
$GLOBALS['ctx']['meta'][7]['eh_pdf_url'] = 'https://legacy.test/old.pdf';
print_check( 'https://legacy.test/old.pdf' === eh_media_source_url( 7, 'pdf' ), 'legacy eh_pdf_url fallback works' );
reset_ctx( 'podcast', '' );
$GLOBALS['ctx']['attachments'] = array( (object) array( 'ID' => 55 ) );
$GLOBALS['ctx']['attachment_mime'][55] = 'audio/mpeg';
$GLOBALS['ctx']['attachment_url'][55]  = 'https://example.test/wp-content/uploads/old.mp3';
print_check( 'https://example.test/wp-content/uploads/old.mp3' === eh_media_source_url( 7, 'podcast' ), 'legacy audio attachment fallback works' );
reset_ctx( 'pdf', '' );
$GLOBALS['ctx']['post'] = (object) array( 'post_content' => '<a href="https://example.test/old.pdf?download=1">PDF</a>' );
print_check( 'https://example.test/old.pdf?download=1' === eh_media_source_url( 7, 'pdf' ), 'legacy PDF link in content fallback works' );

/** Single renderer per type: never an empty player. */
reset_ctx( 'video', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' );
$out = eh_media_source_shortcode();
print_check( false !== strpos( $out, 'src="https://www.youtube.com/embed/dQw4w9WgXcQ"' ) && false !== strpos( $out, 'Tonton di YouTube' ), 'YouTube renders an embed + fallback link' );
print_check( false === strpos( $out, '<video' ), 'YouTube does not render a native video element' );

reset_ctx( 'video', 'https://cdn.example.test/materi.mp4?hd=1' );
$out = eh_media_source_shortcode();
print_check( false !== strpos( $out, 'wp-video-shortcode' ) && false !== strpos( $out, 'src="https://cdn.example.test/materi.mp4?hd=1"' ), 'direct https mp4 renders the native player' );
print_check( false === strpos( $out, '<iframe' ), 'direct file does not render an iframe' );

reset_ctx( 'video', 'https://www.facebook.com/watch/?v=123456' );
$out = eh_media_source_shortcode();
print_check( false !== strpos( $out, 'Tonton Video' ) && false === strpos( $out, '<video' ) && false === strpos( $out, '<iframe' ), 'unsupported video URL renders a button only (no empty player)' );
print_check( false !== strpos( $out, 'rel="noopener noreferrer"' ), 'video button is noopener noreferrer' );

reset_ctx( 'video', '' );
$out = eh_media_source_shortcode();
print_check( false !== strpos( $out, 'belum memiliki tautan sumber' ) && false === strpos( $out, '<video' ) && false === strpos( $out, '<iframe' ), 'video without link renders a notice, not a player' );

reset_ctx( 'pdf', 'https://example.test/materi.pdf' );
$out = eh_media_source_shortcode();
print_check( false !== strpos( $out, 'Buka Materi' ) && false === strpos( $out, 'Unduh' ) && false === strpos( $out, '<iframe' ), 'PDF renders a Buka Materi button without download wording or viewer' );
reset_ctx( 'pdf', '' );
$out = eh_media_source_shortcode();
print_check( false !== strpos( $out, 'belum memiliki tautan' ), 'PDF without link renders a notice' );

reset_ctx( 'podcast', 'https://open.spotify.com/episode/6rq6FgQbHpFqYlhD2yqQkJ' );
$out = eh_media_source_shortcode();
print_check( false !== strpos( $out, 'src="https://open.spotify.com/embed/episode/6rq6FgQbHpFqYlhD2yqQkJ"' ) && false === strpos( $out, '<audio' ), 'Spotify episode renders an embed, not an audio element' );
reset_ctx( 'podcast', 'https://cdn.example.test/episode.mp3' );
$out = eh_media_source_shortcode();
print_check( false !== strpos( $out, 'wp-audio-shortcode' ) && false === strpos( $out, '<iframe' ), 'direct mp3 renders the native audio player' );
print_check( false === strpos( $out, 'Unduh' ), 'podcast has no download wording' );
reset_ctx( 'podcast', 'https://example.test/halaman-episode' );
$out = eh_media_source_shortcode();
print_check( false !== strpos( $out, 'Dengarkan' ) && false === strpos( $out, '<audio' ) && false === strpos( $out, '<iframe' ), 'unsupported podcast URL renders Dengarkan only' );
reset_ctx( 'podcast', '' );
$out = eh_media_source_shortcode();
print_check( false !== strpos( $out, 'belum memiliki tautan sumber' ) && false === strpos( $out, '<audio' ), 'podcast without link renders a notice, not a player' );

reset_ctx( 'infografis', 'https://example.test/full.png', true );
print_check( '' === eh_media_source_shortcode(), 'infografis with thumbnail leaves rendering to the linked featured image' );
reset_ctx( 'infografis', 'https://example.test/full.png', false );
$out = eh_media_source_shortcode();
print_check( false !== strpos( $out, 'Lihat Infografis' ), 'infografis without thumbnail offers the Link Materi' );
reset_ctx( 'infografis', '', false );
$out = eh_media_source_shortcode();
print_check( false !== strpos( $out, 'belum memiliki gambar unggulan' ), 'infografis with nothing shows an explanatory notice' );

reset_ctx( 'artikel', '' );
print_check( '' === eh_media_source_shortcode(), 'artikel without link renders nothing (no empty-source notice)' );
reset_ctx( 'artikel', 'https://example.test/sumber' );
$out = eh_media_source_shortcode();
print_check( false !== strpos( $out, 'Baca sumber asli' ) && false === strpos( $out, 'belum memiliki' ), 'artikel with link offers the original source' );

reset_ctx( 'foto', 'https://example.test/foto.jpg' );
$out = eh_media_source_shortcode();
print_check( false !== strpos( $out, 'Buka Materi' ), 'legacy foto type still opens its material' );

/** Featured image: clickable for infografis, plain for other types, fallback without thumbnail. */
reset_ctx( 'infografis', 'https://example.test/full-infografis.png', true );
$out = eh_single_featured_image_shortcode();
print_check( false !== strpos( $out, 'href="https://example.test/full-infografis.png"' ) && false !== strpos( $out, 'rel="noopener noreferrer"' ) && false !== strpos( $out, 'Klik gambar untuk melihat ukuran penuh' ), 'infografis image links to Link Materi' );
reset_ctx( 'infografis', '', true );
$out = eh_single_featured_image_shortcode();
print_check( false !== strpos( $out, 'href="https://example.test/wp-content/uploads/infografis-full.png"' ), 'infografis image without Link Materi links to the full-size attachment' );
reset_ctx( 'video', 'https://example.test/materi.mp4', true );
$out = eh_single_featured_image_shortcode();
print_check( false === strpos( $out, 'eh-entry-featured-image__link' ), 'video featured image stays unlinked' );
reset_ctx( 'infografis', '', false );
$out = eh_single_featured_image_shortcode();
print_check( false !== strpos( $out, 'eh-media-card--infografis' ) && false === strpos( $out, '<img' ), 'no thumbnail renders the labelled fallback' );

/** Single media-edukasi featured image: keep real images, omit placeholder when absent. */
foreach ( array( 'video', 'pdf', 'podcast', 'infografis', 'artikel', 'foto' ) as $slug ) {
	reset_ctx( $slug, 'https://example.test/materi', false );
	$out = eh_media_featured_image_shortcode();
	print_check( '' === $out && false === strpos( $out, 'Belum ada gambar' ) && false === strpos( $out, 'eh-media-card' ), 'single media without thumbnail renders no placeholder: ' . $slug );
}
reset_ctx( 'infografis', 'https://example.test/full-infografis.png', true );
$out = eh_media_featured_image_shortcode();
print_check( false !== strpos( $out, 'href="https://example.test/full-infografis.png"' ) && false !== strpos( $out, '<img' ), 'single media infografis keeps clickable featured image when present' );
reset_ctx( 'video', 'https://example.test/materi.mp4', true );
$out = eh_media_featured_image_shortcode();
print_check( false !== strpos( $out, 'eh-entry-featured-image' ) && false !== strpos( $out, '<img' ), 'single media keeps uploaded featured image when present' );

/** Card: CTA only when a material link exists, safe link attributes, no download wording. */
reset_ctx( 'pdf', 'https://example.test/materi.pdf', true );
$GLOBALS['ctx']['post'] = new WP_Post( 7, 'media-edukasi', 'Ringkasan', 'Ringkasan' );
$GLOBALS['ctx']['meta'][99]['_wp_attachment_image_alt'] = 'Alt uji';
$out = eh_media_card( 7 );
print_check( false !== strpos( $out, 'Buka Materi' ) && false !== strpos( $out, 'rel="noopener noreferrer"' ), 'card shows Buka Materi with safe attributes' );
print_check( false === strpos( $out, 'Unduh' ), 'card has no download wording' );
print_check( false !== strpos( $out, 'Baca selengkapnya' ), 'card keeps the detail link' );
reset_ctx( 'pdf', '', true );
$out = eh_media_card( 7 );
print_check( false === strpos( $out, 'Buka Materi' ) && false !== strpos( $out, 'Baca selengkapnya' ), 'card without link only links to the detail page' );
reset_ctx( 'artikel', 'javascript:alert(1)', true );
$out = eh_media_card( 7 );
print_check( false === strpos( $out, 'Buka Materi' ) && false === strpos( $out, 'javascript:' ), 'card never renders an unsafe link' );

/** Catalog page template fallback: pattern when registered, gallery shortcode otherwise. */
$GLOBALS['ctx']['is_page_media'] = false;
print_check( 'original.php' === eh_media_catalog_page_template( 'original.php' ), 'catalog template fallback leaves other pages untouched' );
$GLOBALS['ctx']['is_page_media'] = true;
WP_Block_Patterns_Registry::$pattern = array( 'content' => '<p>PATTERN_CONTENT</p>' );
$path = eh_media_catalog_page_template( 'original.php' );
print_check( false !== strpos( $path, 'template-canvas.php' ) && false !== strpos( $GLOBALS['_wp_current_template_content'], 'PATTERN_CONTENT' ) && false !== strpos( $GLOBALS['_wp_current_template_content'], 'wp:template-part' ), 'catalog template fallback renders the registered pattern' );
WP_Block_Patterns_Registry::$pattern = null;
$path = eh_media_catalog_page_template( 'original.php' );
print_check( false !== strpos( $path, 'template-canvas.php' ) && false !== strpos( $GLOBALS['_wp_current_template_content'], '[eh_media_gallery' ), 'catalog template fallback uses the gallery shortcode when the pattern is unavailable' );

echo "PASS test-media-helpers\n";
