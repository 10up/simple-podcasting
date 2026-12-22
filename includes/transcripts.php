<?php
/**
 * Adds an endpoint for viewing transcripts.
 *
 * @package tenup_podcasting\transcripts;
 */

namespace tenup_podcasting\transcripts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use DOMDocument;
use WP_Post;

/**
 * Adds transcript query var.
 * Used to indicate that the transcript template should be rendered.
 *
 * @param string[] $vars Array of existing query vars.
 *
 * @return string[]
 */
function query_vars( $vars ) {
	$vars[] = 'podcast-transcript';
	$vars[] = 'podcasting-episode';
	return $vars;
}
add_filter( 'query_vars', __NAMESPACE__ . '\\query_vars', 10, 1 );

/**
 * Resolves the episode whose transcript the current request is allowed to read.
 *
 * @return WP_Post|null The episode, or null when this request may not read it.
 */
function get_requested_transcript_post() {
	$episode_slug = get_query_var( 'podcasting-episode' );

	if ( empty( $episode_slug ) ) {
		return null;
	}

	$post_object = get_page_by_path( $episode_slug, OBJECT, 'post' );

	if ( ! $post_object instanceof WP_Post ) {
		return null;
	}

	// Ensure the post is in the requested show.
	if ( true !== is_object_in_term( $post_object->ID, PODCASTING_TAXONOMY_NAME, get_query_var( 'podcasting_podcasts' ) ) ) {
		return null;
	}

	// Ensure the post is publicly viewable or the user can read it.
	if (
		! is_post_publicly_viewable( $post_object ) &&
		! current_user_can( 'read_post', $post_object->ID )
	) {
		return null;
	}

	if ( post_password_required( $post_object ) ) {
		return null;
	}

	return $post_object;
}

/**
 * Renders transcript template.
 *
 * @param string $template Template path.
 *
 * @return string
 */
function template( $template ) {
	if ( ! get_query_var( 'podcast-transcript' ) || ! get_query_var( 'podcasting_podcasts' ) ) {
		return $template;
	}

	$transcript_post = get_requested_transcript_post();

	if ( ! $transcript_post ) {
		global $wp_query;

		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();

		return get_404_template();
	} elseif ( ! empty( $transcript_post->post_password ) ) {
		nocache_headers();
	}

	return PODCASTING_PATH . 'templates/transcript.php';
}
add_filter( 'taxonomy_template', __NAMESPACE__ . '\\template', 10, 1 );

/**
 * Adds rewrite rule to podcasts.
 *
 * @param array<string, string> $rules Array of redirect rules.
 *
 * @return array<string, string>
 */
function rewrite_rules( $rules ) {
	$rules['^podcasts/([^/]+)/([^/]+)/transcript'] = 'index.php?podcast-transcript=1&podcasting_podcasts=$matches[1]&podcasting-episode=$matches[2]';
	return $rules;
}
add_filter( 'podcasting_podcasts_rewrite_rules', __NAMESPACE__ . '\\rewrite_rules', 10, 1 );

/**
 * Get the transcript link from a post object
 *
 * @param \WP_Post|int|null $post Post object.
 *
 * @return string|false The transcript URL, or false when there is no post.
 */
function get_transcript_link_from_post( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return false;
	}
	$podcast = get_the_terms( $post, PODCASTING_TAXONOMY_NAME );
	if ( ! $podcast ) {
		return '';
	}
	return trailingslashit( get_term_link( $podcast[0]->term_id ) ) . $post->post_name . '/transcript/';
}

/**
 * Adds <time> element to allowed html.
 *
 * @param array<string, array<string, mixed>> $html Allowed HTML tags.
 * @param string                              $context Context name.
 * @return array<string, array<string, mixed>> html
 */
function allow_time_element( $html, $context ) {
	if ( 'post' !== $context ) {
		return $html;
	}

	$html['time'] = array();

	return $html;
}
add_filter( 'wp_kses_allowed_html', __NAMESPACE__ . '\\allow_time_element', 10, 2 );
