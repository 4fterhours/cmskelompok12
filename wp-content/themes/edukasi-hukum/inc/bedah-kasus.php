<?php
/**
 * Render dinamis penjelajah kasus untuk halaman Bedah Kasus.
 *
 * @package Edukasi_Hukum
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mengambil term untuk sebuah kasus dengan penanganan WP_Error.
 *
 * @param int    $post_id  ID kasus.
 * @param string $taxonomy Nama taxonomy.
 * @return WP_Term[]
 */
function eh_case_explorer_get_terms( $post_id, $taxonomy ) {
	$terms = get_the_terms( $post_id, $taxonomy );

	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return array();
	}

	return $terms;
}

/**
 * Membuat URL filter server-side sebagai fallback jika JavaScript tidak tersedia.
 *
 * @param array $changes Parameter query yang akan diubah.
 * @return string
 */
function eh_case_explorer_filter_url( $changes = array() ) {
	$params = array(
		'eh_bidang'      => isset( $_GET['eh_bidang'] ) && is_string( $_GET['eh_bidang'] ) ? sanitize_title( wp_unslash( $_GET['eh_bidang'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		'eh_status'      => isset( $_GET['eh_status'] ) && is_string( $_GET['eh_status'] ) ? sanitize_title( wp_unslash( $_GET['eh_status'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		'eh_case_search' => isset( $_GET['eh_case_search'] ) && is_string( $_GET['eh_case_search'] ) ? sanitize_text_field( wp_unslash( $_GET['eh_case_search'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	);

	$params = array_merge( $params, $changes );
	$params = array_filter(
		$params,
		static function ( $value ) {
			return '' !== $value && null !== $value;
		}
	);

	return add_query_arg( $params, get_permalink() );
}

/**
 * Render satu kartu kasus dari data CPT kasus.
 *
 * @param WP_Post $case     Post kasus.
 * @param bool    $featured Apakah kartu menjadi sorotan utama.
 * @return string
 */
function eh_case_explorer_render_card( $case, $featured = false ) {
	$post_id       = $case->ID;
	$title         = get_the_title( $post_id );
	$permalink     = get_permalink( $post_id );
	$excerpt       = wp_trim_words( wp_strip_all_tags( get_the_excerpt( $post_id ) ), $featured ? 38 : 26, '…' );
	$date          = get_the_date( get_option( 'date_format' ), $post_id );
	$field_terms   = eh_case_explorer_get_terms( $post_id, 'bidang_hukum' );
	$status_terms  = eh_case_explorer_get_terms( $post_id, 'status_kasus' );
	$thumbnail_id  = get_post_thumbnail_id( $post_id );
	$card_class    = $featured ? 'eh-case-card eh-case-card--featured' : 'eh-case-card';
	$image_size    = $featured ? 'large' : 'medium_large';
	$image_loading = $featured ? 'eager' : 'lazy';

	ob_start();
	?>
	<article class="<?php echo esc_attr( $card_class ); ?>" data-case-id="<?php echo esc_attr( $post_id ); ?>">
		<a class="eh-case-card__media" href="<?php echo esc_url( $permalink ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Baca analisis: %s', 'edukasi-hukum' ), $title ) ); ?>">
			<?php if ( $thumbnail_id ) : ?>
				<?php
				echo wp_get_attachment_image(
					$thumbnail_id,
					$image_size,
					false,
					array(
						'class'    => 'eh-case-card__image',
						'loading'  => $image_loading,
						'decoding' => 'async',
					)
				); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image escapes attributes.
				?>
			<?php else : ?>
				<span class="eh-case-card__placeholder" aria-hidden="true">
					<span class="eh-case-card__placeholder-mark">EH</span>
					<span class="eh-case-card__placeholder-label"><?php esc_html_e( 'Analisis kasus', 'edukasi-hukum' ); ?></span>
				</span>
			<?php endif; ?>
		</a>
		<div class="eh-case-card__body">
			<div class="eh-case-card__eyebrow">
				<?php if ( $featured ) : ?>
					<span class="eh-case-card__feature-mark"><?php esc_html_e( 'Sorotan terbaru', 'edukasi-hukum' ); ?></span>
				<?php endif; ?>
				<?php foreach ( array_slice( $field_terms, 0, 2 ) as $field_term ) : ?>
					<a class="eh-case-card__tag" href="<?php echo esc_url( eh_case_explorer_filter_url( array( 'eh_bidang' => $field_term->slug, 'eh_case_page' => '' ) ) ); ?>"><?php echo esc_html( $field_term->name ); ?></a>
				<?php endforeach; ?>
				<?php if ( ! empty( $status_terms ) ) : ?>
					<span class="eh-case-card__status"><?php echo esc_html( $status_terms[0]->name ); ?></span>
				<?php endif; ?>
			</div>
			<h3 class="eh-case-card__title"><a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a></h3>
			<?php if ( $excerpt ) : ?>
				<p class="eh-case-card__excerpt"><?php echo esc_html( $excerpt ); ?></p>
			<?php endif; ?>
			<div class="eh-case-card__footer">
				<time class="eh-case-card__date" datetime="<?php echo esc_attr( get_the_date( DATE_W3C, $post_id ) ); ?>"><?php echo esc_html( $date ); ?></time>
				<a class="eh-case-card__read" href="<?php echo esc_url( $permalink ); ?>">
					<?php esc_html_e( 'Baca analisis', 'edukasi-hukum' ); ?>
					<span aria-hidden="true">&rarr;</span>
				</a>
			</div>
		</div>
	</article>
	<?php
	return ob_get_clean();
}

/**
 * Render filter, featured case, and cards using published CPT cases.
 *
 * GET-based filtering remains available as a no-JavaScript fallback; the
 * page script enhances it with REST-backed filtering without a full reload.
 *
 * @return string
 */
function eh_case_explorer_shortcode() {
	if ( ! post_type_exists( 'kasus' ) ) {
		return '<p class="eh-notice">' . esc_html__( 'Data Bedah Kasus belum tersedia.', 'edukasi-hukum' ) . '</p>';
	}

	$selected_field = isset( $_GET['eh_bidang'] ) && is_string( $_GET['eh_bidang'] ) ? sanitize_title( wp_unslash( $_GET['eh_bidang'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$selected_status = isset( $_GET['eh_status'] ) && is_string( $_GET['eh_status'] ) ? sanitize_title( wp_unslash( $_GET['eh_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$search          = isset( $_GET['eh_case_search'] ) && is_string( $_GET['eh_case_search'] ) ? sanitize_text_field( wp_unslash( $_GET['eh_case_search'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$current_page    = isset( $_GET['eh_case_page'] ) ? max( 1, absint( $_GET['eh_case_page'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$field_terms     = get_terms(
		array(
			'taxonomy'   => 'bidang_hukum',
			'hide_empty' => true,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);
	$status_terms    = get_terms(
		array(
			'taxonomy'   => 'status_kasus',
			'hide_empty' => true,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);

	if ( is_wp_error( $field_terms ) ) {
		$field_terms = array();
	}
	if ( is_wp_error( $status_terms ) ) {
		$status_terms = array();
	}

	$tax_query = array( 'relation' => 'AND' );
	if ( $selected_field ) {
		$tax_query[] = array(
			'taxonomy' => 'bidang_hukum',
			'field'    => 'slug',
			'terms'    => $selected_field,
		);
	}
	if ( $selected_status ) {
		$tax_query[] = array(
			'taxonomy' => 'status_kasus',
			'field'    => 'slug',
			'terms'    => $selected_status,
		);
	}

	$query_args = array(
		'post_type'           => 'kasus',
		'post_status'         => 'publish',
		'posts_per_page'      => 10,
		'paged'               => $current_page,
		'orderby'             => 'date',
		'order'               => 'DESC',
		'ignore_sticky_posts' => true,
		'no_found_rows'       => false,
	);

	if ( $search ) {
		$query_args['s'] = $search;
	}
	if ( count( $tax_query ) > 1 ) {
		$query_args['tax_query'] = $tax_query;
	}

	$cases         = new WP_Query( $query_args );
	$case_posts    = $cases->posts;
	$featured_case = ( 1 === $current_page && ! empty( $case_posts ) ) ? array_shift( $case_posts ) : null;
	$selected_status_term = $selected_status ? get_term_by( 'slug', $selected_status, 'status_kasus' ) : false;
	$selected_status_id   = ( $selected_status_term && ! is_wp_error( $selected_status_term ) ) ? absint( $selected_status_term->term_id ) : 0;
	$selected_field_term  = $selected_field ? get_term_by( 'slug', $selected_field, 'bidang_hukum' ) : false;
	$selected_field_id    = ( $selected_field_term && ! is_wp_error( $selected_field_term ) ) ? absint( $selected_field_term->term_id ) : 0;

	ob_start();
	?>
	<section class="eh-case-explorer" data-eh-case-explorer data-current-page="<?php echo esc_attr( $current_page ); ?>" data-selected-field="<?php echo esc_attr( $selected_field_id ); ?>" data-selected-status="<?php echo esc_attr( $selected_status_id ); ?>">
		<div class="eh-case-explorer__toolbar">
			<div class="eh-case-explorer__filter-block">
				<p class="eh-case-explorer__filter-label"><?php esc_html_e( 'Jelajahi bidang hukum', 'edukasi-hukum' ); ?></p>
				<nav class="eh-case-explorer__filters" aria-label="<?php esc_attr_e( 'Filter bidang hukum', 'edukasi-hukum' ); ?>">
					<a class="eh-case-filter<?php echo $selected_field_id ? '' : ' is-active'; ?>" href="<?php echo esc_url( eh_case_explorer_filter_url( array( 'eh_bidang' => '', 'eh_case_page' => '' ) ) ); ?>" data-eh-field-filter data-term-id="0" <?php if ( ! $selected_field_id ) : ?>aria-current="true"<?php endif; ?>><?php esc_html_e( 'Semua bidang', 'edukasi-hukum' ); ?></a>
					<?php foreach ( $field_terms as $term ) : ?>
						<a class="eh-case-filter<?php echo ( $selected_field_id === (int) $term->term_id ) ? ' is-active' : ''; ?>" href="<?php echo esc_url( eh_case_explorer_filter_url( array( 'eh_bidang' => $term->slug, 'eh_case_page' => '' ) ) ); ?>" data-eh-field-filter data-term-id="<?php echo esc_attr( $term->term_id ); ?>" <?php if ( $selected_field_id === (int) $term->term_id ) : ?>aria-current="true"<?php endif; ?>><?php echo esc_html( $term->name ); ?></a>
					<?php endforeach; ?>
				</nav>
			</div>

			<form class="eh-case-explorer__search" method="get" action="<?php echo esc_url( get_permalink() ); ?>" role="search" data-eh-case-search>
				<input type="hidden" name="eh_bidang" value="<?php echo esc_attr( $selected_field ); ?>" data-eh-search-field>
				<label class="screen-reader-text" for="eh-case-search"><?php esc_html_e( 'Cari judul atau isi kasus', 'edukasi-hukum' ); ?></label>
				<div class="eh-case-search__input-wrap">
					<span class="eh-case-search__icon" aria-hidden="true">⌕</span>
					<input id="eh-case-search" type="search" name="eh_case_search" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Cari kasus atau kata kunci…', 'edukasi-hukum' ); ?>" autocomplete="off" data-eh-search-input>
				</div>
				<label class="screen-reader-text" for="eh-case-status"><?php esc_html_e( 'Filter status kasus', 'edukasi-hukum' ); ?></label>
				<select id="eh-case-status" name="eh_status" data-eh-status-filter>
					<option value=""><?php esc_html_e( 'Semua status', 'edukasi-hukum' ); ?></option>
					<?php foreach ( $status_terms as $term ) : ?>
						<option value="<?php echo esc_attr( $term->slug ); ?>" data-term-id="<?php echo esc_attr( $term->term_id ); ?>" <?php selected( $selected_status, $term->slug ); ?>><?php echo esc_html( $term->name ); ?></option>
					<?php endforeach; ?>
				</select>
				<button type="submit" class="eh-case-search__submit"><?php esc_html_e( 'Cari', 'edukasi-hukum' ); ?></button>
			</form>
		</div>

		<p class="eh-case-explorer__status" role="status" aria-live="polite" data-eh-case-status><?php echo esc_html( sprintf( _n( '%s kasus ditemukan', '%s kasus ditemukan', (int) $cases->found_posts, 'edukasi-hukum' ), number_format_i18n( (int) $cases->found_posts ) ) ); ?></p>

		<?php if ( $featured_case ) : ?>
			<div class="eh-case-explorer__featured" data-eh-case-featured>
				<?php echo eh_case_explorer_render_card( $featured_case, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escapes all dynamic fields. ?>
			</div>
		<?php else : ?>
			<div class="eh-case-explorer__featured" data-eh-case-featured hidden></div>
		<?php endif; ?>

		<div class="eh-case-explorer__grid" data-eh-case-grid>
			<?php foreach ( $case_posts as $case_post ) : ?>
				<?php echo eh_case_explorer_render_card( $case_post ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escapes all dynamic fields. ?>
			<?php endforeach; ?>
		</div>

		<?php if ( empty( $cases->posts ) ) : ?>
			<div class="eh-case-explorer__empty" data-eh-case-empty>
				<span class="eh-case-explorer__empty-mark" aria-hidden="true">EH</span>
				<h3><?php esc_html_e( 'Belum ada kasus yang sesuai', 'edukasi-hukum' ); ?></h3>
				<p><?php esc_html_e( 'Coba ubah kata kunci atau pilih bidang hukum lainnya.', 'edukasi-hukum' ); ?></p>
				<a href="<?php echo esc_url( get_permalink() ); ?>"><?php esc_html_e( 'Hapus semua filter', 'edukasi-hukum' ); ?></a>
			</div>
		<?php else : ?>
			<div class="eh-case-explorer__empty" data-eh-case-empty hidden>
				<span class="eh-case-explorer__empty-mark" aria-hidden="true">EH</span>
				<h3><?php esc_html_e( 'Belum ada kasus yang sesuai', 'edukasi-hukum' ); ?></h3>
				<p><?php esc_html_e( 'Coba ubah kata kunci atau pilih bidang hukum lainnya.', 'edukasi-hukum' ); ?></p>
			</div>
		<?php endif; ?>

		<?php if ( $cases->max_num_pages > 1 ) : ?>
			<nav class="eh-case-pagination" aria-label="<?php esc_attr_e( 'Navigasi halaman kasus', 'edukasi-hukum' ); ?>" data-eh-case-pagination>
				<?php for ( $page = 1; $page <= (int) $cases->max_num_pages; $page++ ) : ?>
					<a href="<?php echo esc_url( eh_case_explorer_filter_url( array( 'eh_case_page' => $page ) ) ); ?>" data-eh-case-page="<?php echo esc_attr( $page ); ?>" <?php if ( $current_page === $page ) : ?>aria-current="page"<?php endif; ?>><?php echo esc_html( $page ); ?></a>
				<?php endfor; ?>
			</nav>
		<?php else : ?>
			<nav class="eh-case-pagination" aria-label="<?php esc_attr_e( 'Navigasi halaman kasus', 'edukasi-hukum' ); ?>" data-eh-case-pagination hidden></nav>
		<?php endif; ?>
	</section>
	<?php
	wp_reset_postdata();
	return ob_get_clean();
}
add_shortcode( 'eh_case_explorer', 'eh_case_explorer_shortcode' );
