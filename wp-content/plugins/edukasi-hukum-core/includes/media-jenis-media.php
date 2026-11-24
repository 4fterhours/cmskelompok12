<?php
/**
 * Jenis Media sebagai pilihan tunggal di editor blok.
 *
 * Taxonomy `jenis_media` tetap non-hierarkis dan registrasinya tidak berubah
 * (term, slug, relasi konten, REST, dan filter front-end tetap). Editor blok
 * memakai panel radio "Jenis Media" (skrip kecil tanpa build step) yang
 * menulis ke atribut `jenis_media` yang sudah ada; panel tag bawaan
 * disembunyikan. Aturan satu jenis per konten ditegakkan di server melalui
 * `set_object_terms`, sehingga berlaku untuk editor blok, REST, classic editor,
 * maupun import.
 *
 * @package Edukasi_Hukum_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Canonical order of the media types (also the order shown in the picker).
 *
 * @return string[] Term slugs.
 */
function eh_core_jenis_media_priority() {
	return array( 'video', 'pdf', 'infografis', 'artikel', 'podcast', 'foto' );
}

/**
 * Terms for the editor picker: the canonical types first, then any extra terms.
 *
 * @return WP_Term[]
 */
function eh_core_jenis_media_options() {
	$terms = get_terms(
		array(
			'taxonomy'   => 'jenis_media',
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);
	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return array();
	}
	$by_slug = array();
	foreach ( $terms as $term ) {
		$by_slug[ $term->slug ] = $term;
	}
	$ordered = array();
	foreach ( eh_core_jenis_media_priority() as $slug ) {
		if ( isset( $by_slug[ $slug ] ) ) {
			$ordered[] = $by_slug[ $slug ];
			unset( $by_slug[ $slug ] );
		}
	}
	foreach ( $by_slug as $term ) {
		$ordered[] = $term;
	}
	return $ordered;
}

/**
 * Pick the single term to keep when more than one is assigned.
 *
 * A term added in the current request wins (switching Video → PDF keeps PDF).
 * Otherwise the same priority the front-end renderer uses decides, so legacy
 * multi-term content keeps the type it already displays.
 *
 * @param int[] $current    Current term IDs.
 * @param int[] $old_tt_ids term_taxonomy IDs assigned before this update.
 * @return int Term ID, or 0 when nothing can be kept.
 */
function eh_core_pick_single_jenis_media( $current, $old_tt_ids = array() ) {
	$current = array_values( array_filter( array_map( 'intval', (array) $current ) ) );
	if ( empty( $current ) ) {
		return 0;
	}
	$old_tt_ids = array_map( 'intval', (array) $old_tt_ids );
	$new        = array();
	foreach ( $current as $term_id ) {
		$term = get_term( $term_id, 'jenis_media' );
		if ( $term && ! is_wp_error( $term ) && ! in_array( (int) $term->term_taxonomy_id, $old_tt_ids, true ) ) {
			$new[] = (int) $term_id;
		}
	}
	$candidates = $new ? $new : $current;
	$priority   = eh_core_jenis_media_priority();
	$ranked     = array();
	foreach ( $candidates as $term_id ) {
		$term = get_term( $term_id, 'jenis_media' );
		if ( ! $term || is_wp_error( $term ) ) {
			continue;
		}
		$rank     = array_search( $term->slug, $priority, true );
		$ranked[] = array(
			'id'   => (int) $term_id,
			'rank' => false === $rank ? count( $priority ) : (int) $rank,
			'name' => $term->name,
		);
	}
	if ( empty( $ranked ) ) {
		return 0;
	}
	usort(
		$ranked,
		static function ( $a, $b ) {
			if ( $a['rank'] === $b['rank'] ) {
				return strcmp( $a['name'], $b['name'] );
			}
			return $a['rank'] - $b['rank'];
		}
	);
	return $ranked[0]['id'];
}

/**
 * Enforce a single jenis_media term on every media-edukasi post.
 *
 * @param int    $object_id  Object ID.
 * @param array  $terms      Terms passed to wp_set_object_terms().
 * @param array  $tt_ids     term_taxonomy IDs after the update.
 * @param string $taxonomy   Taxonomy name.
 * @param bool   $append     Whether the call appended terms.
 * @param array  $old_tt_ids term_taxonomy IDs before the update.
 * @return void
 */
function eh_core_enforce_single_jenis_media( $object_id, $terms, $tt_ids, $taxonomy, $append, $old_tt_ids ) {
	if ( 'jenis_media' !== $taxonomy || empty( $object_id ) ) {
		return;
	}
	$post = get_post( $object_id );
	if ( ! $post instanceof WP_Post || 'media-edukasi' !== $post->post_type ) {
		return;
	}
	$current = wp_get_object_terms(
		$object_id,
		'jenis_media',
		array( 'fields' => 'ids', 'orderby' => 'name', 'order' => 'ASC' )
	);
	if ( is_wp_error( $current ) || count( $current ) <= 1 ) {
		return;
	}
	static $guard = array();
	if ( isset( $guard[ $object_id ] ) ) {
		return;
	}
	$guard[ $object_id ] = true;
	$keep                = eh_core_pick_single_jenis_media( $current, $old_tt_ids );
	if ( $keep ) {
		wp_set_object_terms( $object_id, array( $keep ), 'jenis_media' );
	}
	unset( $guard[ $object_id ] );
}
add_action( 'set_object_terms', 'eh_core_enforce_single_jenis_media', 10, 6 );

/**
 * Register the editor picker script (plain JS, no build step).
 *
 * @return void
 */
function eh_core_register_jenis_media_editor_script() {
	if ( ! defined( 'EH_CORE_FILE' ) ) {
		return;
	}
	wp_register_script(
		'eh-media-jenis-media',
		plugins_url( 'assets/js/media-jenis-media.js', EH_CORE_FILE ),
		array( 'wp-plugins', 'wp-edit-post', 'wp-editor', 'wp-components', 'wp-data', 'wp-element', 'wp-i18n' ),
		EH_CORE_VERSION,
		true
	);
}
add_action( 'init', 'eh_core_register_jenis_media_editor_script' );

/**
 * Enqueue the picker only in the Media Edukasi block editor.
 *
 * @return void
 */
function eh_core_enqueue_jenis_media_editor_script() {
	if ( ! function_exists( 'get_current_screen' ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || empty( $screen->post_type ) || 'media-edukasi' !== $screen->post_type || ! $screen->is_block_editor() ) {
		return;
	}
	wp_enqueue_script( 'eh-media-jenis-media' );
	wp_localize_script(
		'eh-media-jenis-media',
		'ehMediaJenisMedia',
		array(
			'restBase' => 'jenis_media',
			'terms'    => array_values(
				array_map(
					static function ( $term ) {
						return array(
							'id'   => (int) $term->term_id,
							'name' => $term->name,
							'slug' => $term->slug,
						);
					},
					eh_core_jenis_media_options()
				)
			),
		)
	);
}
add_action( 'enqueue_block_editor_assets', 'eh_core_enqueue_jenis_media_editor_script' );
