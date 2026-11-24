<?php
/**
 * Isolated tests for the Jenis Media single-choice picker; WordPress APIs are stubbed.
 *
 * Run: php wp-content/plugins/edukasi-hukum-core/tests/test-media-jenis-media.php
 *
 * @package Edukasi_Hukum_Core
 */

define( 'ABSPATH', __DIR__ );
define( 'EH_CORE_FILE', dirname( __DIR__ ) . '/edukasi-hukum-core.php' );
define( 'EH_CORE_VERSION', '0.3.1-test' );

$GLOBALS['hooks']     = array();
$GLOBALS['terms']     = array();
$GLOBALS['object_terms'] = array();   // post_id => term ids
$GLOBALS['set_calls'] = array();
$GLOBALS['scripts']   = array();
$GLOBALS['localized'] = array();
$GLOBALS['screen']    = null;

function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) { $GLOBALS['hooks'][ $hook ][] = $callback; }
function print_check( $condition, $message ) { if ( ! $condition ) { throw new Exception( 'FAIL: ' . $message ); } }
function is_wp_error( $thing ) { return false; }
function make_term( $id, $slug, $name ) { return (object) array( 'term_id' => $id, 'term_taxonomy_id' => $id + 100, 'slug' => $slug, 'name' => $name ); }
function seed_terms() {
	$GLOBALS['terms'] = array(
		2 => make_term( 2, 'video', 'Video' ),
		3 => make_term( 3, 'infografis', 'Infografis' ),
		4 => make_term( 4, 'podcast', 'Podcast' ),
		5 => make_term( 5, 'pdf', 'PDF' ),
		6 => make_term( 6, 'foto', 'Foto' ),
		7 => make_term( 7, 'artikel', 'Artikel' ),
		8 => make_term( 8, 'poster', 'Poster' ),
	);
}
function get_terms( $args ) {
	if ( 'jenis_media' !== $args['taxonomy'] ) { return array(); }
	$terms = array_values( $GLOBALS['terms'] );
	usort( $terms, static function ( $a, $b ) { return strcmp( $a->name, $b->name ); } );
	return $terms; // alphabetical, like core
}
function get_term( $id, $taxonomy ) { return $GLOBALS['terms'][ (int) $id ] ?? null; }
function get_post( $id ) { return $GLOBALS['posts'][ $id ] ?? null; }
function wp_get_object_terms( $id, $taxonomy, $args ) {
	$ids = $GLOBALS['object_terms'][ $id ] ?? array();
	$terms = array_map( static function ( $tid ) { return $GLOBALS['terms'][ $tid ]; }, $ids );
	$terms = array_filter( $terms );
	usort( $terms, static function ( $a, $b ) { return strcmp( $a->name, $b->name ); } );
	return array_map( static function ( $t ) use ( $args ) { return 'ids' === ( $args['fields'] ?? '' ) ? $t->term_id : $t->term_taxonomy_id; }, $terms );
}
function wp_set_object_terms( $id, $terms, $taxonomy, $append = false ) {
	$GLOBALS['set_calls'][] = array( $id, array_values( (array) $terms ), $taxonomy );
	$GLOBALS['object_terms'][ $id ] = array_values( array_map( 'intval', (array) $terms ) );
	// Mirror core: fire the action again so the recursion guard is exercised.
	$tt = array_map( static function ( $tid ) { return $GLOBALS['terms'][ $tid ]->term_taxonomy_id; }, $GLOBALS['object_terms'][ $id ] );
	do_action_set_object_terms( $id, $terms, $tt, $taxonomy, $append, array() );
	return $tt;
}
function do_action_set_object_terms( ...$args ) {
	foreach ( $GLOBALS['hooks']['set_object_terms'] ?? array() as $cb ) { $cb( ...$args ); }
}
function plugins_url( $path, $file ) { return 'https://example.test/wp-content/plugins/edukasi-hukum-core/' . $path; }
function wp_register_script( ...$args ) { $GLOBALS['scripts']['registered'][ $args[0] ] = $args; }
function wp_enqueue_script( $handle ) { $GLOBALS['scripts']['enqueued'][] = $handle; }
function wp_localize_script( $handle, $name, $data ) { $GLOBALS['localized'][ $handle ] = array( $name, $data ); }
function get_current_screen() { return $GLOBALS['screen']; }

