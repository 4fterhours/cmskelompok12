<?php
/**
 * Penerimaan usulan kasus publik ke CPT usulan-kasus yang sudah ada.
 *
 * Tidak ada penyimpanan kedua: pengiriman disimpan sebagai entri privat
 * `usulan-kasus` berstatus pending. IP tidak disimpan bersama usulan;
 * digest HMAC sementara hanya dipakai sebagai kunci throttle.
 *
 * @package Edukasi_Hukum_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Allowed legal fields for the public form.
 *
 * @return array Map of slug to label.
 */
function eh_core_case_fields() {
	return array(
		'pidana'             => __( 'Pidana', 'edukasi-hukum-core' ),
		'perdata'            => __( 'Perdata', 'edukasi-hukum-core' ),
		'ite'                => __( 'ITE', 'edukasi-hukum-core' ),
		'konsumen'           => __( 'Konsumen', 'edukasi-hukum-core' ),
		'ketenagakerjaan'    => __( 'Ketenagakerjaan', 'edukasi-hukum-core' ),
	);
}

/**
 * Create a one-use receipt only after storage succeeded.
 *
 * @return string|false Random receipt, or false if it could not be created.
 */
function eh_core_create_case_receipt() {
	try {
		$token = bin2hex( random_bytes( 32 ) );
	} catch ( Exception $exception ) {
		return false;
	}
	$key    = 'eh_c_receipt_' . hash( 'sha256', $token );
	$expiry = time() + 10 * MINUTE_IN_SECONDS;
	if ( ! add_option( $key, $expiry, '', false ) ) {
		return false;
	}
	if ( ! wp_schedule_single_event( $expiry, 'eh_core_expire_case_receipt', array( $key ) ) ) {
		delete_option( $key );
		return false;
	}
	return $token;
}

/** Clean up unused case receipts after expiration (WP-Cron may run late). */
function eh_core_expire_case_receipt( $key ) {
	if ( is_string( $key ) && preg_match( '/^eh_c_receipt_[a-f0-9]{64}$/D', $key ) ) {
		delete_option( $key );
	}
}
add_action( 'eh_core_expire_case_receipt', 'eh_core_expire_case_receipt' );

/**
 * Atomically consume a live case receipt; concurrent requests cannot both win.
 *
 * @param string $token Bearer receipt from the redirect URL.
 * @return bool Whether an unexpired receipt was consumed.
 */
function eh_core_consume_case_receipt( $token ) {
	if ( ! is_string( $token ) || ! preg_match( '/^[a-f0-9]{64}$/D', $token ) ) {
		return false;
	}
	global $wpdb;
	$key = 'eh_c_receipt_' . hash( 'sha256', $token );
	$deleted = $wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value > %d",
			$key,
			time()
		)
	);
	if ( 1 === $deleted ) {
		wp_cache_delete( $key, 'options' );
		return true;
	}
	return false;
}

/** Redirect to the submitted local page without including submission content. */
function eh_core_case_redirect( $status, $receipt = '' ) {
	$page_id = isset( $_POST['eh_page_id'] ) && is_scalar( $_POST['eh_page_id'] ) ? absint( $_POST['eh_page_id'] ) : 0;
	$target  = $page_id && 'page' === get_post_type( $page_id ) && 'publish' === get_post_status( $page_id ) ? get_permalink( $page_id ) : home_url( '/' );
	$target  = wp_validate_redirect( $target, home_url( '/' ) );
	$target  = $receipt ? add_query_arg( 'eh_case_receipt', $receipt, $target ) : add_query_arg( 'eh_case_status', $status, $target );
	wp_safe_redirect( $target . '#usulan', 303 );
	exit;
}

/** Count Unicode characters; returns false on invalid UTF-8. */
function eh_core_case_text_length( $text ) {
	$length = preg_match_all( '/./us', $text );
	return false === $length ? false : $length;
}

/**
 * Roll back a partially stored submission so no half-saved entry remains
 * without a clear outcome. The throttle is released so the visitor may
 * retry. If the force-delete itself fails, the entry stays private and
 * pending (never public, no receipt issued) and an administrator can
 * remove it; the visitor still receives no success confirmation.
 *
 * @param int    $post_id     Partially stored post ID.
 * @param string $throttle_key Transient throttle key.
 * @return void
 */
