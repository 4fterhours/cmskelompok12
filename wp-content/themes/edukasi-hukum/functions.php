<?php
/**
 * Fungsi tema Edukasi Hukum.
 *
 * @package Edukasi_Hukum
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/includes/dynamic-content.php';
require_once __DIR__ . '/includes/quiz.php';

/**
 * Menyiapkan dukungan tema block dan gaya editor.
 *
 * @return void
 */
function eh_theme_setup() {
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/eh-styles.css' );
}
add_action( 'after_setup_theme', 'eh_theme_setup' );

/**
 * Memuat stylesheet tema di front end.
 *
 * @return void
 */
function eh_enqueue_styles() {
	$stylesheet_path = get_stylesheet_directory() . '/assets/css/eh-styles.css';
	$version         = file_exists( $stylesheet_path ) ? filemtime( $stylesheet_path ) : '0.1.0';

	wp_enqueue_style(
		'eh-theme',
		get_stylesheet_directory_uri() . '/assets/css/eh-styles.css',
		array(),
		$version
	);
}
add_action( 'wp_enqueue_scripts', 'eh_enqueue_styles' );

/**
 * Memuat gaya Bedah Kasus V2 hanya pada halaman dan single yang membutuhkan.
 *
 * Gaya diisolasi pada file terpisah agar komponen CMS lain tidak berubah.
 * Dependensi pada stylesheet utama menjaga urutan token dan cascade.
 *
 * @return void
 */
function eh_enqueue_bedah_kasus_styles() {
	if ( is_admin() || ( ! is_page( 'bedah-kasus' ) && ! is_singular( 'kasus' ) ) ) {
		return;
	}

	$stylesheet_path = get_stylesheet_directory() . '/assets/css/eh-bedah-kasus.css';
	if ( ! file_exists( $stylesheet_path ) ) {
		return;
	}

	wp_enqueue_style(
		'eh-bedah-kasus',
		get_stylesheet_directory_uri() . '/assets/css/eh-bedah-kasus.css',
		array( 'eh-theme' ),
		filemtime( $stylesheet_path )
	);
}
add_action( 'wp_enqueue_scripts', 'eh_enqueue_bedah_kasus_styles' );

/**
 * Mendaftarkan kategori pola khusus tema.
 *
 * @return void
 */
function eh_register_pattern_categories() {
	register_block_pattern_category(
		'edukasi-hukum',
		array(
			'label'       => __( 'Edukasi Hukum', 'edukasi-hukum' ),
			'description' => __( 'Pola halaman untuk platform Edukasi Hukum.', 'edukasi-hukum' ),
		)
	);
}
add_action( 'init', 'eh_register_pattern_categories', 9 );

/**
 * Memuat polling lokal hanya pada halaman publik Diskusi & Agenda.
 *
 * @return void
 */