class WP_Post {
	public $ID;
	public $post_type;
	public function __construct( $id, $type ) { $this->ID = $id; $this->post_type = $type; }
}
class Test_Screen {
	public $post_type;
	private $block_editor;
	public function __construct( $post_type, $block_editor ) { $this->post_type = $post_type; $this->block_editor = $block_editor; }
	public function is_block_editor() { return $this->block_editor; }
}

require dirname( __DIR__ ) . '/includes/media-jenis-media.php';

seed_terms();
$GLOBALS['posts'] = array( 10 => new WP_Post( 10, 'media-edukasi' ), 11 => new WP_Post( 11, 'post' ) );

/** Picker order: canonical types first, extra terms after. */
$options = array_map( static function ( $t ) { return $t->slug; }, eh_core_jenis_media_options() );
print_check( array( 'video', 'pdf', 'infografis', 'artikel', 'podcast', 'foto', 'poster' ) === $options, 'picker lists the six types in canonical order, then extras' );

/** Resolution: a newly added term wins; legacy multi-term content resolves by front-end priority. */
print_check( 5 === eh_core_pick_single_jenis_media( array( 2, 5 ), array( 102 ) ), 'switching video -> pdf keeps the new pdf term' );
print_check( 2 === eh_core_pick_single_jenis_media( array( 5, 2 ), array( 102, 105 ) ), 'legacy video+pdf keeps video (front-end priority)' );
print_check( 7 === eh_core_pick_single_jenis_media( array( 6, 7 ), array() ), 'artikel beats foto by priority' );
print_check( 6 === eh_core_pick_single_jenis_media( array( 8, 6 ), array() ), 'known foto beats unknown poster' );
print_check( 3 === eh_core_pick_single_jenis_media( array( 8, 3 ), array() ), 'infografis beats unknown poster' );
print_check( 2 === eh_core_pick_single_jenis_media( array( 8, 2 ), array( 108, 102 ) ), 'unknown extra term never wins over a known type' );
print_check( 0 === eh_core_pick_single_jenis_media( array() ), 'empty list resolves to nothing' );

/** Enforcement hook is attached to set_object_terms for every save path. */
print_check( in_array( 'eh_core_enforce_single_jenis_media', $GLOBALS['hooks']['set_object_terms'], true ), 'enforcement hooked on set_object_terms' );

$GLOBALS['object_terms'] = array( 10 => array( 2, 5 ) );
$GLOBALS['set_calls']   = array();
eh_core_enforce_single_jenis_media( 10, array( 2, 5 ), array( 102, 105 ), 'jenis_media', false, array( 102 ) );
print_check( array( array( 10, array( 5 ), 'jenis_media' ) ) === $GLOBALS['set_calls'], 'two terms are trimmed to the newly added one' );
print_check( array( 5 ) === $GLOBALS['object_terms'][10], 'stored relation is single after trimming' );

$GLOBALS['object_terms'] = array( 10 => array( 2 ) );
$GLOBALS['set_calls']   = array();
eh_core_enforce_single_jenis_media( 10, array( 2 ), array( 102 ), 'jenis_media', false, array() );
print_check( array() === $GLOBALS['set_calls'], 'single term is left untouched' );

$GLOBALS['object_terms'] = array( 10 => array( 6, 7 ) );
$GLOBALS['set_calls']   = array();
eh_core_enforce_single_jenis_media( 10, array( 6, 7 ), array( 106, 107 ), 'jenis_media', false, array( 106, 107 ) );
print_check( array( array( 10, array( 7 ), 'jenis_media' ) ) === $GLOBALS['set_calls'], 'legacy re-save with two old terms keeps the front-end priority (artikel)' );

