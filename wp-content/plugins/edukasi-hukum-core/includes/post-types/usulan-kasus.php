<?php
/**
 * Registrasi CPT Usulan Kasus (privat, admin-only).
 *
 * @package Edukasi_Hukum_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the private "usulan-kasus" post type.
 *
 * @return void
 */
function eh_core_register_usulan_kasus() {
	register_post_type(
		'usulan-kasus',
		array(
			'labels'              => array(
				'name'               => __( 'Usulan Kasus', 'edukasi-hukum-core' ),
				'singular_name'      => __( 'Usulan Kasus', 'edukasi-hukum-core' ),
				'menu_name'          => __( 'Usulan Kasus', 'edukasi-hukum-core' ),
				'name_admin_bar'     => __( 'Usulan Kasus', 'edukasi-hukum-core' ),
				'add_new'            => __( 'Tambah Baru', 'edukasi-hukum-core' ),
				'add_new_item'       => __( 'Tambah Usulan Kasus Baru', 'edukasi-hukum-core' ),
				'new_item'           => __( 'Usulan Kasus Baru', 'edukasi-hukum-core' ),
				'edit_item'          => __( 'Edit Usulan Kasus', 'edukasi-hukum-core' ),
				'view_item'          => __( 'Lihat Usulan Kasus', 'edukasi-hukum-core' ),
				'view_items'         => __( 'Lihat Usulan Kasus', 'edukasi-hukum-core' ),
				'all_items'          => __( 'Semua Usulan Kasus', 'edukasi-hukum-core' ),
				'search_items'       => __( 'Cari Usulan Kasus', 'edukasi-hukum-core' ),
				'not_found'          => __( 'Usulan kasus tidak ditemukan.', 'edukasi-hukum-core' ),
				'not_found_in_trash' => __( 'Usulan kasus tidak ditemukan di Trash.', 'edukasi-hukum-core' ),
				'archives'           => __( 'Arsip Usulan Kasus', 'edukasi-hukum-core' ),
				'attributes'         => __( 'Atribut Usulan Kasus', 'edukasi-hukum-core' ),
				'item_published'     => __( 'Usulan kasus diterbitkan.', 'edukasi-hukum-core' ),
				'item_updated'       => __( 'Usulan kasus diperbarui.', 'edukasi-hukum-core' ),
			),
			'description'         => __( 'Usulan kasus dari pengunjung; hanya dapat dikelola editor dan administrator.', 'edukasi-hukum-core' ),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_rest'        => true,
			'rest_base'           => 'usulan-kasus',
			'supports'            => array( 'title', 'editor', 'revisions', 'custom-fields', 'author' ),
			'rewrite'             => false,
			'has_archive'         => false,
			'menu_icon'           => 'dashicons-email-alt',
			'menu_position'       => 8,
			'capability_type'     => 'post',
			'map_meta_cap'        => true,
		)
	);
}
add_action( 'init', 'eh_core_register_usulan_kasus' );
