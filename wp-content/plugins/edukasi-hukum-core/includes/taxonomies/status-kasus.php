<?php
/**
 * Registrasi taxonomy Status Kasus.
 *
 * @package Edukasi_Hukum_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the non-hierarchical "status_kasus" taxonomy.
 *
 * @return void
 */
function eh_core_register_status_kasus() {
	register_taxonomy(
		'status_kasus',
		array( 'kasus' ),
		array(
			'labels'            => array(
				'name'                       => __( 'Status Kasus', 'edukasi-hukum-core' ),
				'singular_name'              => __( 'Status Kasus', 'edukasi-hukum-core' ),
				'menu_name'                  => __( 'Status Kasus', 'edukasi-hukum-core' ),
				'all_items'                  => __( 'Semua Status Kasus', 'edukasi-hukum-core' ),
				'edit_item'                  => __( 'Edit Status Kasus', 'edukasi-hukum-core' ),
				'view_item'                  => __( 'Lihat Status Kasus', 'edukasi-hukum-core' ),
				'update_item'                => __( 'Perbarui Status Kasus', 'edukasi-hukum-core' ),
				'add_new_item'               => __( 'Tambah Status Kasus Baru', 'edukasi-hukum-core' ),
				'new_item_name'              => __( 'Nama Status Kasus Baru', 'edukasi-hukum-core' ),
				'search_items'               => __( 'Cari Status Kasus', 'edukasi-hukum-core' ),
				'not_found'                  => __( 'Status kasus tidak ditemukan.', 'edukasi-hukum-core' ),
				'back_to_items'              => __( 'Kembali ke Status Kasus', 'edukasi-hukum-core' ),
				'no_terms'                   => __( 'Tanpa status kasus', 'edukasi-hukum-core' ),
				'items_list_navigation'      => __( 'Navigasi daftar status kasus', 'edukasi-hukum-core' ),
				'items_list'                 => __( 'Daftar status kasus', 'edukasi-hukum-core' ),
				'most_used'                  => __( 'Paling Sering Digunakan', 'edukasi-hukum-core' ),
				'popular_items'              => __( 'Status Kasus Populer', 'edukasi-hukum-core' ),
				'separate_items_with_commas' => __( 'Pisahkan status kasus dengan koma', 'edukasi-hukum-core' ),
				'add_or_remove_items'        => __( 'Tambah atau hapus status kasus', 'edukasi-hukum-core' ),
				'choose_from_most_used'      => __( 'Pilih dari status kasus yang paling sering digunakan', 'edukasi-hukum-core' ),
			),
			'public'            => true,
			'hierarchical'      => false,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array(
				'with_front' => false,
					'slug'       => 'status-kasus',
			),
		)
	);
}
add_action( 'init', 'eh_core_register_status_kasus' );
