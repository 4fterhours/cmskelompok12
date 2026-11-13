<?php
/**
 * Admin dashboard summary and editorial list-table refinements.
 *
 * Reuses WordPress posts, the existing content CPTs, and the existing private
 * moderation CPTs. This file adds no content type or storage layer.
 *
 * @package Edukasi_Hukum_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Restrict the editorial dashboard capability to Administrators and Editors.
 *
 * @param array  $caps    Mapped capabilities.
 * @param string $cap     Capability being mapped.
 * @param int    $user_id User ID.
 * @return array
 */
function eh_core_dashboard_capability( $caps, $cap, $user_id ) {
	if ( 'eh_view_editorial_dashboard' !== $cap ) {
		return $caps;
	}
	$user = get_userdata( $user_id );
	if ( ! $user || ! array_intersect( array( 'administrator', 'editor' ), (array) $user->roles ) ) {
		return array( 'do_not_allow' );
	}
	return array( 'edit_others_posts' );
}
add_filter( 'map_meta_cap', 'eh_core_dashboard_capability', 10, 3 );

/** Register the top-level dashboard before WordPress builds CPT menu entries. */
function eh_core_register_dashboard_menu() {
	add_menu_page(
		__( 'Dashboard Edukasi Hukum', 'edukasi-hukum-core' ),
		__( 'Edukasi Hukum', 'edukasi-hukum-core' ),
		'eh_view_editorial_dashboard',
		'eh-dashboard',
		'eh_core_render_editorial_dashboard',
		'dashicons-welcome-widgets-menus',
		2
	);
	add_submenu_page(
		'eh-dashboard',
		__( 'Dashboard Edukasi Hukum', 'edukasi-hukum-core' ),
		__( 'Ringkasan', 'edukasi-hukum-core' ),
		'eh_view_editorial_dashboard',
		'eh-dashboard',
		'eh_core_render_editorial_dashboard'
	);
}
add_action( 'admin_menu', 'eh_core_register_dashboard_menu', 9 );

/** Add the standard WordPress article list below the custom dashboard. */
function eh_core_register_article_admin_menu() {
	add_submenu_page(
		'eh-dashboard',
		__( 'Artikel Edukasi', 'edukasi-hukum-core' ),
		__( 'Artikel Edukasi', 'edukasi-hukum-core' ),
		'edit_posts',
		'edit.php'
	);
}
add_action( 'admin_menu', 'eh_core_register_article_admin_menu', 11 );

/** Remove duplicate core Posts navigation and order the requested content links. */
function eh_core_order_editorial_admin_menu() {
	global $submenu;

	remove_menu_page( 'edit.php' );
	if ( empty( $submenu['eh-dashboard'] ) || ! is_array( $submenu['eh-dashboard'] ) ) {
		return;
	}

	$ordered_slugs = array(
		'eh-dashboard',
		'edit.php',
		'edit.php?post_type=kasus',
		'edit.php?post_type=media-edukasi',
		'edit.php?post_type=agenda',
		'edit.php?post_type=eh_pertanyaan',
		'edit.php?post_type=usulan-kasus',
	);
	$items         = $submenu['eh-dashboard'];
	$ordered       = array();
	foreach ( $ordered_slugs as $slug ) {
		foreach ( $items as $index => $item ) {
			if ( isset( $item[2] ) && $slug === $item[2] ) {
				$ordered[] = $item;
				unset( $items[ $index ] );
			}
		}
	}
	$submenu['eh-dashboard'] = array_merge( $ordered, array_values( $items ) );
}
add_action( 'admin_menu', 'eh_core_order_editorial_admin_menu', 99 );

/**
 * Get a total for a registered content type, excluding non-content statuses.
 * Counts come from WordPress post tables and respect readable permissions.
 *
 * @param string $post_type Registered post type.
 * @return int
 */
function eh_core_dashboard_content_count( $post_type ) {
	if ( ! post_type_exists( $post_type ) ) {
		return 0;
	}
	$counts = wp_count_posts( $post_type, 'readable' );
	if ( ! is_object( $counts ) ) {
		return 0;
	}
	$total   = 0;
	$ignored = array( 'auto-draft', 'inherit', 'trash' );
	foreach ( get_post_stati( array(), 'names' ) as $status ) {
		if ( ! in_array( $status, $ignored, true ) && isset( $counts->{$status} ) ) {
			$total += absint( $counts->{$status} );
		}
	}
	return $total;
}

