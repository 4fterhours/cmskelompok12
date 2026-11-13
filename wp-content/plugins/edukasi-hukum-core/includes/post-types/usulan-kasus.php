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
			'map_meta_cap'        => false,
			'capabilities'        => array(
				'edit_post'              => $manage,
				'read_post'              => $manage,
				'delete_post'            => $manage,
				'edit_posts'             => $manage,
				'edit_others_posts'      => $manage,
				'publish_posts'          => 'do_not_allow',
				'read_private_posts'     => $manage,
				'delete_posts'           => $manage,
				'delete_private_posts'   => $manage,
				'delete_published_posts' => $manage,
				'delete_others_posts'    => $manage,
				'edit_private_posts'     => $manage,
				'edit_published_posts'   => $manage,
				'create_posts'           => $manage,
			),
		)
	);
}
add_action( 'init', 'eh_core_register_usulan_kasus' );

/**
 * Limit all case-submission capabilities to Administrator and Editor roles.
 *
 * @param array  $caps    Mapped capabilities.
 * @param string $cap     Capability being mapped.
 * @param int    $user_id User ID.
 * @return array
 */
function eh_core_case_submission_capability( $caps, $cap, $user_id ) {
	if ( 'eh_manage_case_submissions' !== $cap ) {
		return $caps;
	}
	$user = get_userdata( $user_id );
	if ( ! $user || ! array_intersect( array( 'administrator', 'editor' ), (array) $user->roles ) ) {
		return array( 'do_not_allow' );
	}
	return array( 'edit_others_posts' );
}
add_filter( 'map_meta_cap', 'eh_core_case_submission_capability', 10, 3 );

/**
 * Never allow the case-submission post type to become publicly published.
 * "Disetujui untuk Penyuntingan" is a moderation state, not a publication.
 *
 * @param array $data Post data.
 * @return array
 */
function eh_core_case_prevent_publication( $data ) {
	if ( 'usulan-kasus' === $data['post_type'] && in_array( $data['post_status'], array( 'publish', 'future' ), true ) ) {
		$data['post_status'] = 'pending';
	}
	return $data;
}
add_filter( 'wp_insert_post_data', 'eh_core_case_prevent_publication' );

/**
 * Moderation statuses shown in the dashboard. Stored as post meta so the
 * underlying post status can stay non-public (pending) at all times.
 *
 * @return array Map of status slug to label.
 */
function eh_core_case_moderation_statuses() {
	return array(
		'menunggu'   => __( 'Menunggu Moderasi', 'edukasi-hukum-core' ),
		'revisi'     => __( 'Perlu Revisi', 'edukasi-hukum-core' ),
		'ditolak'    => __( 'Ditolak', 'edukasi-hukum-core' ),
		'disetujui'  => __( 'Disetujui untuk Penyuntingan', 'edukasi-hukum-core' ),
	);
}

/**
 * Add a moderation meta box (status + internal notes) to the edit screen.
 *
 * @param WP_Post $post Post being edited.
 * @return void
 */
function eh_core_case_moderation_meta_box( $post ) {
	if ( 'usulan-kasus' !== $post->post_type || ! current_user_can( 'eh_manage_case_submissions' ) ) {
		return;
	}
	$statuses = eh_core_case_moderation_statuses();
	$current  = get_post_meta( $post->ID, 'eh_status_moderasi', true );
	if ( ! isset( $statuses[ $current ] ) ) {
		$current = 'menunggu';
	}
	$notes = get_post_meta( $post->ID, 'eh_catatan_internal', true );
	?>
	<p>
		<label for="eh_status_moderasi"><?php esc_html_e( 'Status moderasi', 'edukasi-hukum-core' ); ?></label>
		<select id="eh_status_moderasi" name="eh_status_moderasi">
			<?php foreach ( $statuses as $slug => $label ) : ?>
				<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $current, $slug ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
	</p>
	<p>
		<label for="eh_catatan_internal"><?php esc_html_e( 'Catatan internal (tidak terlihat publik)', 'edukasi-hukum-core' ); ?></label>
		<textarea id="eh_catatan_internal" name="eh_catatan_internal" rows="4" style="width:100%"><?php echo esc_textarea( $notes ); ?></textarea>
	</p>
	<p><?php esc_html_e( 'Status "Disetujui untuk Penyuntingan" tidak mempublikasikan usulan. Publikasi hanya dapat dipertimbangkan setelah kurasi dan pemeriksaan privasi terpisah.', 'edukasi-hukum-core' ); ?></p>
	<?php
	wp_nonce_field( 'eh_save_case_moderation', 'eh_case_moderation_nonce' );
}
add_action( 'add_meta_boxes_usulan-kasus', function () {
	add_meta_box( 'eh_case_moderation', __( 'Moderasi Usulan', 'edukasi-hukum-core' ), 'eh_core_case_moderation_meta_box', 'usulan-kasus', 'normal', 'high' );
} );

