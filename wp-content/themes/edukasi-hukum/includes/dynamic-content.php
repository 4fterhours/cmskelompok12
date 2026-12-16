<?php
/**
 * Dynamic content renderers for the Edukasi Hukum theme.
 *
 * Everything rendered here reads published WordPress content only. Filters are
 * GET parameters and are validated against real taxonomy terms before a query
 * runs, so draft/private/pending content can never leak into public listings.
 *
 * @package Edukasi_Hukum
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read a sanitized scalar query parameter.
 *
 * @param string $key     Query parameter name.
 * @param string $default Value returned when the parameter is absent.
 * @return string
 */
function eh_request_value( $key, $default = '' ) {
	if ( ! isset( $_GET[ $key ] ) || ! is_string( $_GET[ $key ] ) ) {
		return $default;
	}
	$value = sanitize_text_field( wp_unslash( $_GET[ $key ] ) );
	return '' === $value ? $default : $value;
}

/**
 * Return a requested term slug only when the term really exists.
 *
 * @param string $key      Query parameter name.
 * @param string $taxonomy Taxonomy name.
 * @return string Empty string when absent or invalid.
 */
function eh_requested_term( $key, $taxonomy ) {
	$slug = eh_request_value( $key );
	if ( '' === $slug || ! taxonomy_exists( $taxonomy ) ) {
		return '';
	}
	$term = get_term_by( 'slug', $slug, $taxonomy );
	return ( $term && ! is_wp_error( $term ) ) ? $term->slug : '';
}

/**
 * List requested filter values that do not match a registered term.
 *
 * An unknown slug must not silently widen the query to every published item,
 * because the visitor would believe they are looking at a filtered list.
 *
 * @param array $map Request key => taxonomy name.
 * @return array Request key => raw value.
 */
function eh_unknown_filter_values( $map ) {
	$unknown = array();
	foreach ( $map as $key => $taxonomy ) {
		$raw = eh_request_value( $key );
		if ( '' === $raw || ! taxonomy_exists( $taxonomy ) ) {
			continue;
		}
		$term = get_term_by( 'slug', $raw, $taxonomy );
		if ( ! $term || is_wp_error( $term ) ) {
			$unknown[ $key ] = $raw;
		}
	}
	return $unknown;
}

/**
 * Render a notice explaining that a requested filter does not exist.
 *
 * @param array  $unknown    Request key => raw value, from eh_unknown_filter_values().
 * @param string $reset_url  URL that clears every filter.
 * @return string
 */
function eh_unknown_filter_notice( $unknown, $reset_url ) {
	if ( empty( $unknown ) ) {
		return '';
	}
	$labels = array(
		'jenis'  => __( 'jenis media', 'edukasi-hukum' ),
		'bidang' => __( 'bidang hukum', 'edukasi-hukum' ),
		'status' => __( 'status kasus', 'edukasi-hukum' ),
	);
	$parts  = array();
	foreach ( $unknown as $key => $value ) {
		$label   = isset( $labels[ $key ] ) ? $labels[ $key ] : $key;
		$parts[] = esc_html( $label ) . ' &quot;' . esc_html( $value ) . '&quot;';
	}
	return '<p class="eh-notice eh-filter-status" role="status">' . sprintf( esc_html__( 'Filter tidak dikenal: %s. Filter yang tersedia hanya yang terdaftar di Dashboard.', 'edukasi-hukum' ), implode( ', ', $parts ) ) . ' <a href="' . esc_url( $reset_url ) . '">' . esc_html__( 'Reset filter &rarr;', 'edukasi-hukum' ) . '</a></p>';
}

/**
 * Build a page URL while preserving the supported filter parameters.
 *
 * @param array $args   Parameters to set.
 * @param array $remove Parameters to drop.
 * @return string
 */
function eh_filter_url( $args = array(), $remove = array() ) {
	$params = array();
	foreach ( array( 'jenis', 'bidang', 'status', 'cari' ) as $key ) {
		if ( in_array( $key, $remove, true ) || array_key_exists( $key, $args ) ) {
			continue;
		}
		$value = eh_request_value( $key );
		if ( '' !== $value ) {
			$params[ $key ] = $value;
		}
	}
	$params = array_merge( $params, $args );

	$page = get_queried_object();
	if ( $page instanceof WP_Post && 'page' === $page->post_type ) {
		return add_query_arg( $params, get_permalink( $page ) );
	}
	return add_query_arg( $params, home_url( '/' ) );
}

/**
 * Resolve a published page URL by path with a safe fallback.
 *
 * @param string $slug     Page slug.
 * @param string $fallback Fallback relative URL.
 * @return string
 */
function eh_page_url( $slug, $fallback = '' ) {
	$page = get_page_by_path( $slug );
	if ( $page instanceof WP_Post ) {
		return get_permalink( $page );
	}
	return home_url( '/' . ( $fallback ? $fallback : $slug ) . '/' );
}

/**
 * Return a trimmed, escaped excerpt for a card.
 *
 * @param WP_Post $post   Post object.
 * @param int     $length Number of words.
 * @return string
 */
function eh_card_excerpt( $post, $length = 26 ) {
	$excerpt = get_the_excerpt( $post );
	if ( '' === trim( wp_strip_all_tags( $excerpt ) ) ) {
		$excerpt = $post->post_content;
	}
	$excerpt = wp_strip_all_tags( strip_shortcodes( $excerpt ) );
	$excerpt = preg_replace( '/\s+/', ' ', $excerpt );
	return esc_html( wp_trim_words( $excerpt, $length, '…' ) );
}

/**
 * Return a safe alt text for the featured image of a post.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function eh_image_alt( $post_id ) {
	$thumbnail_id = get_post_thumbnail_id( $post_id );
	$alt          = $thumbnail_id ? get_post_meta( $thumbnail_id, '_wp_attachment_image_alt', true ) : '';
	if ( is_string( $alt ) && '' !== trim( $alt ) ) {
		return $alt;
	}
	return get_the_title( $post_id );
}

/**
 * Detect the media type of a media-edukasi post.
 *
 * The taxonomy is the source of truth. The fallbacks keep cards usable while
 * an editor has not assigned a term yet, without inventing a new taxonomy.
 *
 * @param int $post_id Post ID.
 * @return string video|infografis|podcast|pdf|foto|media
 */
function eh_media_type( $post_id ) {
	$terms = get_the_terms( $post_id, 'jenis_media' );
	if ( $terms && ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			$slug = sanitize_title( $term->slug );
			$name = strtolower( $term->name );
			if ( false !== strpos( $slug, 'video' ) || false !== strpos( $name, 'video' ) ) {
				return 'video';
			}
			if ( false !== strpos( $slug, 'infografis' ) || false !== strpos( $name, 'infografis' ) ) {
				return 'infografis';
			}
			if ( false !== strpos( $slug, 'podcast' ) || false !== strpos( $name, 'podcast' ) ) {
				return 'podcast';
			}
			if ( false !== strpos( $slug, 'pdf' ) || false !== strpos( $name, 'pdf' ) ) {
				return 'pdf';
			}
			if ( false !== strpos( $slug, 'artikel' ) || false !== strpos( $name, 'artikel' ) ) {
				return 'artikel';
			}
			if ( false !== strpos( $slug, 'foto' ) || false !== strpos( $slug, 'photo' ) || false !== strpos( $slug, 'image' )
				|| false !== strpos( $name, 'foto' ) || false !== strpos( $name, 'photo' ) || false !== strpos( $name, 'image' ) ) {
				return 'foto';
			}
		}
		$first = reset( $terms );
		return sanitize_title( $first->slug );
	}

	$meta = get_post_meta( $post_id, 'eh_jenis_media', true );
	if ( is_string( $meta ) && '' !== $meta ) {
		$slug = sanitize_title( $meta );
		foreach ( array( 'video', 'infografis', 'podcast', 'pdf', 'artikel', 'foto' ) as $type ) {
			if ( false !== strpos( $slug, $type ) ) {
				return $type;
			}
		}
	}
	return 'media';
}

/**
 * Human label for a media type.
 *
 * @param string $type Media type slug.
 * @return string
 */
function eh_media_type_label( $type ) {
	$labels = array(
		'video'       => __( 'Video', 'edukasi-hukum' ),
		'infografis'  => __( 'Infografis', 'edukasi-hukum' ),
		'podcast'     => __( 'Podcast', 'edukasi-hukum' ),
		'pdf'         => __( 'PDF', 'edukasi-hukum' ),
		'artikel'     => __( 'Artikel', 'edukasi-hukum' ),
		'foto'        => __( 'Foto', 'edukasi-hukum' ),
	);
	return isset( $labels[ $type ] ) ? $labels[ $type ] : __( 'Media', 'edukasi-hukum' );
}

/**
 * Resolve the material URL for a media post (absolute http/https only).
 *
 * Priority: Link Materi (`eh_link_materi`), then legacy per-type meta keys for
 * older content, then a child attachment with a matching MIME type, then the
 * first PDF link inside the post content.
 *
 * @param int    $post_id Post ID.
 * @param string $type    Media type.
 * @return string Empty when no usable source exists.
 */