/** Count pending visitor questions using the existing private CPT. */
function eh_core_dashboard_pending_question_count() {
	if ( ! current_user_can( 'eh_manage_questions' ) ) {
		return 0;
	}
	$counts = post_type_exists( 'eh_pertanyaan' ) ? wp_count_posts( 'eh_pertanyaan', 'readable' ) : false;
	return is_object( $counts ) && isset( $counts->pending ) ? absint( $counts->pending ) : 0;
}

/** Count case submissions whose private moderation state is waiting. */
function eh_core_dashboard_pending_case_count() {
	if ( ! current_user_can( 'eh_manage_case_submissions' ) || ! post_type_exists( 'usulan-kasus' ) ) {
		return 0;
	}
	$query = new WP_Query(
		array(
			'post_type'              => 'usulan-kasus',
			'post_status'            => 'pending',
			'posts_per_page'         => 1,
			'fields'                 => 'ids',
			'no_found_rows'          => false,
			'ignore_sticky_posts'    => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'meta_query'             => array(
				array(
					'key'   => 'eh_status_moderasi',
					'value' => 'menunggu',
				),
			),
		)
	);
	return absint( $query->found_posts );
}

/**
 * Return the dashboard card definitions with database-backed counts.
 *
 * @return array
 */
function eh_core_dashboard_cards() {
	return array(
		array(
			'label' => __( 'Artikel Edukasi', 'edukasi-hukum-core' ),
			'count' => eh_core_dashboard_content_count( 'post' ),
			'url'   => admin_url( 'edit.php' ),
			'note'  => __( 'Kelola artikel, panduan, dan materi belajar.', 'edukasi-hukum-core' ),
		),
		array(
			'label' => __( 'Bedah Kasus', 'edukasi-hukum-core' ),
			'count' => eh_core_dashboard_content_count( 'kasus' ),
			'url'   => admin_url( 'edit.php?post_type=kasus' ),
			'note'  => __( 'Buka arsip analisis kasus.', 'edukasi-hukum-core' ),
		),
		array(
			'label' => __( 'Media Edukasi', 'edukasi-hukum-core' ),
			'count' => eh_core_dashboard_content_count( 'media-edukasi' ),
			'url'   => admin_url( 'edit.php?post_type=media-edukasi' ),
			'note'  => __( 'Kelola video, foto, dan infografis.', 'edukasi-hukum-core' ),
		),
		array(
			'label' => __( 'Agenda Kegiatan', 'edukasi-hukum-core' ),
			'count' => eh_core_dashboard_content_count( 'agenda' ),
			'url'   => admin_url( 'edit.php?post_type=agenda' ),
			'note'  => __( 'Kelola kegiatan dan agenda.', 'edukasi-hukum-core' ),
		),
		array(
			'label' => __( 'Pertanyaan Menunggu Pemeriksaan', 'edukasi-hukum-core' ),
			'count' => eh_core_dashboard_pending_question_count(),
			'url'   => admin_url( 'edit.php?post_type=eh_pertanyaan&eh_filter_post_status=pending' ),
			'note'  => __( 'Tinjau pertanyaan privat yang masih menunggu.', 'edukasi-hukum-core' ),
		),
		array(
			'label' => __( 'Usulan Kasus Menunggu Moderasi', 'edukasi-hukum-core' ),
			'count' => eh_core_dashboard_pending_case_count(),
			'url'   => admin_url( 'edit.php?post_type=usulan-kasus&eh_filter_status_moderasi=menunggu' ),
			'note'  => __( 'Buka usulan privat yang menunggu moderasi.', 'edukasi-hukum-core' ),
		),
	);
}

