<?php
/**
 * Template functions for use in the plugin and theme.
 *
 * @package   Contextual_Related_Posts
 */

use WebberZone\Contextual_Related_Posts\Frontend\Display;

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Main function to generate the related posts output
 *
 * @since 1.0.1
 *
 * @param string|array $args Parameters in a query string format.
 * @return string HTML formatted list of related posts
 */
function get_crp( $args = array() ) {
	return Display::related_posts( $args );
}

/**
 * Echos the related posts. Used for manual install
 *
 * @since 1.0.1
 *
 * @param array $args Array of arguments to control the output.
 */
function echo_crp( $args = array() ) {

	$defaults = array(
		'is_manual' => true,
	);

	// Parse incomming $args into an array and merge it with $defaults.
	$args = wp_parse_args( $args, $defaults );

	echo get_crp( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Retrieves an array of the related posts.
 *
 * The defaults are as follows:
 *
 * @since 1.8.6
 * @since 3.0.0 Parameters have been dropped for a single $args parameter.
 *
 * @see CRP_Query::prepare_query_args()
 *
 * @param array $args Optional. Arguments to retrieve posts. See WP_Query::parse_query() for all available arguments.
 * @return WP_Post[]|int[] Array of post objects or post IDs.
 */
function get_crp_posts( $args = array() ) {
	return Display::get_posts( $args );
}

/**
 * Treat the legacy CRP post metadata as protected, like the individual keys.
 *
 * @since 4.7.3
 *
 * @param bool   $is_protected Whether the metadata is protected.
 * @param string $meta_key     Metadata key.
 * @param string $meta_type    Metadata type.
 * @return bool Whether the metadata is protected.
 */
function crp_protect_legacy_post_meta( $is_protected, $meta_key, $meta_type ) {
	return $is_protected || ( 'post' === $meta_type && 0 === strcasecmp( $meta_key, 'crp_post_meta' ) );
}
add_filter( 'is_protected_meta', 'crp_protect_legacy_post_meta', 10, 3 );

/**
 * Normalize stored ID lists without changing the comma-separated string API.
 *
 * @since 4.7.3
 *
 * @param mixed $value Stored metadata value.
 * @return string Comma-separated positive post IDs.
 */
function crp_normalize_post_id_meta( $value ) {
	if ( ! is_array( $value ) && ! is_string( $value ) && ! is_int( $value ) ) {
		return '';
	}

	$ids = array();
	foreach ( wp_parse_list( $value ) as $id ) {
		if ( ( is_string( $id ) || is_int( $id ) ) && ctype_digit( trim( (string) $id, " \n\r\t\v\x00" ) ) && (int) $id > 0 ) {
			$ids[] = (int) $id;
		}
	}

	return implode( ',', array_unique( $ids ) );
}

/**
 * Backward compatibility helper for reading CRP meta keys.
 *
 * Prioritizes new individual _crp_* meta keys, falls back to crp_post_meta array.
 * Caches old meta to avoid repeated queries.
 *
 * @since 4.2.0
 *
 * @param int    $post_id Post ID.
 * @param string $key     Meta key suffix (without _crp_ prefix).
 * @return mixed Meta value or empty string.
 */
function crp_get_meta( $post_id, $key ) {
	static $cached_old_meta = array();

	$post_id   = absint( $post_id );
	$cache_key = get_current_blog_id() . ':' . $post_id;
	$new_key   = '_crp_' . $key;

	// Check new individual key first.
	$new_value = get_post_meta( $post_id, $new_key, true );
	if ( '' !== $new_value ) {
		return in_array( $key, array( 'manual_related', 'exclude_post_ids' ), true ) ? crp_normalize_post_id_meta( $new_value ) : $new_value;
	}

	// Check cached old meta.
	if ( ! isset( $cached_old_meta[ $cache_key ] ) ) {
		$cached_old_meta[ $cache_key ] = get_post_meta( $post_id, 'crp_post_meta', true );
	}

	$old_meta = $cached_old_meta[ $cache_key ];
	if ( is_array( $old_meta ) && isset( $old_meta[ $key ] ) ) {
		return in_array( $key, array( 'manual_related', 'exclude_post_ids' ), true ) ? crp_normalize_post_id_meta( $old_meta[ $key ] ) : $old_meta[ $key ];
	}

	return '';
}