function eh_media_source_url( $post_id, $type ) {
	$link = get_post_meta( $post_id, 'eh_link_materi', true );
	$link = eh_media_safe_url( is_string( $link ) ? $link : '' );
	if ( '' !== $link ) {
		return $link;
	}

	// Legacy keys remain readable for content created before Link Materi existed.
	$meta_keys = array(
		'video'      => array( 'eh_video_url' ),
		'podcast'    => array( 'eh_audio_url', 'eh_video_url' ),
		'pdf'        => array( 'eh_pdf_url', 'eh_file_url' ),
		'artikel'    => array( 'eh_file_url' ),
		'infografis' => array( 'eh_file_url' ),
		'foto'       => array( 'eh_file_url' ),
	);
	$keys = isset( $meta_keys[ $type ] ) ? $meta_keys[ $type ] : array( 'eh_file_url' );
	foreach ( $keys as $key ) {
		$value = get_post_meta( $post_id, $key, true );
		$value = eh_media_safe_url( is_string( $value ) ? $value : '' );
		if ( '' !== $value ) {
			return $value;
		}
	}

	$attachments = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_parent'    => $post_id,
			'post_status'    => 'inherit',
			'posts_per_page' => 20,
			'orderby'        => 'menu_order',
			'order'          => 'ASC',
		)
	);
	foreach ( $attachments as $attachment ) {
		$mime = (string) get_post_mime_type( $attachment->ID );
		$ok   = false;
		if ( 'pdf' === $type ) {
			$ok = 'application/pdf' === $mime;
		} elseif ( 'podcast' === $type ) {
			$ok = 0 === strpos( $mime, 'audio/' );
		} elseif ( 'foto' === $type || 'infografis' === $type ) {
			$ok = 0 === strpos( $mime, 'image/' );
		}
		if ( $ok ) {
			$url = eh_media_safe_url( (string) wp_get_attachment_url( $attachment->ID ) );
			if ( '' !== $url ) {
				return $url;
			}
		}
	}

	$post = get_post( $post_id );
	if ( $post && 'pdf' === $type ) {
		if ( preg_match( '/href=["\']([^"\']+\.pdf)(\?[^"\']*)?["\']/i', (string) $post->post_content, $matches ) ) {
			return eh_media_safe_url( $matches[1] . ( isset( $matches[2] ) ? $matches[2] : '' ) );
		}
	}
	return '';
}

/**
 * Check that a value is an absolute http(s) URL with a host.
 *
 * @param mixed $url Candidate URL.
 * @return bool
 */
function eh_media_is_http_url( $url ) {
	if ( ! is_string( $url ) || '' === trim( $url ) ) {
		return false;
	}
	$parts = wp_parse_url( trim( $url ) );
	if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
		return false;
	}
	return in_array( strtolower( (string) $parts['scheme'] ), array( 'http', 'https' ), true );
}

/**
 * Return a material URL only when it is an absolute http(s) URL.
 *
 * Blocks javascript:, data:, ftp: and relative URLs from ever reaching a
 * player, iframe or link, regardless of where the value came from.
 *
 * @param mixed $url Candidate URL.
 * @return string Empty when unsafe.
 */
function eh_media_safe_url( $url ) {
	if ( ! eh_media_is_http_url( $url ) ) {
		return '';
	}
	$safe = esc_url_raw( trim( $url ), array( 'http', 'https' ) );
	return eh_media_is_http_url( $safe ) ? $safe : '';
}

/**
 * Check whether a URL points at a direct media file with a known extension.
 *
 * @param string $url        URL.
 * @param array  $extensions Lower-case extensions without dots.
 * @return bool
 */
function eh_media_is_direct_file( $url, $extensions ) {
	if ( ! eh_media_is_http_url( $url ) ) {
		return false;
	}
	$path = strtolower( (string) wp_parse_url( $url, PHP_URL_PATH ) );
	$ext  = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
	return in_array( $ext, array_map( 'strtolower', (array) $extensions ), true );
}

/**
 * Recognise embeddable video providers (YouTube, Vimeo) from a material URL.
 *
 * The embed URL is rebuilt from the parsed host and ID, never from the raw
 * input, so only these two providers can ever end up inside an iframe.
 *
 * @param string $url URL.
 * @return array|null Provider, id, embed_url, label, watch_url — or null.
 */
function eh_media_video_provider( $url ) {
	if ( ! eh_media_is_http_url( $url ) ) {
		return null;
	}
	$host  = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	$path  = (string) wp_parse_url( $url, PHP_URL_PATH );
	$query = array();
	parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );

	if ( preg_match( '/(^|\.)youtube(-nocookie)?\.com$/', $host ) || 'youtu.be' === $host ) {
		$id = '';
		if ( 'youtu.be' === $host ) {
			$id = trim( $path, '/' );
		} elseif ( preg_match( '#^/(?:embed|shorts|live|v|e)/([A-Za-z0-9_-]{11})#', $path, $m ) ) {
			$id = $m[1];
		} elseif ( isset( $query['v'] ) && is_string( $query['v'] ) ) {
			$id = $query['v'];
		}
		if ( preg_match( '/^[A-Za-z0-9_-]{11}$/', $id ) ) {
			return array(
				'provider'  => 'youtube',
				'id'        => $id,
				'embed_url' => 'https://www.youtube.com/embed/' . $id,
				'label'     => 'YouTube',
				'watch_url' => 'https://www.youtube.com/watch?v=' . $id,
			);
		}
	}

	if ( preg_match( '/(^|\.)vimeo\.com$/', $host ) && preg_match( '#^/(?:video/)?(\d+)#', $path, $m ) ) {
		return array(
			'provider'  => 'vimeo',
			'id'        => $m[1],
			'embed_url' => 'https://player.vimeo.com/video/' . $m[1],
			'label'     => 'Vimeo',
			'watch_url' => 'https://vimeo.com/' . $m[1],
		);
	}
	return null;
}

/**
 * Recognise embeddable audio providers (Spotify episodes/tracks, SoundCloud).
 *
 * @param string $url URL.
 * @return array|null Provider, embed_url, label, watch_url — or null.
 */
function eh_media_audio_provider( $url ) {
	if ( ! eh_media_is_http_url( $url ) ) {
		return null;
	}
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	$path = (string) wp_parse_url( $url, PHP_URL_PATH );

	if ( preg_match( '/(^|\.)spotify\.com$/', $host ) && preg_match( '#^/(episode|track)/([A-Za-z0-9]+)#', $path, $m ) ) {
		$canonical = 'https://open.spotify.com/' . $m[1] . '/' . $m[2];
		return array(
			'provider'  => 'spotify',
			'embed_url' => 'https://open.spotify.com/embed/' . $m[1] . '/' . $m[2],
			'label'     => 'Spotify',
			'watch_url' => $canonical,
		);
	}

	if ( preg_match( '/(^|\.)soundcloud\.com$/', $host ) ) {
		$segments = array_values( array_filter( explode( '/', trim( $path, '/' ) ) ) );
		if ( count( $segments ) >= 2 && ! in_array( $segments[0], array( 'you', 'discover', 'search', 'upload', 'streams' ), true ) ) {
			return array(
				'provider'  => 'soundcloud',
				'embed_url' => 'https://w.soundcloud.com/player/?url=' . rawurlencode( eh_media_safe_url( $url ) ) . '&visual=true',
				'label'     => 'SoundCloud',
				'watch_url' => eh_media_safe_url( $url ),
			);
		}
	}
	return null;
}

/**
 * Render a lazy embed iframe for a whitelisted provider host (https only).
 *
 * @param string $src   HTTPS embed URL built by a provider parser.
 * @param string $title Accessible title.
 * @return string
 */
function eh_media_embed_iframe( $src, $title ) {
	$src = eh_media_safe_url( $src );
	if ( '' === $src || 'https' !== strtolower( (string) wp_parse_url( $src, PHP_URL_SCHEME ) ) ) {
		return '';
	}
	// Defence in depth: only the whitelisted embed hosts may ever appear in an iframe.
	$allowed_hosts = array( 'www.youtube.com', 'player.vimeo.com', 'open.spotify.com', 'w.soundcloud.com' );
	if ( ! in_array( strtolower( (string) wp_parse_url( $src, PHP_URL_HOST ) ), $allowed_hosts, true ) ) {
		return '';
	}
	return '<div class="eh-media-embed"><div class="eh-media-embed__frame"><iframe src="' . esc_url( $src, array( 'https' ) ) . '" title="' . esc_attr( $title ) . '" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div></div>';
}

/**
 * Render an external link that always opens safely in a new tab.
 *
 * @param string $url   Absolute http(s) URL.
 * @param string $label Link text.
 * @param string $class Extra classes.
 * @return string Empty when the URL is not usable.
 */
function eh_media_external_link( $url, $label, $class = '' ) {
	$url = eh_media_safe_url( $url );
	if ( '' === $url ) {
		return '';
	}
	return '<a class="' . esc_attr( trim( 'eh-media-cta ' . $class ) ) . '" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $label ) . '</a>';
}

/**
 * Render a type-specific notice when a material has no usable link.
 *
 * @param string $message Message.
 * @return string
 */
function eh_media_notice( $message ) {
	return '<p class="eh-notice eh-media-notice">' . esc_html( $message ) . '</p>';
}
/**
 * Render a consistent fallback visual block.
 *
 * @param string $type  Media type.
 * @param string $label Fallback label.
 * @return string
 */
function eh_media_fallback( $type = 'document', $label = '' ) {
	if ( '' === $label ) {
		$label = __( 'Belum ada gambar', 'edukasi-hukum' );
	}
	return '<div class="eh-media-card eh-media-card--' . esc_attr( $type ) . '"><span class="eh-media-card-label">' . esc_html( $label ) . '</span></div>';
}

/**
 * Render the media block for a media-edukasi card.
 *
 * @param int    $post_id  Post ID.
 * @param string $type     Media type.
 * @param string $permalink Card link.
 * @return string
 */
