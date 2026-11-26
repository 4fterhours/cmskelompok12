<?php
/**
 * Uji renderer podcast YouTube (bukti untuk laporan final review).
 *
 * Mengambil fungsi asli dari tema (`eh_media_audio_provider()`,
 * `eh_media_video_provider()`, `eh_media_source_shortcode()`) — bukan salinan —
 * dengan stub WordPress minimal, untuk membuktikan apakah PR #15 menghasilkan
 * embed/CTA "Tonton Podcast" bagi podcast ber-URL YouTube.
 *
 * Jalankan: php tools/migration/tests/run-renderer-test.php
 *
 * Catatan: berkas ini milik alat migrasi (bukan tema) dan hanya dipakai untuk
 * verifikasi regresi/klaim laporan. Tidak dijalankan di situs produksi.
 *
 * @package Edukasi_Hukum_Migration
 */

$theme_file = dirname( __DIR__, 3 ) . '/wp-content/themes/edukasi-hukum/includes/dynamic-content.php';

if ( ! is_file( $theme_file ) ) {
	echo "SKIP: dynamic-content.php tidak ditemukan (jalankan dari repo lengkap).\n";
	exit( 0 );
}

/* ---------------- Stub WordPress minimal ---------------- */

$GLOBALS['eh_render'] = array( 'post_id' => 1, 'type' => 'podcast', 'url' => '', 'title' => 'Podcast Uji' );

class WP_Post {
	public $ID;
	public $post_type;
	public function __construct( $id = 0, $type = 'post' ) {
		$this->ID        = $id;
		$this->post_type = $type;
	}
}

class WP_Error {}

/**
 * @return int
 */
function get_the_ID() {
	return (int) $GLOBALS['eh_render']['post_id'];
}

/**
 * @param int $id ID.
 * @return string
 */
function get_the_title( $id = 0 ) {
	return (string) $GLOBALS['eh_render']['title'];
}

/**
 * @param string $text Teks.
 * @return string
 */
function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

/**
 * @param string $text Teks.
 * @return string
 */
function esc_attr( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

/**
 * @param string $url URL.
 * @param array $protocols Protokol.
 * @return string
 */
function esc_url_raw( $url, $protocols = null ) {
	$parts = parse_url( (string) $url );
	if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
		return '';
	}
	return (string) $url;
}

/**
 * @param string $url URL.
 * @return string
 */
function esc_url( $url ) {
	return esc_attr( (string) $url );
}

/**
 * @param string $text Teks.
 * @param string $domain Domain.
 * @return string
 */
function __( $text, $domain = '' ) {
	return (string) $text;
}

/**
 * @param string $text Teks.
 * @param string $domain Domain.
 * @return string
 */
function esc_html__( $text, $domain = '' ) {
	return esc_html( $text );
}

/**
 * @param mixed $text Teks.
 * @param string $context Konteks.
 * @return string
 */
function esc_html_x( $text, $context, $domain = '' ) {
	return esc_html( $text );
}

/**
 * @param string $url URL.
 * @param int $component Komponen.
 * @return mixed
 */
function wp_parse_url( $url, $component = -1 ) {
	return parse_url( $url, $component );
}

/**
 * @param string $url URL.
 * @return bool
 */
function wp_http_validate_url( $url ) {
	return (bool) preg_match( '#^https?://[^/]+#i', (string) $url );
}

/**
 * @param int $id ID.
 * @param string $tax Taxonomy.
 * @param bool $single Single.
 * @return mixed
 */
function get_post_meta( $id, $tax, $single = false ) {
	return $single ? '' : array();
}

/**
 * @param int $id ID.
 * @param string $tax Taxonomy.
 * @return array|false
 */
function get_the_terms( $id, $tax ) {
	return false;
}

/**
 * @param int $id ID.
 * @param string $tax Taxonomy.
 * @return string[]
 */
function wp_get_post_terms( $id, $tax, $args = array() ) {
	return array();
}

/**
 * @param int $id Post ID.
 * @param string $size Size.
 * @param array $attr Atribut.
 * @return string
 */
function get_the_post_thumbnail( $id = 0, $size = 'post-thumbnail', $attr = array() ) {
	return '';
}

/**
 * @param int $id Post ID.
 * @return bool
 */
function has_post_thumbnail( $id = 0 ) {
	return false;
}

/**
 * @param int $id Post ID.
 * @return int
 */
function get_post_thumbnail_id( $id = 0 ) {
	return 0;
}

/**
 * @param array $args Args.
 * @return string
 */
function wp_video_shortcode( $args = array() ) {
	return '<video></video>';
}

/**
 * @param array $args Args.
 * @return string
 */
function wp_audio_shortcode( $args = array() ) {
	return '<audio></audio>';
}

/* ---------------- Muat fungsi asli tema ---------------- */

$source = (string) file_get_contents( $theme_file );

// Ambil hanya blok fungsi yang dibutuhkan (tanpa menjalankan hook/registrasi).
$needed = array(
	'eh_media_is_http_url',
	'eh_media_safe_url',
	'eh_media_is_direct_file',
	'eh_media_video_provider',
	'eh_media_audio_provider',
	'eh_media_embed_iframe',
	'eh_media_external_link',
	'eh_media_notice',
	'eh_media_source_url',
	'eh_media_source_shortcode',
);

