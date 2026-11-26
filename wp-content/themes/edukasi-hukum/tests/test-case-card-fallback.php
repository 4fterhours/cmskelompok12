<?php
/**
 * Isolated tests for the Bedah Kasus card media/fallback renderer.
 *
 * WordPress APIs are stubbed. Run:
 *   php wp-content/themes/edukasi-hukum/tests/test-case-card-fallback.php
 *
 * @package Edukasi_Hukum
 */

define( 'ABSPATH', __DIR__ );
define( 'WPINC', 'wp-includes' );

$GLOBALS['ctx'] = array(
	'post'       => null,
	'title'      => '',
	'thumbnail'  => 0,
	'terms'      => array(),
	'image_html' => null,
	'date'       => '12 November 2026',
);

function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function __( $text, $domain = '' ) { return $text; }
function esc_html__( $text, $domain = '' ) { return htmlspecialchars( $text, ENT_QUOTES ); }
function esc_html_e( $text, $domain = '' ) { echo esc_html__( $text, $domain ); }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES ); }
function esc_attr( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES ); }
function esc_url( $url, $protocols = null ) {
	$url = (string) $url;
	if ( preg_match( '/^([a-z][a-z0-9+.\-]*):/i', $url, $m ) && is_array( $protocols ) && ! in_array( strtolower( $m[1] ), $protocols, true ) ) {
		return '';
	}
	return htmlspecialchars( preg_replace( '/[^a-z0-9\-._~:\/?#\[\]@!$&\'()*+,;=%]+/i', '', $url ), ENT_QUOTES );
}
function sanitize_title( $title ) { return trim( preg_replace( '/[^a-z0-9\-]+/', '-', strtolower( (string) $title ) ), '-' ); }
function is_wp_error( $thing ) { return false; }
function get_post( $id ) { return $GLOBALS['ctx']['post']; }
function get_the_title( $id = 0 ) { return $GLOBALS['ctx']['title']; }
function get_permalink( $post = 0 ) { return 'https://example.test/kasus/uji/'; }
function get_post_thumbnail_id( $id = 0 ) { return (int) $GLOBALS['ctx']['thumbnail']; }
function get_the_terms( $id, $taxonomy ) {
	if ( 'bidang_hukum' !== $taxonomy ) {
		return array();
	}
	return $GLOBALS['ctx']['terms'];
}
function get_the_date( $format = '', $post = null ) { return $GLOBALS['ctx']['date']; }
function get_the_excerpt( $post ) { return 'Ringkasan kasus uji.'; }
function wp_strip_all_tags( $text, $remove = false ) { return strip_tags( $text ); }
function strip_shortcodes( $text ) { return $text; }
function wp_trim_words( $text, $length = 55, $more = null ) { return $text; }
function get_queried_object() { return null; }
function home_url( $path = '' ) { return 'https://example.test' . $path; }
function add_query_arg( $args, $url = '' ) {
	if ( empty( $args ) ) {
		return $url;
	}
	return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . http_build_query( $args );
}
function wp_get_attachment_image( $attachment_id, $size = 'thumbnail', $icon = false, $attr = array() ) {
	if ( '' === $GLOBALS['ctx']['image_html'] ) {
		return '';
	}
	$class   = isset( $attr['class'] ) ? $attr['class'] : '';
	$loading = isset( $attr['loading'] ) ? $attr['loading'] : 'lazy';
	return '<img src="https://example.test/uploads/featured-' . (int) $attachment_id . '.jpg" class="' . esc_attr( $class ) . '" alt="Foto kasus" loading="' . esc_attr( $loading ) . '" decoding="async" />';
}
function print_check( $condition, $message ) {
	global $checks;
	++$checks;
	if ( ! $condition ) {
		throw new Exception( 'FAIL: ' . $message );
	}
}

class WP_Post {
	public $ID;
	public $post_type;
	public $post_content;
	public $post_excerpt;
	public function __construct( $id, $type = 'kasus', $content = '', $excerpt = '' ) {
		$this->ID           = $id;
		$this->post_type    = $type;
		$this->post_content = $content;
		$this->post_excerpt = $excerpt;
	}
}

require dirname( __DIR__ ) . '/includes/dynamic-content.php';

/**
 * Reset the fixture for one case card.
 *
 * @param string|null $slug       bidang_hukum slug.
 * @param string|null $name       bidang_hukum display name.
 * @param int         $thumbnail  Featured image attachment ID.
 * @param string|null $image_html Override wp_get_attachment_image(); '' simulates a missing file.
 */
