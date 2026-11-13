<?php
/** Isolated admin dashboard tests; WordPress and database APIs are stubbed. */
define( 'ABSPATH', __DIR__ );
define( 'EH_CORE_FILE', dirname( __DIR__ ) . '/edukasi-hukum-core.php' );
define( 'EH_CORE_VERSION', '0.1.0-test' );
$GLOBALS['hooks'] = array();
$GLOBALS['menus'] = array();
$GLOBALS['submenus'] = array();
$GLOBALS['post_types'] = array();
$GLOBALS['taxonomies'] = array();
$GLOBALS['roles'] = array(
	1 => array( 'administrator' ),
	2 => array( 'editor' ),
	3 => array( 'author' ),
	4 => array( 'contributor' ),
	5 => array( 'subscriber' ),
);
$GLOBALS['current_user'] = 1;
$GLOBALS['counts'] = array(
	'post'           => (object) array( 'publish' => 2, 'draft' => 1, 'pending' => 0, 'future' => 0, 'private' => 0, 'auto-draft' => 3, 'trash' => 2 ),
	'kasus'          => (object) array( 'publish' => 4, 'draft' => 0, 'pending' => 1, 'future' => 0, 'private' => 0, 'auto-draft' => 0, 'trash' => 0 ),
	'media-edukasi'  => (object) array( 'publish' => 3, 'draft' => 1, 'pending' => 0, 'future' => 0, 'private' => 0, 'auto-draft' => 0, 'trash' => 0 ),
	'agenda'         => (object) array( 'publish' => 2, 'draft' => 1, 'pending' => 0, 'future' => 1, 'private' => 0, 'auto-draft' => 0, 'trash' => 0 ),
	'eh_pertanyaan'  => (object) array( 'publish' => 0, 'draft' => 0, 'pending' => 5, 'future' => 0, 'private' => 0 ),
);
function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) { $GLOBALS['hooks'][ $hook ][] = $callback; }
function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) { $GLOBALS['hooks'][ $hook ][] = $callback; }
function __( $text, $domain = '' ) { return $text; }
function esc_html__( $text, $domain = '' ) { return htmlspecialchars( $text, ENT_QUOTES ); }
function esc_html_e( $text, $domain = '' ) { echo esc_html__( $text, $domain ); }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES ); }
function esc_attr( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES ); }
function esc_url( $url ) { return htmlspecialchars( $url, ENT_QUOTES ); }
function admin_url( $url ) { return 'https://example.test/wp-admin/' . $url; }
function plugins_url( $path, $file ) { return 'https://example.test/plugins/' . $path; }
function wp_enqueue_style( ...$args ) { $GLOBALS['enqueued_style'] = $args; }
function remove_menu_page( $slug ) { $GLOBALS['removed_menu'] = $slug; }
function add_menu_page( ...$args ) { $GLOBALS['menus'][] = $args; }
function add_submenu_page( ...$args ) { $GLOBALS['submenus'][] = $args; }
function get_userdata( $id ) { return isset( $GLOBALS['roles'][ $id ] ) ? (object) array( 'roles' => $GLOBALS['roles'][ $id ] ) : false; }
function current_user_can( $cap ) { return in_array( $cap, array( 'eh_view_editorial_dashboard', 'eh_manage_questions', 'eh_manage_case_submissions' ), true ) && (bool) array_intersect( array( 'administrator', 'editor' ), $GLOBALS['roles'][ $GLOBALS['current_user'] ] ); }
function post_type_exists( $type ) { return in_array( $type, array( 'post', 'kasus', 'media-edukasi', 'agenda', 'eh_pertanyaan', 'usulan-kasus' ), true ); }
function wp_count_posts( $type, $perm = '' ) { return $GLOBALS['counts'][ $type ] ?? false; }
function get_post_stati( $args = array(), $output = 'names' ) { return array( 'publish', 'draft', 'pending', 'future', 'private', 'auto-draft', 'inherit', 'trash' ); }
function absint( $value ) { return abs( (int) $value ); }
function number_format_i18n( $number ) { return number_format( $number ); }
function is_wp_error( $thing ) { return false; }
function wp_die( $message ) { throw new Exception( $message ); }
function taxonomy_exists( $taxonomy ) { return in_array( $taxonomy, array( 'bidang_hukum', 'topik', 'jenis_media', 'status_kasus' ), true ); }
function get_terms( $args ) { return array( (object) array( 'slug' => 'pidana', 'name' => 'Pidana' ), (object) array( 'slug' => 'perdata', 'name' => 'Perdata' ) ); }
function selected( $selected, $current = true, $echo = true ) { $result = (string) $selected === (string) $current ? ' selected="selected"' : ''; if ( $echo ) { echo $result; } return $result; }
function sanitize_key( $key ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) ); }
function sanitize_title( $title ) { return strtolower( preg_replace( '/[^a-z0-9\-]/', '', $title ) ); }
function wp_unslash( $value ) { return stripslashes( $value ); }
function get_term_by( $field, $value, $taxonomy ) { return 'pidana' === $value ? (object) array( 'term_id' => 7 ) : false; }
function is_admin() { return true; }
function register_post_type( $slug, $args ) { $GLOBALS['post_types'][ $slug ] = $args; }
function register_taxonomy( $slug, $object_type, $args ) { $GLOBALS['taxonomies'][ $slug ] = array( $object_type, $args ); }
function add_meta_box( ...$args ) {}
function wp_nonce_field( ...$args ) {}
function wp_is_post_autosave( $id ) { return false; }
function wp_is_post_revision( $id ) { return false; }
function get_post_meta( $id, $key, $single ) { return ''; }
function get_the_date( $format, $id ) { return '2026-11-13'; }
function get_post_status( $id ) { return 'pending'; }
function esc_textarea( $value ) { return htmlspecialchars( $value, ENT_QUOTES ); }
function print_check( $condition, $message ) { if ( ! $condition ) { throw new Exception( 'FAIL: ' . $message ); } }
class WP_Query {
	public $found_posts = 6;
	public $args;
	public function __construct( $args ) { $this->args = $args; $GLOBALS['dashboard_query_args'] = $args; }
}
class Test_Admin_Query {
	public $vars = array( 'post_type' => 'post' );
	public function is_main_query() { return true; }
	public function get( $key ) { return $this->vars[ $key ] ?? ''; }
	public function set( $key, $value ) { $this->vars[ $key ] = $value; }
}
require dirname( __DIR__ ) . '/includes/post-types/kasus.php';
require dirname( __DIR__ ) . '/includes/post-types/media-edukasi.php';
require dirname( __DIR__ ) . '/includes/post-types/agenda.php';
require dirname( __DIR__ ) . '/includes/post-types/usulan-kasus.php';
require dirname( __DIR__ ) . '/includes/pertanyaan.php';
require dirname( __DIR__ ) . '/includes/taxonomies/bidang-hukum.php';
require dirname( __DIR__ ) . '/includes/admin-dashboard.php';

