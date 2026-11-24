<?php
/**
 * Default terms for the existing taxonomies used by public filters.
 *
 * No CPT or taxonomy is created here. This only makes sure the filter UI has
 * stable terms to link to; editors can rename, reorder, or add more terms in
 * the Dashboard without changing the theme.
 *
 * @package Edukasi_Hukum_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default term map for the existing taxonomies.
 *
 * @return array
 */
function eh_core_default_terms() {
	return array(
		'jenis_media'  => array(
			'video'       => _x( 'Video', 'Default jenis media term', 'edukasi-hukum-core' ),
			'infografis'  => _x( 'Infografis', 'Default jenis media term', 'edukasi-hukum-core' ),
			'podcast'     => _x( 'Podcast', 'Default jenis media term', 'edukasi-hukum-core' ),
			'pdf'         => _x( 'PDF', 'Default jenis media term', 'edukasi-hukum-core' ),
			'foto'        => _x( 'Foto', 'Default jenis media term', 'edukasi-hukum-core' ),
			'artikel'     => _x( 'Artikel', 'Default jenis media term', 'edukasi-hukum-core' ),
		),
		'status_kasus' => array(
			'putusan'     => _x( 'Putusan', 'Default status kasus term', 'edukasi-hukum-core' ),
			'banding'     => _x( 'Banding', 'Default status kasus term', 'edukasi-hukum-core' ),
			'kasasi'      => _x( 'Kasasi', 'Default status kasus term', 'edukasi-hukum-core' ),
		),
		'bidang_hukum' => array(
			'pidana'             => _x( 'Pidana', 'Default bidang hukum term', 'edukasi-hukum-core' ),
			'perdata'            => _x( 'Perdata', 'Default bidang hukum term', 'edukasi-hukum-core' ),
			'ite'                => _x( 'ITE', 'Default bidang hukum term', 'edukasi-hukum-core' ),
			'konsumen'           => _x( 'Konsumen', 'Default bidang hukum term', 'edukasi-hukum-core' ),
			'ketenagakerjaan'    => _x( 'Ketenagakerjaan', 'Default bidang hukum term', 'edukasi-hukum-core' ),
		),
	);
}

/**
 * Create missing default terms without touching existing terms or content.
 *
 * @return void
 */
function eh_core_ensure_default_terms() {
	if ( ! taxonomy_exists( 'jenis_media' ) ) {
		return;
	}
	foreach ( eh_core_default_terms() as $taxonomy => $terms ) {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			continue;
		}
		foreach ( $terms as $slug => $name ) {
			if ( ! term_exists( $slug, $taxonomy ) ) {
				wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
			}
		}
	}
	update_option( 'eh_core_terms_version', EH_CORE_VERSION, false );
}

/**
 * Seed defaults once per plugin version.
 *
 * @return void
 */
function eh_core_maybe_seed_terms() {
	if ( get_option( 'eh_core_terms_version' ) === EH_CORE_VERSION ) {
		return;
	}
	eh_core_ensure_default_terms();
}
add_action( 'init', 'eh_core_maybe_seed_terms', 11 );
