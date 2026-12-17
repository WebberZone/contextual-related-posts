<?php

use WebberZone\Contextual_Related_Posts\Admin\DB;
use WebberZone\Contextual_Related_Posts\Main;
use WebberZone\Contextual_Related_Posts\Util\Cache;

class AbilitiesTest extends WP_UnitTestCase {

	private $test_filters = array();

	public static function set_up_before_class() {
		parent::set_up_before_class();
		DB::create_fulltext_indexes();
	}

	public function set_up() {
		parent::set_up();

		if ( ! function_exists( 'wp_get_ability' ) ) {
			$this->markTestSkipped( 'Requires the WordPress Abilities API.' );
		}

		update_option( 'crp_settings', crp_settings_defaults() );
		crp_update_option( 'cache', 0 );
		crp_update_option( 'cache_posts', 0 );
		crp_update_option( 'post_types', 'post,page' );
		Cache::delete();
	}

	public function tear_down() {
		foreach ( $this->test_filters as $filter ) {
			remove_filter( $filter[0], $filter[1], $filter[2] );
		}

		$this->test_filters = array();
		Cache::delete();
		wp_set_current_user( 0 );

		parent::tear_down();
	}

	private function add_test_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
		add_filter( $hook, $callback, $priority, $accepted_args );
		$this->test_filters[] = array( $hook, $callback, $priority );
	}

	public function test_related_posts_use_crp_arguments_and_filter_unreadable_results() {
		$source_id  = self::factory()->post->create();
		$visible_id = self::factory()->post->create(
			array(
				'post_title'   => 'Visible related post',
				'post_excerpt' => 'A visible excerpt.',
			)
		);
		$private_id = self::factory()->post->create(
			array(
				'post_status' => 'private',
				'post_title'  => 'Private related post',
			)
		);
		$subscriber  = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$received    = array();

		$this->add_test_filter(
			'get_crp_posts',
			static function ( $posts, $args ) use ( &$received, $visible_id, $private_id ) {
				$received = $args;
				return array( $visible_id, $private_id );
			},
			99,
			2
		);

		wp_set_current_user( $subscriber );
		$results = wp_get_ability( 'contextual-related-posts/get-related' )->execute(
			array(
				'post_id'       => $source_id,
				'limit'         => 3,
				'post_types'    => array( 'post' ),
				'include_terms' => array( 1 ),
				'exclude_terms' => array( 2 ),
			)
		);

		$this->assertNotWPError( $results );
		$this->assertCount( 1, $results );
		$this->assertSame(
			array(
				'id'      => $visible_id,
				'title'   => get_the_title( $visible_id ),
				'url'     => get_permalink( $visible_id ),
				'excerpt' => get_the_excerpt( $visible_id ),
				'source'  => 'related',
			),
			$results[0]
		);
		$this->assertSame( array( 'post' ), $received['post_types'] );
		$this->assertSame( array( 1 ), $received['include_cat_ids'] );
		$this->assertSame( array( 2 ), $received['exclude_categories'] );
		$this->assertSame( 3, $received['limit'] );
		$this->assertSame( $source_id, $received['post_id']->ID );
	}

	public function test_related_ability_labels_fallback_and_fill_posts() {
		$source_id = self::factory()->post->create( array( 'post_title' => 'Zqxjv wvkpl' ) );
		$manual_id = self::factory()->post->create( array( 'post_title' => 'Mnbrt hdfsq' ) );
		self::factory()->post->create( array( 'post_title' => 'Plkjh gfdsa' ) );
		self::factory()->post->create( array( 'post_title' => 'Poiuy trewq' ) );

		$ability = wp_get_ability( 'contextual-related-posts/get-related' );
		crp_update_option( 'blank_output', 'fallback' );

		$results = $ability->execute(
			array(
				'post_id' => $source_id,
				'limit'   => 2,
			)
		);

		$this->assertNotWPError( $results );
		$this->assertCount( 2, $results );
		$this->assertSame( array( 'fallback' ), array_values( array_unique( wp_list_pluck( $results, 'source' ) ) ) );
		$this->assertNotContains( $source_id, wp_list_pluck( $results, 'id' ) );

		update_post_meta( $source_id, '_crp_manual_related', (string) $manual_id );
		$this->add_test_filter( 'crp_fill_partial_results', '__return_true' );

		$results = $ability->execute(
			array(
				'post_id' => $source_id,
				'limit'   => 3,
			)
		);

		$this->assertNotWPError( $results );
		$this->assertSame( array( 'manual', 'fill', 'fill' ), wp_list_pluck( $results, 'source' ) );
		$this->assertSame( $manual_id, $results[0]['id'] );

		$match_id = self::factory()->post->create( array( 'post_title' => 'Zqxjv wvkpl tutorial' ) );
		$this->add_test_filter( 'crp_fill_partial_results', '__return_false', 99 );
		$this->add_test_filter(
			'get_crp_posts',
			static function () use ( $manual_id, $match_id ) {
				return array( $match_id, $manual_id );
			},
			99
		);

		$results = $ability->execute( array( 'post_id' => $source_id ) );

		$this->assertNotWPError( $results );
		$this->assertSame(
			array(
				$match_id  => 'related',
				$manual_id => 'manual',
			),
			array_column( $results, 'source', 'id' )
		);
	}

	public function test_related_ability_denies_an_unreadable_source_post() {
		$private_id = self::factory()->post->create( array( 'post_status' => 'private' ) );
		$subscriber = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		wp_set_current_user( $subscriber );

		$this->assertFalse( Main::get_instance()->abilities->can_get_related_posts( array( 'post_id' => $private_id ) ) );
		$this->assertWPError(
			wp_get_ability( 'contextual-related-posts/get-related' )->execute( array( 'post_id' => $private_id ) )
		);

		$request = new WP_REST_Request( 'GET', '/wp-abilities/v1/abilities/contextual-related-posts/get-related/run' );
		$request->set_query_params( array( 'input' => array( 'post_id' => (string) $private_id ) ) );
		$this->assertSame( 403, rest_do_request( $request )->get_status() );
	}
}