/**
 * Save moderation status and internal notes from the dashboard.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post object.
 * @return void
 */
function eh_core_save_case_moderation( $post_id, $post ) {
	if ( 'usulan-kasus' !== $post->post_type || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! isset( $_POST['eh_case_moderation_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['eh_case_moderation_nonce'] ) ), 'eh_save_case_moderation' ) ) {
		return;
	}
	if ( ! current_user_can( 'eh_manage_case_submissions' ) ) {
		return;
	}
	$statuses = eh_core_case_moderation_statuses();
	$status   = isset( $_POST['eh_status_moderasi'] ) && is_string( $_POST['eh_status_moderasi'] ) ? sanitize_key( wp_unslash( $_POST['eh_status_moderasi'] ) ) : 'menunggu';
	if ( ! isset( $statuses[ $status ] ) ) {
		$status = 'menunggu';
	}
	$notes = isset( $_POST['eh_catatan_internal'] ) && is_string( $_POST['eh_catatan_internal'] ) ? sanitize_textarea_field( wp_unslash( $_POST['eh_catatan_internal'] ) ) : '';
	update_post_meta( $post_id, 'eh_status_moderasi', $status );
	update_post_meta( $post_id, 'eh_catatan_internal', $notes );
}
add_action( 'save_post_usulan-kasus', 'eh_core_save_case_moderation', 10, 2 );

/**
 * Add Bidang Hukum, moderation status and date columns to the list table.
 *
 * @param array $columns Columns.
 * @return array
 */
function eh_core_case_admin_columns( $columns ) {
	// The meta column below is the authoritative display; avoid duplicating
	// the taxonomy's auto-generated Bidang Hukum column in this table.
	unset( $columns['taxonomy-bidang_hukum'] );
	$columns['eh_bidang']  = __( 'Bidang Hukum', 'edukasi-hukum-core' );
	$columns['eh_status']  = __( 'Status Moderasi', 'edukasi-hukum-core' );
	$columns['eh_tanggal'] = __( 'Tanggal Pengiriman', 'edukasi-hukum-core' );
	return $columns;
}
add_filter( 'manage_usulan-kasus_columns', 'eh_core_case_admin_columns' );

/**
 * Render custom column values.
 *
 * @param string $column  Column name.
 * @param int    $post_id Post ID.
 * @return void
 */
function eh_core_case_admin_column_content( $column, $post_id ) {
	if ( 'eh_bidang' === $column ) {
		$bidang = get_post_meta( $post_id, 'eh_bidang_hukum', true );
		echo esc_html( $bidang ? $bidang : __( '—', 'edukasi-hukum-core' ) );
	} elseif ( 'eh_status' === $column ) {
		$statuses = eh_core_case_moderation_statuses();
		$current  = get_post_meta( $post_id, 'eh_status_moderasi', true );
		echo esc_html( isset( $statuses[ $current ] ) ? $statuses[ $current ] : $statuses['menunggu'] );
	} elseif ( 'eh_tanggal' === $column ) {
		echo esc_html( get_the_date( __( 'Y-m-d H:i', 'edukasi-hukum-core' ), $post_id ) );
	}
}
add_action( 'manage_usulan-kasus_custom_column', 'eh_core_case_admin_column_content', 10, 2 );