/** Role mapping is deliberate; no manage_options dependency. */
foreach ( array( 1, 2 ) as $user_id ) {
	print_check( array( 'edit_others_posts' ) === eh_core_dashboard_capability( array(), 'eh_view_editorial_dashboard', $user_id ), 'Admin/Editor access' );
}
foreach ( array( 0, 3, 4, 5, 99 ) as $user_id ) {
	print_check( array( 'do_not_allow' ) === eh_core_dashboard_capability( array(), 'eh_view_editorial_dashboard', $user_id ), 'non-editor access denied' );
}
print_check( array( 'edit_posts' ) === eh_core_dashboard_capability( array( 'edit_posts' ), 'unrelated_cap', 3 ), 'unrelated capabilities untouched' );

/** Existing CPTs are reused and nested under the custom admin menu. */
eh_core_register_kasus();
eh_core_register_media_edukasi();
eh_core_register_agenda();
eh_core_register_usulan_kasus();
eh_core_register_pertanyaan();
foreach ( array( 'kasus', 'media-edukasi', 'agenda', 'usulan-kasus', 'eh_pertanyaan' ) as $type ) {
	print_check( 'eh-dashboard' === $GLOBALS['post_types'][ $type ]['show_in_menu'], $type . ' uses dashboard menu parent' );
}
print_check( false === $GLOBALS['post_types']['usulan-kasus']['public'] && false === $GLOBALS['post_types']['usulan-kasus']['show_in_rest'], 'case CPT remains private/non-REST' );
print_check( false === $GLOBALS['post_types']['eh_pertanyaan']['public'] && false === $GLOBALS['post_types']['eh_pertanyaan']['show_in_rest'], 'question CPT remains private/non-REST' );