function eh_media_card_media( $post_id, $type, $permalink ) {
	$thumbnail = get_the_post_thumbnail_url( $post_id, 'large' );
	if ( $thumbnail ) {
		return '<div class="eh-media-card-media"><a class="eh-media-card eh-media-card--image eh-media-card--' . esc_attr( $type ) . '" href="' . esc_url( $permalink ) . '" tabindex="-1" aria-hidden="true"><img src="' . esc_url( $thumbnail ) . '" alt="' . esc_attr( eh_image_alt( $post_id ) ) . '" loading="lazy" /></a></div>';
	}
	return '<div class="eh-media-card-media">' . eh_media_fallback( $type, __( 'Belum ada thumbnail', 'edukasi-hukum' ) ) . '</div>';
}

/**
 * Render a media-edukasi card.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function eh_media_card( $post_id ) {
	$post     = get_post( $post_id );
	if ( ! $post instanceof WP_Post ) {
		return '';
	}
	$type      = eh_media_type( $post_id );
	$permalink = get_permalink( $post );
	$title     = get_the_title( $post );
	$out       = '<article class="eh-card eh-media-item">';
	$out      .= eh_media_card_media( $post_id, $type, $permalink );
	$out      .= '<div class="eh-card-body">';
	$out      .= '<p class="eh-badge">' . esc_html( eh_media_type_label( $type ) ) . '</p>';
	$out      .= '<h3 class="eh-card-title"><a href="' . esc_url( $permalink ) . '">' . esc_html( $title ) . '</a></h3>';
	$out      .= '<p class="eh-card-excerpt">' . eh_card_excerpt( $post, 28 ) . '</p>';
	$out      .= '</div>';

	$source = eh_media_source_url( $post_id, $type );
	$out   .= '<div class="eh-card-footer eh-media-source">';
	$out   .= '<a href="' . esc_url( $permalink ) . '">' . esc_html__( 'Baca selengkapnya', 'edukasi-hukum' ) . ' →</a>';
	if ( $source ) {
		$out .= eh_media_external_link( $source, __( 'Buka Materi', 'edukasi-hukum' ), 'eh-media-source__cta' );
	}
	$out .= '</div>';
	$out .= '</article>';
	return $out;
}

/**
 * Render an empty state block.
 *
 * @param string $title   Title.
 * @param string $message Explanation.
 * @param string $action  Optional pre-escaped action HTML.
 * @return string
 */
function eh_empty_state( $title, $message, $action = '' ) {
	return '<div class="eh-empty-state"><p class="eh-empty-state__title">' . esc_html( $title ) . '</p><p class="eh-empty-state__text">' . esc_html( $message ) . '</p>' . $action . '</div>';
}

/**
 * Render pagination for a custom query.
 *
 * @param WP_Query $query Query object.
 * @param int      $paged Current page.
 * @return string
 */
function eh_pagination( $query, $paged ) {
	$total = (int) $query->max_num_pages;
	if ( $total < 2 ) {
		return '';
	}
	$params = array( 'halaman' => '%#%' );
	foreach ( array( 'jenis', 'bidang', 'status', 'cari' ) as $key ) {
		$value = eh_request_value( $key );
		if ( '' !== $value ) {
			$params[ $key ] = $value;
		}
	}
	$base = add_query_arg( $params, get_permalink() );
	$links = paginate_links(
		array(
			'base'      => $base,
			'format'    => '',
			'current'   => $paged,
			'total'     => $total,
			'prev_text' => __( '‹ Sebelumnya', 'edukasi-hukum' ),
			'next_text' => __( 'Berikutnya ›', 'edukasi-hukum' ),
			'add_args'  => false,
			'type'      => 'list',
		)
	);
	return '<nav class="eh-pagination" aria-label="' . esc_attr__( 'Navigasi halaman', 'edukasi-hukum' ) . '">' . wp_kses_post( $links ) . '</nav>';
}

/**
 * Render the media category filter chips.
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function eh_media_categories_shortcode( $atts ) {
	$atts  = shortcode_atts(
		array(
			'show_empty' => 'yes',
		),
		$atts,
		'eh_media_categories'
	);
	$terms = get_terms(
		array(
			'taxonomy'   => 'jenis_media',
			'hide_empty' => 'yes' === $atts['show_empty'] ? false : true,
		)
	);
	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return '<p class="eh-notice">' . esc_html__( 'Kategori media belum ditambahkan. Tambahkan istilah pada taxonomy Jenis Media agar galeri dapat difilter.', 'edukasi-hukum' ) . '</p>';
	}
	$current = eh_requested_term( 'jenis', 'jenis_media' );
	$unknown = eh_unknown_filter_values( array( 'jenis' => 'jenis_media' ) );
	$base    = eh_filter_url( array(), array( 'jenis' ) );
	$out     = '<nav class="eh-filter-bar" aria-label="' . esc_attr__( 'Filter jenis media', 'edukasi-hukum' ) . '">';
	$out    .= '<a class="eh-filter-chip' . ( '' === $current && ! $unknown ? ' is-active' : '' ) . '" href="' . esc_url( $base ) . '">' . esc_html__( 'Semua', 'edukasi-hukum' ) . '</a>';
	foreach ( $terms as $term ) {
		$url = eh_filter_url( array( 'jenis' => $term->slug ), array( 'jenis' ) );
		$out .= '<a class="eh-filter-chip' . ( $current === $term->slug ? ' is-active' : '' ) . '" href="' . esc_url( $url ) . '"' . ( $current === $term->slug ? ' aria-current="page"' : '' ) . '>' . esc_html( $term->name ) . ' <span class="eh-filter-count">' . esc_html( (string) $term->count ) . '</span></a>';
	}
	$out .= '</nav>';
	return $out;
}

/**
 * Render the published media gallery with real type filtering.
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function eh_media_gallery_shortcode( $atts ) {
	$atts     = shortcode_atts( array( 'per_page' => 9 ), $atts, 'eh_media_gallery' );
	$per_page = max( 1, absint( $atts['per_page'] ) );
	$paged    = isset( $_GET['halaman'] ) ? max( 1, absint( $_GET['halaman'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$type     = eh_requested_term( 'jenis', 'jenis_media' );
	$unknown  = eh_unknown_filter_values( array( 'jenis' => 'jenis_media' ) );
	$args     = array(
		'post_type'      => 'media-edukasi',
		'post_status'    => 'publish',
		'posts_per_page' => $per_page,
		'paged'          => $paged,
		'orderby'        => 'date',
		'order'          => 'DESC',
	);
	if ( '' !== $type ) {
		$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			array(
				'taxonomy' => 'jenis_media',
				'field'    => 'slug',
				'terms'    => array( $type ),
			),
		);
	}
	$out = '<div class="eh-media-gallery">';
	if ( $unknown ) {
		$out .= eh_unknown_filter_notice( $unknown, eh_filter_url( array(), array( 'jenis' ) ) );
		$out .= eh_empty_state(
			esc_html__( 'Tidak ada media untuk filter ini.', 'edukasi-hukum' ),
			esc_html__( 'Kategori yang diminta tidak terdaftar. Pilih salah satu kategori pada daftar filter di atas.', 'edukasi-hukum' ),
			'<p class="eh-card-link"><a href="' . esc_url( eh_filter_url( array(), array( 'jenis' ) ) ) . '">' . esc_html__( 'Lihat semua media →', 'edukasi-hukum' ) . '</a></p>'
		);
		wp_reset_postdata();
		return $out . '</div>';
	}
	if ( '' !== $type ) {
		$term = get_term_by( 'slug', $type, 'jenis_media' );
		$out .= '<p class="eh-section-intro eh-filter-status">' . sprintf( esc_html__( 'Menampilkan kategori %s.', 'edukasi-hukum' ), '<strong>' . esc_html( $term->name ) . '</strong>' ) . ' <a href="' . esc_url( eh_filter_url( array(), array( 'jenis' ) ) ) . '">' . esc_html__( 'Tampilkan semua', 'edukasi-hukum' ) . '</a></p>';
	}
	$query = new WP_Query( $args );
	if ( $query->have_posts() ) {
		$out .= '<div class="eh-grid eh-media-grid">';
		while ( $query->have_posts() ) {
			$query->the_post();
			$out .= eh_media_card( get_the_ID() );
		}
		$out .= '</div>';
		$out .= eh_pagination( $query, $paged );
	} elseif ( '' !== $type ) {
		$term = get_term_by( 'slug', $type, 'jenis_media' );
		$out .= eh_empty_state(
			sprintf( esc_html__( 'Belum ada media pada kategori %s.', 'edukasi-hukum' ), $term ? $term->name : $type ),
			esc_html__( 'Kategori ini belum memiliki media yang diterbitkan. Coba kategori lain atau kembali ke galeri lengkap.', 'edukasi-hukum' ),
			'<p class="eh-card-link"><a href="' . esc_url( eh_filter_url( array(), array( 'jenis' ) ) ) . '">' . esc_html__( 'Lihat semua media →', 'edukasi-hukum' ) . '</a></p>'
		);
	} else {
		$out .= eh_empty_state(
			esc_html__( 'Belum ada media yang diterbitkan.', 'edukasi-hukum' ),
			esc_html__( 'Media yang diterbitkan melalui Dashboard akan tampil di sini secara otomatis.', 'edukasi-hukum' ),
			'<p class="eh-card-link"><a href="' . esc_url( eh_page_url( 'diskusi-agenda', 'diskusi-agenda' ) ) . '">' . esc_html__( 'Lihat Diskusi & Agenda →', 'edukasi-hukum' ) . '</a></p>'
		);
	}
	wp_reset_postdata();
	return $out . '</div>';
}

/**
 * Render the bidang hukum filter form for the case archive.
 *
 * @param string $bidang Selected bidang slug.
 * @param string $status Selected status slug.
 * @param string $search Search text.
 * @return string
 */