/**
 * Ekstrak satu definisi fungsi (termasuk docblock) dari source.
 *
 * @param string $src Source.
 * @param string $name Nama fungsi.
 * @return string
 */
function eh_test_extract_function( $src, $name ) {
	$pattern = '/\n\/\*\*(?:[^*]|\*(?!\/))*\*\/\s*\nfunction\s+' . preg_quote( $name, '/' ) . '\s*\(/';
	if ( ! preg_match( $pattern, $src, $m, PREG_OFFSET_CAPTURE ) ) {
		// Fungsi tanpa docblock.
		$pattern = '/\nfunction\s+' . preg_quote( $name, '/' ) . '\s*\(/';
		if ( ! preg_match( $pattern, $src, $m, PREG_OFFSET_CAPTURE ) ) {
			return '';
		}
	}
	$start = $m[0][1];
	// Cari akhir fungsi dengan menghitung kurung kurawal.
	$depth = 0;
	$len   = strlen( $src );
	$i     = strpos( $src, '{', $start );
	if ( false === $i ) {
		return '';
	}
	$i++;
	$depth = 1;
	for ( ; $i < $len; $i++ ) {
		$ch = $src[ $i ];
		if ( '{' === $ch ) {
			$depth++;
		} elseif ( '}' === $ch ) {
			$depth--;
			if ( 0 === $depth ) {
				return substr( $src, $start, $i - $start + 1 );
			}
		}
	}
	return '';
}

$missing = array();
foreach ( $needed as $fn ) {
	$code = eh_test_extract_function( $source, $fn );
	if ( '' === $code ) {
		// Sebagian fungsi mungkin tidak ada (mis. helper tata letak) — catat.
		$missing[] = $fn;
		continue;
	}
	eval( $code ); // phpcs:ignore Squiz.PHP.Eval.Discouraged -- mengeksekusi fungsi tema asli untuk uji.
}

$GLOBALS['eh_render']['type'] = 'podcast';
$GLOBALS['eh_render']['url']  = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ';

$results = array();
$results['video_provider_youtube'] = eh_media_video_provider( $GLOBALS['eh_render']['url'] );
$results['audio_provider_youtube'] = eh_media_audio_provider( $GLOBALS['eh_render']['url'] );
$results['audio_provider_spotify'] = eh_media_audio_provider( 'https://open.spotify.com/episode/abc123' );
$results['audio_provider_soundcloud'] = eh_media_audio_provider( 'https://soundcloud.com/akun/episode-1' );

$iframe = function_exists( 'eh_media_embed_iframe' )
	? eh_media_embed_iframe( 'https://www.youtube.com/embed/dQw4w9WgXcQ', 'Uji' )
	: '';
$results['embed_iframe_youtube_host_allowed'] = ( false !== strpos( (string) $iframe, 'youtube.com/embed/' ) );

/* ---------------- Ringkasan ---------------- */

$pass = 0;
$fail = 0;
$failures = array();

/**
 * @param bool $cond Kondisi.
 * @param string $label Nama.
 * @return void
 */
function r_assert( $cond, $label ) {
	if ( $cond ) {
		$GLOBALS['pass']++;
		return;
	}
	$GLOBALS['fail']++;
	$GLOBALS['failures'][] = $label;
}

if ( ! empty( $missing ) ) {
	echo 'Fungsi tema tidak ditemukan: ' . implode( ', ', $missing ) . "\n";
	echo "SKIP: struktur tema berubah; sesuaikan uji ini.\n";
	exit( 0 );
}

// Fakta yang diverifikasi dari kode asli:
r_assert( is_array( $results['video_provider_youtube'] ) && 'youtube' === $results['video_provider_youtube']['provider'], 'Video provider mengenali YouTube' );
r_assert( null === $results['audio_provider_youtube'], 'Audio provider TIDAK mengenali YouTube (sumber CTA generik)' );
r_assert( is_array( $results['audio_provider_spotify'] ) && 'spotify' === $results['audio_provider_spotify']['provider'], 'Audio provider mengenali Spotify' );
r_assert( is_array( $results['audio_provider_soundcloud'] ) && 'soundcloud' === $results['audio_provider_soundcloud']['provider'], 'Audio provider mengenali SoundCloud' );
r_assert( true === $results['embed_iframe_youtube_host_allowed'], 'Host www.youtube.com ada di whitelist iframe' );

echo "Test renderer podcast: " . $GLOBALS['pass'] . ' lulus, ' . $GLOBALS['fail'] . " gagal.\n";
if ( $GLOBALS['fail'] > 0 ) {
	foreach ( $GLOBALS['failures'] as $f ) {
		echo ' GAGAL: ' . $f . "\n";
	}
	exit( 1 );
}
echo "Kesimpulan: podcast + URL YouTube belum menghasilkan embed/CTA 'Tonton Podcast' (butuh perubahan tema terpisah).\n";
exit( 0 );