function eh_core_case_rollback( $post_id, $throttle_key ) {
	delete_transient( $throttle_key );
	$deleted = wp_delete_post( $post_id, true );
	if ( ! $deleted ) {
		// Keep the CPT's private/pending safeguards; log only the ID so an
		// administrator can locate and remove this incomplete entry without
		// exposing its content or contact details in logs.
		error_log( 'Edukasi Hukum: gagal menghapus usulan kasus parsial dengan ID ' . absint( $post_id ) . '.' );
	}
}

/** Validate and store a public case submission as a private pending entry. */
function eh_core_submit_case() {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		eh_core_case_redirect( 'invalid' );
	}
	$nonce = isset( $_POST['eh_case_nonce'] ) && is_string( $_POST['eh_case_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['eh_case_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'eh_submit_case' ) ) {
		eh_core_case_redirect( 'nonce' );
	}
	$trap = isset( $_POST['eh_website'] ) && is_string( $_POST['eh_website'] ) ? trim( wp_unslash( $_POST['eh_website'] ) ) : '';
	if ( ! isset( $_POST['eh_website'] ) || ! is_string( $_POST['eh_website'] ) || '' !== $trap ) {
		eh_core_case_redirect( 'invalid' );
	}

	$name_raw = isset( $_POST['eh_case_name'] ) && is_string( $_POST['eh_case_name'] ) ? wp_unslash( $_POST['eh_case_name'] ) : '';
	$email_raw = isset( $_POST['eh_case_email'] ) && is_string( $_POST['eh_case_email'] ) ? wp_unslash( $_POST['eh_case_email'] ) : '';
	$title_raw = isset( $_POST['eh_case_title'] ) && is_string( $_POST['eh_case_title'] ) ? wp_unslash( $_POST['eh_case_title'] ) : '';
	$field_raw = isset( $_POST['eh_case_field'] ) && is_string( $_POST['eh_case_field'] ) ? sanitize_key( wp_unslash( $_POST['eh_case_field'] ) ) : '';
	$story_raw = isset( $_POST['eh_case_chronology'] ) && is_string( $_POST['eh_case_chronology'] ) ? wp_unslash( $_POST['eh_case_chronology'] ) : '';

	// Bound raw input before sanitization, then count Unicode characters after.
	if ( strlen( $name_raw ) > 2000 || strlen( $email_raw ) > 2000 || strlen( $title_raw ) > 4000 || strlen( $story_raw ) > 40000 ) {
		eh_core_case_redirect( 'length' );
	}
	$name  = trim( sanitize_text_field( $name_raw ) );
	$email = trim( sanitize_email( $email_raw ) );
	// sanitize_email() returns '' for invalid addresses; a non-empty raw value
	// that sanitizes to '' is an invalid email, not an omitted optional field.
	$email_raw_trim = trim( $email_raw );
	$title = trim( sanitize_text_field( $title_raw ) );
	$story = trim( sanitize_textarea_field( $story_raw ) );

	if ( '' === $title ) {
		eh_core_case_redirect( 'empty' );
	}
	if ( '' === $story ) {
		eh_core_case_redirect( 'empty' );
	}
	$fields = eh_core_case_fields();
	if ( ! isset( $fields[ $field_raw ] ) ) {
		eh_core_case_redirect( 'field' );
	}
	if ( '' !== $email_raw_trim && ( '' === $email || ! is_email( $email ) ) ) {
		eh_core_case_redirect( 'email' );
	}
	$name_length  = eh_core_case_text_length( $name );
	$email_length  = eh_core_case_text_length( $email );
	$title_length = eh_core_case_text_length( $title );
	$story_length = eh_core_case_text_length( $story );
	if ( false === $name_length || false === $email_length || false === $title_length || false === $story_length
		|| $name_length > 120 || $email_length > 254 || $title_length > 200 || $story_length > 5000 ) {
		eh_core_case_redirect( 'length' );
	}
	$consent = isset( $_POST['eh_case_consent'] ) && is_string( $_POST['eh_case_consent'] ) ? wp_unslash( $_POST['eh_case_consent'] ) : '';
	if ( '1' !== $consent ) {
		eh_core_case_redirect( 'consent' );
	}

	$ip = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '';
	if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
		eh_core_case_redirect( 'unavailable' );
	}
	// A salted, temporary digest is used only as a throttle key, never stored with the submission.
	// This transient throttle is a simple mitigation, not absolute spam
	// prevention: it is not atomic, shares limits across NAT/proxy users,
	// and can be bypassed with distributed addresses or concurrent requests.
	$key = 'eh_c_' . hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) );
	if ( get_transient( $key ) ) {
		eh_core_case_redirect( 'rate' );
	}
	set_transient( $key, 1, MINUTE_IN_SECONDS );

	$result = wp_insert_post(
		array(
			'post_type'      => 'usulan-kasus',
			'post_status'    => 'pending',
			'post_title'     => $title,
			'post_content'   => wp_slash( $story ),
			'post_author'    => 0,
			'comment_status' => 'closed',
			'ping_status'    => 'closed',
		),
		true
	);
	if ( is_wp_error( $result ) || ! $result ) {
		delete_transient( $key );
		eh_core_case_redirect( 'unavailable' );
	}

	// Verify important metadata before issuing any success confirmation.
	// update_post_meta() alone is not proof of storage: it returns false
	// both on failure and when the value is unchanged, so the stored value
	// is read back and compared. For a fresh post, a mismatch means the
	// write did not persist. Check metadata_exists() as well as the value,
	// because optional name/contact fields may legitimately be empty and
	// get_post_meta() alone cannot distinguish a missing row from an empty
	// stored value. On any mismatch the partial entry is rolled back and
	// the visitor is told the submission could not be saved (no receipt).
	$important_meta = array(
		'eh_pengirim_nama'    => $name,
		'eh_pengirim_kontak'  => $email,
		'eh_bidang_hukum'     => $fields[ $field_raw ],
		'eh_setuju_pengolahan' => '1',
		'eh_status_moderasi'  => 'menunggu',
	);
	foreach ( $important_meta as $meta_key => $meta_value ) {
		update_post_meta( $result, $meta_key, $meta_value );
		if ( ! metadata_exists( 'post', $result, $meta_key ) || get_post_meta( $result, $meta_key, true ) !== $meta_value ) {
			eh_core_case_rollback( $result, $key );
			eh_core_case_redirect( 'unavailable' );
		}
	}
	update_post_meta( $result, 'eh_catatan_internal', '' );

	// Mirror the validated field into the shared taxonomy when available.
	// The meta value above is authoritative for the dashboard; the term
	// assignment must also succeed, otherwise the entry is rolled back
	// rather than left half-stored.
	if ( function_exists( 'term_exists' ) && function_exists( 'wp_insert_term' ) && function_exists( 'wp_set_post_terms' ) ) {
		$term_id = term_exists( $fields[ $field_raw ], 'bidang_hukum' );
		if ( ! $term_id ) {
			$inserted = wp_insert_term( $fields[ $field_raw ], 'bidang_hukum' );
			$term_id  = is_wp_error( $inserted ) ? 0 : (int) $inserted['term_id'];
		}
		if ( ! $term_id ) {
			eh_core_case_rollback( $result, $key );
			eh_core_case_redirect( 'unavailable' );
		}
		$assigned = wp_set_post_terms( $result, array( (int) $term_id ), 'bidang_hukum', false );
		if ( is_wp_error( $assigned ) || false === $assigned ) {
			eh_core_case_rollback( $result, $key );
			eh_core_case_redirect( 'unavailable' );
		}
	}

	$receipt = eh_core_create_case_receipt();
	if ( ! $receipt ) {
		eh_core_case_redirect( 'confirmation' );
	}
	eh_core_case_redirect( '', $receipt );
}
add_action( 'admin_post_eh_submit_case', 'eh_core_submit_case' );
add_action( 'admin_post_nopriv_eh_submit_case', 'eh_core_submit_case' );