function eh_kasus_filter_form( $bidang, $status, $search ) {
	$status_terms = get_terms( array( 'taxonomy' => 'status_kasus', 'hide_empty' => false ) );
	$out          = '<div class="eh-bk-toolbar">';
	$out         .= '<form class="eh-filter-form eh-bk-search" method="get" action="' . esc_url( get_permalink() ) . '" role="search">';
	$out         .= '<input type="hidden" name="bidang" value="' . esc_attr( $bidang ) . '">';
	$out         .= '<label class="screen-reader-text" for="eh-filter-cari">' . esc_html__( 'Cari kasus', 'edukasi-hukum' ) . '</label>';
	$out         .= '<div class="eh-bk-search__field"><span class="eh-bk-search__icon" aria-hidden="true">⌕</span><input type="search" id="eh-filter-cari" name="cari" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr__( 'Cari kasus atau kata kunci…', 'edukasi-hukum' ) . '" autocomplete="off"></div>';
	$out         .= '<div class="eh-bk-search__field"><label class="screen-reader-text" for="eh-filter-status">' . esc_html__( 'Status kasus', 'edukasi-hukum' ) . '</label><select id="eh-filter-status" name="status"><option value="">' . esc_html__( 'Semua status', 'edukasi-hukum' ) . '</option>';
	if ( ! is_wp_error( $status_terms ) && ! empty( $status_terms ) ) {
		foreach ( $status_terms as $term ) {
			$out .= '<option value="' . esc_attr( $term->slug ) . '"' . selected( $status, $term->slug, false ) . '>' . esc_html( $term->name ) . '</option>';
		}
	}
	$out .= '</select></div>';
	$out .= '<button type="submit" class="eh-bk-search__submit">' . esc_html__( 'Cari', 'edukasi-hukum' ) . '</button>';
	if ( '' !== $bidang || '' !== $status || '' !== $search ) {
		$out .= '<a class="eh-filter-reset" href="' . esc_url( get_permalink() ) . '">' . esc_html__( 'Reset', 'edukasi-hukum' ) . '</a>';
	}
	$out .= '</form></div>';
	return $out;
}

/**
 * Render a case card.
 *
 * @param int    $post_id  Post ID.
 * @param string $classes   Extra classes.
 * @param bool   $featured Whether this is the featured card.
 * @return string
 */
function eh_kasus_card( $post_id, $classes = '', $featured = false ) {
	$post = get_post( $post_id );
	if ( ! $post instanceof WP_Post ) {
		return '';
	}
	$permalink = get_permalink( $post );
	$title     = get_the_title( $post );
	$thumbnail = get_the_post_thumbnail_url( $post_id, 'large' );
	$terms     = get_the_terms( $post_id, 'bidang_hukum' );
	$badge     = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : __( 'Kasus', 'edukasi-hukum' );
	$classes   = trim( 'eh-card eh-case-card ' . $classes );
	$out       = '<article class="' . esc_attr( $classes ) . '">';

	if ( $thumbnail ) {
		$out .= '<a class="eh-media-card eh-media-card--image eh-media-card--document" href="' . esc_url( $permalink ) . '" tabindex="-1" aria-hidden="true"><img src="' . esc_url( $thumbnail ) . '" alt="' . esc_attr( eh_image_alt( $post_id ) ) . '" loading="lazy" /></a>';
	} else {
		$out .= eh_media_fallback( 'document', __( 'Belum ada gambar', 'edukasi-hukum' ) );
	}

	$out .= '<p class="eh-badge">' . esc_html( $badge ) . '</p>';
	$out .= '<h3 class="eh-card-title' . ( $featured ? ' eh-card-title--feature' : '' ) . '"><a href="' . esc_url( $permalink ) . '">' . esc_html( $title ) . '</a></h3>';
	$out .= '<p class="eh-card-excerpt">' . eh_card_excerpt( $post, $featured ? 40 : 28 ) . '</p>';
	$out .= '<p class="eh-storyline">' . esc_html__( 'Kronologi → Dasar Hukum → Putusan → Pelajaran', 'edukasi-hukum' ) . '</p>';

	$meta = array( get_the_date( '', $post ) );
	if ( $featured ) {
		$instansi = get_post_meta( $post_id, 'eh_instansi', true );
		$tahun    = get_post_meta( $post_id, 'eh_tahun', true );
		if ( is_string( $instansi ) && '' !== $instansi ) {
			$meta[] = $instansi;
		}
		if ( is_string( $tahun ) && '' !== $tahun ) {
			$meta[] = $tahun;
		}
	}
	$out .= '<p class="eh-meta">' . esc_html( implode( ' · ', $meta ) ) . '</p>';
	if ( $featured ) {
		$out .= '<p class="eh-card-link"><a href="' . esc_url( $permalink ) . '">' . esc_html__( 'Baca kasus lengkap →', 'edukasi-hukum' ) . '</a></p>';
	}
	$out .= '</article>';
	return $out;
}

/**
 * Resolve the visual variant for a case card that has no featured image.
 *
 * Variants follow the first `bidang_hukum` term so cards in the same field
 * read as one family (colour, pattern, label). The artwork is abstract — a
 * dossier-style seal and typographic field name — never an invented picture
 * of a real case. Fields outside the five defaults fall back to the neutral
 * "umum" variant; no term is ever invented for the card.
 *
 * @param array $field_terms Terms of bidang_hukum (may be empty).
 * @return array{slug:string,label:string,kicker:string}
 */
function eh_kasus_fallback_visual( $field_terms ) {
	$defaults = array(
		'pidana'          => __( 'Pidana', 'edukasi-hukum' ),
		'perdata'         => __( 'Perdata', 'edukasi-hukum' ),
		'ite'             => __( 'ITE', 'edukasi-hukum' ),
		'konsumen'        => __( 'Konsumen', 'edukasi-hukum' ),
		'ketenagakerjaan' => __( 'Ketenagakerjaan', 'edukasi-hukum' ),
	);
	foreach ( (array) $field_terms as $term ) {
		if ( ! is_object( $term ) || ! isset( $term->slug ) ) {
			continue;
		}
		$slug = sanitize_title( (string) $term->slug );
		if ( isset( $defaults[ $slug ] ) ) {
			$name = isset( $term->name ) ? trim( (string) $term->name ) : '';
			return array(
				'slug'   => $slug,
				'label'  => '' !== $name ? $name : $defaults[ $slug ],
				'kicker' => __( 'Bidang hukum', 'edukasi-hukum' ),
			);
		}
	}
	return array(
		'slug'   => 'umum',
		'label'  => __( 'Bedah Kasus', 'edukasi-hukum' ),
		'kicker' => __( 'Edukasi Hukum', 'edukasi-hukum' ),
	);
}

/**
 * Render satu kartu kasus dengan gaya editorial Bedah Kasus V2.
 *
 * Hanya markup dan kelas; sumber data, escaping, dan query tetap dari CMS.
 * Kelas eh-card/eh-case-card dipertahankan agar komponen CMS dan pengujian
 * yang sudah ada tetap mengenali kartu ini.
 *
 * @param int  $post_id  Post ID.
 * @param bool $featured Apakah kartu menjadi sorotan horizontal.
 * @return string
 */
function eh_bk_card( $post_id, $featured = false ) {
	$post = get_post( $post_id );
	if ( ! $post instanceof WP_Post ) {
		return '';
	}
	$permalink    = get_permalink( $post );
	$title        = get_the_title( $post );
	$thumbnail_id = get_post_thumbnail_id( $post_id );
	$field_terms  = get_the_terms( $post_id, 'bidang_hukum' );
	$status_terms = get_the_terms( $post_id, 'status_kasus' );
	if ( ! is_array( $field_terms ) ) {
		$field_terms = array();
	}
	if ( ! is_array( $status_terms ) ) {
		$status_terms = array();
	}
	$image_size    = $featured ? 'large' : 'medium_large';
	$image_loading = $featured ? 'eager' : 'lazy';
	$fallback      = eh_kasus_fallback_visual( $field_terms );
	$classes       = 'eh-card eh-case-card eh-bk-card' . ( $featured ? ' eh-bk-card--featured' : '' );
	$excerpt       = eh_card_excerpt( $post, $featured ? 38 : 26 );

	ob_start();
	?>
	<article class="<?php echo esc_attr( $classes ); ?>">
		<a class="eh-bk-card__media" href="<?php echo esc_url( $permalink ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Baca analisis: %s', 'edukasi-hukum' ), $title ) ); ?>">
			<?php
			// An attachment can be missing or invalid even when the ID is
			// set: treat an empty render as "no image" so the card never
			// shows a broken image box.
			$image_html = $thumbnail_id ? wp_get_attachment_image(
				$thumbnail_id,
				$image_size,
				false,
				array(
					'class'    => 'eh-bk-card__image',
					'loading'  => $image_loading,
					'decoding' => 'async',
				)
			) : '';
			?>
			<?php if ( '' !== trim( (string) $image_html ) ) : ?>
				<?php echo $image_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image escapes attributes. ?>
			<?php else : ?>
				<span class="eh-bk-card__placeholder eh-bk-card__placeholder--<?php echo esc_attr( $fallback['slug'] ); ?>" aria-hidden="true">
					<span class="eh-bk-card__placeholder-pattern"></span>
					<span class="eh-bk-card__placeholder-seal">EH</span>
					<span class="eh-bk-card__placeholder-copy">
						<span class="eh-bk-card__placeholder-kicker"><?php echo esc_html( $fallback['kicker'] ); ?></span>
						<span class="eh-bk-card__placeholder-field"><?php echo esc_html( $fallback['label'] ); ?></span>
					</span>
				</span>
			<?php endif; ?>
		</a>
		<div class="eh-bk-card__body">
			<div class="eh-bk-card__eyebrow">
				<?php if ( $featured ) : ?>
					<span class="eh-bk-card__feature-mark"><?php esc_html_e( 'Sorotan terbaru', 'edukasi-hukum' ); ?></span>
				<?php endif; ?>
				<?php foreach ( array_slice( $field_terms, 0, 2 ) as $field_term ) : ?>
					<a class="eh-bk-card__tag" href="<?php echo esc_url( eh_filter_url( array( 'bidang' => $field_term->slug ), array( 'bidang' ) ) ); ?>"><?php echo esc_html( $field_term->name ); ?></a>
				<?php endforeach; ?>
				<?php if ( ! empty( $status_terms ) ) : ?>
					<span class="eh-bk-card__status"><?php echo esc_html( $status_terms[0]->name ); ?></span>
				<?php endif; ?>
			</div>
			<h3 class="eh-bk-card__title"><a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a></h3>
			<?php if ( '' !== $excerpt ) : ?>
				<p class="eh-bk-card__excerpt"><?php echo $excerpt; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- eh_card_excerpt() escapes. ?></p>
			<?php endif; ?>
			<div class="eh-bk-card__footer">
				<time class="eh-bk-card__date" datetime="<?php echo esc_attr( get_the_date( DATE_W3C, $post ) ); ?>"><?php echo esc_html( get_the_date( '', $post ) ); ?></time>
				<a class="eh-bk-card__read" href="<?php echo esc_url( $permalink ); ?>"><?php esc_html_e( 'Baca analisis', 'edukasi-hukum' ); ?> <span aria-hidden="true">&rarr;</span></a>
			</div>
		</div>
	</article>
	<?php
	return ob_get_clean();
}