function set_case( $slug = null, $name = null, $thumbnail = 0, $image_html = null ) {
	$GLOBALS['ctx']['post']       = new WP_Post( 47, 'kasus', 'Ringkasan <kasus> uji.' );
	$GLOBALS['ctx']['title']      = 'Analisis <Kasus> Uji';
	$GLOBALS['ctx']['thumbnail']  = (int) $thumbnail;
	$GLOBALS['ctx']['image_html'] = $image_html;
	$GLOBALS['ctx']['terms']      = null === $slug
		? array()
		: array( (object) array( 'slug' => $slug, 'name' => null === $name ? ucfirst( $slug ) : $name ) );
}

$checks = 0;

/** 1. Featured image tetap dipakai apa adanya; tidak ada fallback. */
set_case( 'pidana', 'Pidana', 55 );
$out = eh_bk_card( 47, true );
print_check( false !== strpos( $out, 'eh-bk-card--featured' ), 'featured card keeps its modifier class' );
print_check( false !== strpos( $out, 'class="eh-bk-card__image"' ), 'existing featured image renders the media image class' );
print_check( false !== strpos( $out, 'featured-55.jpg' ), 'existing featured image URL is preserved' );
print_check( false === strpos( $out, 'eh-bk-card__placeholder' ), 'card with featured image has no fallback' );
print_check( substr_count( $out, 'href="https://example.test/kasus/uji/"' ) >= 1, 'permalink stays the card link' );
print_check( false !== strpos( $out, 'Analisis &lt;Kasus&gt; Uji' ), 'title is escaped, not rewritten' );

/** 2. Setiap bidang hukum punya varian visual sendiri + label yang terbaca. */
$variants = array(
	'pidana'          => 'Pidana',
	'perdata'         => 'Perdata',
	'ite'             => 'ITE',
	'konsumen'        => 'Konsumen',
	'ketenagakerjaan' => 'Ketenagakerjaan',
);
foreach ( $variants as $slug => $label ) {
	set_case( $slug, $label );
	$out = eh_bk_card( 47 );
	print_check( false !== strpos( $out, 'eh-bk-card__placeholder--' . $slug ), 'fallback variant class for ' . $slug );
	print_check( false !== strpos( $out, '<span class="eh-bk-card__placeholder-field">' . $label . '</span>' ), 'fallback shows the bidang label for ' . $slug );
	print_check( false !== strpos( $out, '<span class="eh-bk-card__placeholder-kicker">Bidang hukum</span>' ), 'fallback kicker for ' . $slug );
	print_check( false !== strpos( $out, '<span class="eh-bk-card__placeholder-seal">EH</span>' ), 'fallback keeps the EH seal for ' . $slug );
	print_check( false !== strpos( $out, 'aria-hidden="true"' ), 'fallback stays decorative for ' . $slug );
	print_check( false === strpos( $out, '<img' ), 'fallback renders no image tag for ' . $slug );
	print_check( false === strpos( $out, 'src=""' ), 'fallback has no empty image source for ' . $slug );
	print_check( false === strpos( $out, 'style=' ), 'fallback uses CSS classes, not inline styles, for ' . $slug );
	print_check( 1 === substr_count( $out, 'eh-bk-card__media' ), 'single media box for ' . $slug );
}

/** 3. Tanpa bidang hukum: varian netral, tanpa mengarang kategori. */
set_case( null );
$out = eh_bk_card( 47 );
print_check( false !== strpos( $out, 'eh-bk-card__placeholder--umum' ), 'card without a bidang uses the neutral variant' );
print_check( false !== strpos( $out, '<span class="eh-bk-card__placeholder-field">Bedah Kasus</span>' ), 'neutral fallback label is generic' );
print_check( false !== strpos( $out, '<span class="eh-bk-card__placeholder-kicker">Edukasi Hukum</span>' ), 'neutral fallback kicker is brand level' );
print_check( false === strpos( $out, 'Belum ada gambar' ), 'fallback never reads like a broken image' );

/** 4. Bidang di luar lima default tetap aman dan tidak menebak varian. */
set_case( 'pajak', 'Pajak' );
$out   = eh_bk_card( 47 );
$media = substr( $out, 0, strpos( $out, '</a>' ) + 4 );
print_check( false !== strpos( $out, 'eh-bk-card__placeholder--umum' ), 'unknown bidang falls back to the neutral variant' );
print_check( false === strpos( $media, 'Pajak' ), 'unknown bidang is not echoed into the fallback' );

