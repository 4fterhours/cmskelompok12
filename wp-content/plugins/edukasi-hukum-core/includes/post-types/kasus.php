<?php
/**
 * Registrasi CPT Kasus.
 *
 * @package Edukasi_Hukum_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the "kasus" (Bedah Kasus) post type.
 *
 * @return void
 */
function eh_core_register_kasus() {
	register_post_type(
		'kasus',
		array(
			'labels'          => array(
				'name'                     => __( 'Kasus', 'edukasi-hukum-core' ),
				'singular_name'            => __( 'Kasus', 'edukasi-hukum-core' ),
				'menu_name'                => __( 'Bedah Kasus', 'edukasi-hukum-core' ),
				'name_admin_bar'           => __( 'Kasus', 'edukasi-hukum-core' ),
				'add_new'                  => __( 'Tambah Baru', 'edukasi-hukum-core' ),
				'add_new_item'             => __( 'Tambah Kasus Baru', 'edukasi-hukum-core' ),
				'new_item'                 => __( 'Kasus Baru', 'edukasi-hukum-core' ),
				'edit_item'                => __( 'Edit Kasus', 'edukasi-hukum-core' ),
				'view_item'                => __( 'Lihat Kasus', 'edukasi-hukum-core' ),
				'view_items'               => __( 'Lihat Kasus', 'edukasi-hukum-core' ),
				'all_items'                => __( 'Semua Kasus', 'edukasi-hukum-core' ),
				'search_items'             => __( 'Cari Kasus', 'edukasi-hukum-core' ),
				'not_found'                => __( 'Kasus tidak ditemukan.', 'edukasi-hukum-core' ),
				'not_found_in_trash'       => __( 'Kasus tidak ditemukan di Trash.', 'edukasi-hukum-core' ),
				'archives'                 => __( 'Arsip Kasus', 'edukasi-hukum-core' ),
				'attributes'               => __( 'Atribut Kasus', 'edukasi-hukum-core' ),
				'featured_image'           => __( 'Gambar Kasus', 'edukasi-hukum-core' ),
				'set_featured_image'       => __( 'Atur gambar kasus', 'edukasi-hukum-core' ),
				'remove_featured_image'    => __( 'Hapus gambar kasus', 'edukasi-hukum-core' ),
				'use_featured_image'       => __( 'Gunakan sebagai gambar kasus', 'edukasi-hukum-core' ),
				'item_published'           => __( 'Kasus diterbitkan.', 'edukasi-hukum-core' ),
				'item_updated'             => __( 'Kasus diperbarui.', 'edukasi-hukum-core' ),
				'item_reverted_to_draft'   => __( 'Kasus dikembalikan ke draf.', 'edukasi-hukum-core' ),
				'item_scheduled'           => __( 'Kasus dijadwalkan.', 'edukasi-hukum-core' ),
				'item_published_privately' => __( 'Kasus diterbitkan secara privat.', 'edukasi-hukum-core' ),
			),
			'description'     => __( 'Analisis dan bedah kasus hukum: kronologi, dasar hukum, proses, dan pelajaran praktis.', 'edukasi-hukum-core' ),
			'public'          => true,
			'has_archive'     => true,
			'show_in_rest'    => true,
			'rest_base'       => 'kasus',
			'supports'        => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'custom-fields', 'author', 'comments' ),
			'rewrite'         => array(
				'slug'       => 'kasus',
				'with_front' => false,
			),
			'menu_icon'       => 'dashicons-portfolio',
			'show_in_menu'    => 'eh-dashboard',
			'map_meta_cap'    => true,
			'capability_type' => 'post',
		)
	);
}
add_action( 'init', 'eh_core_register_kasus' );
