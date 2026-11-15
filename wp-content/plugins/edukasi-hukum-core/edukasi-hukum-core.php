<?php
/**
 * Plugin Name:       Edukasi Hukum Core
 * Description:       Registrasi CPT & taxonomy platform edukasi kasus hukum — logika data terpisah dari tema.
 * Version:           0.1.0
 * Requires at least: 6.6
 * Requires PHP:      8.0
 * Author:            Edukasi Hukum
 * Text Domain:       edukasi-hukum-core
 * Domain Path:       /languages
 * License:           GPL-2.0-or-later
 *
 * @package Edukasi_Hukum_Core
 */

defined( 'ABSPATH' ) || exit;

define( 'EH_CORE_VERSION', '0.1.0' );
define( 'EH_CORE_FILE', __FILE__ );
define( 'EH_CORE_DIR', plugin_dir_path( __FILE__ ) );

require_once EH_CORE_DIR . 'includes/post-types/kasus.php';
require_once EH_CORE_DIR . 'includes/post-types/media-edukasi.php';
require_once EH_CORE_DIR . 'includes/post-types/agenda.php';
require_once EH_CORE_DIR . 'includes/post-types/usulan-kasus.php';
require_once EH_CORE_DIR . 'includes/kirim-kasus.php';
require_once EH_CORE_DIR . 'includes/pertanyaan.php';
require_once EH_CORE_DIR . 'includes/taxonomies/bidang-hukum.php';
require_once EH_CORE_DIR . 'includes/taxonomies/topik.php';
require_once EH_CORE_DIR . 'includes/taxonomies/jenis-media.php';
require_once EH_CORE_DIR . 'includes/taxonomies/status-kasus.php';
require_once EH_CORE_DIR . 'includes/admin-dashboard.php';

/**
 * Load plugin translations.
 *
 * @return void
 */
function eh_core_load_textdomain() {
	load_plugin_textdomain( 'edukasi-hukum-core', false, dirname( plugin_basename( EH_CORE_FILE ) ) . '/languages' );
}
add_action( 'init', 'eh_core_load_textdomain' );

/**
 * Register the model, grant dedicated capabilities and refresh rewrite rules.
 * Role changes and the flush are persisted by WordPress on activation only.
 *
 * @return void
 */
function eh_core_activate() {
	$capabilities = array(
		'edit_eh_usulan_items', 'edit_others_eh_usulan_items',
		'publish_eh_usulan_items', 'read_private_eh_usulan_items',
		'delete_eh_usulan_items', 'delete_private_eh_usulan_items',
		'delete_published_eh_usulan_items', 'delete_others_eh_usulan_items',
		'edit_private_eh_usulan_items', 'edit_published_eh_usulan_items',
	);
	foreach ( array( 'administrator', 'editor' ) as $role_name ) {
		$role = get_role( $role_name );
		if ( $role ) {
			foreach ( $capabilities as $capability ) {
				$role->add_cap( $capability );
			}
		}
	}
	eh_core_register_kasus();
	eh_core_register_media_edukasi();
	eh_core_register_agenda();
	eh_core_register_usulan_kasus();
	eh_core_register_bidang_hukum();
	eh_core_register_topik();
	eh_core_register_jenis_media();
	eh_core_register_status_kasus();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'eh_core_activate' );

/**
 * Remove the model from memory before flushing its rewrite rules.
 * Content and role capabilities are deliberately retained.
 *
 * @return void
 */
function eh_core_deactivate() {
	foreach ( array( 'bidang_hukum', 'topik', 'jenis_media', 'status_kasus' ) as $taxonomy ) {
		if ( taxonomy_exists( $taxonomy ) ) {
			unregister_taxonomy( $taxonomy );
		}
	}
	foreach ( array( 'kasus', 'media-edukasi', 'agenda', 'usulan-kasus' ) as $post_type ) {
		if ( post_type_exists( $post_type ) ) {
			unregister_post_type( $post_type );
		}
	}
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'eh_core_deactivate' );