/** Render the editorial dashboard; the capability is checked again at output. */
function eh_core_render_editorial_dashboard() {
	if ( ! current_user_can( 'eh_view_editorial_dashboard' ) ) {
		wp_die( esc_html__( 'Anda tidak memiliki izin untuk membuka dashboard ini.', 'edukasi-hukum-core' ) );
	}
	$cards = eh_core_dashboard_cards();
	?>
	<div class="wrap eh-admin-dashboard">
		<header class="eh-admin-dashboard__header">
			<p class="eh-admin-dashboard__eyebrow"><?php esc_html_e( 'PENGELOLAAN KONTEN', 'edukasi-hukum-core' ); ?></p>
			<h1><?php esc_html_e( 'Dashboard Edukasi Hukum', 'edukasi-hukum-core' ); ?></h1>
			<p><?php esc_html_e( 'Ringkasan konten dan pekerjaan moderasi di situs ini.', 'edukasi-hukum-core' ); ?></p>
		</header>
		<div class="eh-admin-dashboard__grid">
			<?php foreach ( $cards as $card ) : ?>
				<a class="eh-admin-dashboard__card" href="<?php echo esc_url( $card['url'] ); ?>">
					<span class="eh-admin-dashboard__label"><?php echo esc_html( $card['label'] ); ?></span>
					<strong class="eh-admin-dashboard__count"><?php echo esc_html( number_format_i18n( $card['count'] ) ); ?></strong>
					<span class="eh-admin-dashboard__note"><?php echo esc_html( $card['note'] ); ?></span>
					<span class="eh-admin-dashboard__link"><?php esc_html_e( 'Buka pengelolaan', 'edukasi-hukum-core' ); ?> <span aria-hidden="true">→</span></span>
				</a>
			<?php endforeach; ?>
		</div>
		<p class="eh-admin-dashboard__footnote"><?php esc_html_e( 'Pertanyaan dan usulan kasus tetap privat. Status moderasi tidak menerbitkan konten secara otomatis.', 'edukasi-hukum-core' ); ?></p>
	</div>
	<?php
}

/** Load the dashboard-only stylesheet and leave the rest of wp-admin untouched. */
function eh_core_enqueue_dashboard_assets( $hook_suffix ) {
	if ( 'toplevel_page_eh-dashboard' !== $hook_suffix ) {
		return;
	}
	wp_enqueue_style(
		'eh-core-admin-dashboard',
		plugins_url( 'assets/css/admin-dashboard.css', EH_CORE_FILE ),
		array(),
		EH_CORE_VERSION
	);
}
add_action( 'admin_enqueue_scripts', 'eh_core_enqueue_dashboard_assets' );

/** Insert a named column immediately after the title column. */
function eh_core_admin_insert_column_after_title( $columns, $key, $label ) {
	$updated = array();
	foreach ( $columns as $column_key => $column_label ) {
		$updated[ $column_key ] = $column_label;
		if ( 'title' === $column_key ) {
			$updated[ $key ] = $label;
		}
	}
	if ( ! isset( $updated[ $key ] ) ) {
		$updated[ $key ] = $label;
	}
	return $updated;
}

/** Add an Indonesian editorial status column to standard public content lists. */
function eh_core_admin_content_columns( $columns ) {
	return eh_core_admin_insert_column_after_title( $columns, 'eh_content_status', __( 'Status Konten', 'edukasi-hukum-core' ) );
}
add_filter( 'manage_posts_columns', 'eh_core_admin_content_columns' );
add_filter( 'manage_kasus_posts_columns', 'eh_core_admin_content_columns' );
add_filter( 'manage_media-edukasi_posts_columns', 'eh_core_admin_content_columns' );
add_filter( 'manage_agenda_posts_columns', 'eh_core_admin_content_columns' );

/** Add a moderation status column to incoming private questions. */
function eh_core_admin_question_columns( $columns ) {
	return eh_core_admin_insert_column_after_title( $columns, 'eh_question_review_status', __( 'Status Pemeriksaan', 'edukasi-hukum-core' ) );
}
add_filter( 'manage_eh_pertanyaan_posts_columns', 'eh_core_admin_question_columns' );

