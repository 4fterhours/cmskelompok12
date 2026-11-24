<?php
/**
 * Registrasi CPT Media Edukasi.
 *
 * @package Edukasi_Hukum_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the "media-edukasi" post type.
 *
 * @return void
 */
function eh_core_register_media_edukasi() {
	register_post_type(
		'media-edukasi',
		array(
			'labels'        => array(
				'name'               => __( 'Media Edukasi', 'edukasi-hukum-core' ),
				'singular_name'      => __( 'Media', 'edukasi-hukum-core' ),
				'menu_name'          => __( 'Media Edukasi', 'edukasi-hukum-core' ),
				'name_admin_bar'     => __( 'Media', 'edukasi-hukum-core' ),
				'add_new'            => __( 'Tambah Baru', 'edukasi-hukum-core' ),
				'add_new_item'       => __( 'Tambah Media Baru', 'edukasi-hukum-core' ),
				'new_item'           => __( 'Media Baru', 'edukasi-hukum-core' ),
				'edit_item'          => __( 'Edit Media', 'edukasi-hukum-core' ),
				'view_item'          => __( 'Lihat Media', 'edukasi-hukum-core' ),
				'view_items'         => __( 'Lihat Media', 'edukasi-hukum-core' ),
				'all_items'          => __( 'Semua Media', 'edukasi-hukum-core' ),
				'search_items'       => __( 'Cari Media', 'edukasi-hukum-core' ),
				'not_found'          => __( 'Media tidak ditemukan.', 'edukasi-hukum-core' ),
				'not_found_in_trash' => __( 'Media tidak ditemukan di Trash.', 'edukasi-hukum-core' ),
				'archives'           => __( 'Arsip Media', 'edukasi-hukum-core' ),
				'attributes'         => __( 'Atribut Media', 'edukasi-hukum-core' ),
				'featured_image'     => __( 'Thumbnail Media', 'edukasi-hukum-core' ),
				'set_featured_image' => __( 'Atur thumbnail media', 'edukasi-hukum-core' ),
				'remove_featured_image' => __( 'Hapus thumbnail media', 'edukasi-hukum-core' ),
				'use_featured_image' => __( 'Gunakan sebagai thumbnail media', 'edukasi-hukum-core' ),
				'item_published'     => __( 'Media diterbitkan.', 'edukasi-hukum-core' ),
				'item_updated'       => __( 'Media diperbarui.', 'edukasi-hukum-core' ),
			),
			'description'   => __( 'Perpustakaan digital hukum berbasis katalog: video, PDF, infografis, artikel, dan podcast dengan tautan materi.', 'edukasi-hukum-core' ),
			'public'        => true,
			'has_archive'   => true,
			'show_in_rest'  => true,
			'rest_base'     => 'media-edukasi',
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'custom-fields', 'author' ),
			'rewrite'       => array(
				'slug'       => 'media-edukasi',
				'with_front' => false,
			),
			'menu_icon'     => 'dashicons-format-video',
			'show_in_menu'  => 'eh-dashboard',
		)
	);
}
add_action( 'init', 'eh_core_register_media_edukasi' );