$GLOBALS['object_terms'] = array( 11 => array( 2, 5 ) );
$GLOBALS['set_calls']   = array();
eh_core_enforce_single_jenis_media( 11, array( 2, 5 ), array( 102, 105 ), 'jenis_media', false, array( 102 ) );
print_check( array() === $GLOBALS['set_calls'] && array( 2, 5 ) === $GLOBALS['object_terms'][11], 'non-media posts are never trimmed' );

$GLOBALS['object_terms'] = array( 10 => array( 2, 5 ) );
$GLOBALS['set_calls']   = array();
eh_core_enforce_single_jenis_media( 10, array( 2, 5 ), array( 102, 105 ), 'bidang_hukum', false, array( 102 ) );
print_check( array() === $GLOBALS['set_calls'], 'other taxonomies are ignored' );

/** Script registration and screen-scoped enqueue with localised term data. */
print_check( in_array( 'eh_core_register_jenis_media_editor_script', $GLOBALS['hooks']['init'], true ), 'script registered on init' );
eh_core_register_jenis_media_editor_script();
$script = $GLOBALS['scripts']['registered']['eh-media-jenis-media'];
print_check( false !== strpos( $script[1], 'assets/js/media-jenis-media.js' ), 'script path points at the picker asset' );
print_check( in_array( 'wp-edit-post', $script[2], true ) && in_array( 'wp-components', $script[2], true ) && in_array( 'wp-data', $script[2], true ), 'script depends on editor, components and data packages' );
print_check( true === $script[4], 'script loads in the footer' );

$GLOBALS['screen'] = new Test_Screen( 'post', true );
eh_core_enqueue_jenis_media_editor_script();
print_check( empty( $GLOBALS['scripts']['enqueued'] ), 'picker is not enqueued for other post types' );

$GLOBALS['screen'] = new Test_Screen( 'media-edukasi', false );
eh_core_enqueue_jenis_media_editor_script();
print_check( empty( $GLOBALS['scripts']['enqueued'] ), 'picker is not enqueued outside the block editor' );

$GLOBALS['screen'] = new Test_Screen( 'media-edukasi', true );
eh_core_enqueue_jenis_media_editor_script();
print_check( array( 'eh-media-jenis-media' ) === ( $GLOBALS['scripts']['enqueued'] ?? array() ), 'picker is enqueued in the Media Edukasi block editor' );
$data = $GLOBALS['localized']['eh-media-jenis-media'];
print_check( 'ehMediaJenisMedia' === $data[0] && 'jenis_media' === $data[1]['restBase'], 'localised object name and rest base' );
print_check( array( 2, 5, 3, 7, 4, 6, 8 ) === array_column( $data[1]['terms'], 'id' ), 'localised term IDs follow the canonical order' );
print_check( array( 'Video', 'PDF', 'Infografis', 'Artikel', 'Podcast', 'Foto', 'Poster' ) === array_column( $data[1]['terms'], 'name' ), 'localised term labels' );
print_check( array( 'video', 'pdf', 'infografis', 'artikel', 'podcast', 'foto', 'poster' ) === array_column( $data[1]['terms'], 'slug' ), 'localised term slugs' );

/** Taxonomy registration itself is untouched (non-hierarchical, REST-exposed). */
$taxonomy_file = file_get_contents( dirname( __DIR__ ) . '/includes/taxonomies/jenis-media.php' );
print_check( false !== strpos( $taxonomy_file, "'hierarchical'      => false" ), 'jenis_media stays non-hierarchical' );
print_check( false !== strpos( $taxonomy_file, "'show_in_rest'      => true" ), 'jenis_media stays REST-exposed' );

echo "PASS test-media-jenis-media\n";
