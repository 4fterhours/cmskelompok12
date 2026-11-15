<?php
/**
 * Registrasi taxonomy Bidang Hukum.
 *
 * @package Edukasi_Hukum_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the hierarchical "bidang_hukum" taxonomy.
 *
 * @return void
 */
function eh_core_register_bidang_hukum() {
	register_taxonomy(
		'bidang_hukum',
		array( 'kasus', 'post', 'usulan-kasus' ),
		array(
			'labels'            => array(
				'name'                       => __( 'Bidang Hukum', 'edukasi-hukum-core' ),
				'singular_name'              => __( 'Bidang Hukum', 'edukasi-hukum-core' ),
				'menu_name'                  => __( 'Bidang Hukum', 'edukasi-hukum-core' ),
				'all_items'                  => __( 'Semua Bidang Hukum', 'edukasi-hukum-core' ),
				'edit_item'                  => __( 'Edit Bidang Hukum', 'edukasi-hukum-core' ),
				'view_item'                  => __( 'Lihat Bidang Hukum', 'edukasi-hukum-core' ),
				'update_item'                => __( 'Perbarui Bidang Hukum', 'edukasi-hukum-core' ),
				'add_new_item'               => __( 'Tambah Bidang Hukum Baru', 'edukasi-hukum-core' ),
				'new_item_name'              => __( 'Nama Bidang Hukum Baru', 'edukasi-hukum-core' ),
				'parent_item'                => __( 'Bidang Hukum Induk', 'edukasi-hukum-core' ),
				'parent_item_colon'          => __( 'Bidang Hukum Induk:', 'edukasi-hukum-core' ),
				'search_items'               => __( 'Cari Bidang Hukum', 'edukasi-hukum-core' ),
				'not_found'                  => __( 'Bidang hukum tidak ditemukan.', 'edukasi-hukum-core' ),
				'back_to_items'              => __( 'Kembali ke Bidang Hukum', 'edukasi-hukum-core' ),
				'no_terms'                   => __( 'Tanpa bidang hukum', 'edukasi-hukum-core' ),
				'items_list_navigation'      => __( 'Navigasi daftar bidang hukum', 'edukasi-hukum-core' ),
				'items_list'                 => __( 'Daftar bidang hukum', 'edukasi-hukum-core' ),
				'most_used'                  => __( 'Paling Sering Digunakan', 'edukasi-hukum-core' ),
				'popular_items'              => __( 'Bidang Hukum Populer', 'edukasi-hukum-core' ),
				'separate_items_with_commas' => __( 'Pisahkan bidang hukum dengan koma', 'edukasi-hukum-core' ),
				'add_or_remove_items'        => __( 'Tambah atau hapus bidang hukum', 'edukasi-hukum-core' ),
				'choose_from_most_used'      => __( 'Pilih dari bidang hukum yang paling sering digunakan', 'edukasi-hukum-core' ),
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'update_count_callback' => 'eh_core_count_public_bidang_hukum',
			'show_in_nav_menus' => true,
			'rewrite'           => array(
				'slug'       => 'bidang-hukum',
				'with_front' => false,
			),
		)
	);
}
add_action( 'init', 'eh_core_register_bidang_hukum' );

/**
 * Count only published public content, never published private submissions.
 *
 * @param int[]       $terms Term taxonomy IDs.
 * @param WP_Taxonomy $taxonomy Taxonomy object.
 * @return void
 */
function eh_core_count_public_bidang_hukum( $terms, $taxonomy ) {
	$public_taxonomy = clone $taxonomy;
	$public_taxonomy->object_type = array( 'kasus', 'post' );
	_update_post_term_count( $terms, $public_taxonomy );
}
