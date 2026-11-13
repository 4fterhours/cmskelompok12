<?php
/**
 * Registrasi CPT Agenda.
 *
 * @package Edukasi_Hukum_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the "agenda" post type.
 *
 * @return void
 */
function eh_core_register_agenda() {
	register_post_type(
		'agenda',
		array(
			'labels'        => array(
				'name'               => __( 'Agenda', 'edukasi-hukum-core' ),
				'singular_name'      => __( 'Agenda', 'edukasi-hukum-core' ),
				'menu_name'          => __( 'Agenda', 'edukasi-hukum-core' ),
				'name_admin_bar'     => __( 'Agenda', 'edukasi-hukum-core' ),
				'add_new'            => __( 'Tambah Baru', 'edukasi-hukum-core' ),
				'add_new_item'       => __( 'Tambah Agenda Baru', 'edukasi-hukum-core' ),
				'new_item'           => __( 'Agenda Baru', 'edukasi-hukum-core' ),
				'edit_item'          => __( 'Edit Agenda', 'edukasi-hukum-core' ),
				'view_item'          => __( 'Lihat Agenda', 'edukasi-hukum-core' ),
				'view_items'         => __( 'Lihat Agenda', 'edukasi-hukum-core' ),
				'all_items'          => __( 'Semua Agenda', 'edukasi-hukum-core' ),
				'search_items'       => __( 'Cari Agenda', 'edukasi-hukum-core' ),
				'not_found'          => __( 'Agenda tidak ditemukan.', 'edukasi-hukum-core' ),
				'not_found_in_trash' => __( 'Agenda tidak ditemukan di Trash.', 'edukasi-hukum-core' ),
				'archives'           => __( 'Arsip Agenda', 'edukasi-hukum-core' ),
				'attributes'         => __( 'Atribut Agenda', 'edukasi-hukum-core' ),
				'featured_image'     => __( 'Gambar Agenda', 'edukasi-hukum-core' ),
				'set_featured_image' => __( 'Atur gambar agenda', 'edukasi-hukum-core' ),
				'remove_featured_image' => __( 'Hapus gambar agenda', 'edukasi-hukum-core' ),
				'use_featured_image' => __( 'Gunakan sebagai gambar agenda', 'edukasi-hukum-core' ),
				'item_published'     => __( 'Agenda diterbitkan.', 'edukasi-hukum-core' ),
				'item_updated'       => __( 'Agenda diperbarui.', 'edukasi-hukum-core' ),
			),
			'description'   => __( 'Kegiatan, diskusi, dan agenda platform edukasi hukum.', 'edukasi-hukum-core' ),
			'public'        => true,
			'has_archive'   => true,
			'show_in_rest'  => true,
			'rest_base'     => 'agenda',
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'custom-fields', 'author' ),
			'rewrite'       => array(
				'slug'       => 'agenda',
				'with_front' => false,
			),
			'menu_icon'     => 'dashicons-calendar-alt',
			'show_in_menu'  => 'eh-dashboard',
		)
	);
}
add_action( 'init', 'eh_core_register_agenda' );
