<?php
/**
 * Penerimaan dan moderasi pertanyaan privat.
 *
 * @package Edukasi_Hukum_Core
 */

defined( 'ABSPATH' ) || exit;

/** Register a non-public post type with separate, role-restricted capabilities. */
function eh_core_register_pertanyaan() {
	$manage = 'eh_manage_questions';
	register_post_type(
		'eh_pertanyaan',
		array(
			'labels'              => array(
				'name'          => __( 'Pertanyaan', 'edukasi-hukum-core' ),
				'singular_name' => __( 'Pertanyaan', 'edukasi-hukum-core' ),
				'edit_item'     => __( 'Kelola Pertanyaan', 'edukasi-hukum-core' ),
				'all_items'     => __( 'Semua Pertanyaan', 'edukasi-hukum-core' ),
			),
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
			'menu_icon'           => 'dashicons-editor-help',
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
add_action( 'init', 'eh_core_register_pertanyaan' );

/** Limit all question capabilities to users with the Administrator or Editor role. */
function eh_core_question_capability( $caps, $cap, $user_id ) {
	if ( 'eh_manage_questions' !== $cap ) {
		return $caps;
	}
	$user = get_userdata( $user_id );
	if ( ! $user || ! array_intersect( array( 'administrator', 'editor' ), (array) $user->roles ) ) {
		return array( 'do_not_allow' );
	}
	return array( 'edit_others_posts' );
}
add_filter( 'map_meta_cap', 'eh_core_question_capability', 10, 3 );

/** Never allow the question post type to become publicly published. */
function eh_core_question_prevent_publication( $data ) {
	if ( 'eh_pertanyaan' === $data['post_type'] && in_array( $data['post_status'], array( 'publish', 'future' ), true ) ) {
		$data['post_status'] = 'pending';
	}
	return $data;
}
add_filter( 'wp_insert_post_data', 'eh_core_question_prevent_publication' );

/**
 * Create a one-use receipt only after storage succeeded. Store no content or IP.
 * Expiry is enforced on consumption; WP-Cron removes unused expired receipts.
 *
 * @return string|false Random receipt, or false if it could not be created.
 */
function eh_core_create_question_receipt() {
	try {
		$token = bin2hex( random_bytes( 32 ) );
	} catch ( Exception $exception ) {
		return false;
	}
	$key    = 'eh_q_receipt_' . hash( 'sha256', $token );
	$expiry = time() + 10 * MINUTE_IN_SECONDS;
	if ( ! add_option( $key, $expiry, '', false ) ) {
		return false;
	}
	if ( ! wp_schedule_single_event( $expiry, 'eh_core_expire_question_receipt', array( $key ) ) ) {
		delete_option( $key );
		return false;
	}
	return $token;
}

/** Clean up unused receipts after expiration (WP-Cron may run late). */
function eh_core_expire_question_receipt( $key ) {
	if ( is_string( $key ) && preg_match( '/^eh_q_receipt_[a-f0-9]{64}$/D', $key ) ) {
		delete_option( $key );
	}
}
add_action( 'eh_core_expire_question_receipt', 'eh_core_expire_question_receipt' );

/**
 * Atomically consume a live receipt; even concurrent requests cannot both win.
 * A direct conditional delete avoids the get/delete race and object-cache behavior
 * of transients. The only stored value is an expiry timestamp.
 *
 * @param string $token Bearer receipt from the redirect URL.
 * @return bool Whether an unexpired receipt was consumed.
 */
function eh_core_consume_question_receipt( $token ) {
	if ( ! is_string( $token ) || ! preg_match( '/^[a-f0-9]{64}$/D', $token ) ) {
		return false;
	}
	global $wpdb;
	$key = 'eh_q_receipt_' . hash( 'sha256', $token );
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

/** Redirect to the submitted local page without including question content. */
function eh_core_question_redirect( $status, $receipt = '' ) {
	$page_id = isset( $_POST['eh_page_id'] ) && is_scalar( $_POST['eh_page_id'] ) ? absint( $_POST['eh_page_id'] ) : 0;
	$target  = $page_id && 'page' === get_post_type( $page_id ) && 'publish' === get_post_status( $page_id ) ? get_permalink( $page_id ) : home_url( '/' );
	$target  = wp_validate_redirect( $target, home_url( '/' ) );
	$target = $receipt ? add_query_arg( 'eh_question_receipt', $receipt, $target ) : add_query_arg( 'eh_question_status', $status, $target );
	wp_safe_redirect( $target . '#pertanyaan', 303 );
	exit;
}

/** Validate and store a public submission; never use the request IP as post data. */
function eh_core_submit_question() {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		eh_core_question_redirect( 'invalid' );
	}
	$nonce = isset( $_POST['eh_question_nonce'] ) && is_string( $_POST['eh_question_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['eh_question_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'eh_submit_question' ) ) {
		eh_core_question_redirect( 'nonce' );
	}
	$trap = isset( $_POST['eh_website'] ) && is_string( $_POST['eh_website'] ) ? trim( wp_unslash( $_POST['eh_website'] ) ) : '';
	if ( ! isset( $_POST['eh_website'] ) || ! is_string( $_POST['eh_website'] ) || '' !== $trap ) {
		eh_core_question_redirect( 'invalid' );
	}
	$raw = isset( $_POST['eh_question'] ) && is_string( $_POST['eh_question'] ) ? wp_unslash( $_POST['eh_question'] ) : '';
	// Bound raw input before sanitization, then count Unicode characters after sanitization.
	if ( strlen( $raw ) > 16000 ) {
		eh_core_question_redirect( 'length' );
	}
	$question = trim( sanitize_textarea_field( $raw ) );
	if ( '' === $question ) {
		eh_core_question_redirect( 'empty' );
	}
	$length = preg_match_all( '/./us', $question );
	if ( false === $length || $length > 2000 ) {
		eh_core_question_redirect( 'length' );
	}
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '';
	if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
		eh_core_question_redirect( 'unavailable' );
	}
	// A salted, temporary digest is used only as a throttle key, never stored with the question.
	$key = 'eh_q_' . hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) );
	if ( get_transient( $key ) ) {
		eh_core_question_redirect( 'rate' );
	}
	set_transient( $key, 1, MINUTE_IN_SECONDS );
	$result = wp_insert_post(
		array(
			'post_type'      => 'eh_pertanyaan',
			'post_status'    => 'pending',
			'post_title'     => __( 'Pertanyaan pengunjung', 'edukasi-hukum-core' ),
			'post_content'   => wp_slash( $question ),
			'post_author'    => 0,
			'comment_status' => 'closed',
			'ping_status'    => 'closed',
		),
		true
	);
	if ( is_wp_error( $result ) || ! $result ) {
		delete_transient( $key );
		eh_core_question_redirect( 'unavailable' );
	}
	$receipt = eh_core_create_question_receipt();
	if ( ! $receipt ) {
		eh_core_question_redirect( 'confirmation' );
	}
	eh_core_question_redirect( '', $receipt );
}
add_action( 'admin_post_eh_submit_question', 'eh_core_submit_question' );
add_action( 'admin_post_nopriv_eh_submit_question', 'eh_core_submit_question' );