/**
 * Render the published case archive with filters, search and featured case.
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function eh_kasus_archive_shortcode( $atts ) {
	$atts     = shortcode_atts(
		array(
			'per_page'      => 9,
			'show_featured' => 'yes',
		),
		$atts,
		'eh_kasus_archive'
	);
	$per_page  = max( 1, absint( $atts['per_page'] ) );
	$paged     = isset( $_GET['halaman'] ) ? max( 1, absint( $_GET['halaman'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$bidang    = eh_requested_term( 'bidang', 'bidang_hukum' );
	$status    = eh_requested_term( 'status', 'status_kasus' );
	$search    = eh_request_value( 'cari' );
	$filtered  = ( '' !== $bidang || '' !== $status || '' !== $search );
	$args      = array(
		'post_type'      => 'kasus',
		'post_status'    => 'publish',
		'posts_per_page' => $per_page,
		'paged'          => $paged,
		'orderby'        => 'date',
		'order'          => 'DESC',
	);
	$tax_query = array();
	if ( '' !== $bidang ) {
		$tax_query[] = array(
			'taxonomy' => 'bidang_hukum',
			'field'    => 'slug',
			'terms'    => array( $bidang ),
		);
	}
	if ( '' !== $status ) {
		$tax_query[] = array(
			'taxonomy' => 'status_kasus',
			'field'    => 'slug',
			'terms'    => array( $status ),
		);
	}
	if ( $tax_query ) {
		$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
	}
	if ( '' !== $search ) {
		$args['s'] = $search;
	}

	$unknown = eh_unknown_filter_values(
		array(
			'bidang' => 'bidang_hukum',
			'status' => 'status_kasus',
		)
	);
	$out     = '<div class="eh-kasus-archive eh-bk-archive">';
	$out    .= eh_kasus_filter_form( $bidang, $status, $search );
	if ( $unknown ) {
		$out .= eh_unknown_filter_notice( $unknown, get_permalink() );
		$out .= eh_empty_state(
			esc_html__( 'Tidak ada kasus untuk filter ini.', 'edukasi-hukum' ),
			esc_html__( 'Bidang hukum atau status yang diminta tidak terdaftar. Pilih kembali dari daftar filter di atas.', 'edukasi-hukum' ),
			'<p class="eh-card-link"><a href="' . esc_url( get_permalink() ) . '">' . esc_html__( 'Reset filter →', 'edukasi-hukum' ) . '</a></p>'
		);
		wp_reset_postdata();
		return $out . '</div>';
	}
	$query = new WP_Query( $args );
	$shown  = count( $query->posts );
	$total  = (int) $query->found_posts;
	$out   .= '<p class="eh-bk-results" role="status" aria-live="polite">' . sprintf( esc_html__( '%1$s dari %2$s kasus ditemukan', 'edukasi-hukum' ), number_format_i18n( $shown ), number_format_i18n( $total ) ) . '</p>';
	if ( $query->have_posts() ) {
		$ids      = wp_list_pluck( $query->posts, 'ID' );
		$featured = ( ! $filtered && 1 === $paged && 'yes' === $atts['show_featured'] ) ? array_shift( $ids ) : 0;
		if ( $featured ) {
			$out .= '<div class="eh-bk-featured">' . eh_bk_card( $featured, true ) . '</div>';
		}
		if ( $ids ) {
			$out .= '<div class="eh-grid eh-kasus-grid eh-bk-grid">';
			foreach ( $ids as $id ) {
				$out .= eh_bk_card( $id );
			}
			$out .= '</div>';
		}
		$out .= eh_pagination( $query, $paged );
	} elseif ( $filtered ) {
		$out .= eh_empty_state(
			esc_html__( 'Tidak ada kasus yang cocok.', 'edukasi-hukum' ),
			esc_html__( 'Coba ubah kata kunci atau hapus filter bidang hukum dan status.', 'edukasi-hukum' ),
			'<p class="eh-card-link"><a href="' . esc_url( get_permalink() ) . '">' . esc_html__( 'Reset filter →', 'edukasi-hukum' ) . '</a></p>'
		);
	} else {
		$out .= eh_empty_state(
			esc_html__( 'Belum ada kasus yang diterbitkan.', 'edukasi-hukum' ),
			esc_html__( 'Kasus yang diterbitkan melalui Dashboard akan tampil di sini secara otomatis.', 'edukasi-hukum' ),
			'<p class="eh-card-link"><a href="' . esc_url( eh_page_url( 'kontak-kirim-kasus', 'kontak-kirim-kasus' ) ) . '">' . esc_html__( 'Kirim usulan kasus →', 'edukasi-hukum' ) . '</a></p>'
		);
	}
	wp_reset_postdata();
	return $out . '</div>';
}

/**
 * Render the featured case plus companion cards for the homepage.
 *
 * The content model has no explicit "featured" flag, so the newest published
 * case is promoted. No dummy content is created.
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function eh_kasus_pilihan_shortcode( $atts ) {
	$atts  = shortcode_atts( array( 'limit' => 3 ), $atts, 'eh_kasus_pilihan' );
	$limit = max( 1, absint( $atts['limit'] ) );
	$query = new WP_Query(
		array(
			'post_type'      => 'kasus',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
	if ( ! $query->have_posts() ) {
		wp_reset_postdata();
		return eh_empty_state(
			esc_html__( 'Belum ada kasus unggulan.', 'edukasi-hukum' ),
			esc_html__( 'Kasus yang diterbitkan melalui Dashboard akan mengisi bagian ini secara otomatis.', 'edukasi-hukum' ),
			'<p class="eh-card-link"><a href="' . esc_url( eh_page_url( 'bedah-kasus', 'bedah-kasus' ) ) . '">' . esc_html__( 'Buka Bedah Kasus →', 'edukasi-hukum' ) . '</a></p>'
		);
	}
	$featured_id = (int) $query->posts[0]->ID;
	wp_reset_postdata();

	// Companion cards prefer the featured case's bidang hukum, then fall back
	// to the newest remaining published cases.
	$terms     = get_the_terms( $featured_id, 'bidang_hukum' );
	$related   = new WP_Query(
		array(
			'post_type'      => 'kasus',
			'post_status'    => 'publish',
			'posts_per_page' => max( 1, $limit - 1 ),
			'post__not_in'   => array( $featured_id ),
			'orderby'        => 'date',
			'order'          => 'DESC',
			'tax_query'      => ( $terms && ! is_wp_error( $terms ) ) ? array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'bidang_hukum',
					'field'    => 'slug',
					'terms'    => wp_list_pluck( $terms, 'slug' ),
				),
			) : array(),
		)
	);
	if ( ! $related->have_posts() ) {
		$related = new WP_Query(
			array(
				'post_type'      => 'kasus',
				'post_status'    => 'publish',
				'posts_per_page' => max( 1, $limit - 1 ),
				'post__not_in'   => array( $featured_id ),
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
	}

	$out = '<div class="eh-grid eh-grid--pilihan' . ( $related->have_posts() ? '' : ' eh-grid--single' ) . '">';
	$out .= eh_kasus_card( $featured_id, 'eh-card--feature', true );
	while ( $related->have_posts() ) {
		$related->the_post();
		$out .= eh_kasus_card( get_the_ID() );
	}
	wp_reset_postdata();
	$out .= '</div>';
	return $out;
}

/**
 * Render "Sedang Dibahas" from real approved comments only.
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function eh_sedang_dibahas_shortcode( $atts ) {
	$atts  = shortcode_atts( array( 'limit' => 4 ), $atts, 'eh_sedang_dibahas' );
	$limit = max( 1, absint( $atts['limit'] ) );
	$query = new WP_Query(
		array(
			'post_type'           => array( 'post', 'kasus', 'media-edukasi' ),
			'post_status'         => 'publish',
			'posts_per_page'      => $limit * 3,
			'orderby'             => 'comment_count',
			'order'               => 'DESC',
			'ignore_sticky_posts' => true,
		)
	);
	$items = array();
	foreach ( $query->posts as $post ) {
		$count = (int) get_comments_number( $post );
		if ( $count > 0 ) {
			$items[] = $post;
			if ( count( $items ) >= $limit ) {
				break;
			}
		}
	}
	wp_reset_postdata();

	if ( ! $items ) {
		return eh_empty_state(
			esc_html__( 'Belum ada pembahasan.', 'edukasi-hukum' ),
			esc_html__( 'Belum ada komentar yang disetujui pada konten terbit. Diskusi akan tampil di sini setelah komentar pertama dimoderasi.', 'edukasi-hukum' ),
			'<p class="eh-card-link"><a href="' . esc_url( eh_page_url( 'diskusi-agenda', 'diskusi-agenda' ) ) . '">' . esc_html__( 'Buka Diskusi & Agenda →', 'edukasi-hukum' ) . '</a></p>'
		);
	}

	$out = '<div class="eh-trending">';
	$i   = 1;
	foreach ( $items as $post ) {
		$terms = get_the_terms( $post->ID, 'bidang_hukum' );
		$badge = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : '';
		$count = (int) get_comments_number( $post );
		$out  .= '<div class="eh-trend-item">';
		$out  .= '<p class="eh-num">' . esc_html( str_pad( (string) $i, 2, '0', STR_PAD_LEFT ) ) . '</p>';
		$out  .= '<div class="eh-trend-main"><h3 class="eh-trend-title"><a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a></h3>';
		if ( '' !== $badge ) {
			$out .= '<p class="eh-badge">' . esc_html( $badge ) . '</p>';
		}
		$out  .= '</div>';
		$out  .= '<p class="eh-trend-comments">' . esc_html( sprintf( _n( '%s komentar', '%s komentar', $count, 'edukasi-hukum' ), number_format_i18n( $count ) ) ) . '</p>';
		$out  .= '</div>';
		$i++;
	}
	$out .= '</div>';
	return $out;
}

/**
 * Render platform statistics from published content.
 *
 * @return string
 */