/** Return a concise Indonesian label for a WordPress post status. */
function eh_core_admin_status_label( $status, $is_question = false ) {
	$labels = array(
		'publish'    => __( 'Terbit', 'edukasi-hukum-core' ),
		'draft'      => __( 'Draf', 'edukasi-hukum-core' ),
		'pending'    => $is_question ? __( 'Menunggu Pemeriksaan', 'edukasi-hukum-core' ) : __( 'Menunggu Review', 'edukasi-hukum-core' ),
		'future'     => __( 'Terjadwal', 'edukasi-hukum-core' ),
		'private'    => __( 'Pribadi', 'edukasi-hukum-core' ),
		'trash'      => __( 'Sampah', 'edukasi-hukum-core' ),
		'auto-draft' => __( 'Draf Otomatis', 'edukasi-hukum-core' ),
		'inherit'    => __( 'Turunan', 'edukasi-hukum-core' ),
	);
	return isset( $labels[ $status ] ) ? $labels[ $status ] : __( 'Status lain', 'edukasi-hukum-core' );
}

/** Render the status columns without exposing any private content fields. */
function eh_core_admin_content_column_value( $column, $post_id ) {
	if ( 'eh_content_status' === $column ) {
		echo esc_html( eh_core_admin_status_label( get_post_status( $post_id ) ) );
	}
}
add_action( 'manage_posts_custom_column', 'eh_core_admin_content_column_value', 10, 2 );
add_action( 'manage_kasus_posts_custom_column', 'eh_core_admin_content_column_value', 10, 2 );
add_action( 'manage_media-edukasi_posts_custom_column', 'eh_core_admin_content_column_value', 10, 2 );
add_action( 'manage_agenda_posts_custom_column', 'eh_core_admin_content_column_value', 10, 2 );

/** Render the private question's moderation state using its pending post status. */
function eh_core_admin_question_column_value( $column, $post_id ) {
	if ( 'eh_question_review_status' === $column ) {
		echo esc_html( eh_core_admin_status_label( get_post_status( $post_id ), true ) );
	}
}
add_action( 'manage_eh_pertanyaan_posts_custom_column', 'eh_core_admin_question_column_value', 10, 2 );

/** Return taxonomy filters that already belong to each content model. */
function eh_core_admin_filter_taxonomy( $post_type ) {
	$taxonomies = array(
		'post'          => 'bidang_hukum',
		'kasus'         => 'bidang_hukum',
		'usulan-kasus'  => 'bidang_hukum',
		'media-edukasi' => 'jenis_media',
	);
	return isset( $taxonomies[ $post_type ] ) && taxonomy_exists( $taxonomies[ $post_type ] ) ? $taxonomies[ $post_type ] : '';
}

