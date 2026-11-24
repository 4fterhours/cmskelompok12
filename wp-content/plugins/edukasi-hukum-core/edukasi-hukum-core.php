<?php
/**
 * Plugin Name:       Edukasi Hukum Core
 * Description:       Registrasi CPT & taxonomy platform edukasi kasus hukum — logika data terpisah dari tema.
 * Version:           0.2.0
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

define( 'EH_CORE_VERSION', '0.3.1' );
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
require_once EH_CORE_DIR . 'includes/default-terms.php';
require_once EH_CORE_DIR . 'includes/media-link.php';
require_once EH_CORE_DIR . 'includes/media-jenis-media.php';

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
 * Flush rewrite rules on plugin activation/deactivation.
 *
 * CPTs are registered first so their rules are included in the flush.
 * Never called outside activation/deactivation hooks.
 *
 * @return void
 */
function eh_core_flush_rewrite_rules() {
	eh_core_register_kasus();
	eh_core_register_media_edukasi();
	eh_core_register_agenda();
	eh_core_register_usulan_kasus();
	eh_core_register_bidang_hukum();
	eh_core_register_topik();
	eh_core_register_jenis_media();
	eh_core_register_status_kasus();
	eh_core_ensure_default_terms();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'eh_core_flush_rewrite_rules' );
register_deactivation_hook( __FILE__, 'eh_core_flush_rewrite_rules' );
