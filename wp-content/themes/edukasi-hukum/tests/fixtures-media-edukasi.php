<?php
/**
 * Create (or remove) throw-away Media Edukasi fixtures for the HTTP tests.
 *
 * This script is for a local development site only. It never touches existing
 * content: every post it creates is flagged with meta `_eh_test_fixture` and
 * `--cleanup` deletes only posts carrying that flag.
 *
 * Run with the site loaded (e.g. via php-wasm-cli or `wp eval-file`):
 *
 *   php-wasm-cli tests/fixtures-media-edukasi.php            # create/update
 *   php-wasm-cli tests/fixtures-media-edukasi.php --cleanup  # delete fixtures
 *
 * @package Edukasi_Hukum
 */

if ( ! defined( 'ABSPATH' ) ) {
	require_once '/tmp/wp/wp-load.php';
}

if ( ! defined( 'WPINC' ) ) {
	echo "WordPress is not loaded.\n";
	exit( 1 );
}

/**
 * Fixture definitions: slug, title, type, Link Materi, thumbnail, status.
 *
 * @return array
 */
function eh_test_media_fixtures() {
	return array(
		array( 'fx-video-direct-nothumb', 'FX Video MP4 Tanpa Thumbnail', 'video', 'https://cdn.example.test/video-nothumb.mp4', false, 'publish' ),
		array( 'fx-pdf-nothumb', 'FX PDF Tanpa Thumbnail', 'pdf', 'https://cdn.example.test/ringkasan-nothumb.pdf', false, 'publish' ),
		array( 'fx-infografis-nothumb', 'FX Infografis Tanpa Thumbnail', 'infografis', 'https://cdn.example.test/infografis-nothumb.png', false, 'publish' ),
		array( 'fx-artikel-nothumb', 'FX Artikel Tanpa Thumbnail', 'artikel', '', false, 'publish' ),
		array( 'fx-podcast-nothumb', 'FX Podcast Tanpa Thumbnail', 'podcast', 'https://open.spotify.com/episode/6rq6FgQbHpFqYlhD2yqQkJ', false, 'publish' ),
		array( 'fx-video-youtube', 'FX Video YouTube', 'video', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', true, 'publish' ),
		array( 'fx-video-direct', 'FX Video Direct MP4', 'video', 'https://cdn.example.test/video.mp4', true, 'publish' ),
		array( 'fx-video-other', 'FX Video Halaman Lain', 'video', 'https://www.facebook.com/watch/?v=123', true, 'publish' ),
		array( 'fx-video-nolink', 'FX Video Tanpa Tautan', 'video', '', true, 'publish' ),
		array( 'fx-nothumb', 'FX Video Tanpa Thumbnail', 'video', 'https://youtu.be/dQw4w9WgXcQ', false, 'publish' ),
		array( 'fx-pdf', 'FX PDF Ringkasan', 'pdf', 'https://cdn.example.test/ringkasan.pdf', true, 'publish' ),
		array( 'fx-infografis', 'FX Infografis Dengan Link', 'infografis', 'https://cdn.example.test/infografis-full.png', true, 'publish' ),
		array( 'fx-infografis-nolink', 'FX Infografis Tanpa Link', 'infografis', '', true, 'publish' ),
		array( 'fx-artikel', 'FX Artikel Tanpa Link', 'artikel', '', true, 'publish' ),
		array( 'fx-artikel-link', 'FX Artikel Dengan Link', 'artikel', 'https://example.test/sumber-artikel', true, 'publish' ),
		array( 'fx-podcast-spotify', 'FX Podcast Spotify', 'podcast', 'https://open.spotify.com/episode/6rq6FgQbHpFqYlhD2yqQkJ', true, 'publish' ),
		array( 'fx-podcast-direct', 'FX Podcast MP3', 'podcast', 'https://cdn.example.test/episode.mp3', true, 'publish' ),
		array( 'fx-podcast-other', 'FX Podcast Halaman', 'podcast', 'https://example.test/halaman-episode', true, 'publish' ),
		array( 'fx-draft-video', 'FX DRAFT Video', 'video', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', true, 'draft' ),
	);
}

$cleanup = in_array( '--cleanup', $argv ?? array(), true );
$existing = get_posts(
	array(
		'post_type'      => 'media-edukasi',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'meta_key'       => '_eh_test_fixture',
		'fields'         => 'ids',
	)
);

if ( $cleanup ) {
	foreach ( $existing as $id ) {
		wp_delete_post( $id, true );
	}
	echo 'Deleted ' . count( $existing ) . " fixture(s).\n";
	exit( 0 );
}

$thumb_id = (int) get_post_thumbnail_id( 31 );
if ( ! $thumb_id ) {
	$thumb = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_mime_type' => 'image', 'posts_per_page' => 1, 'fields' => 'ids' ) );
	$thumb_id = $thumb ? (int) $thumb[0] : 0;
}

$ids = array();
foreach ( eh_test_media_fixtures() as $f ) {
	list( $slug, $title, $type, $link, $thumb, $status ) = $f;
	$post_id = get_posts(
		array(
			'post_type'      => 'media-edukasi',
			'post_status'    => 'any',
			'name'           => $slug,
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	$postarr = array(
		'post_type'    => 'media-edukasi',
		'post_status'  => $status,
		'post_title'   => $title,
		'post_name'    => $slug,
		'post_excerpt' => 'Fixture uji otomatis Media Edukasi (bukan konten situs).',
		'post_content' => '<!-- wp:paragraph --><p>FX_ARTIKEL_CONTENT — fixture uji otomatis Media Edukasi; bukan konten situs.</p><!-- /wp:paragraph -->',
		'meta_input'   => array(
			'_eh_test_fixture' => 1,
			'eh_link_materi'   => $link,
		),
	);
	if ( $post_id ) {
		$postarr['ID'] = $post_id[0];
		$created       = wp_update_post( $postarr, true );
	} else {
		$created = wp_insert_post( $postarr, true );
	}
	if ( is_wp_error( $created ) ) {
		echo 'ERROR ' . $slug . ': ' . $created->get_error_message() . "\n";
		continue;
	}
	wp_set_object_terms( $created, array( $type ), 'jenis_media' );
	if ( $thumb && $thumb_id ) {
		set_post_thumbnail( $created, $thumb_id );
	} else {
		delete_post_thumbnail( $created );
	}
	$ids[ $slug ] = (int) $created;
}
echo 'Fixtures: ' . count( $ids ) . "\n";
foreach ( $ids as $slug => $id ) {
	echo $slug . '=' . $id . "\n";
}