/** Add only relevant taxonomy and status dropdowns to editorial list tables. */
function eh_core_admin_list_filters( $post_type ) {
	$taxonomy = eh_core_admin_filter_taxonomy( $post_type );
	if ( $taxonomy ) {
		$terms    = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );
		$selected = isset( $_GET['eh_filter_taxonomy'] ) && is_string( $_GET['eh_filter_taxonomy'] ) ? sanitize_title( wp_unslash( $_GET['eh_filter_taxonomy'] ) ) : '';
		if ( ! is_wp_error( $terms ) ) {
			$filter_label = 'jenis_media' === $taxonomy ? __( 'Semua jenis media', 'edukasi-hukum-core' ) : __( 'Semua bidang hukum', 'edukasi-hukum-core' );
			printf( '<select name="eh_filter_taxonomy" id="eh-filter-taxonomy"><option value="">%s</option>', esc_html( $filter_label ) );
			foreach ( $terms as $term ) {
				printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $term->slug ), selected( $selected, $term->slug, false ), esc_html( $term->name ) );
			}
			echo '</select>';
		}
	}

	if ( in_array( $post_type, array( 'eh_pertanyaan', 'usulan-kasus' ), true ) ) {
		if ( 'usulan-kasus' === $post_type ) {
			$options  = eh_core_case_moderation_statuses();
			$selected = isset( $_GET['eh_filter_status_moderasi'] ) && is_string( $_GET['eh_filter_status_moderasi'] ) ? sanitize_key( wp_unslash( $_GET['eh_filter_status_moderasi'] ) ) : '';
			printf( '<select name="eh_filter_status_moderasi" id="eh-filter-status"><option value="">%s</option>', esc_html__( 'Semua status moderasi', 'edukasi-hukum-core' ) );
			foreach ( $options as $slug => $label ) {
				printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $slug ), selected( $selected, $slug, false ), esc_html( $label ) );
			}
		} else {
			$selected = isset( $_GET['eh_filter_post_status'] ) && is_string( $_GET['eh_filter_post_status'] ) ? sanitize_key( wp_unslash( $_GET['eh_filter_post_status'] ) ) : '';
			printf( '<select name="eh_filter_post_status" id="eh-filter-status"><option value="">%s</option>', esc_html__( 'Semua status pemeriksaan', 'edukasi-hukum-core' ) );
			printf( '<option value="pending" %1$s>%2$s</option>', selected( $selected, 'pending', false ), esc_html__( 'Menunggu Pemeriksaan', 'edukasi-hukum-core' ) );
			printf( '<option value="draft" %1$s>%2$s</option>', selected( $selected, 'draft', false ), esc_html__( 'Draf', 'edukasi-hukum-core' ) );
		}
		echo '</select>';
	} else {
		$selected = isset( $_GET['eh_filter_post_status'] ) && is_string( $_GET['eh_filter_post_status'] ) ? sanitize_key( wp_unslash( $_GET['eh_filter_post_status'] ) ) : '';
		printf( '<select name="eh_filter_post_status" id="eh-filter-status"><option value="">%s</option>', esc_html__( 'Semua status konten', 'edukasi-hukum-core' ) );
		foreach ( array( 'publish', 'draft', 'pending', 'future', 'private' ) as $status ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $status ), selected( $selected, $status, false ), esc_html( eh_core_admin_status_label( $status ) ) );
		}
	}
	echo '</select>';
}
add_action( 'restrict_manage_posts', 'eh_core_admin_list_filters' );

/** Apply sanitized dashboard list filters to the native main admin query. */
function eh_core_admin_filter_list_query( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() ) {
		return;
	}
	$post_type = $query->get( 'post_type' );
	$post_type = is_array( $post_type ) ? reset( $post_type ) : ( $post_type ? $post_type : 'post' );
	$taxonomy  = eh_core_admin_filter_taxonomy( $post_type );
	if ( $taxonomy && isset( $_GET['eh_filter_taxonomy'] ) && is_string( $_GET['eh_filter_taxonomy'] ) ) {
		$slug = sanitize_title( wp_unslash( $_GET['eh_filter_taxonomy'] ) );
		$term = '' !== $slug ? get_term_by( 'slug', $slug, $taxonomy ) : false;
		if ( $term && ! is_wp_error( $term ) ) {
			$tax_query = $query->get( 'tax_query' );
			$tax_query = is_array( $tax_query ) ? $tax_query : array();
			$tax_query[] = array(
				'taxonomy' => $taxonomy,
				'field'    => 'term_id',
				'terms'    => absint( $term->term_id ),
			);
			$query->set( 'tax_query', $tax_query );
		}
	}

	if ( isset( $_GET['eh_filter_post_status'] ) && is_string( $_GET['eh_filter_post_status'] ) ) {
		$status = sanitize_key( wp_unslash( $_GET['eh_filter_post_status'] ) );
		if ( in_array( $status, array( 'publish', 'draft', 'pending', 'future', 'private' ), true ) ) {
			$query->set( 'post_status', $status );
		}
	}

	if ( 'usulan-kasus' === $post_type && isset( $_GET['eh_filter_status_moderasi'] ) && is_string( $_GET['eh_filter_status_moderasi'] ) ) {
		$status  = sanitize_key( wp_unslash( $_GET['eh_filter_status_moderasi'] ) );
		$allowed = array_keys( eh_core_case_moderation_statuses() );
		if ( in_array( $status, $allowed, true ) ) {
			$meta_query = $query->get( 'meta_query' );
			$meta_query = is_array( $meta_query ) ? $meta_query : array();
			$meta_query[] = array(
				'key'   => 'eh_status_moderasi',
				'value' => $status,
			);
			$query->set( 'meta_query', $meta_query );
		}
	}
}
add_action( 'pre_get_posts', 'eh_core_admin_filter_list_query' );