function eh_enqueue_local_poll() {
	if ( is_admin() || ! is_page() || ( ! is_page( 'diskusi-agenda' ) && ! is_page_template( 'page-diskusi-agenda' ) ) ) {
		return;
	}

	$script_path = get_stylesheet_directory() . '/assets/js/eh-local-poll.js';
	$version     = file_exists( $script_path ) ? filemtime( $script_path ) : '0.1.0';

	wp_enqueue_script(
		'eh-local-poll',
		get_stylesheet_directory_uri() . '/assets/js/eh-local-poll.js',
		array(),
		$version,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	wp_localize_script(
		'eh-local-poll',
		'ehLocalPoll',
		array(
			'storageKey' => 'eh-poll-opini-kasus-v1:' . home_url( '/' ),
			'ready'      => __( 'Pilih satu jawaban untuk mengaktifkan tombol Kirim Suara.', 'edukasi-hukum' ),
			'saved'      => __( 'Pilihan Anda tersimpan di browser ini: %s. Pilihan ini tidak dihitung secara global.', 'edukasi-hukum' ),
			'error'      => __( 'Pilihan tidak dapat dibaca atau disimpan di browser ini. Periksa izin penyimpanan browser dan coba muat ulang halaman.', 'edukasi-hukum' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'eh_enqueue_local_poll' );

/** Prevent page caches from serving stale guest nonces or another visitor's status. */
function eh_question_page_no_cache() {
	if ( is_page() && ( is_page( 'diskusi-agenda' ) || is_page_template( 'page-diskusi-agenda' ) || is_page( 'kontak-kirim-kasus' ) || is_page_template( 'page-kontak-kirim-kasus' ) ) ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
	}
}
add_action( 'template_redirect', 'eh_question_page_no_cache' );

/** Render the question form in the theme, or an inactive-plugin fallback. */
function eh_question_form_shortcode() {
	if ( ! function_exists( 'eh_core_submit_question' ) ) {
		return '<p class="eh-notice">' . esc_html__( 'Formulir pertanyaan belum tersedia. Silakan coba lagi nanti.', 'edukasi-hukum' ) . '</p>';
	}
	$messages = array(
		'empty'       => __( 'Pertanyaan tidak boleh kosong.', 'edukasi-hukum' ),
		'length'      => __( 'Pertanyaan terlalu panjang. Maksimal 2.000 karakter.', 'edukasi-hukum' ),
		'nonce'       => __( 'Sesi formulir kedaluwarsa atau tidak valid. Muat ulang halaman dan coba lagi.', 'edukasi-hukum' ),
		'invalid'     => __( 'Pengiriman tidak dapat diproses. Silakan coba lagi.', 'edukasi-hukum' ),
		'rate'        => __( 'Terlalu banyak pengiriman dari jaringan ini. Tunggu satu menit dan coba lagi.', 'edukasi-hukum' ),
		'unavailable' => __( 'Pertanyaan belum dapat disimpan. Silakan coba lagi nanti.', 'edukasi-hukum' ),
		'confirmation' => __( 'Konfirmasi tidak tersedia; pertanyaan mungkin sudah tersimpan. Jangan kirim ulang sebelum diperiksa pengelola.', 'edukasi-hukum' ),
	);
	$status = isset( $_GET['eh_question_status'] ) && is_string( $_GET['eh_question_status'] ) ? sanitize_key( wp_unslash( $_GET['eh_question_status'] ) ) : '';
	$receipt = isset( $_GET['eh_question_receipt'] ) && is_string( $_GET['eh_question_receipt'] ) ? wp_unslash( $_GET['eh_question_receipt'] ) : '';
	$success = function_exists( 'eh_core_consume_question_receipt' ) && eh_core_consume_question_receipt( $receipt );
	ob_start();
	?>
	<p><?php esc_html_e( 'Pertanyaan akan diperiksa oleh pengelola dan tidak ditampilkan publik. Jangan sertakan nama, alamat, nomor telepon, email, atau data pribadi lainnya.', 'edukasi-hukum' ); ?></p>
	<?php if ( $success ) : ?>
		<p class="eh-notice" role="status"><?php esc_html_e( 'Pertanyaan terkirim dan menunggu moderasi. Pertanyaan tidak ditampilkan kepada publik.', 'edukasi-hukum' ); ?></p>
	<?php elseif ( isset( $messages[ $status ] ) ) : ?>
		<p class="eh-notice" role="status"><?php echo esc_html( $messages[ $status ] ); ?></p>
	<?php endif; ?>
	<form class="eh-question-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
		<input type="hidden" name="action" value="eh_submit_question">
		<input type="hidden" name="eh_page_id" value="<?php echo esc_attr( get_queried_object_id() ); ?>">
		<?php wp_nonce_field( 'eh_submit_question', 'eh_question_nonce', false ); ?>
		<div class="eh-question-form__trap" aria-hidden="true"><label for="eh-website"><?php esc_html_e( 'Biarkan bidang ini kosong', 'edukasi-hukum' ); ?></label><input id="eh-website" name="eh_website" type="text" tabindex="-1" autocomplete="off"></div>
		<label for="eh-question"><?php esc_html_e( 'Pertanyaan Anda', 'edukasi-hukum' ); ?></label>
		<p id="eh-question-help"><?php esc_html_e( 'Wajib diisi, maksimal 2.000 karakter.', 'edukasi-hukum' ); ?></p>
		<textarea id="eh-question" name="eh_question" rows="5" maxlength="2000" required aria-describedby="eh-question-help"></textarea>
		<button type="submit" class="wp-element-button"><?php esc_html_e( 'Kirim pertanyaan', 'edukasi-hukum' ); ?></button>
	</form>
	<?php
	return ob_get_clean();
}
add_shortcode( 'eh_question_form', 'eh_question_form_shortcode' );

/**
 * Render only our standalone shortcode block when a block template calls a
 * pattern via do_blocks(), where WordPress does not apply the_content filters.
 * Other shortcode blocks are left to WordPress and its normal content pipeline.
 *
 * @param string $block_content Rendered block content.
 * @param array  $block         Parsed block.
 * @return string Rendered form/fallback, or unchanged content.
 */
function eh_render_question_shortcode_block( $block_content, $block ) {
	if ( isset( $block['innerHTML'] ) && '[eh_question_form]' === trim( $block['innerHTML'] ) ) {
		return eh_question_form_shortcode();
	}
	if ( isset( $block['innerHTML'] ) && '[eh_case_form]' === trim( $block['innerHTML'] ) ) {
		return eh_case_form_shortcode();
	}
	// Block templates bypass the_content filters, so shortcodes placed in a
	// core/shortcode block are not expanded by WordPress by default. Expand
	// our own registered eh_* shortcodes here; unknown or malformed blocks
	// are left untouched for WordPress.
	if ( isset( $block['innerHTML'] ) && 1 === substr_count( $block['innerHTML'], '[' ) && 1 === substr_count( $block['innerHTML'], ']' ) && preg_match( '/^\s*\[(eh_[a-z0-9_-]+)(?:\s[^\]]*)?\]\s*$/', $block['innerHTML'], $matches ) ) {
		global $shortcode_tags;
		if ( isset( $shortcode_tags[ $matches[1] ] ) ) {
			return do_shortcode( $block['innerHTML'] );
		}
	}
	return $block_content;
}
add_filter( 'render_block_core/shortcode', 'eh_render_question_shortcode_block', 10, 2 );

/** Render the case-submission form in the theme, or an inactive-plugin fallback. */
function eh_case_form_shortcode() {
	if ( ! function_exists( 'eh_core_submit_case' ) ) {
		return '<p class="eh-notice">' . esc_html__( 'Formulir kirim kasus belum tersedia. Silakan coba lagi nanti.', 'edukasi-hukum' ) . '</p>';
	}
	$messages = array(
		'empty'        => __( 'Judul dan kronologi tidak boleh kosong.', 'edukasi-hukum' ),
		'length'       => __( 'Input terlalu panjang. Periksa batas karakter setiap bidang.', 'edukasi-hukum' ),
		'field'        => __( 'Bidang hukum tidak valid. Pilih salah satu bidang yang tersedia.', 'edukasi-hukum' ),
		'email'        => __( 'Format email kontak tidak valid.', 'edukasi-hukum' ),
		'consent'      => __( 'Persetujuan pemrosesan informasi wajib dicentang.', 'edukasi-hukum' ),
		'nonce'        => __( 'Sesi formulir kedaluwarsa atau tidak valid. Muat ulang halaman dan coba lagi.', 'edukasi-hukum' ),
		'invalid'      => __( 'Pengiriman tidak dapat diproses. Silakan coba lagi.', 'edukasi-hukum' ),
		'rate'         => __( 'Terlalu banyak pengiriman dari jaringan ini. Tunggu satu menit dan coba lagi.', 'edukasi-hukum' ),
		'unavailable'  => __( 'Usulan belum dapat disimpan. Silakan coba lagi nanti.', 'edukasi-hukum' ),
		'confirmation' => __( 'Konfirmasi tidak tersedia; usulan mungkin sudah tersimpan. Jangan kirim ulang sebelum diperiksa pengelola.', 'edukasi-hukum' ),
	);
	$status  = isset( $_GET['eh_case_status'] ) && is_string( $_GET['eh_case_status'] ) ? sanitize_key( wp_unslash( $_GET['eh_case_status'] ) ) : '';
	$receipt = isset( $_GET['eh_case_receipt'] ) && is_string( $_GET['eh_case_receipt'] ) ? wp_unslash( $_GET['eh_case_receipt'] ) : '';
	$success = function_exists( 'eh_core_consume_case_receipt' ) && eh_core_consume_case_receipt( $receipt );
	$fields  = function_exists( 'eh_core_case_fields' ) ? eh_core_case_fields() : array();
	ob_start();
	?>
	<p><?php esc_html_e( 'Informasi yang Anda kirim diproses untuk peninjauan dan moderasi usulan serta komunikasi terkait bila diperlukan. Persetujuan pengiriman ini bukan persetujuan atau izin publikasi. Jika usulan kelak dipertimbangkan untuk dipublikasikan, akan ada proses persetujuan publikasi yang terpisah. Nama dan email hanya digunakan bila diperlukan untuk tindak lanjut. Pengiriman bukan konsultasi hukum dan tidak menjamin publikasi; identitas dan informasi sensitif harus disamarkan sebelum materi dipublikasikan.', 'edukasi-hukum' ); ?></p>
	<p><?php esc_html_e( 'Jangan cantumkan data pribadi pihak lain, nomor identitas, alamat rumah, atau data sensitif yang tidak diperlukan. Versi pertama tidak menerima lampiran.', 'edukasi-hukum' ); ?></p>
	<?php if ( $success ) : ?>
		<p class="eh-notice" role="status"><?php esc_html_e( 'Usulan terkirim dan menunggu moderasi. Usulan tidak ditampilkan kepada publik.', 'edukasi-hukum' ); ?></p>
	<?php elseif ( isset( $messages[ $status ] ) ) : ?>
		<p class="eh-notice" role="status"><?php echo esc_html( $messages[ $status ] ); ?></p>
	<?php endif; ?>
	<form class="eh-case-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
		<input type="hidden" name="action" value="eh_submit_case">
		<input type="hidden" name="eh_page_id" value="<?php echo esc_attr( get_queried_object_id() ); ?>">
		<?php wp_nonce_field( 'eh_submit_case', 'eh_case_nonce', false ); ?>
		<div class="eh-question-form__trap" aria-hidden="true"><label for="eh-case-website"><?php esc_html_e( 'Biarkan bidang ini kosong', 'edukasi-hukum' ); ?></label><input id="eh-case-website" name="eh_website" type="text" tabindex="-1" autocomplete="off"></div>
		<label for="eh-case-name"><?php esc_html_e( 'Nama (opsional)', 'edukasi-hukum' ); ?></label>
		<input id="eh-case-name" name="eh_case_name" type="text" maxlength="120" autocomplete="name">
		<label for="eh-case-email"><?php esc_html_e( 'Email kontak (opsional)', 'edukasi-hukum' ); ?></label>
		<input id="eh-case-email" name="eh_case_email" type="email" maxlength="254" autocomplete="email">
		<label for="eh-case-title"><?php esc_html_e( 'Judul kasus', 'edukasi-hukum' ); ?></label>
		<input id="eh-case-title" name="eh_case_title" type="text" maxlength="200" required>
		<label for="eh-case-field"><?php esc_html_e( 'Bidang hukum', 'edukasi-hukum' ); ?></label>
		<select id="eh-case-field" name="eh_case_field" required>
			<option value=""><?php esc_html_e( 'Pilih bidang hukum', 'edukasi-hukum' ); ?></option>
			<?php foreach ( $fields as $slug => $label ) : ?>
				<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<label for="eh-case-chronology"><?php esc_html_e( 'Kronologi singkat', 'edukasi-hukum' ); ?></label>
		<p id="eh-case-chronology-help"><?php esc_html_e( 'Wajib diisi, maksimal 5.000 karakter. Tulis ringkasan tanpa data pribadi pihak lain.', 'edukasi-hukum' ); ?></p>
		<textarea id="eh-case-chronology" name="eh_case_chronology" rows="6" maxlength="5000" required aria-describedby="eh-case-chronology-help"></textarea>
		<label class="eh-check" for="eh-case-consent"><input id="eh-case-consent" name="eh_case_consent" type="checkbox" value="1" required> <?php esc_html_e( 'Saya setuju informasi yang saya kirim diproses untuk peninjauan dan moderasi usulan serta komunikasi terkait bila diperlukan. Persetujuan ini bukan izin publikasi; jika usulan kelak dipertimbangkan untuk dipublikasikan, diperlukan persetujuan publikasi yang terpisah.', 'edukasi-hukum' ); ?></label>
		<button type="submit" class="wp-element-button"><?php esc_html_e( 'Kirim usulan kasus', 'edukasi-hukum' ); ?></button>
	</form>
	<?php
	return ob_get_clean();
}
add_shortcode( 'eh_case_form', 'eh_case_form_shortcode' );
