<?php
/**
 * Registrasi taxonomy Jenis Media.
 *
 * @package Edukasi_Hukum_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the non-hierarchical "jenis_media" taxonomy.
 *
 * @return void
 */
function eh_core_register_jenis_media() {
	register_taxonomy(
		'jenis_media',
		array( 'media-edukasi' ),
		array(
			'labels'            => array(
				'name'                       => __( 'Jenis Media', 'edukasi-hukum-core' ),
				'singular_name'              => __( 'Jenis Media', 'edukasi-hukum-core' ),
				'menu_name'                  => __( 'Jenis Media', 'edukasi-hukum-core' ),
				'all_items'                  => __( 'Semua Jenis Media', 'edukasi-hukum-core' ),
				'edit_item'                  => __( 'Edit Jenis Media', 'edukasi-hukum-core' ),
				'view_item'                  => __( 'Lihat Jenis Media', 'edukasi-hukum-core' ),
				'update_item'                => __( 'Perbarui Jenis Media', 'edukasi-hukum-core' ),
				'add_new_item'               => __( 'Tambah Jenis Media Baru', 'edukasi-hukum-core' ),
				'new_item_name'              => __( 'Nama Jenis Media Baru', 'edukasi-hukum-core' ),
				'search_items'               => __( 'Cari Jenis Media', 'edukasi-hukum-core' ),
				'not_found'                  => __( 'Jenis media tidak ditemukan.', 'edukasi-hukum-core' ),
				'back_to_items'              => __( 'Kembali ke Jenis Media', 'edukasi-hukum-core' ),
				'no_terms'                   => __( 'Tanpa jenis media', 'edukasi-hukum-core' ),
				'items_list_navigation'      => __( 'Navigasi daftar jenis media', 'edukasi-hukum-core' ),
				'items_list'                 => __( 'Daftar jenis media', 'edukasi-hukum-core' ),
				'most_used'                  => __( 'Paling Sering Digunakan', 'edukasi-hukum-core' ),
				'popular_items'              => __( 'Jenis Media Populer', 'edukasi-hukum-core' ),
				'separate_items_with_commas' => __( 'Pisahkan jenis media dengan koma', 'edukasi-hukum-core' ),
				'add_or_remove_items'        => __( 'Tambah atau hapus jenis media', 'edukasi-hukum-core' ),
				'choose_from_most_used'      => __( 'Pilih dari jenis media yang paling sering digunakan', 'edukasi-hukum-core' ),
			),
			'public'            => true,
			'hierarchical'      => false,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array(
				'with_front' => false,
					'slug'       => 'jenis-media',
			),
		)
	);
}
add_action( 'init', 'eh_core_register_jenis_media' );
