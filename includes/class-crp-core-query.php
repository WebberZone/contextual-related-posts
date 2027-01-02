<?php
/**
 * Contextual Related Posts: Main CRP Class
 *
 * @package Contextual_Related_Posts
 * @since 3.5.0
 */

namespace WebberZone\Contextual_Related_Posts;

use WebberZone\Contextual_Related_Posts\Frontend\Display;
use WebberZone\Contextual_Related_Posts\Util\Cache;
use WebberZone\Contextual_Related_Posts\Util\Fallback_Candidates;
use WebberZone\Contextual_Related_Posts\Util\Helpers;

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Contextual Related Posts: Main CRP Class.
 *
 * @since 3.0.0
 */
class CRP_Core_Query {

	/**
	 * Source Post to find related posts for.
	 *
	 * @var \WP_Post|null A WP_Post instance, or null when no source is available.
	 */
	public $source_post;

	/**
	 * Query vars, before parsing
	 *
	 * @since 3.0.2
	 * @var array
	 */
	public $input_query_args = array();

	/**
	 * Query vars, after parsing
	 *
	 * @since 3.0.0
	 * @var array
	 */
	public $query_args = array();

	/**
	 * Flag to check if it is a CRP query.
	 *
	 * @since 3.5.0
	 * @var bool
	 */
	public $is_crp_query = false;

	/**
	 * Flag to turn relevance matching ON or OFF.
	 *
	 * @since 3.0.0
	 * @var bool
	 */
	public $enable_relevance = true;

	/**
	 * Cached minimum relevance percentage for this query.
	 *
	 * @since 4.5.0
	 * @var float|null
	 */
	private $relevance_threshold = null;

	/**
	 * Whether the related-post cache lookup has already been performed.
	 *
	 * @since 4.5.0
	 * @var bool
	 */
	private $cache_lookup_complete = false;

	/**
	 * Cached related post IDs for this query, when available.
	 *
	 * @since 4.5.0
	 * @var int[]
	 */
	private $cached_post_ids = array();

	/**
	 * Clauses of the current query, captured so the top score can be read without parsing the SQL.
	 *
	 * @since 4.5.0
	 * @var array<string, string>
	 */
	private $sql_clauses = array();

	/**
	 * Random order flag.
	 *
	 * @since 3.0.0
	 * @var bool
	 */
	public $random_order = false;

	/**
	 * Array of manual related post IDs.
	 *
	 * @since 3.3.0
	 * @var array
	 */
	public $manual_related = array();

	/**
	 * Number of manual related posts.
	 *
	 * @since 3.3.0
	 * @var int
	 */
	public $no_of_manual_related = 0;

	/**
	 * Fields to be matched.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public $match_fields = '';

	/**
	 * Match SQL.
	 *
	 * @since 4.0.0
	 * @var string
	 */
	public $match_sql = '';

	/**
	 * Holds the text to be matched.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	public $stuff = '';

	/**
	 * Cache set flag.
	 *
	 * @since 3.0.0
	 * @var bool
	 */
	public $in_cache = false;

	/**
	 * Array of SQL LIKE statements when using the Include Words functionality.
	 *
	 * @since 3.4.2
	 * @var array
	 */
	public $include_orderby_title = array();

	/**
	 * Static flag to prevent recursive instantiation.
	 *
	 * @since 4.2.0
	 * @var bool
	 */
	private static $recursion_guard = false;

	/**
	 * Main constructor.
	 *
	 * @since 3.0.0
	 *
	 * @param array|string $args The Query variables. Accepts an array or a query string.
	 */
	public function __construct( $args = array() ) {
		// Prevent recursive instantiation when parse_query hook triggers.
		if ( self::$recursion_guard ) {
			return;
		}

		self::$recursion_guard = true;
		$this->prepare_query_args( $args );

		if ( $this->source_post instanceof \WP_Post && isset( $args['crp_query'] ) && true === $args['crp_query'] && ! $this->is_crp_query ) {
			$this->hooks();
		}
		self::$recursion_guard = false;
	}

	/**
	 * Initialise search hooks.
	 *
	 * @since 3.5.0
	 */
	public function hooks() {
		add_filter( 'pre_get_posts', array( $this, 'pre_get_posts' ), 10 );
		add_filter( 'posts_fields', array( $this, 'posts_fields' ), 10, 2 );
		add_filter( 'posts_join', array( $this, 'posts_join' ), 10, 2 );
		add_filter( 'posts_where', array( $this, 'posts_where' ), 10, 2 );
		add_filter( 'posts_orderby', array( $this, 'posts_orderby' ), 10, 2 );
		add_filter( 'posts_groupby', array( $this, 'posts_groupby' ), 10, 2 );
		add_filter( 'posts_request', array( $this, 'posts_request' ), 10, 2 );
		add_filter( 'posts_pre_query', array( $this, 'posts_pre_query' ), 10, 2 );
		add_filter( 'the_posts', array( $this, 'the_posts' ), 10, 2 );
	}