/** Counts are live WordPress counts, excluding auto-drafts and trash. */
print_check( 3 === eh_core_dashboard_content_count( 'post' ), 'article total excludes auto-draft/trash' );
print_check( 5 === eh_core_dashboard_pending_question_count(), 'pending question total' );
print_check( 6 === eh_core_dashboard_pending_case_count(), 'pending case moderation total' );
print_check( 'usulan-kasus' === $GLOBALS['dashboard_query_args']['post_type'] && 'pending' === $GLOBALS['dashboard_query_args']['post_status'], 'case count queries private pending CPT' );
print_check( 'eh_status_moderasi' === $GLOBALS['dashboard_query_args']['meta_query'][0]['key'] && 'menunggu' === $GLOBALS['dashboard_query_args']['meta_query'][0]['value'], 'case count uses moderation state' );
$GLOBALS['current_user'] = 3;
print_check( 0 === eh_core_dashboard_pending_question_count() && 0 === eh_core_dashboard_pending_case_count(), 'private moderation counts concealed from author' );
$GLOBALS['current_user'] = 1;
$cards = eh_core_dashboard_cards();
print_check( 6 === count( $cards ), 'six dashboard cards' );
print_check( array( 3, 5, 4, 4, 5, 6 ) === array( $cards[0]['count'], $cards[1]['count'], $cards[2]['count'], $cards[3]['count'], $cards[4]['count'], $cards[5]['count'] ), 'all six cards use database count sources' );
print_check( 'https://example.test/wp-admin/edit.php?post_type=kasus' === $cards[1]['url'], 'case card direct admin link' );

/** Dashboard navigation and render links are registered for a custom cap. */
eh_core_register_dashboard_menu();
eh_core_register_article_admin_menu();
print_check( 'eh_view_editorial_dashboard' === $GLOBALS['menus'][0][2], 'menu does not require manage_options' );
print_check( 'eh-dashboard' === $GLOBALS['menus'][0][3], 'dashboard slug' );
print_check( 'edit_posts' === $GLOBALS['submenus'][1][3] && 'edit.php' === $GLOBALS['submenus'][1][4], 'native articles list link' );
$GLOBALS['submenu']['eh-dashboard'] = array(
	array( 'Agenda', 'edit_posts', 'edit.php?post_type=agenda' ),
	array( 'Pertanyaan', 'eh_manage_questions', 'edit.php?post_type=eh_pertanyaan' ),
	array( 'Ringkasan', 'eh_view_editorial_dashboard', 'eh-dashboard' ),
	array( 'Kasus', 'edit_posts', 'edit.php?post_type=kasus' ),
	array( 'Usulan', 'eh_manage_case_submissions', 'edit.php?post_type=usulan-kasus' ),
	array( 'Media', 'edit_posts', 'edit.php?post_type=media-edukasi' ),
	array( 'Artikel Edukasi', 'edit_posts', 'edit.php' ),
);
eh_core_order_editorial_admin_menu();
$menu_slugs = array_map( static function ( $item ) { return $item[2]; }, $GLOBALS['submenu']['eh-dashboard'] );
print_check( array( 'eh-dashboard', 'edit.php', 'edit.php?post_type=kasus', 'edit.php?post_type=media-edukasi', 'edit.php?post_type=agenda', 'edit.php?post_type=eh_pertanyaan', 'edit.php?post_type=usulan-kasus' ) === $menu_slugs, 'menu order and native Posts menu removal' );
print_check( 'edit.php' === $GLOBALS['removed_menu'], 'duplicate core Posts top-level removed' );
eh_core_enqueue_dashboard_assets( 'edit.php' );
print_check( ! isset( $GLOBALS['enqueued_style'] ), 'dashboard CSS not loaded on other admin pages' );
eh_core_enqueue_dashboard_assets( 'toplevel_page_eh-dashboard' );
print_check( 'eh-core-admin-dashboard' === $GLOBALS['enqueued_style'][0], 'dashboard CSS enqueued on its screen' );
$dashboard_css = file_get_contents( dirname( __DIR__ ) . '/assets/css/admin-dashboard.css' );
foreach ( array( '#142b4c', '#c8963e', '#faf8f4', 'repeat(3, minmax(0, 1fr))', 'repeat(2, minmax(0, 1fr))', 'max-width: 600px', 'prefers-reduced-motion' ) as $css_requirement ) {
	print_check( str_contains( $dashboard_css, $css_requirement ), 'dashboard responsive styling: ' . $css_requirement );
}
ob_start();
eh_core_render_editorial_dashboard();
$html = ob_get_clean();
foreach ( array( 'Dashboard Edukasi Hukum', 'Artikel Edukasi', 'Bedah Kasus', 'Media Edukasi', 'Agenda Kegiatan', 'Pertanyaan Menunggu Pemeriksaan', 'Usulan Kasus Menunggu Moderasi', 'eh-admin-dashboard__card' ) as $needle ) {
	print_check( str_contains( $html, $needle ), 'dashboard output: ' . $needle );
}
$GLOBALS['current_user'] = 2;
ob_start();
eh_core_render_editorial_dashboard();
$editor_html = ob_get_clean();
print_check( str_contains( $editor_html, 'Dashboard Edukasi Hukum' ), 'editor dashboard render allowed' );
$GLOBALS['current_user'] = 3;
try {
	ob_start();
	eh_core_render_editorial_dashboard();
	print_check( false, 'author render denied' );
} catch ( Exception $exception ) {
	print_check( str_contains( $exception->getMessage(), 'tidak memiliki izin' ), 'author render denied' );
}