function eh_platform_stats_shortcode() {
	$cases   = (int) wp_count_posts( 'kasus' )->publish;
	$media   = (int) wp_count_posts( 'media-edukasi' )->publish;
	$agenda  = (int) wp_count_posts( 'agenda' )->publish;
	$out     = '<div class="eh-stats">';
	$out    .= '<p class="eh-stat"><span class="eh-num">' . esc_html( number_format_i18n( $cases ) ) . '</span><span class="eh-stat-label">' . esc_html( _n( 'kasus terbit', 'kasus terbit', $cases, 'edukasi-hukum' ) ) . '</span></p>';
	$out    .= '<p class="eh-stat"><span class="eh-num">' . esc_html( number_format_i18n( $media ) ) . '</span><span class="eh-stat-label">' . esc_html( _n( 'media terbit', 'media terbit', $media, 'edukasi-hukum' ) ) . '</span></p>';
	$out    .= '<p class="eh-stat"><span class="eh-num">' . esc_html( number_format_i18n( $agenda ) ) . '</span><span class="eh-stat-label">' . esc_html( _n( 'agenda terbit', 'agenda terbit', $agenda, 'edukasi-hukum' ) ) . '</span></p>';
	$out    .= '</div>';
	return $out;
}

/**
 * Render bidang hukum links as chips or a footer list.
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function eh_bidang_hukum_links_shortcode( $atts ) {
	$atts  = shortcode_atts(
		array(
			'style' => 'chips',
		),
		$atts,
		'eh_bidang_hukum_links'
	);
	$terms = get_terms( array( 'taxonomy' => 'bidang_hukum', 'hide_empty' => false ) );
	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return '';
	}
	$base = eh_page_url( 'bedah-kasus', 'bedah-kasus' );
	if ( 'list' === $atts['style'] ) {
		$out = '<ul class="eh-footer-list">';
		foreach ( $terms as $term ) {
			$out .= '<li><a href="' . esc_url( add_query_arg( 'bidang', $term->slug, $base ) ) . '">' . esc_html( $term->name ) . '</a></li>';
		}
		$out .= '</ul>';
		return $out;
	}
	$current = eh_requested_term( 'bidang', 'bidang_hukum' );
	$unknown = eh_unknown_filter_values( array( 'bidang' => 'bidang_hukum' ) );
	$is_all  = ( '' === $current && ! $unknown );
	$out     = '<nav class="eh-topic-links eh-bk-chips" aria-label="' . esc_attr__( 'Bidang hukum', 'edukasi-hukum' ) . '">';
	$out    .= '<a class="eh-bk-chip' . ( $is_all ? ' is-active' : '' ) . '" href="' . esc_url( eh_filter_url( array(), array( 'bidang' ) ) ) . '"' . ( $is_all ? ' aria-current="page"' : '' ) . '>' . esc_html__( 'Semua bidang', 'edukasi-hukum' ) . '</a>';
	foreach ( $terms as $term ) {
		$url     = eh_filter_url( array( 'bidang' => $term->slug ), array( 'bidang' ) );
		$active  = ( $current === $term->slug );
		$out    .= '<a class="eh-bk-chip' . ( $active ? ' is-active' : '' ) . '" href="' . esc_url( $url ) . '"' . ( $active ? ' aria-current="page"' : '' ) . '>' . esc_html( $term->name ) . '</a>';
	}
	$out .= '</nav>';
	return $out;
}

/**
 * Render case metadata (instansi, year, case number) for a single case.
 *
 * @return string
 */
function eh_kasus_meta_shortcode() {
	$post_id = get_the_ID();
	$rows    = array();
	$pairs   = array(
		'eh_instansi'       => __( 'Instansi', 'edukasi-hukum' ),
		'eh_tahun'          => __( 'Tahun perkara', 'edukasi-hukum' ),
		'eh_nomor_perkara'  => __( 'Nomor perkara', 'edukasi-hukum' ),
	);
	foreach ( $pairs as $key => $label ) {
		$value = get_post_meta( $post_id, $key, true );
		if ( is_string( $value ) && '' !== trim( $value ) ) {
			$rows[] = array( $label, trim( $value ) );
		}
	}
	if ( ! $rows ) {
		return '';
	}
	$out = '<dl class="eh-entry-meta-list">';
	foreach ( $rows as $row ) {
		$out .= '<div class="eh-entry-meta-row"><dt>' . esc_html( $row[0] ) . '</dt><dd>' . esc_html( $row[1] ) . '</dd></div>';
	}
	$out .= '</dl>';
	return $out;
}

/**
 * Resolve an external image URL for a post (post meta first, then shortcode attribute).
 *
 * @param int    $post_id  Post ID.
 * @param string $attr_url URL from the shortcode attribute.
 * @return string Safe http(s) URL or empty string.
 */
function eh_external_image_url( $post_id, $attr_url = '' ) {
	$url = get_post_meta( $post_id, 'eh_gambar_url', true );
	if ( ! is_string( $url ) || '' === trim( $url ) ) {
		$url = $attr_url;
	}
	return is_string( $url ) ? eh_media_safe_url( $url ) : '';
}

/**
 * Render the featured image or a labelled fallback for a single post.
 *
 * @return string
 */
function eh_single_featured_image_shortcode( $atts = array() ) {
	$atts    = shortcode_atts( array( 'url' => '' ), $atts, 'eh_single_featured_image' );
	$post_id = get_the_ID();
	$type    = eh_media_type( $post_id );
	if ( ! has_post_thumbnail( $post_id ) ) {
		$external = eh_external_image_url( $post_id, (string) $atts['url'] );
		if ( '' !== $external ) {
			return '<figure class="eh-entry-featured-image"><img src="' . esc_url( $external ) . '" alt="' . esc_attr( get_the_title( $post_id ) ) . '" loading="eager" decoding="async" referrerpolicy="no-referrer" /></figure>';
		}
		return eh_media_fallback( 'infografis' === $type ? 'infografis' : 'document', __( 'Belum ada gambar', 'edukasi-hukum' ) );
	}
	$image = get_the_post_thumbnail( $post_id, 'large', array( 'loading' => 'eager', 'alt' => eh_image_alt( $post_id ) ) );
	if ( 'infografis' === $type ) {
		$full = eh_media_source_url( $post_id, 'infografis' );
		if ( '' === $full ) {
			$full = (string) wp_get_attachment_image_url( get_post_thumbnail_id( $post_id ), 'full' );
		}
		$full = eh_media_safe_url( $full );
		if ( '' !== $full ) {
			return '<figure class="eh-entry-featured-image eh-entry-featured-image--infografis"><a class="eh-entry-featured-image__link" href="' . esc_url( $full ) . '" target="_blank" rel="noopener noreferrer" aria-label="' . esc_attr__( 'Lihat infografis dalam ukuran penuh', 'edukasi-hukum' ) . '">' . $image . '</a><figcaption class="eh-entry-featured-image__caption">' . esc_html__( 'Klik gambar untuk melihat ukuran penuh.', 'edukasi-hukum' ) . '</figcaption></figure>';
		}
	}
	return '<figure class="eh-entry-featured-image">' . $image . '</figure>';
}