	/**
	 * Prepare the query variables.
	 *
	 * @since 3.0.0
	 * @see WP_Query::parse_query()
	 * @see crp_get_registered_settings()
	 *
	 * @param string|array $args {
	 *     Optional. Array or string of Query parameters.
	 *
	 *     @type array|string                $include_cat_ids  An array or comma-separated string of category or custom taxonomy term_taxonomy_id.
	 *     @type array|string                $include_post_ids An array or comma-separated string of post IDs.
	 *     @type int                         $offset           Offset the related posts returned by this number.
	 *     @type int|string|\WP_Post|false   $post_id          Post ID or object to find related posts for.
	 * }
	 */
	public function prepare_query_args( $args = array() ) {
		global $post;

		$crp_settings = crp_get_settings();

		$defaults    = array(
			'include_cat_ids'  => 0,
			'include_post_ids' => null,
			'offset'           => 0,
			'post_id'          => false,
		);
		$caller_args = is_array( $args ) ? $args : wp_parse_args( $args );
		/** This filter is documented in includes/options-api.php */
		$setting_defaults = apply_filters( 'crp_settings_defaults', \WebberZone\Contextual_Related_Posts\Admin\Settings::get_defaults() );
		$defaults         = array_merge( $defaults, $setting_defaults, $crp_settings );
		$args             = wp_parse_args( $args, $defaults );

		// Set the source post.
		$post_id = ! empty( $args['post_id'] ) ? $args['post_id'] : ( $args['postid'] ?? null );

		if ( ! empty( $post_id ) ) {
			// Handle WP_Post object, int, or string.
			$source_post = ( $post_id instanceof \WP_Post ) ? $post_id : get_post( $post_id );

			// Deprecated argument handling.
			if ( ! empty( $args['postid'] ) ) {
				_deprecated_argument( __CLASS__ . '::' . __FUNCTION__, '4.2.0', 'The "postid" parameter is deprecated. Use "post_id" instead.' );
			}
		} elseif ( is_main_query() && get_queried_object() instanceof \WP_Post ) {
			$source_post = get_queried_object();
		} elseif ( ! empty( $post ) ) {
			$source_post = $post;
		} else {
			$source_post = get_post();
		}

		if ( ! $source_post instanceof \WP_Post ) {
			return;
		}

		// Defensive check: correct the source post if we're in main query without explicit post_id.
		$queried_object = get_queried_object();
		if ( is_main_query() && empty( $post_id ) && $queried_object instanceof \WP_Post && $queried_object->ID !== $source_post->ID ) {
			$source_post = $queried_object;
		}

		$this->source_post = $source_post;
		$args['post_id']   = $source_post->ID;

		$args = Helpers::parse_wp_query_arguments( $args );

		// Set necessary variables.
		$args['crp_query']           = true;
		$args['suppress_filters']    = false;
		$args['ignore_sticky_posts'] = true;
		$args['no_found_rows']       = true;

		// Store query args before we manipulate them.
		$this->input_query_args = $args;
		$this->is_crp_query     = isset( $args['is_crp_query'] ) ? (bool) $args['is_crp_query'] : false;

		/**
		 * Applies filters to the query arguments before executing the query.
		 *
		 * This function allows developers to modify the query arguments before the query is executed.
		 *
		 * @since 3.5.0
		 *
		 * @param array     $args         The query arguments.
		 * @param \WP_Post  $source_post  The source post.
		 */
		$args = apply_filters( 'crp_query_args_before', $args, $this->source_post );

		// Handle manual_related argument.
		if ( ! empty( $args['manual_related'] ) ) {
			$this->manual_related = ( 0 === (int) $args['manual_related'] ) ? array() : wp_parse_id_list( $args['manual_related'] );
		} else {
			$args['manual_related'] = crp_get_meta( $source_post->ID, 'manual_related' );
			$this->manual_related   = ! empty( $args['manual_related'] ) ? wp_parse_id_list( $args['manual_related'] ) : array();
		}

		// Handle include_post_ids argument.
		if ( ! empty( $args['include_post_ids'] ) ) {
			$include_post_ids     = ( 0 === (int) $args['include_post_ids'] ) ? array() : wp_parse_id_list( $args['include_post_ids'] );
			$this->manual_related = array_merge( $this->manual_related, $include_post_ids );
		}

		$this->no_of_manual_related   = count( $this->manual_related );
		$args['manual_related']       = $this->manual_related; // Consolidated array (includes include_post_ids).
		$args['no_of_manual_related'] = $this->no_of_manual_related;

		$args['keyword'] = isset( $args['keyword'] ) && is_string( $args['keyword'] ) ? trim( $args['keyword'], " \t\n\r\0\x0B" ) : '';
		if ( empty( $args['keyword'] ) ) {
			$args['keyword'] = crp_get_meta( $this->source_post->ID, 'keyword' );
		}

		// Set the random order and save it in a class-wide variable.
		$random_order       = ( $args['random_order'] || ( isset( $args['ordering'] ) && 'random' === $args['ordering'] ) ) ? true : false;
		$this->random_order = $random_order;

		// Restrict a caller-supplied post_type to public post types.
		if ( ! empty( $args['post_type'] ) ) {
			$args['post_type'] = Helpers::parse_post_types( $args['post_type'] );
		}

		if ( empty( $args['post_type'] ) ) {
			$post_types = Helpers::parse_post_types( $args['post_types'] ?? '' );

			// If we only want posts from the same post type.
			if ( $args['same_post_type'] ) {
				$post_types = Helpers::parse_post_types( $this->source_post->post_type );
			}

			/**
			 * Filter the post_types passed to the query.
			 *
			 * @since 2.2.0
			 * @since 3.0.0 Changed second argument from post ID to WP_Post object.
			 *
			 * @param array   $post_types  Array of post types to filter by.
			 * @param \WP_Post $source_post Source Post instance.
			 * @param array   $args        Arguments array.
			 */
			$args['post_type'] = apply_filters( 'crp_posts_post_types', $post_types, $this->source_post, $args );
		}

		// Tax Query.
		if ( ! empty( $args['tax_query'] ) && is_array( $args['tax_query'] ) ) {
			$tax_query = $args['tax_query'];
		} else {
			$tax_query = array();
		}

		if ( ! empty( $args['include_cat_ids'] ) ) {
			$tax_query[] = array(
				'field'            => 'term_taxonomy_id',
				'terms'            => wp_parse_id_list( $args['include_cat_ids'] ),
				'include_children' => false,
			);
		}

		if ( ! empty( $args['exclude_categories'] ) ) {
			$tax_query[] = array(
				'field'            => 'term_taxonomy_id',
				'terms'            => wp_parse_id_list( $args['exclude_categories'] ),
				'operator'         => 'NOT IN',
				'include_children' => false,
			);
		}

		if ( ! empty( $args['primary_term'] ) ) {
			// Get the taxonomies used by the post type.
			$post_taxonomies = get_object_taxonomies( $this->source_post );

			foreach ( (array) $post_taxonomies as $term ) {
				if ( empty( $primary_term['primary'] ) ) {
					$primary_term = Helpers::get_primary_term( $this->source_post, $term );
				}
			}

			if ( ! empty( $primary_term['primary'] ) ) {

				$tax_query[] = array(
					'field'            => 'term_taxonomy_id',
					'terms'            => wp_parse_id_list( $primary_term['primary']->term_taxonomy_id ),
					'include_children' => false,
				);
			}
		}

		$same_taxonomies     = $this->parse_terms_list( $args['same_taxes'] ?? '' );
		$source_terms        = null;
		$source_lookup_taxes = null;

		// Process same taxonomies option.
		if ( isset( $args['same_taxes'] ) && $args['same_taxes'] ) {
			// Get the taxonomies used by the post type.
			if ( empty( $post_taxonomies ) ) {
				$post_taxonomies = get_object_taxonomies( $this->source_post );
			}

			// Only limit the taxonomies to what is selected for the current post.
			$current_taxonomies = array_values( array_intersect( $same_taxonomies, $post_taxonomies ) );

			// Store the number of common taxonomies.
			$args['taxonomy_count'] = count( $current_taxonomies );

			// Get the terms for the current post.
			if ( ! empty( $current_taxonomies ) ) {
				$source_lookup_taxes = $current_taxonomies;
				$source_terms        = wp_get_object_terms( $this->source_post->ID, $current_taxonomies );
				if ( ! is_wp_error( $source_terms ) && ! empty( $source_terms ) ) {
					$term_taxonomy_ids = array_unique( wp_list_pluck( $source_terms, 'term_taxonomy_id' ) );

					$tax_query[] = array(
						'field'            => 'term_taxonomy_id',
						'terms'            => wp_parse_id_list( $term_taxonomy_ids ),
						'operator'         => 'IN',
						'include_children' => false,
					);
				}
			}
		}

		$this->set_source_common_term_tt_ids( $args, $same_taxonomies, $source_terms, $source_lookup_taxes );

		/**
		 * Filter the tax_query passed to the query.
		 *
		 * @since 3.0.0
		 *
		 * @param array    $tax_query   Array of tax_query parameters.
		 * @param \WP_Post $source_post Source Post instance.
		 * @param array    $args        Arguments array.
		 */
		$tax_query = apply_filters( 'crp_query_tax_query', $tax_query, $this->source_post, $args );

		// Add a relation key if more than one $tax_query.
		if ( count( $tax_query ) > 1 && ! isset( $tax_query['relation'] ) ) {
			/**
			 * Filter the tax_query relation parameter.
			 *
			 * @since 3.5.3
			 *
			 * @param string  $relation The logical relationship between each inner taxonomy array when there is more than one. Default is 'AND'.
			 * @param array   $args     Arguments array.
			 */
			$tax_query['relation'] = apply_filters( 'crp_query_tax_query_relation', 'AND', $args );
		}

		$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query

		// Set date_query.
		$date_query = array(
			array(
				'after'     => ( 0 === absint( $args['daily_range'] ) ) ? '' : gmdate( 'Y-m-d', strtotime( current_time( 'mysql' ) ) - ( absint( $args['daily_range'] ) * DAY_IN_SECONDS ) ),
				'before'    => current_time( 'mysql' ),
				'inclusive' => true,
			),
		);

		/**
		 * Filter the date_query passed to WP_Query.
		 *
		 * @since 3.3.0
		 *
		 * @param array   $date_query Array of date parameters to be passed to WP_Query.
		 * @param array   $args       Arguments array.
		 */
		$args['date_query'] = apply_filters( 'crp_query_date_query', $date_query, $args );

		// Meta Query.
		if ( ! empty( $args['meta_query'] ) && is_array( $args['meta_query'] ) ) {
			$meta_query = $args['meta_query'];
		} else {
			$meta_query = array();
		}

		/**
		 * Filter the meta_query passed to WP_Query.
		 *
		 * @since 3.3.0
		 *
		 * @param array   $meta_query Array of meta_query parameters.
		 * @param array   $args       Arguments array.
		 */
		$meta_query = (array) apply_filters( 'crp_query_meta_query', $meta_query, $args ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query

		// Add a relation key if more than one $meta_query and if 'relation' is not already set.
		if ( count( $meta_query ) > 1 && ! isset( $meta_query['relation'] ) ) {
			/**
			 * Filter the meta_query relation parameter.
			 *
			 * @since 3.3.0
			 *
			 * @param string  $relation The logical relationship between each inner meta_query array when there is more than one. Default is 'AND'.
			 * @param array   $args     Arguments array.
			 */
			$meta_query['relation'] = apply_filters( 'crp_query_meta_query_relation', 'AND', $args );
		}

		$args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query

		// Set post_status.
		$args['post_status'] = Helpers::sanitize_post_status( $args['post_status'] ?? null );

		// If posts_per_page was explicitly passed but limit was not, derive limit from posts_per_page.
		// Skip negative values (e.g. -1 means "all posts" in WordPress) since limit is used for array_slice.
		if ( isset( $caller_args['posts_per_page'] ) && ! array_key_exists( 'limit', $caller_args ) && (int) $caller_args['posts_per_page'] > 0 ) {
			$args['limit'] = (int) $caller_args['posts_per_page'];
		}

		// Increase posts_per_page to fetch more posts to account for PHP exclusions and offset.
		$offset_limit = (int) $args['limit'] + (int) $args['offset'];
		if ( ! isset( $args['posts_per_page'] ) || empty( $args['posts_per_page'] ) ) {
			$args['posts_per_page'] = $offset_limit * 3;
		} else {
			$args['posts_per_page'] = max( (int) $args['posts_per_page'] * 3, $offset_limit * 3 );
		}

		// Same author.
		if ( isset( $args['same_author'] ) && $args['same_author'] ) {
			$args['author'] = $source_post->post_author;
		}

		// Disable contextual matching.
		if ( ! empty( $args['disable_contextual'] ) ) {
			/* If post or page and we're not disabling custom post types */
			if ( ( 'post' === $source_post->post_type || 'page' === $source_post->post_type ) && ( $args['disable_contextual_cpt'] ) ) {
				$this->enable_relevance = true;
			} else {
				$this->enable_relevance = false;
			}
		}

		// Unset what we don't need.
		unset( $args['title'] );
		unset( $args['blank_output'] );
		unset( $args['blank_output_text'] );
		unset( $args['show_excerpt'] );
		unset( $args['excerpt_length'] );
		unset( $args['show_date'] );
		unset( $args['show_author'] );
		unset( $args['title_length'] );
		unset( $args['link_new_window'] );
		unset( $args['link_nofollow'] );
		unset( $args['before_list'] );
		unset( $args['after_list'] );
		unset( $args['before_list_item'] );
		unset( $args['after_list_item'] );
		unset( $args['more_link_text'] );
		unset( $args['extra_class'] );
		unset( $args['className'] );
		unset( $args['other_attributes'] );

		/**
		 * Filters the arguments of the query.
		 *
		 * @since 3.0.0
		 *
		 * @param array      $args The arguments of the query.
		 * @param \CRP_Query $query The CRP_Query instance (passed by reference).
		 */
		$this->query_args = apply_filters_ref_array( 'crp_query_args', array( $args, &$this ) );
	}

	/**
	 * Get the MATCH sql.
	 *
	 * @since 3.0.0
	 *
	 * @return string  Updated Fields
	 */
	public function get_match_sql() {
		global $wpdb;

		/**
		 * Filter the source post before getting the match SQL.
		 *
		 * @since 3.5.0
		 *
		 * @param string    $match_sql   The match SQL.
		 * @param \WP_Post  $source_post Source Post instance.
		 * @param array     $query_args  Arguments array.
		 */
		$match = apply_filters( 'crp_query_pre_get_match_sql', '', $this->source_post, $this->query_args );

		if ( ! empty( $match ) ) {
			return $match;
		}

		// Are we matching only the title or the post content as well?
		$match_fields = array(
			"$wpdb->posts.post_title",
		);

		$match_fields_content = array(
			Helpers::strip_stopwords( $this->source_post->post_title ),
		);

		if ( isset( $this->query_args['match_content'] ) && $this->query_args['match_content'] ) {
			$match_fields[]         = "$wpdb->posts.post_content";
			$match_fields_content[] = Helpers::strip_stopwords(
				Display::get_the_excerpt(
					$this->source_post,
					min( $this->query_args['match_content_words'], CRP_MAX_WORDS ),
					false
				)
			);
		}

		if ( ! empty( $this->query_args['keyword'] ) ) {
			$match_fields_content = array(
				$this->query_args['keyword'],
			);
		}

		/**
		 * Filter the fields that are to be matched.
		 *
		 * @since 4.0.0
		 *
		 * @param array    $match_fields Array of fields to be matched.
		 * @param \WP_Post $source_post  Source Post instance.
		 * @param array    $query_args   Arguments array.
		 */
		$match_fields = apply_filters( 'crp_query_posts_match_fields', $match_fields, $this->source_post, $this->query_args );

		/**
		 * Filter the content of the fields that are to be matched.
		 *
		 * @since 4.0.0
		 *
		 * @param array $match_fields_content Array of content of fields to be matched
		 * @param \WP_Post $source_post  Source Post instance.
		 * @param array   $query_args   Arguments array.
		 */
		$match_fields_content = apply_filters( 'crp_query_posts_match_fields_content', $match_fields_content, $this->source_post, $this->query_args );

		// Convert our arrays into their corresponding strings after they have been filtered.
		$this->match_fields = implode( ',', $match_fields );
		$this->stuff        = implode( ' ', $match_fields_content );

		// Create the base MATCH clause.
		if ( Helpers::is_sqlite() ) {
			$match = $this->get_sqlite_like_sql( array_map( 'trim', explode( ',', $this->match_fields ) ) );
		} else {
			$match = $wpdb->prepare( ' MATCH (' . $this->match_fields . ') AGAINST (%s) ', $this->stuff ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}

		/**
		 * Filter the match SQL.
		 *
		 * @since 4.0.0
		 *
		 * @param string   $match       The match SQL.
		 * @param \WP_Post $source_post Source Post instance.
		 * @param array    $query_args  Arguments array.
		 * @param string   $match_fields The fields to be matched.
		 * @param string   $stuff      The content of the fields to be matched.
		 */
		return apply_filters( 'crp_query_match_sql', $match, $this->source_post, $this->query_args, $this->match_fields, $this->stuff );
	}

	/**
	 * Build a LIKE-based fallback for the MATCH clause when running on SQLite.
	 *
	 * Returns a boolean expression (1/0) that is valid in SELECT, WHERE, and
	 * ORDER BY contexts — the same three places match_sql is reused.
	 *
	 * @since 4.3.0
	 *
	 * @param string[] $fields Column names to search.
	 * @return string SQL fragment.
	 */
	private function get_sqlite_like_sql( array $fields ): string {
		global $wpdb;

		$keywords = array_filter( preg_split( '/\s+/', $this->stuff ) );

		if ( empty( $keywords ) || empty( $fields ) ) {
			return '1';
		}

		$conditions = array();
		foreach ( $fields as $field ) {
			foreach ( $keywords as $keyword ) {
				$like         = '%' . $wpdb->esc_like( $keyword ) . '%';
				$conditions[] = $wpdb->prepare( "$field LIKE %s", $like ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}
		}

		return '(' . implode( ' OR ', $conditions ) . ')';
	}

	/**
	 * Check if MySQL is currently under heavy load.
	 *
	 * @since 4.2.0
	 *
	 * @return bool True if the database is considered backlogged.
	 */
	public function is_backlogged() {

		if ( Helpers::is_sqlite() ) {
			return false;
		}

		$threshold = absint( $this->query_args['backlog_threshold'] ?? 0 );

		// Threshold disabled.
		if ( 0 === $threshold ) {
			return false;
		}

		static $cached_running = null;
		static $cache_time     = 0;

		// Reuse the cached value if it is less than 1 second old.
		if ( null !== $cached_running && ( time() - $cache_time ) < 1 ) {
			$running = $cached_running;
		} else {
			global $wpdb;

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$row = $wpdb->get_row(
				"SHOW GLOBAL STATUS WHERE Variable_name = 'Threads_running'",
				ARRAY_A
			);

			// Fail open. If we cannot read the value, assume not backlogged.
			$running = isset( $row['Value'] ) ? (int) $row['Value'] : 0;

			$cached_running = $running;
			$cache_time     = time();
		}

		$is_backlogged = $running >= $threshold;

		/**
		 * Filter whether CRP should consider the database backlogged.
		 *
		 * @since 4.2.0
		 *
		 * @param bool $is_backlogged Whether the database is backlogged.
		 * @param int  $running      Current Threads_running value.
		 * @param int  $threshold    Configured threshold.
		 * @param self $query        Current query instance.
		 */
		return (bool) apply_filters(
			'crp_is_backlogged',
			$is_backlogged,
			$running,
			$threshold,
			$this
		);
	}

	/**
	 * Modify the pre_get_posts clause.
	 *
	 * @since 3.5.0
	 *
	 * @param \WP_Query $query The WP_Query instance.
	 */
	public function pre_get_posts( $query ) {

		if ( true === $query->get( 'crp_query' ) ) {
			if ( ! empty( $this->query_args['date_query'] ) ) {
				$query->set( 'date_query', $this->query_args['date_query'] );
			}
			if ( ! empty( $this->query_args['tax_query'] ) ) {
				$query->set( 'tax_query', $this->query_args['tax_query'] );
			}
			if ( ! empty( $this->query_args['meta_query'] ) ) {
				$query->set( 'meta_query', $this->query_args['meta_query'] );
			}
			if ( ! empty( $this->query_args['post_type'] ) ) {
				$query->set( 'post_type', $this->query_args['post_type'] );
			}
			if ( ! empty( $this->query_args['post__not_in'] ) ) {
				$query->set( 'post__not_in', $this->query_args['post__not_in'] );
			}
			if ( ! empty( $this->query_args['post_status'] ) ) {
				$query->set( 'post_status', $this->query_args['post_status'] );
			}
			if ( ! empty( $this->query_args['posts_per_page'] ) ) {
				$query->set( 'posts_per_page', $this->query_args['posts_per_page'] );
			}
			if ( ! empty( $this->query_args['author'] ) ) {
				$query->set( 'author', $this->query_args['author'] );
			}

			// Offset is applied manually in the_posts() after PHP-side exclusions; prevent WP_Query's native SQL offset from also applying.
			$query->set( 'offset', 0 );

			$query->set( 'suppress_filters', false );
			$query->set( 'no_found_rows', true );
			$query->set( 'ignore_sticky_posts', true );

			remove_filter( 'pre_get_posts', array( $this, 'pre_get_posts' ) );
		}
	}

	/**
	 * Modify the SELECT clause - posts_fields.
	 *
	 * @since 3.0.0
	 *
	 * @param string               $fields The SELECT clause of the query.
	 * @param \WP_Query|\CRP_Query $query  The WP_Query or CRP_Query instance.
	 * @return string  Updated Fields
	 */
	public function posts_fields( $fields, $query ) {

		// Return if it is not a CRP_Query.
		if ( true !== $query->get( 'crp_query' ) ) {
			return $fields;
		}

		if ( $this->enable_relevance ) {
			if ( empty( $this->match_sql ) ) {
				$this->match_sql = $this->get_match_sql();
			}

			$match   = ', ' . $this->match_sql . ' as score ';
			$fields .= $match;
		}

		/**
		 * Filters the fields returned by the SELECT clause.
		 *
		 * @since 3.2.0
		 * @since 4.0.0 Added $instance
		 *
		 * @param string                $fields The fields returned by the SELECT clause.
		 * @param \WP_Query|\CRP_Query  $query  The WP_Query or CRP_Query instance.
		 * @param CRP_Core_Query        $instance The CRP_Core_Query instance.
		 */
		$fields = apply_filters_ref_array( 'crp_query_posts_fields', array( $fields, $query, &$this ) );

		$this->sql_clauses['fields'] = $fields;

		remove_filter( 'posts_fields', array( $this, 'posts_fields' ) );

		return $fields;
	}

	/**
	 * Stores source term taxonomy IDs used to count terms shared with candidate posts.
	 *
	 * @since 4.7.5
	 *
	 * @param array                $args                 Query arguments, passed by reference.
	 * @param string[]             $same                 Parsed same_taxes values.
	 * @param array|\WP_Error|null $source_terms         Terms already loaded for the source post.
	 * @param string[]|null        $source_lookup_taxes  Taxonomies used for that lookup.
	 */
	protected function set_source_common_term_tt_ids( array &$args, array $same = array(), $source_terms = null, $source_lookup_taxes = null ): void {
		$needs_filter = false;
		$taxonomies   = array();

		if ( isset( $args['no_of_common_terms'] ) && absint( $args['no_of_common_terms'] ) > 1 ) {
			$needs_filter    = true;
			$post_taxonomies = get_object_taxonomies( $this->source_post );
			if ( ! empty( $same ) ) {
				$taxonomies = array_values( array_intersect( $same, $post_taxonomies ) );
			} else {
				$taxonomies = $post_taxonomies;
			}
		} elseif ( ! empty( $args['match_all'] ) && ! empty( $args['taxonomy_count'] ) ) {
			$needs_filter = true;
			$taxonomies   = array_values( array_intersect( $same, get_object_taxonomies( $this->source_post ) ) );
		}

		if ( ! $needs_filter ) {
			return;
		}

		if ( empty( $taxonomies ) ) {
			$args['source_common_term_tt_ids'] = array();
			return;
		}

		if ( null !== $source_terms && $taxonomies === $source_lookup_taxes ) {
			$terms = $source_terms;
		} else {
			$terms = wp_get_object_terms( $this->source_post->ID, $taxonomies );
		}

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			$args['source_common_term_tt_ids'] = array();
			return;
		}

		$args['source_common_term_tt_ids'] = array_values( array_unique( wp_list_pluck( $terms, 'term_taxonomy_id' ) ) );
	}

	/**
	 * Modify the posts_join clause.
	 *
	 * @since 3.0.0
	 *
	 * @param string               $join  The JOIN clause of the query.
	 * @param \WP_Query|\CRP_Query $query The WP_Query or CRP_Query instance.
	 * @return string  Updated JOIN
	 */
	public function posts_join( $join, $query ) {
		global $wpdb;

		// Return if it is not a CRP_Query.
		if ( true !== $query->get( 'crp_query' ) ) {
			return $join;
		}

		if (
			! empty( $this->query_args['match_all'] ) ||
			( isset( $this->query_args['no_of_common_terms'] ) && absint( $this->query_args['no_of_common_terms'] ) > 1 )
		) {
			if ( strpos( $join, 'crp_tr' ) === false ) {
				$join .= " INNER JOIN $wpdb->term_relationships AS crp_tr ON ($wpdb->posts.ID = crp_tr.object_id) ";
			}

			if ( strpos( $join, 'crp_tt' ) === false ) {
				$join .= " INNER JOIN $wpdb->term_taxonomy AS crp_tt ON (crp_tr.term_taxonomy_id = crp_tt.term_taxonomy_id)";

				if ( array_key_exists( 'source_common_term_tt_ids', $this->query_args ) ) {
					$tt_ids = wp_parse_id_list( $this->query_args['source_common_term_tt_ids'] );
					if ( empty( $tt_ids ) ) {
						$join .= ' AND crp_tt.term_taxonomy_id IN (0)';
					} else {
						$join .= ' AND crp_tt.term_taxonomy_id IN (' . implode( ',', array_map( 'absint', $tt_ids ) ) . ')';
					}
				}

				$join .= ' ';
			}
		}

		/**
		 * Filters the posts_join of CRP_Query after processing and before returning.
		 *
		 * @since 3.2.0
		 * @since 4.0.0 Added $instance
		 *
		 * @param string                $join  The JOIN clause of the query.
		 * @param \WP_Query|\CRP_Query  $query The WP_Query or CRP_Query instance.
		 * @param CRP_Core_Query        $instance The CRP_Core_Query instance.
		 */
		$join = apply_filters_ref_array( 'crp_query_posts_join', array( $join, $query, &$this ) );

		$this->sql_clauses['join'] = $join;

		remove_filter( 'posts_join', array( $this, 'posts_join' ) );

		return $join;
	}

	/**
	 * Modify the posts_where clause.
	 *
	 * @since 3.0.0
	 *
	 * @param string               $where The WHERE clause of the query.
	 * @param \WP_Query|\CRP_Query $query The WP_Query or CRP_Query instance.
	 * @return string  Updated WHERE
	 */
	public function posts_where( $where, $query ) {
		global $wpdb;

		// Return if it is not a CRP_Query.
		if ( true !== $query->get( 'crp_query' ) ) {
			return $where;
		}

		$match_clause   = '';
		$include        = '';
		$exclude        = '';
		$search_columns = $this->get_search_columns();

		if ( $this->enable_relevance ) {

			if ( empty( $this->match_sql ) ) {
				$this->match_sql = $this->get_match_sql();
			}

			$match_clause = $this->match_sql;

			/**
			 * Filter the MATCH clause of the WHERE clause of the query.
			 *
			 * @since 4.0.0
			 *
			 * @param string               $match_clause    The MATCH section of the WHERE clause of the query.
			 * @param string               $where           The WHERE clause of the query.
			 * @param \WP_Query|\CRP_Query $query           The WP_Query or CRP_Query instance.
			 * @param CRP_Core_Query       $instance        The CRP_Core_Query instance.
			 */
			$match_clause = apply_filters_ref_array( 'crp_query_posts_where_match', array( $match_clause, $where, $query, &$this ) );
		}

		if ( isset( $this->query_args['include_words'] ) ) {

			$n          = '%';
			$includeand = '';

			$include_words = preg_split( '/[,\s]+/', $this->query_args['include_words'] );
			$include_words = array_filter( $include_words );
			foreach ( (array) $include_words as $word ) {
				$like_op  = 'LIKE';
				$andor_op = 'OR';

				$like                          = $n . $wpdb->esc_like( strtolower( $word ) ) . $n;
				$this->include_orderby_title[] = $wpdb->prepare( "{$wpdb->posts}.post_title LIKE %s", $like );

				$search_columns_parts = array();
				foreach ( $search_columns as $search_column ) {
					$search_columns_parts[ $search_column ] = $wpdb->prepare( "({$wpdb->posts}.$search_column $like_op %s)", $like ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				}
				$include .= "$includeand(" . implode( " $andor_op ", $search_columns_parts ) . ')';

				$includeand = ' OR ';
			}
		}

		// Include words widen the match, so on their own they restrict nothing.
		if ( ! empty( $match_clause ) && ! empty( $include ) ) {
			$where .= " AND ( $match_clause OR $include )";
		} elseif ( ! empty( $match_clause ) ) {
			$where .= " AND ( $match_clause )";
		}

		$exclude_words = array_unique(
			array_merge(
				$this->parse_terms_list( $this->query_args['exclude_words'] ?? '' ),
				$this->parse_terms_list( crp_get_meta( $this->source_post->ID, 'exclude_words' ) )
			)
		);

		if ( ! empty( $exclude_words ) ) {

			$n               = '%';
			$excludeand      = '';
			$exclude_columns = $this->get_search_columns( 'exclude' );

			foreach ( $exclude_words as $word ) {
				$like_op  = 'NOT LIKE';
				$andor_op = 'AND';
				$like     = $n . $wpdb->esc_like( strtolower( $word ) ) . $n;

				$search_columns_parts = array();
				foreach ( $exclude_columns as $search_column ) {
					$search_columns_parts[ $search_column ] = $wpdb->prepare( "({$wpdb->posts}.$search_column $like_op %s)", $like ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				}
				$exclude .= "$excludeand(" . implode( " $andor_op ", $search_columns_parts ) . ')';

				$excludeand = ' AND ';
			}

			$where .= " AND ({$exclude}) ";
		}

		/**
		 * Filters the posts_where of CRP_Query after processing and before returning.
		 *
		 * @since 3.2.0
		 * @since 4.0.0 Added $instance
		 *
		 * @param string                $where The WHERE clause of the query.
		 * @param \WP_Query|\CRP_Query  $query  The WP_Query or CRP_Query instance.
		 * @param CRP_Core_Query        $instance The CRP_Core_Query instance.
		 */
		$where = apply_filters_ref_array( 'crp_query_posts_where', array( $where, $query, &$this ) );

		$this->sql_clauses['where'] = $where;

		remove_filter( 'posts_where', array( $this, 'posts_where' ) );

		return $where;
	}

	/**
	 * Modify the posts_orderby clause.
	 *
	 * @since 3.0.0
	 * @since 4.3.0 Added deterministic tiebreakers (post date, ID) after the relevance score.
	 *
	 * @param string               $orderby  The ORDER BY clause of the query.
	 * @param \WP_Query|\CRP_Query $query The WP_Query or CRP_Query instance.
	 * @return string  Updated ORDER BY
	 */
	public function posts_orderby( $orderby, $query ) {
		global $wpdb;

		// Return if it is not a CRP_Query.
		if ( true !== $query->get( 'crp_query' ) ) {
			return $orderby;
		}

		// If orderby is set, then this was done intentionally and we don't make any modifications.
		if ( ! empty( $query->get( 'orderby' ) ) ) {
			// if orderby is set to relevance, then we need to set the orderby to the match clause.
			if ( 'relevance' === $query->get( 'orderby' ) || 'relatedness' === $query->get( 'orderby' ) ) {
				if ( empty( $this->match_sql ) ) {
					$this->match_sql = $this->get_match_sql();
				}
				$orderby = ' ' . $this->match_sql . " DESC, $wpdb->posts.post_date DESC, $wpdb->posts.ID DESC ";
			}
			/** This filter is documented in includes/class-crp-core-query.php */
			return apply_filters_ref_array( 'crp_query_posts_orderby', array( $orderby, $query, &$this ) );
		}

		// Initialize an array to build the orderby clauses.
		$orderby_clauses = array();

		// Add include_words at the beginning.
		if ( ! empty( $this->query_args['include_words'] ) ) {
			$include_orderby = $this->parse_include_words_order();
			if ( ! empty( $include_orderby ) ) {
				$orderby_clauses[] = $include_orderby;
			}
		}

		if ( $this->enable_relevance && isset( $this->query_args['ordering'] ) && 'date' !== $this->query_args['ordering'] ) {
			if ( empty( $this->match_sql ) ) {
				$this->match_sql = $this->get_match_sql();
			}
			$orderby_clauses[] = ' ' . $this->match_sql . ' DESC ';
		}

		// Set order by in case of date.
		if ( isset( $this->query_args['ordering'] ) && 'date' === $this->query_args['ordering'] ) {
			$orderby_clauses[] = " $wpdb->posts.post_date DESC ";
		}

		// Deterministic tiebreakers so that posts with equal relevance scores are returned in a stable order.
		if ( 'date' !== ( $this->query_args['ordering'] ?? '' ) ) {
			$orderby_clauses[] = " $wpdb->posts.post_date DESC ";
		}
		$orderby_clauses[] = " $wpdb->posts.ID DESC ";

		/**
		 * Filters the posts_orderby of CRP_Query after processing and before returning.
		 *
		 * @since 3.5.2
		 * @since 4.0.0 Added $instance
		 *
		 * @param string[]             $orderby_clauses The SELECT clause of the query.
		 * @param \WP_Query|\CRP_Query $query           The WP_Query or CRP_Query instance.
		 * @param CRP_Core_Query       $instance The CRP_Core_Query instance.
		 */
		$orderby_clauses = apply_filters_ref_array( 'crp_query_posts_orderby_clauses', array( $orderby_clauses, $query, &$this ) );

		// Combine all the orderby clauses.
		if ( ! empty( $orderby_clauses ) ) {
			$orderby = implode( ', ', $orderby_clauses );
		}

		/**
		 * Filters the posts_orderby of CRP_Query after processing and before returning.
		 *
		 * @since 3.2.0
		 * @since 4.0.0 Added $instance
		 *
		 * @param string               $orderby The SELECT clause of the query.
		 * @param \WP_Query|\CRP_Query $query   The WP_Query or CRP_Query instance.
		 * @param CRP_Core_Query       $instance The CRP_Core_Query instance.
		 */
		$orderby = apply_filters_ref_array( 'crp_query_posts_orderby', array( $orderby, $query, &$this ) );

		remove_filter( 'posts_orderby', array( $this, 'posts_orderby' ) );

		return $orderby;
	}

	/**
	 * Modify the posts_groupby clause.
	 *
	 * @since 3.0.0
	 *
	 * @param string               $groupby  The GROUP BY clause of the query.
	 * @param \WP_Query|\CRP_Query $query    The WP_Query or CRP_Query instance.
	 * @return string  Updated GROUP BY
	 */
	public function posts_groupby( $groupby, $query ) {

		if ( true !== $query->get( 'crp_query' ) ) {
			return $groupby;
		}

		// HAVING on the score alias is only valid under ONLY_FULL_GROUP_BY with a GROUP BY.
		if ( empty( $groupby ) && ( $this->uses_sql_threshold() || $this->uses_common_terms_having() ) ) {
			global $wpdb;
			$groupby = "{$wpdb->posts}.ID";
		}

		/**
		 * Filters the GROUP BY clause of the CRP_Query.
		 *
		 * @since 3.0.0
		 * @since 4.0.0 Added $instance
		 *
		 * @param string               $groupby The GROUP BY clause of the query.
		 * @param \WP_Query|\CRP_Query $query   The WP_Query or CRP_Query instance.
		 * @param CRP_Core_Query       $instance The CRP_Core_Query instance.
		 */
		$groupby = apply_filters_ref_array( 'crp_query_posts_groupby', array( $groupby, $query, &$this ) );

		$this->sql_clauses['groupby'] = $groupby;

		remove_filter( 'posts_groupby', array( $this, 'posts_groupby' ) );

		return $groupby;
	}

	/**
	 * The minimum share of the strongest candidate's score that a post must reach.
	 *
	 * @since 4.5.0
	 *
	 * @return float Percentage from 0 to 100. 0 disables the filter.
	 */
	public function get_relevance_threshold(): float {
		if ( null !== $this->relevance_threshold ) {
			return $this->relevance_threshold;
		}

		if ( ! $this->enable_relevance || Helpers::is_sqlite() ) {
			$this->relevance_threshold = 0.0;

			return $this->relevance_threshold;
		}

		$threshold = (float) ( $this->query_args['relevance_threshold'] ?? 0 );

		/**
		 * Filter the minimum share of the strongest candidate's score that a post must reach.
		 *
		 * The strongest score is recalculated for every source post, so the same percentage means
		 * the same thing whatever the absolute scores are. Ignored when relevance matching is
		 * disabled or on SQLite, where a match is only ever yes or no. Only the setting is part of
		 * the cache key, so a filter that varies per request needs caching turned off.
		 *
		 * @since 4.5.0
		 *
		 * @param float          $threshold Percentage from 0 to 100. 0 disables the filter.
		 * @param CRP_Core_Query $instance  The CRP_Core_Query instance.
		 */
		$threshold = (float) apply_filters( 'crp_relevance_threshold', $threshold, $this );

		$this->relevance_threshold = min( 100, max( 0, $threshold ) );

		return $this->relevance_threshold;
	}

	/**
	 * Drop candidates scoring too far below the strongest match.
	 *
	 * Used for relevance ordering, where the pool already holds the strongest candidates. Runs after
	 * the source post and other exclusions have been dropped - the source post outscores every
	 * candidate on its own text - and before the slice to the limit, so the list gets shorter rather
	 * than padded. Posts without a score are left alone: manual, cornerstone and meta-key relations are
	 * editorial choices the query never scored, and cached or `fields => ids` results were filtered
	 * already. Any ordering that is not by relevance uses the HAVING clause instead.
	 *
	 * @since 4.5.0
	 *
	 * @param \WP_Post[] $posts Array of post objects.
	 * @return \WP_Post[] Filtered array of post objects.
	 */
	protected function filter_by_relevance( array $posts ): array {
		if ( $this->get_relevance_threshold() <= 0 || $this->uses_sql_threshold() ) {
			return $posts;
		}

		$scores = array();
		foreach ( $posts as $post ) {
			if ( isset( $post->score ) && is_numeric( $post->score ) ) {
				$scores[] = (float) $post->score;
			}
		}

		if ( empty( $scores ) ) {
			return $posts;
		}

		$minimum = max( $scores ) * $this->get_relevance_threshold() / 100;

		$filtered = array();
		foreach ( $posts as $post ) {
			if ( ! isset( $post->score ) || ! is_numeric( $post->score ) || (float) $post->score >= $minimum ) {
				$filtered[] = $post;
			}
		}

		return $filtered;
	}

	/**
	 * Whether match_all or no_of_common_terms will add a HAVING clause.
	 *
	 * @since 4.7.5
	 *
	 * @return bool True when the common-term HAVING conditions apply.
	 */
	protected function uses_common_terms_having(): bool {
		return ( ! empty( $this->query_args['match_all'] ) && ! empty( $this->query_args['taxonomy_count'] ) )
			|| ( isset( $this->query_args['no_of_common_terms'] ) && absint( $this->query_args['no_of_common_terms'] ) > 1 );
	}

	/**
	 * Whether the threshold has to be applied in SQL rather than on the fetched pool.
	 *
	 * Only a relevance-ranked pool is guaranteed to hold the strongest candidate, which is what the
	 * cutoff is measured against, and to hold every qualifying post that could survive the limit. Any
	 * other ordering caps the pool at `limit * 3` rows chosen on something else, so the cutoff moves
	 * to the HAVING clause at the cost of one extra query.
	 *
	 * @since 4.5.0
	 *
	 * @return bool True when the cutoff belongs in the HAVING clause.
	 */
	protected function uses_sql_threshold(): bool {
		return $this->get_relevance_threshold() > 0 && ! $this->is_relevance_ranked_pool();
	}

	/**
	 * Whether the query fetches its pool in relevance order.
	 *
	 * Mirrors the ordering decisions in posts_orderby(): an explicit `orderby` wins and only ranks by
	 * relevance when it asks for it, include words are sorted ahead of the score, and otherwise the
	 * `ordering` setting ranks by score unless it is by date.
	 *
	 * @since 4.5.0
	 *
	 * @return bool True when the pool is ranked by score.
	 */
	protected function is_relevance_ranked_pool(): bool {
		if ( ! $this->enable_relevance ) {
			return false;
		}

		$orderby = $this->query_args['orderby'] ?? '';

		if ( ! empty( $orderby ) ) {
			$ranked = is_string( $orderby ) && in_array( $orderby, array( 'relevance', 'relatedness' ), true );
		} elseif ( ! empty( array_filter( preg_split( '/[,\s]+/', (string) ( $this->query_args['include_words'] ?? '' ) ) ) ) ) {
			// Include words sort ahead of the score, so enough of them push the strongest match out of the pool.
			$ranked = false;
		} else {
			$ranked = 'date' !== ( $this->query_args['ordering'] ?? '' );
		}

		/**
		 * Filter whether the query fetches its pool ranked by the selected score column.
		 *
		 * Return false for any ordering that ranks on something other than `score` itself - the pro
		 * recency boost multiplies the score in ORDER BY only - so the threshold reads the top score
		 * from SQL instead of from a pool that may not contain it.
		 *
		 * @since 4.5.0
		 *
		 * @param bool           $ranked   Whether the pool is ranked by score.
		 * @param CRP_Core_Query $instance The CRP_Core_Query instance.
		 */
		return (bool) apply_filters( 'crp_is_relevance_ranked_pool', $ranked, $this );
	}

	/**
	 * The highest score among candidates that could actually be returned.
	 *
	 * Rebuilt from the clauses this class already filtered rather than by editing the finished SQL,
	 * and with the source post and other exclusions removed so a post cannot set the bar for itself.
	 *
	 * @since 4.5.0
	 *
	 * @param string[] $having Conditions already destined for the HAVING clause.
	 * @return float Highest score, or 0 when it cannot be determined.
	 */
	protected function get_top_score( array $having ): float {
		global $wpdb;

		if ( ! isset( $this->sql_clauses['fields'], $this->sql_clauses['where'] ) ) {
			return 0.0;
		}

		$inner = 'SELECT ' . $this->sql_clauses['fields'] .
			" FROM {$wpdb->posts} " . ( $this->sql_clauses['join'] ?? '' ) .
			' WHERE 1=1 ' . $this->sql_clauses['where'];

		if ( ! empty( $this->sql_clauses['groupby'] ) ) {
			$inner .= ' GROUP BY ' . $this->sql_clauses['groupby'];
		}

		if ( ! empty( $having ) ) {
			$inner .= ' HAVING ( ' . implode( ' AND ', $having ) . ' )';
		}

		$sql = "SELECT MAX(t.score) FROM ( {$inner} ) AS t";

		$excluded = wp_parse_id_list( $this->exclude_post_ids( $this->query_args ) );
		if ( ! empty( $excluded ) ) {
			$sql .= ' WHERE t.ID NOT IN ( ' . implode( ',', array_map( 'absint', $excluded ) ) . ' )';
		}

		$top = $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return is_numeric( $top ) && is_finite( (float) $top ) ? max( 0.0, (float) $top ) : 0.0;
	}

	/**
	 * Modify the completed SQL query before sending.
	 *
	 * @since 3.0.0
	 *
	 * @param string               $sql   The complete SQL query.
	 * @param \WP_Query|\CRP_Query $query The WP_Query or CRP_Query instance.
	 * @return string  Updated SQL query.
	 */
	public function posts_request( $sql, $query ) {
		global $wpdb;

		$conditions = array();

		// Return if it is not a CRP_Query.
		if ( true !== $query->get( 'crp_query' ) ) {
			return $sql;
		}

		if ( ! empty( $this->query_args['match_all'] ) && ! empty( $this->query_args['taxonomy_count'] ) ) {
			$conditions[] = $wpdb->prepare( 'COUNT(DISTINCT crp_tt.taxonomy) = %d', $this->query_args['taxonomy_count'] );
		}
		if ( isset( $this->query_args['no_of_common_terms'] ) && absint( $this->query_args['no_of_common_terms'] ) > 1 ) {
			$conditions[] = $wpdb->prepare( 'COUNT(DISTINCT crp_tt.term_id) >= %d', absint( $this->query_args['no_of_common_terms'] ) );
		}

		// Applied here, ahead of the date ordering and the LIMIT, so the pool is drawn from the posts
		// that already clear the bar rather than trimmed after the fact.
		if (
			$this->uses_sql_threshold()
			&& $this->no_of_manual_related < (int) $this->query_args['limit']
			&& ! $this->is_cache_hit()
		) {
			$top_score = $this->get_top_score( $conditions );

			if ( $top_score > 0 ) {
				$conditions[] = $wpdb->prepare( 'score >= %f', $top_score * $this->get_relevance_threshold() / 100 );
			}
		}

		if ( ! empty( $conditions ) ) {
			$conditions = implode( ' AND ', $conditions );
			$having     = "HAVING ( {$conditions} ) ORDER BY";

			$sql = str_replace(
				'ORDER BY',
				$having,
				$sql
			);

		}

		/**
		 * Filters the posts_request of CRP_Query after processing and before returning.
		 *
		 * @since 3.2.0
		 * @since 4.0.0 Added $instance
		 *
		 * @param string               $sql   The SQL Query.
		 * @param \WP_Query|\CRP_Query $query The WP_Query or CRP_Query instance.
		 * @param CRP_Core_Query       $instance The CRP_Core_Query instance.
		 */
		$sql = apply_filters_ref_array( 'crp_query_posts_request', array( $sql, $query, &$this ) );

		remove_filter( 'posts_request', array( $this, 'posts_request' ) );

		return $sql;
	}

	/**
	 * Filter posts_pre_query to allow caching to work.
	 *
	 * @since 3.0.0
	 *
	 * @param \WP_Post[]           $posts Array of post data.
	 * @param \WP_Query|\CRP_Query $query The WP_Query or CRP_Query instance.
	 * @return \WP_Post[] Updated Array of post objects.
	 */
	public function posts_pre_query( $posts, $query ) {

		// Return if it is not a CRP_Query.
		if ( true !== $query->get( 'crp_query' ) ) {
			return $posts;
		}

		if ( $this->is_backlogged() ) {
			remove_filter( 'posts_pre_query', array( $this, 'posts_pre_query' ) );
			return array();
		}

		$post_ids = array();

		if ( $this->is_cache_hit() ) {
			$post_ids = $this->cached_post_ids;
		}

		if ( ! empty( $this->manual_related ) && ( $this->no_of_manual_related >= (int) $this->query_args['limit'] ) ) {
			$post_ids = array_merge( $post_ids, $this->manual_related );
		}

		if ( $this->in_cache && empty( $post_ids ) ) {
			$posts                = array();
			$query->found_posts   = 0;
			$query->max_num_pages = 0;
		} elseif ( ! empty( $post_ids ) ) {
			$posts                = get_posts(
				array(
					'post__in'    => array_unique( $post_ids ),
					'fields'      => $query->get( 'fields' ),
					'orderby'     => 'post__in',
					'numberposts' => $query->get( 'posts_per_page' ),
					'post_type'   => $query->get( 'post_type' ),
					'post_status' => $query->get( 'post_status' ),
				)
			);
			$query->found_posts   = count( $posts );
			$query->max_num_pages = (int) ceil( $query->found_posts / $query->get( 'posts_per_page' ) );
		}

		/**
		 * Filters the posts_pre_query of CRP_Query after processing and before returning.
		 *
		 * @since 3.2.0
		 * @since 4.0.0 Added $instance
		 *
		 * @param \WP_Post[]    $posts    Array of post data.
		 * @param \WP_Query     $query    The WP_Query or CRP_Query instance.
		 * @param CRP_Core_Query $instance The CRP_Core_Query instance.
		 */
		$posts = apply_filters_ref_array( 'crp_query_posts_pre_query', array( $posts, $query, &$this ) );

		remove_filter( 'posts_pre_query', array( $this, 'posts_pre_query' ) );

		return $posts;
	}

	/**
	 * Modify the array of retrieved posts.
	 *
	 * @since 3.0.0
	 *
	 * @param \WP_Post[]           $posts Array of post objects.
	 * @param \WP_Query|\CRP_Query $query The WP_Query or CRP_Query instance (passed by reference).
	 * @return \WP_Post[] Updated Array of post objects.
	 */
	public function the_posts( $posts, $query ) {

		// Return if it is not a CRP_Query.
		if ( true !== $query->get( 'crp_query' ) ) {
			return $posts;
		}

		// Define excluded IDs for PHP filtering to comply with WordPress VIP guidelines.
		$excluded_ids = $this->exclude_post_ids( $this->query_args );

		// Shuffle posts if random order is set.
		if ( $this->random_order ) {
			shuffle( $posts );
		}

		// Related posts by meta_key.
		if ( ! empty( $this->query_args['related_meta_keys'] ) ) {
			$related_meta_query = array();
			$related_meta_keys  = wp_parse_list( $this->query_args['related_meta_keys'] );
			$saved_meta_keys    = wp_parse_list( (string) \crp_get_option( 'related_meta_keys', '' ) );
			foreach ( $related_meta_keys as $related_meta_key ) {
				// Content may not match on protected meta other than the saved setting. A key not starting with
				// an ASCII letter or digit (leading underscore, or a look-alike the collation folds onto a protected key) is treated as protected.
				$is_protected = is_protected_meta( $related_meta_key, 'post' ) || is_protected_meta( strtolower( (string) $related_meta_key ), 'post' ) || 1 !== preg_match( '/^[A-Za-z0-9][A-Za-z0-9_.:-]*$/', (string) $related_meta_key );
				if ( $is_protected && ! in_array( $related_meta_key, $saved_meta_keys, true ) ) {
					continue;
				}
				$related_meta_value = (string) get_post_meta( $this->source_post->ID, $related_meta_key, true );
				if ( ! empty( $related_meta_value ) ) {
					$related_meta_query[] = array(
						'key'   => $related_meta_key,
						'value' => $related_meta_value,
					);
				}
			}

			if ( count( $related_meta_query ) > 1 ) {
				/**
				 * Filter the meta_query relation parameter for related posts by meta_key.
				 *
				 * @since 3.3.0
				 *
				 * @param string  $relation The logical relationship between each inner meta_query array when there is more than one. Default is 'OR'.
				 */
				$related_meta_query['relation'] = apply_filters( 'crp_query_related_meta_query_relation', 'OR' );
			}

			if ( ! empty( $related_meta_query ) ) {
				$meta_posts = get_posts(
					array(
						'fields'      => $query->get( 'fields' ),
						'numberposts' => $query->get( 'posts_per_page' ),
						'post_type'   => $query->get( 'post_type' ),
						'meta_query'  => $related_meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					)
				);
				$posts      = array_merge( $meta_posts, $posts );
			}
		}

		$posts = $this->unique_posts_by_id( $posts );

		// Manual Posts (manual_related - set via the Post Meta) or Include Posts (can be set as a parameter).
		$post_ids = array();

		if ( ! empty( $this->manual_related ) && ( $this->no_of_manual_related < (int) $this->query_args['limit'] ) ) {
			$post_ids = array_merge( $post_ids, $this->manual_related );
		}
		if ( ! empty( $post_ids ) ) {
			$extra_posts = get_posts(
				array(
					'post__in'    => array_unique( $post_ids ),
					'fields'      => $query->get( 'fields' ),
					'orderby'     => 'post__in',
					'numberposts' => -1,
					'post_type'   => 'any',
					'post_status' => $query->get( 'post_status' ),
				)
			);
			$posts       = array_merge( $extra_posts, $posts );
		}

		$posts = $this->unique_posts_by_id( $posts );

		/**
		 * Set the flag if CRP should fill random posts if there is a shortage of related posts.
		 *
		 * @since 3.2.0
		 *
		 * @param bool                  $fill_random_posts Fill random posts flag. Default false.
		 * @param \WP_Post[]            $posts             Array of post objects.
		 * @param \WP_Query|\CRP_Query  $query The WP_Query or CRP_Query instance.
		 */
		$fill_random_posts = apply_filters( 'crp_fill_random_posts', false, $posts, $query );

		// Final filtering and slicing for PHP exclusions to comply with WordPress VIP guidelines.
		if ( ! empty( $excluded_ids ) ) {
			$posts = array_values(
				array_filter(
					$posts,
					static fn( $post ) => ! in_array( $post->ID, $excluded_ids, true )
				)
			);
		}

		$posts = $this->unique_posts_by_id( $posts );
		$posts = $this->filter_by_relevance( $posts );

		// Drop posts visitors cannot view (e.g. attachments of drafts) before slicing, so lists stay full.
		$posts = array_values(
			array_filter(
				$posts,
				static fn( $post ) => 'revision' !== get_post_type( $post ) && is_post_publicly_viewable( $post )
			)
		);

		$limit  = (int) $this->query_args['limit'];
		$offset = $this->in_cache ? 0 : (int) $this->query_args['offset'];
		$posts  = array_slice( $posts, $offset, $limit );

		$genuine_ids    = wp_list_pluck( $posts, 'ID' );
		$remaining      = $limit - count( $posts );
		$can_supplement = $remaining > 0 && empty( $this->query_args['offset'] ) && empty( $this->query_args['_crp_archive_context'] );
		$empty_fallback = $can_supplement && empty( $posts ) && 'fallback' === ( $this->input_query_args['blank_output'] ?? '' );
		$partial_fill   = $can_supplement && ! empty( $posts ) && apply_filters( 'crp_fill_partial_results', false, $this->input_query_args, $this->source_post );
		$random_fill    = ( $partial_fill || $fill_random_posts ) && $this->get_relevance_threshold() <= 0;

		if ( $empty_fallback || ( $can_supplement && $random_fill ) ) {
			$fallback = Fallback_Candidates::get_posts(
				$this->query_args,
				$this->source_post,
				array_merge( $excluded_ids, $genuine_ids ),
				$remaining,
				$empty_fallback
			);
			$query->set( 'crp_skip_output_cache', $empty_fallback || ! empty( $fallback ) );
			if ( $fallback ) {
				$posts = array_merge( $posts, $fallback );
				$query->set( 'crp_supplement_ids', wp_list_pluck( $fallback, 'ID' ) );
				$query->set( 'crp_is_fallback', $empty_fallback );
			}
		}

		// Cache only the genuine list; supplements are rebuilt on each request.
		if ( ! $this->in_cache && $this->should_cache_posts_list() ) {
			$meta_key   = Cache::get_key( $this->input_query_args );
			$expiration = $empty_fallback ? $this->get_empty_cache_time( $meta_key ) : 0;
			if ( ! $empty_fallback || $expiration > 0 ) {
				Cache::set_cache( $this->source_post->ID, $meta_key, $genuine_ids, $expiration, 'posts', $this->input_query_args );
			}
		}

		// Update query properties for consistency.
		$query->found_posts   = count( $posts );
		$query->max_num_pages = 1;

		/**
		 * Filter array of WP_Post objects before it is returned to the CRP_Query instance.
		 *
		 * @since 1.9
		 * @since 2.9.3 Added $args
		 * @since 4.0.0 Added $instance
		 *
		 * @param \WP_Post[]       $posts    Array of post objects.
		 * @param array            $args     Arguments array.
		 * @param \WP_Query|\CRP_Query $query   The WP_Query or CRP_Query instance.
		 * @param CRP_Core_Query   $instance The CRP_Core_Query instance.
		 */
		$posts = apply_filters_ref_array( 'crp_query_the_posts', array( $posts, $this->query_args, $query, &$this ) );

		remove_filter( 'the_posts', array( $this, 'the_posts' ) );

		return $posts;
	}

	/**
	 * Exclude Post IDs. Allows other plugins/functions to hook onto this and extend the list.
	 *
	 * @param array $args Array of arguments for CRP_Query.
	 * @return array Array of post IDs to exclude.
	 */
	public function exclude_post_ids( $args ) {
		static $exclude_post_ids_cache = array();
		static $exclude_this_post_ids  = array();

		$post_id   = absint( $this->source_post->ID );
		$blog_id   = get_current_blog_id();
		$cache_key = $blog_id . '|' . $post_id . '|' . implode( ',', wp_parse_id_list( $args['exclude_post_ids'] ?? array() ) );

		if ( isset( $exclude_post_ids_cache[ $cache_key ] ) ) {
			return $exclude_post_ids_cache[ $cache_key ];
		}

		global $wpdb;

		$exclude_post_ids = empty( $args['exclude_post_ids'] ) ? array() : wp_parse_id_list( $args['exclude_post_ids'] );

		if ( ! isset( $exclude_this_post_ids[ $blog_id ] ) ) {
			$exclude_this_post_ids[ $blog_id ] = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->prepare(
					"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s",
					'_crp_exclude_this_post',
					'1'
				)
			);
		}

		$exclude_post_ids = array_merge( $exclude_post_ids, $exclude_this_post_ids[ $blog_id ] );

		// Exclude posts with exclude_post_ids set.
		$exclude_post_ids_meta = crp_get_meta( $post_id, 'exclude_post_ids' );

		if ( ! empty( $exclude_post_ids_meta ) ) {
			$exclude_post_ids = array_merge( $exclude_post_ids, wp_parse_id_list( $exclude_post_ids_meta ) );
		}

		/**
		 * Filter exclude post IDs array.
		 *
		 * @since 2.3.0
		 * @since 2.9.3 Added $args
		 * @since 3.2.0 Added $source_post
		 *
		 * @param array   $exclude_post_ids Array of post IDs.
		 * @param array   $args             Arguments array.
		 * @param \WP_Post $source_post      Source post.
		 */
		$exclude_post_ids = apply_filters( 'crp_exclude_post_ids', $exclude_post_ids, $args, $this->source_post );

		$exclude_post_ids[] = $this->source_post->ID;

		$exclude_post_ids_cache[ $cache_key ] = array_unique( wp_parse_id_list( $exclude_post_ids ) );

		return $exclude_post_ids_cache[ $cache_key ];
	}

	/**
	 * Columns matched by the include_words and exclude_words LIKE clauses.
	 *
	 * @since 4.4.0
	 *
	 * @param string $context Optional. Either include or exclude. Default include.
	 * @return string[] Column names on the posts table.
	 */
	protected function get_search_columns( $context = 'include' ) {
		$search_columns = array( 'post_title', 'post_excerpt', 'post_content' );

		// Leading-wildcard LIKE on post_content cannot use an index. Include widens the match so it
		// is safe to drop when FULLTEXT already covers content; exclude would silently under-filter.
		if ( 'include' === $context && $this->enable_relevance && $this->is_matching_content() ) {
			$search_columns = array( 'post_title', 'post_excerpt' );
		}

		return $search_columns;
	}

	/**
	 * Whether the query is matching the post content.
	 *
	 * @since 4.4.0
	 *
	 * @return bool True if content is being matched.
	 */
	protected function is_matching_content() {
		$matching = ! empty( $this->query_args['match_content'] )
			|| ! empty( $this->query_args['weight_content'] ?? \crp_get_option( 'weight_content' ) );

		/**
		 * Filters whether the query is matching the post content.
		 *
		 * @since 4.4.0
		 *
		 * @param bool           $matching   Whether content is being matched.
		 * @param array          $query_args Query arguments.
		 * @param CRP_Core_Query $instance   Current instance.
		 */
		return (bool) apply_filters( 'crp_query_is_matching_content', $matching, $this->query_args, $this );
	}

	/**
	 * Parse a comma-separated list of terms, preserving spaces within each term.
	 *
	 * @since 4.4.0
	 *
	 * @param array|string $terms List of terms.
	 * @return string[] Array of trimmed, non-empty terms.
	 */
	protected function parse_terms_list( $terms ) {
		if ( ! is_array( $terms ) ) {
			$terms = preg_split( '/,+/', (string) $terms );
		}

		$terms = array_map( 'trim', array_map( 'strval', $terms ) );

		return array_values(
			array_unique(
				array_filter(
					$terms,
					static function ( $term ) {
						return '' !== $term;
					}
				)
			)
		);
	}

	/**
	 * Generates SQL for the ORDER BY condition based on passed include words.
	 *
	 * @since 3.4.2
	 *
	 * @global \wpdb $wpdb WordPress database abstraction object.
	 *
	 * @return string ORDER BY clause.
	 */
	protected function parse_include_words_order() {
		global $wpdb;

		if ( ! isset( $this->query_args['include_words'] ) ) {
			return '';
		}

		$num_terms = count( $this->include_orderby_title );

		// A value of only delimiters yields no terms; reset() would then return false and emit a bare " DESC".
		if ( 0 === $num_terms ) {
			return '';
		}

		if ( $num_terms > 1 ) {

			// Sentence match in 'post_title'.
			$like           = '%' . $wpdb->esc_like( $this->query_args['include_words'] ) . '%';
			$search_orderby = $wpdb->prepare( "WHEN {$wpdb->posts}.post_title LIKE %s THEN 1 ", $like );

			/*
			 * Sanity limit, sort as sentence when more than 6 terms
			 * (few searches are longer than 6 terms and most titles are not).
			 */
			if ( $num_terms < 7 ) {
				// All words in title.
				$search_orderby .= 'WHEN ' . implode( ' AND ', $this->include_orderby_title ) . ' THEN 2 ';
				$search_orderby .= 'WHEN ' . implode( ' OR ', $this->include_orderby_title ) . ' THEN 3 ';
			}

			// Sentence match in 'post_excerpt' and 'post_content'. Ranked only for the columns posts_where() actually searches.
			$rank = 4;
			foreach ( array( 'post_excerpt', 'post_content' ) as $column ) {
				if ( in_array( $column, $this->get_search_columns(), true ) ) {
					$search_orderby .= $wpdb->prepare( "WHEN {$wpdb->posts}.$column LIKE %s THEN %d ", $like, $rank ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				}
				++$rank;
			}
			$search_orderby = '(CASE ' . $search_orderby . 'ELSE 6 END)';
		} else {
			// Single word or sentence search.
			$search_orderby = reset( $this->include_orderby_title ) . ' DESC';
		}

		return $search_orderby;
	}

	/**
	 * Check if the output should be cached.
	 *
	 * @since 4.2.0
	 *
	 * @return bool True if the output should be cached.
	 */
	public function should_cache() {
		return ! empty( $this->query_args['cache_posts'] ) &&
				! ( is_preview() || is_admin() || Display::rest_request_blocks_cache() );
	}

	/**
	 * Check the related-post cache once and retain a hit for both SQL generation and posts_pre_query.
	 *
	 * @since 4.5.0
	 *
	 * @return bool True when a cached post list exists, including an empty list.
	 */
	private function is_cache_hit(): bool {
		if ( $this->cache_lookup_complete ) {
			return $this->in_cache;
		}

		$this->cache_lookup_complete = true;

		if ( ! $this->should_cache() ) {
			return false;
		}

		$meta_key = Cache::get_key( $this->input_query_args );
		$cached   = Cache::get_cache( $this->source_post->ID, $meta_key, 'posts', $this->input_query_args );

		if ( is_array( $cached ) ) {
			$this->cached_post_ids = $cached;
			$this->in_cache        = true;
		}

		return $this->in_cache;
	}

	/**
	 * Get the lifetime of an empty genuine list shown with fallback posts.
	 *
	 * @since 4.7.0
	 *
	 * @param string $meta_key Related posts cache key.
	 * @return int Lifetime in seconds. 0 disables the empty-list cache.
	 */
	private function get_empty_cache_time( string $meta_key ): int {
		$cache_time = Cache::get_cache_time( $meta_key, $this->source_post->ID, $this->input_query_args );

		/**
		 * Filter how long an empty related posts list is cached while fallback posts are shown.
		 *
		 * Real matches replace the fallback once this expires.
		 *
		 * @since 4.7.0
		 *
		 * @param int      $empty_cache_time Lifetime in seconds. Default one hour. 0 disables it.
		 * @param \WP_Post $source_post      Source post.
		 * @param array    $args             Query arguments.
		 */
		$empty_cache_time = (int) apply_filters( 'crp_fallback_cache_time', HOUR_IN_SECONDS, $this->source_post, $this->input_query_args );

		if ( $empty_cache_time <= 0 ) {
			return 0;
		}

		return $cache_time > 0 ? min( $cache_time, $empty_cache_time ) : $empty_cache_time;
	}

	/**
	 * Whether the list of related post IDs should be saved.
	 *
	 * Wider than should_cache(), which gates reading it back: the list is also saved when only the
	 * HTML output is cached, because it is the record that lets a save clear the cache of posts the
	 * saved post is no longer related to. It is never read back unless `cache_posts` is enabled.
	 *
	 * @since 4.5.0
	 *
	 * @return bool
	 */
	public function should_cache_posts_list() {
		if ( $this->should_cache() ) {
			return true;
		}

		// HTML-only: record the list only on requests that will actually write that HTML cache,
		// so a logged-in or password-protected view neither writes nor overwrites it.
		return Display::should_cache( $this->query_args );
	}

	/**
	 * Deduplicate a post list by ID, preserving first-seen order.
	 *
	 * @since 4.4.0
	 *
	 * @param array $posts Array of WP_Post objects or post IDs.
	 * @return array Deduplicated list.
	 */
	protected function unique_posts_by_id( array $posts ): array {
		$seen   = array();
		$unique = array();

		foreach ( $posts as $post ) {
			$post_id = is_object( $post ) ? (int) $post->ID : (int) $post;
			if ( $post_id < 1 || isset( $seen[ $post_id ] ) ) {
				continue;
			}
			$seen[ $post_id ] = true;
			$unique[]         = $post;
		}

		return $unique;
	}
}