/** Native list table columns and filters are tailored to actual content types. */
$columns = eh_core_admin_content_columns( array( 'cb' => 'Select', 'title' => 'Title', 'date' => 'Date' ) );
print_check( isset( $columns['eh_content_status'] ) && array_search( 'eh_content_status', array_keys( $columns ), true ) === 2, 'status column follows title' );
print_check( 'Menunggu Pemeriksaan' === eh_core_admin_status_label( 'pending', true ), 'question moderation label' );
print_check( 'Disetujui untuk Penyuntingan' === eh_core_case_moderation_statuses()['disetujui'], 'approval remains editing-only' );
$_GET = array( 'eh_filter_taxonomy' => 'pidana', 'eh_filter_post_status' => 'draft' );
$query = new Test_Admin_Query();
eh_core_admin_filter_list_query( $query );
print_check( 'draft' === $query->get( 'post_status' ), 'post status filter applied' );
print_check( 'bidang_hukum' === $query->get( 'tax_query' )[0]['taxonomy'], 'field-of-law filter applied' );
$_GET = array( 'eh_filter_post_status' => 'pending' );
$query = new Test_Admin_Query();
$query->vars['post_type'] = 'eh_pertanyaan';
eh_core_admin_filter_list_query( $query );
print_check( 'pending' === $query->get( 'post_status' ), 'question review status filter applied' );
ob_start();
eh_core_admin_question_column_value( 'eh_question_review_status', 18 );
$question_status_html = ob_get_clean();
print_check( 'Menunggu Pemeriksaan' === $question_status_html, 'question moderation status column' );
$_GET = array( 'eh_filter_status_moderasi' => 'ditolak' );
$query = new Test_Admin_Query();
$query->vars['post_type'] = 'usulan-kasus';
eh_core_admin_filter_list_query( $query );
print_check( 'ditolak' === $query->get( 'meta_query' )[0]['value'], 'moderation filter applied' );
$_GET = array( 'eh_filter_status_moderasi' => 'publish' );
$query = new Test_Admin_Query();
$query->vars['post_type'] = 'usulan-kasus';
eh_core_admin_filter_list_query( $query );
print_check( '' === $query->get( 'meta_query' ), 'invalid moderation filter ignored' );

echo "PASS: isolated Admin/Editor dashboard access, database-backed counts, CPT menu reuse, native content links, private moderation and list filters\n";
