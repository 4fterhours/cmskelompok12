<?php
/**
 * Registrasi taxonomy Topik.
 *
 * @package Edukasi_Hukum_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the hierarchical "topik" taxonomy for posts.
 *
 * @return void
 */
function eh_core_register_topik() {
	register_taxonomy(
		'topik',
		array( 'post' ),
		array(
			'labels'            => array(
				'name'                       => __( 'Topik', 'edukasi-hukum-core' ),
				'singular_name'              => __( 'Topik', 'edukasi-hukum-core' ),
				'menu_name'                  => __( 'Topik', 'edukasi-hukum-core' ),
				'all_items'                  => __( 'Semua Topik', 'edukasi-hukum-core' ),
				'edit_item'                  => __( 'Edit Topik', 'edukasi-hukum-core' ),
				'view_item'                  => __( 'Lihat Topik', 'edukasi-hukum-core' ),
				'update_item'                => __( 'Perbarui Topik', 'edukasi-hukum-core' ),
				'add_new_item'               => __( 'Tambah Topik Baru', 'edukasi-hukum-core' ),
				'new_item_name'              => __( 'Nama Topik Baru', 'edukasi-hukum-core' ),
				'parent_item'                => __( 'Topik Induk', 'edukasi-hukum-core' ),
				'parent_item_colon'          => __( 'Topik Induk:', 'edukasi-hukum-core' ),
				'search_items'               => __( 'Cari Topik', 'edukasi-hukum-core' ),
				'not_found'                  => __( 'Topik tidak ditemukan.', 'edukasi-hukum-core' ),
				'back_to_items'              => __( 'Kembali ke Topik', 'edukasi-hukum-core' ),
				'no_terms'                   => __( 'Tanpa topik', 'edukasi-hukum-core' ),
				'items_list_navigation'      => __( 'Navigasi daftar topik', 'edukasi-hukum-core' ),
				'items_list'                 => __( 'Daftar topik', 'edukasi-hukum-core' ),
				'most_used'                  => __( 'Paling Sering Digunakan', 'edukasi-hukum-core' ),
				'popular_items'              => __( 'Topik Populer', 'edukasi-hukum-core' ),
				'separate_items_with_commas' => __( 'Pisahkan topik dengan koma', 'edukasi-hukum-core' ),
				'add_or_remove_items'        => __( 'Tambah atau hapus topik', 'edukasi-hukum-core' ),
				'choose_from_most_used'      => __( 'Pilih dari topik yang paling sering digunakan', 'edukasi-hukum-core' ),
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array(
				'with_front' => false,
					'slug'       => 'topik',
			),
		)
	);
}
add_action( 'init', 'eh_core_register_topik' );