/** 5. Attachment yang tidak bisa dirender tidak menghasilkan kotak rusak. */
set_case( 'ite', 'ITE', 55, '' );
$out = eh_bk_card( 47 );
print_check( false !== strpos( $out, 'eh-bk-card__placeholder--ite' ), 'unrenderable attachment falls back to the variant' );
print_check( false === strpos( $out, '<img' ), 'unrenderable attachment renders no broken image' );

/** 6. Nama term di-escape; slug asing tidak bisa menyuntik class/atribut. */
set_case( 'pidana', 'Pidana <script>alert(1)</script>' );
$out = eh_bk_card( 47 );
print_check( false !== strpos( $out, '&lt;script&gt;alert(1)&lt;/script&gt;' ), 'term name is escaped in the fallback' );
print_check( false === strpos( $out, '<script>' ), 'term name cannot inject markup' );

set_case( 'pidana" onmouseover="x', 'Pidana' );
$out = eh_bk_card( 47 );
print_check( false === strpos( $out, ' onmouseover="' ) && false === strpos( $out, '" onmouseover=' ), 'term slug cannot inject attributes' );
print_check( false !== strpos( $out, 'eh-bk-card__placeholder--umum' ), 'non-whitelisted slug cannot set a variant class' );

/** 7. Kartu sorotan dan kartu biasa memakai struktur media yang sama. */
set_case( 'konsumen', 'Konsumen' );
$normal   = eh_bk_card( 47 );
$featured = eh_bk_card( 47, true );
print_check( false !== strpos( $normal, 'eh-bk-card__placeholder--konsumen' ) && false !== strpos( $featured, 'eh-bk-card__placeholder--konsumen' ), 'featured and normal cards share the same fallback variant' );
print_check( false !== strpos( $normal, 'eh-bk-card__media' ) && false !== strpos( $featured, 'eh-bk-card__media' ), 'featured and normal cards share the same media box' );

/** 8. Kontrak CSS: rasio dan lapisan media konsisten, tanpa aturan lama 240px. */
$css = file_get_contents( dirname( __DIR__ ) . '/assets/css/eh-bedah-kasus.css' );
print_check( false !== strpos( $css, 'aspect-ratio: 16 / 9' ), 'normal card media keeps a fixed 16:9 ratio' );
print_check( false !== strpos( $css, '.eh-bk-card__placeholder {' ) && false !== strpos( $css, 'position: absolute' ), 'fallback fills the same absolute media box' );
print_check( 1 === preg_match( '/\.eh-bk-card__image,\s*\n\.eh-bk-archive \.eh-bk-card__placeholder \{[^}]*position: absolute;[^}]*inset: 0;/s', $css ), 'image and fallback share the absolute inset box' );
print_check( false !== strpos( $css, 'object-fit: cover' ), 'real images are cropped, never distorted' );
print_check( false === strpos( $css, 'min-height: 240px' ), 'legacy 240px placeholder minimum is gone' );
print_check( false !== strpos( $css, 'overflow: hidden' ), 'media clips overflow' );
print_check( 1 === preg_match( '/\.eh-bk-archive \.eh-bk-card__placeholder \{[^}]*box-sizing: border-box;/s', $css ), 'fallback uses border-box so padding cannot push the copy past the media box' );
print_check( false === strpos( $css, '-webkit-line-clamp' ), 'bidang labels are never truncated with a line clamp' );
print_check( 1 === preg_match( '/\.eh-bk-card__placeholder-field \{[^}]*line-height: 1\.3;/s', $css ), 'field line-height protects descenders from clipping' );
print_check( 1 === preg_match( '/\.eh-bk-card__placeholder \{[^}]*padding:[^;]*clamp\(24px, 7\.5%, 32px\);/s', $css ), 'normal fallback keeps a safe bottom inset' );
print_check( 1 === preg_match( '/\.eh-bk-card--featured \.eh-bk-card__placeholder \{[^}]*padding-bottom: clamp\(36px, 10%, 52px\);/s', $css ), 'featured fallback raises the copy block from the bottom edge' );
print_check( 1 === preg_match( '/\.eh-bk-card__placeholder::before \{[^}]*top: -40%;[^}]*right: -18%;/s', $css ), 'decorative ring stays in the top-right corner' );
print_check( false === strpos( $css, 'bottom: -34%' ), 'decorative ring no longer sits behind the copy' );
foreach ( array_keys( $variants ) as $slug ) {
	print_check( false !== strpos( $css, '.eh-bk-card__placeholder--' . $slug ), 'CSS defines the ' . $slug . ' variant' );
}
print_check( false !== strpos( $css, '.eh-bk-card__placeholder--umum' ), 'CSS defines the neutral variant' );

echo 'PASS test-case-card-fallback (' . $checks . " checks)\n";
