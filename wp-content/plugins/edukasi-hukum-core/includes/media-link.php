<?php
/**
 * Link Materi — satu field URL utama untuk Media Edukasi.
 *
 * Nilai disimpan pada meta `eh_link_materi` dan hanya menerima URL absolut
 * http/https. Field admin berupa meta box PHP yang kompatibel dengan editor
 * blok (tanpa aset JS baru), sehingga admin tidak perlu membuka panel Custom
 * Fields yang tersembunyi untuk mengisi tautan materi.
 *
 * @package Edukasi_Hukum_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the Link Materi post meta for the Media Edukasi CPT.
 *
 * @return void
 */
function eh_core_register_media_link_meta() {
	if ( ! post_type_exists( 'media-edukasi' ) ) {
		return;
	}
	register_post_meta(
		'media-edukasi',
		'eh_link_materi',
		array(
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'eh_core_sanitize_link_materi',
			'auth_callback'     => 'eh_core_link_materi_auth',
		)
	);
}
add_action( 'init', 'eh_core_register_media_link_meta', 20 );

/**
 * Only editors of the post may change its material link.
 *
 * @param bool   $allowed  Whether the current user may edit the meta.
 * @param string $meta_key Meta key.
 * @param int    $post_id  Post ID.
 * @return bool
 */
function eh_core_link_materi_auth( $allowed, $meta_key, $post_id ) {
	return current_user_can( 'edit_post', $post_id );
}

/**
 * Check that a value is an empty string or an absolute http(s) URL with a host.
 *
 * @param mixed $value Raw value.
 * @return bool
 */
function eh_core_is_valid_link_materi( $value ) {
	if ( ! is_scalar( $value ) ) {
		return false;
	}
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return true;
	}
	$parts = wp_parse_url( $value );
	if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
		return false;
	}
	if ( ! in_array( strtolower( (string) $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
		return false;
	}
	return 1 === preg_match( '/^[a-z0-9]([a-z0-9\-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9\-]*[a-z0-9])?)+$/i', (string) $parts['host'] );
}

/**
 * Sanitize a material URL: empty or http(s) only, otherwise dropped.
 *
 * Values that are not valid are returned as an empty string so an unsafe or
 * malformed URL can never be stored through REST, the classic editor, or the
 * meta box save path.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function eh_core_sanitize_link_materi( $value ) {
	if ( ! is_scalar( $value ) ) {
		return '';
	}
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return '';
	}
	$value = esc_url_raw( $value, array( 'http', 'https' ) );
	if ( '' === $value || ! eh_core_is_valid_link_materi( $value ) ) {
		return '';
	}
	return $value;
}

/**
 * Add the Link Materi meta box to the Media Edukasi editor.
 *
 * @return void
 */
function eh_core_register_link_materi_meta_box() {
	add_meta_box(
		'eh_link_materi',
		__( 'Link Materi', 'edukasi-hukum-core' ),
		'eh_core_link_materi_meta_box',
		'media-edukasi',
		'side',
		'high',
		array( '__block_editor_compatible_meta_box' => true )
	);
}
add_action( 'add_meta_boxes_media-edukasi', 'eh_core_register_link_materi_meta_box' );

/**
 * Render the Link Materi field.
 *
 * @param WP_Post $post Current post.
 * @return void
 */
function eh_core_link_materi_meta_box( $post ) {
	$value = get_post_meta( $post->ID, 'eh_link_materi', true );
	$value = is_string( $value ) ? $value : '';
	wp_nonce_field( 'eh_link_materi_save', 'eh_link_materi_nonce' );
	?>
	<p class="eh-link-materi-field">
		<label for="eh-link-materi"><strong><?php esc_html_e( 'Link Materi', 'edukasi-hukum-core' ); ?></strong></label>
		<input type="url" id="eh-link-materi" name="eh_link_materi" class="widefat" placeholder="https://" value="<?php echo esc_attr( $value ); ?>" autocomplete="off" spellcheck="false">
		<span class="description"><?php esc_html_e( 'Tautan sumber materi: YouTube/Vimeo atau file video, URL PDF, file audio, atau infografis ukuran penuh. Wajib untuk Video, PDF, dan Podcast; opsional untuk Infografis dan Artikel.', 'edukasi-hukum-core' ); ?></span>
	</p>
	<?php
}

/**
 * Persist the Link Materi field from the editor form.
 *
 * REST saves bypass this handler (no form nonce) and rely on the registered
 * sanitize callback instead. An invalid URL is never stored; the previous value
 * is kept and the admin is redirected back with an error notice.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post object.
 * @return void
 */
function eh_core_save_link_materi( $post_id, $post ) {
	if ( ! $post instanceof WP_Post || 'media-edukasi' !== $post->post_type ) {
		return;
	}
	if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! isset( $_POST['eh_link_materi_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['eh_link_materi_nonce'] ) ), 'eh_link_materi_save' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) || ! isset( $_POST['eh_link_materi'] ) ) {
		return;
	}
	$raw  = is_string( $_POST['eh_link_materi'] ) ? trim( wp_unslash( $_POST['eh_link_materi'] ) ) : '';
	$safe = eh_core_sanitize_link_materi( $raw );
	if ( '' !== $raw && '' === $safe ) {
		add_filter( 'redirect_post_location', 'eh_core_link_materi_error_redirect' );
		return;
	}
	if ( '' === $safe ) {
		delete_post_meta( $post_id, 'eh_link_materi' );
		return;
	}
	update_post_meta( $post_id, 'eh_link_materi', $safe );
}
add_action( 'save_post_media-edukasi', 'eh_core_save_link_materi', 10, 2 );

/**
 * Flag an invalid Link Materi submission in the redirect URL.
 *
 * @param string $location Redirect target.
 * @return string
 */
function eh_core_link_materi_error_redirect( $location ) {
	return add_query_arg( 'eh_link_materi', 'invalid', remove_query_arg( 'eh_link_materi', $location ) );
}

/**
 * Show an admin notice when a Link Materi value was rejected.
 *
 * @return void
 */
function eh_core_link_materi_admin_notice() {
	if ( ! isset( $_GET['eh_link_materi'] ) || 'invalid' !== $_GET['eh_link_materi'] ) {
		return;
	}
	echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Link Materi tidak disimpan karena bukan URL http:// atau https:// yang valid. Nilai sebelumnya tetap dipertahankan.', 'edukasi-hukum-core' ) . '</p></div>';
}
add_action( 'admin_notices', 'eh_core_link_materi_admin_notice' );