/**
 * Render the featured image for a single media-edukasi post, or nothing when absent.
 *
 * Keeps the shared [eh_single_featured_image] shortcode intact for cases,
 * agendas, and standard posts while omitting the large placeholder on single
 * media pages so the player, document CTA, or article text leads.
 *
 * @return string
 */
function eh_media_featured_image_shortcode() {
	$post_id = get_the_ID();
	if ( ! $post_id || ! has_post_thumbnail( $post_id ) ) {
		return '';
	}
	$image = get_the_post_thumbnail( $post_id, 'large', array( 'loading' => 'eager', 'alt' => eh_image_alt( $post_id ) ) );
	if ( '' === trim( (string) $image ) ) {
		return '';
	}
	return eh_single_featured_image_shortcode();
}
/**
 * Render related published cases for a single case.
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function eh_kasus_terkait_shortcode( $atts ) {
	$atts    = shortcode_atts( array( 'limit' => 3 ), $atts, 'eh_kasus_terkait' );
	$post_id = get_the_ID();
	$terms   = get_the_terms( $post_id, 'bidang_hukum' );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return '';
	}
	$query = new WP_Query(
		array(
			'post_type'      => 'kasus',
			'post_status'    => 'publish',
			'posts_per_page' => max( 1, absint( $atts['limit'] ) ),
			'post__not_in'   => array( $post_id ),
			'orderby'        => 'date',
			'order'          => 'DESC',
			'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'bidang_hukum',
					'field'    => 'slug',
					'terms'    => wp_list_pluck( $terms, 'slug' ),
				),
			),
		)
	);
	if ( ! $query->have_posts() ) {
		wp_reset_postdata();
		return '';
	}
	$out = '<section class="eh-section eh-public-section eh-related-cases" aria-labelledby="eh-related-title"><div class="eh-section-head"><h2 class="eh-section-title" id="eh-related-title">' . esc_html__( 'Kasus serupa', 'edukasi-hukum' ) . '</h2></div><div class="eh-grid">';
	while ( $query->have_posts() ) {
		$query->the_post();
		$out .= eh_kasus_card( get_the_ID() );
	}
	$out .= '</div></section>';
	wp_reset_postdata();
	return $out;
}

/**
 * Render the media source (file, embed or download link) for a single media.
 *
 * @return string
 */
function eh_media_source_shortcode() {
	$post_id = get_the_ID();
	$type    = eh_media_type( $post_id );
	$url     = eh_media_source_url( $post_id, $type );

	switch ( $type ) {
		case 'video':
			$provider = '' !== $url ? eh_media_video_provider( $url ) : null;
			if ( $provider ) {
				return eh_media_embed_iframe( $provider['embed_url'], sprintf( __( 'Video: %s', 'edukasi-hukum' ), get_the_title( $post_id ) ) )
					. '<p class="eh-media-download">' . eh_media_external_link( $provider['watch_url'], sprintf( __( 'Tonton di %s', 'edukasi-hukum' ), $provider['label'] ) ) . '</p>';
			}
			if ( eh_media_is_direct_file( $url, array( 'mp4', 'm4v', 'webm', 'ogg', 'ogv', 'mov' ) ) ) {
				return '<div class="eh-media-player">' . wp_video_shortcode( array( 'src' => $url ) ) . '</div><p class="eh-media-download">' . eh_media_external_link( $url, __( 'Buka sumber video', 'edukasi-hukum' ) ) . '</p>';
			}
			if ( '' !== $url ) {
				return '<p class="eh-media-download">' . eh_media_external_link( $url, __( 'Tonton Video', 'edukasi-hukum' ), 'wp-element-button' ) . '</p>';
			}
			return eh_media_notice( __( 'Video ini belum memiliki tautan sumber. Tambahkan Link Materi pada entri ini.', 'edukasi-hukum' ) );

		case 'pdf':
			if ( '' !== $url ) {
				return '<p class="eh-media-download">' . eh_media_external_link( $url, __( 'Buka Materi', 'edukasi-hukum' ), 'wp-element-button' ) . '</p>';
			}
			return eh_media_notice( __( 'Dokumen PDF ini belum memiliki tautan. Tambahkan Link Materi pada entri ini.', 'edukasi-hukum' ) );

		case 'podcast':
			$provider = '' !== $url ? eh_media_audio_provider( $url ) : null;
			if ( $provider ) {
				return eh_media_embed_iframe( $provider['embed_url'], sprintf( __( 'Podcast: %s', 'edukasi-hukum' ), get_the_title( $post_id ) ) )
					. '<p class="eh-media-download">' . eh_media_external_link( $provider['watch_url'], __( 'Buka episode', 'edukasi-hukum' ) ) . '</p>';
			}
			if ( eh_media_is_direct_file( $url, array( 'mp3', 'm4a', 'aac', 'ogg', 'oga', 'wav', 'flac' ) ) ) {
				return '<div class="eh-media-player">' . wp_audio_shortcode( array( 'src' => $url ) ) . '</div><p class="eh-media-download">' . eh_media_external_link( $url, __( 'Buka sumber audio', 'edukasi-hukum' ) ) . '</p>';
			}
			if ( '' !== $url ) {
				return '<p class="eh-media-download">' . eh_media_external_link( $url, __( 'Dengarkan', 'edukasi-hukum' ), 'wp-element-button' ) . '</p>';
			}
			return eh_media_notice( __( 'Episode podcast ini belum memiliki tautan sumber. Tambahkan Link Materi pada entri ini.', 'edukasi-hukum' ) );

		case 'infografis':
			if ( has_post_thumbnail( $post_id ) ) {
				return '';
			}
			if ( '' !== $url ) {
				return '<p class="eh-media-download">' . eh_media_external_link( $url, __( 'Lihat Infografis', 'edukasi-hukum' ), 'wp-element-button' ) . '</p>';
			}
			return eh_media_notice( __( 'Infografis ini belum memiliki gambar unggulan atau tautan sumber.', 'edukasi-hukum' ) );

		case 'artikel':
			if ( '' !== $url ) {
				return '<p class="eh-media-download eh-media-download--optional">' . eh_media_external_link( $url, __( 'Baca sumber asli →', 'edukasi-hukum' ) ) . '</p>';
			}
			return '';

		default:
			if ( '' !== $url ) {
				return '<p class="eh-media-download">' . eh_media_external_link( $url, __( 'Buka Materi', 'edukasi-hukum' ) ) . '</p>';
			}
			return eh_media_notice( __( 'Materi ini belum memiliki tautan sumber.', 'edukasi-hukum' ) );
	}
}
/**
 * Render the media cards for the main archive query (taxonomy or CPT archive).
 *
 * A shortcode inside a Query Loop cannot see the loop's current post, because
 * shortcodes run after the whole template has been rendered, so the archive
 * runs its own loop from the main query variables instead.
 *
 * @return string
 */
function eh_media_archive_shortcode() {
	global $wp_query;
	if ( ! $wp_query instanceof WP_Query ) {
		return '';
	}
	$paged = max( 1, (int) get_query_var( 'paged' ) );
	$query = new WP_Query( $wp_query->query_vars );
	$out   = '<div class="eh-media-gallery eh-media-archive">';
	if ( $query->have_posts() ) {
		$out .= '<div class="eh-grid eh-media-grid">';
		while ( $query->have_posts() ) {
			$query->the_post();
			$out .= eh_media_card( get_the_ID() );
		}
		$out .= '</div>';
		$links = paginate_links(
			array(
				'type'      => 'list',
				'current'   => $paged,
				'total'     => (int) $query->max_num_pages,
				'prev_text' => __( '‹ Sebelumnya', 'edukasi-hukum' ),
				'next_text' => __( 'Berikutnya ›', 'edukasi-hukum' ),
			)
		);
		if ( $links ) {
			$out .= '<nav class="eh-pagination" aria-label="' . esc_attr__( 'Navigasi halaman', 'edukasi-hukum' ) . '">' . wp_kses_post( $links ) . '</nav>';
		}
	} else {
		$label = $wp_query->get( 'tax_query' ) ? __( 'jenis ini', 'edukasi-hukum' ) : __( 'katalog', 'edukasi-hukum' );
		$out  .= eh_empty_state(
			sprintf( esc_html__( 'Belum ada media yang diterbitkan pada %s.', 'edukasi-hukum' ), $label ),
			esc_html__( 'Media yang diterbitkan melalui Dashboard akan tampil di sini secara otomatis.', 'edukasi-hukum' ),
			'<p class="eh-card-link"><a href="' . esc_url( eh_page_url( 'media', 'media' ) ) . '">' . esc_html__( 'Lihat semua media →', 'edukasi-hukum' ) . '</a></p>'
		);
	}
	wp_reset_postdata();
	return $out . '</div>';
}

/**
 * Render a link back to the media catalog page.
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function eh_media_catalog_link_shortcode( $atts ) {
	$atts  = shortcode_atts( array( 'label' => '' ), $atts, 'eh_media_catalog_link' );
	$label = '' !== $atts['label'] ? $atts['label'] : __( 'Lihat semua media →', 'edukasi-hukum' );
	return '<p class="eh-card-link"><a href="' . esc_url( eh_page_url( 'media', 'media' ) ) . '">' . esc_html( $label ) . '</a></p>';
}

/**
 * Render agenda metadata for a single agenda.
 *
 * @return string
 */
