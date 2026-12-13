<?php
/**
 * Fallback candidate queries.
 *
 * @package Contextual_Related_Posts
 * @since 4.7.0
 */

namespace WebberZone\Contextual_Related_Posts\Util;

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Builds and runs queries for fallback posts.
 *
 * @since 4.7.0
 */
class Fallback_Candidates {

	/**
	 * Prevents nested fallback queries, including nested strategy filters.
	 *
	 * @var bool
	 */
	private static $running = false;

	/**
	 * Retrieve posts to supplement a related-post list.
	 *
	 * @since 4.7.0
	 *
	 * @param array      $query_args     CRP query arguments.
	 * @param \WP_Post   $source_post    Source post.
	 * @param int[]      $exclude_ids    IDs to exclude.
	 * @param int        $limit          Number of candidates required.
	 * @param bool       $empty_fallback Whether this is an empty-list fallback.
	 * @param int[]|null $candidate_ids Optional ordered list of eligible posts.
	 * @return \WP_Post[]
	 */
	public static function get_posts( array $query_args, \WP_Post $source_post, array $exclude_ids, int $limit, bool $empty_fallback = false, ?array $candidate_ids = null ): array {
		if ( self::$running || $limit < 1 ) {
			return array();
		}

		$excluded = wp_parse_id_list( array_merge( $exclude_ids, wp_parse_id_list( $query_args['post__not_in'] ?? array() ), array( $source_post->ID ) ) );
		$args     = array(
			'post_type'           => $empty_fallback ? $source_post->post_type : $query_args['post_type'],
			'post_status'         => 'publish',
			'has_password'        => false,
			'posts_per_page'      => $limit,
			'orderby'             => $empty_fallback ? array(
				'date' => 'DESC',
				'ID'   => 'DESC',
			) : 'rand',
			'post__not_in'        => $excluded,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);

		self::$running = true;
		try {
			if ( null !== $candidate_ids ) {
				$args['post__in'] = $candidate_ids;
				$args['orderby']  = 'post__in';
			} elseif ( $empty_fallback ) {
				$args = apply_filters( 'crp_fallback_query_args', $args, $source_post, $query_args );
				if ( ! is_array( $args ) || empty( $args['posts_per_page'] ) ) {
					return array();
				}
			}

			if ( ! empty( $query_args['same_author'] ) ) {
				$args['author'] = (int) $source_post->post_author;
			}
			$excluded = wp_parse_id_list( array_merge( $excluded, wp_parse_id_list( $args['post__not_in'] ?? array() ) ) );
			if ( isset( $args['post__in'] ) ) {
				$args['post__in'] = array_values( array_diff( wp_parse_id_list( $args['post__in'] ), $excluded ) );
				if ( empty( $args['post__in'] ) ) {
					return array();
				}
				unset( $args['post__not_in'] );
			} else {
				$args['post__not_in'] = $excluded;
			}

			if ( ! empty( $query_args['exclude_categories'] ) ) {
				$tax_query = array();
				if ( ! empty( $args['tax_query'] ) ) {
					$tax_query[] = $args['tax_query'];
				}
				$tax_query[]       = array(
					'field'            => 'term_taxonomy_id',
					'terms'            => wp_parse_id_list( $query_args['exclude_categories'] ),
					'operator'         => 'NOT IN',
					'include_children' => false,
				);
				$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			}

			$query = new \WP_Query( $args );
			$posts = array();
			foreach ( $query->posts as $post ) {
				if ( ! $post instanceof \WP_Post || in_array( $post->ID, $excluded, true ) || ! is_post_publicly_viewable( $post ) || '' !== $post->post_password ) {
					continue;
				}
				if ( ! empty( $query_args['same_author'] ) && $post->post_author !== $source_post->post_author ) {
					continue;
				}
				if ( ! empty( $query_args['same_post_type'] ) && $post->post_type !== $source_post->post_type ) {
					continue;
				}
				$posts[ $post->ID ] = $post;
			}
			return array_values( $posts );
		} finally {
			self::$running = false;
		}
	}
}
