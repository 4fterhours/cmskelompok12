<?php
/**
 * Registrasi CPT Usulan Kasus (privat, admin-only).
 *
 * CPT ini dipakai ulang untuk formulir Kirim Kasus; tidak ada penyimpanan
 * kedua. Akses dibatasi pada Administrator dan Editor, tidak terdaftar di
 * REST, tidak dapat di-query publik, dan tidak pernah terbit otomatis.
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
	$manage = 'eh_manage_case_submissions';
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
			'description'         => __( 'Usulan kasus dari pengunjung; hanya dapat dikelola editor dan administrator. Tidak pernah tampil publik.', 'edukasi-hukum-core' ),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => 'eh-dashboard',
			'show_in_rest'        => false,
			'has_archive'         => false,
			'rewrite'             => false,
			'query_var'           => false,
			'supports'            => array( 'title', 'editor' ),
			'menu_icon'           => 'dashicons-email-alt',
			'menu_position'       => 8,
			'capability_type'     => array( 'eh_usulan', 'eh_usulan_items' ),
			'map_meta_cap'        => true,
		)
	);
}
add_action( 'init', 'eh_core_register_usulan_kasus' );

/**
 * Require the dedicated capability for every read, including published items.
 *
 * @param string[] $caps Required primitive capabilities.
 * @param string   $cap Requested capability.
 * @param int      $user_id User ID.
 * @param array    $args Capability arguments.
 * @return string[]
 */
function eh_core_protect_usulan_read( $caps, $cap, $user_id, $args ) {
	if ( 'read_post' === $cap && ! empty( $args[0] ) ) {
		$post = get_post( $args[0] );
		if ( $post && 'usulan-kasus' === $post->post_type ) {
			return array( 'edit_eh_usulan_items' );
		}
	}
	return $caps;
}
add_filter( 'map_meta_cap', 'eh_core_protect_usulan_read', 10, 4 );

/**
 * Block REST access regardless of post status or controller read shortcuts.
 *
 * @param mixed           $result Existing dispatch result.
 * @param WP_REST_Server  $server REST server.
 * @param WP_REST_Request $request Request being dispatched.
 * @return mixed
 */
function eh_core_protect_usulan_rest( $result, $server, $request ) {
	if ( preg_match( '#^/wp/v2/usulan-kasus(?:/|$)#', $request->get_route() ) && ! current_user_can( 'edit_eh_usulan_items' ) ) {
		return new WP_Error( 'rest_forbidden', __( 'Anda tidak diizinkan mengakses usulan kasus.', 'edukasi-hukum-core' ), array( 'status' => rest_authorization_required_code() ) );
	}
	return $result;
}
add_filter( 'rest_pre_dispatch', 'eh_core_protect_usulan_rest', 10, 3 );