function eh_agenda_meta_shortcode() {
	$post_id = get_the_ID();
	$rows    = array();
	$mulai   = get_post_meta( $post_id, 'eh_mulai', true );
	$selesai = get_post_meta( $post_id, 'eh_selesai', true );
	$lokasi  = get_post_meta( $post_id, 'eh_lokasi', true );
	$mode    = get_post_meta( $post_id, 'eh_mode', true );
	$link    = get_post_meta( $post_id, 'eh_link_daftar', true );

	if ( is_string( $mulai ) && '' !== $mulai ) {
		$rows[] = array( __( 'Mulai', 'edukasi-hukum' ), mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $mulai, true ) );
	}
	if ( is_string( $selesai ) && '' !== $selesai ) {
		$rows[] = array( __( 'Selesai', 'edukasi-hukum' ), mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $selesai, true ) );
	}
	if ( is_string( $lokasi ) && '' !== $lokasi ) {
		$rows[] = array( __( 'Lokasi', 'edukasi-hukum' ), $lokasi );
	}
	if ( is_string( $mode ) && '' !== $mode ) {
		$modes  = array(
			'online'  => __( 'Daring', 'edukasi-hukum' ),
			'offline' => __( 'Tatap muka', 'edukasi-hukum' ),
			'hybrid'  => __( 'Hybrid', 'edukasi-hukum' ),
		);
		$rows[] = array( __( 'Mode', 'edukasi-hukum' ), isset( $modes[ $mode ] ) ? $modes[ $mode ] : $mode );
	}

	$out = '';
	if ( $rows ) {
		$out .= '<dl class="eh-entry-meta-list">';
		foreach ( $rows as $row ) {
			$out .= '<div class="eh-entry-meta-row"><dt>' . esc_html( $row[0] ) . '</dt><dd>' . esc_html( $row[1] ) . '</dd></div>';
		}
		$out .= '</dl>';
	}
	if ( is_string( $link ) && '' !== $link ) {
		$out .= '<p class="eh-card-link"><a href="' . esc_url( $link ) . '" target="_blank" rel="noopener">' . esc_html__( 'Daftar / info pendaftaran →', 'edukasi-hukum' ) . '</a></p>';
	}
	return $out;
}

/**
 * Render the media block used inside a Query Loop case card.
 *
 * Runs in the current post context set by core/query.
 *
 * @return string
 */
function eh_case_card_media_shortcode() {
	$post_id = get_the_ID();
	if ( has_post_thumbnail( $post_id ) ) {
		return '<a class="eh-media-card eh-media-card--image eh-media-card--document" href="' . esc_url( get_permalink( $post_id ) ) . '" tabindex="-1" aria-hidden="true">' . get_the_post_thumbnail( $post_id, 'large', array( 'loading' => 'lazy', 'alt' => eh_image_alt( $post_id ) ) ) . '</a>';
	}
	return eh_media_fallback( 'document', __( 'Belum ada gambar', 'edukasi-hukum' ) );
}


/**
 * Render the homepage media preview in the existing 58/42 editorial layout.
 *
 * @return string
 */
function eh_home_media_shortcode() {
	$query = new WP_Query(
		array(
			'post_type'      => 'media-edukasi',
			'post_status'    => 'publish',
			'posts_per_page' => 3,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
	if ( ! $query->have_posts() ) {
		wp_reset_postdata();
		return eh_empty_state(
			esc_html__( 'Belum ada media yang diterbitkan.', 'edukasi-hukum' ),
			esc_html__( 'Media yang diterbitkan melalui Dashboard akan mengisi bagian ini secara otomatis.', 'edukasi-hukum' ),
			'<p class="eh-card-link"><a href="' . esc_url( eh_page_url( 'media', 'media' ) ) . '">' . esc_html__( 'Buka Media →', 'edukasi-hukum' ) . '</a></p>'
		);
	}
	$ids  = wp_list_pluck( $query->posts, 'ID' );
	$main = array_shift( $ids );
	$out  = '<div class="wp-block-columns eh-media-layout">';
	$out .= '<div class="wp-block-column" style="flex-basis:58%">' . eh_media_card( $main ) . '</div>';
	$out .= '<div class="wp-block-column" style="flex-basis:42%">';
	foreach ( $ids as $id ) {
		$out .= eh_media_card( $id );
	}
	$out .= '</div></div>';
	wp_reset_postdata();
	return $out;
}

/**
 * Register all dynamic-content shortcodes.
 *
 * @return void
 */
function eh_register_dynamic_shortcodes() {
	add_shortcode( 'eh_media_categories', 'eh_media_categories_shortcode' );
	add_shortcode( 'eh_media_gallery', 'eh_media_gallery_shortcode' );
	add_shortcode( 'eh_home_media', 'eh_home_media_shortcode' );
	add_shortcode( 'eh_kasus_archive', 'eh_kasus_archive_shortcode' );
	add_shortcode( 'eh_kasus_pilihan', 'eh_kasus_pilihan_shortcode' );
	add_shortcode( 'eh_sedang_dibahas', 'eh_sedang_dibahas_shortcode' );
	add_shortcode( 'eh_platform_stats', 'eh_platform_stats_shortcode' );
	add_shortcode( 'eh_bidang_hukum_links', 'eh_bidang_hukum_links_shortcode' );
	add_shortcode( 'eh_kasus_meta', 'eh_kasus_meta_shortcode' );
	add_shortcode( 'eh_single_featured_image', 'eh_single_featured_image_shortcode' );
	add_shortcode( 'eh_media_featured_image', 'eh_media_featured_image_shortcode' );
	add_shortcode( 'eh_kasus_terkait', 'eh_kasus_terkait_shortcode' );
	add_shortcode( 'eh_media_source', 'eh_media_source_shortcode' );
	add_shortcode( 'eh_media_archive', 'eh_media_archive_shortcode' );
	add_shortcode( 'eh_media_catalog_link', 'eh_media_catalog_link_shortcode' );
	add_shortcode( 'eh_agenda_meta', 'eh_agenda_meta_shortcode' );
	add_shortcode( 'eh_case_card_media', 'eh_case_card_media_shortcode' );
}
add_action( 'init', 'eh_register_dynamic_shortcodes' );

/**
 * Keep the /media/ catalog page dynamic when its block template is missing
 * or the page is routed through a template that renders stored page content.
 *
 * The canonical page template (templates/page-media.html) calls the
 * edukasi-hukum/halaman-media pattern, which contains [eh_media_gallery]. If
 * the active theme copy is missing that template, WordPress falls back to
 * page.html and renders the page's legacy static demo cards instead of the
 * live catalog. This filter restores the catalog from the registered pattern
 * (or the gallery shortcode when the pattern is unavailable) without adding
 * a second catalog query.
 *
 * @param string $template Resolved template path.
 * @return string
 */
function eh_media_catalog_page_template( $template ) {
	if ( ! function_exists( 'wp_is_block_theme' ) || ! wp_is_block_theme() || ! is_page( 'media' ) || is_embed() ) {
		return $template;
	}

	$pattern = null;
	if ( class_exists( 'WP_Block_Patterns_Registry' ) ) {
		$pattern = WP_Block_Patterns_Registry::get_instance()->get_registered( 'edukasi-hukum/halaman-media' );
	}
	$inner = $pattern && ! empty( $pattern['content'] ) ? $pattern['content'] : '[eh_media_gallery per_page="9"]';

	global $_wp_current_template_content, $_wp_current_template_id;
	$_wp_current_template_content = '<!-- wp:template-part {"slug":"header","area":"header"} /-->'
		. '<!-- wp:group {"tagName":"main","anchor":"eh-main","className":"eh-public-page","layout":{"type":"constrained","contentSize":"1200px"}} --><main class="wp-block-group eh-public-page" id="eh-main">'
		. $inner
		. '</main><!-- /wp:group -->'
		. '<!-- wp:template-part {"slug":"footer","area":"footer"} /-->';
	$_wp_current_template_id = 'edukasi-hukum//page-media';
	return ABSPATH . WPINC . '/template-canvas.php';
}
add_filter( 'template_include', 'eh_media_catalog_page_template', 99 );

/**
 * Meta box: external featured image URL for standard posts.
 */
function eh_gambar_url_add_metabox() {
	add_meta_box( 'eh_gambar_url_box', __( 'URL Gambar Utama', 'edukasi-hukum' ), 'eh_gambar_url_metabox_render', 'post', 'side', 'default' );
}
add_action( 'add_meta_boxes', 'eh_gambar_url_add_metabox' );

function eh_gambar_url_metabox_render( $post ) {
	wp_nonce_field( 'eh_gambar_url_save', 'eh_gambar_url_nonce' );
	$value = get_post_meta( $post->ID, 'eh_gambar_url', true );
	echo '<p><input type="url" name="eh_gambar_url" value="' . esc_attr( (string) $value ) . '" style="width:100%" placeholder="https://..." /></p>';
	echo '<p class="description">' . esc_html__( 'Tempel link gambar langsung. Dipakai hanya jika Featured Image kosong.', 'edukasi-hukum' ) . '</p>';
}

function eh_gambar_url_save( $post_id ) {
	if ( ! isset( $_POST['eh_gambar_url_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['eh_gambar_url_nonce'] ) ), 'eh_gambar_url_save' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$raw = isset( $_POST['eh_gambar_url'] ) ? trim( (string) wp_unslash( $_POST['eh_gambar_url'] ) ) : '';
	$url = '' === $raw ? '' : eh_media_safe_url( $raw );
	if ( '' === $url ) {
		delete_post_meta( $post_id, 'eh_gambar_url' );
	} else {
		update_post_meta( $post_id, 'eh_gambar_url', $url );
	}
}
add_action( 'save_post_post', 'eh_gambar_url_save' );
