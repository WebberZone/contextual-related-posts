<?php

class CRPFallbackTest extends WP_UnitTestCase {

	public function test_fallback_respects_exclusions_and_yields_to_real_matches_without_a_cache_clear() {
		$author = self::factory()->user->create();
		$create = static function ( $args = array() ) use ( $author ) {
			return self::factory()->post->create( $args + array( 'post_author' => $author ) );
		};
		$source = $create();
		$older = $create( array( 'post_date' => '2020-01-01 00:00:00', 'post_title' => 'Genuine match' ) );
		$recent = $create( array( 'post_date' => '2021-01-01 00:00:00', 'post_title' => 'Recent candidate' ) );
		$excluded = $create();
		$create( array( 'post_type' => 'page' ) );
		$create( array( 'post_author' => self::factory()->user->create() ) );
		$category = self::factory()->category->create();
		$create( array( 'post_category' => array( $category ) ) );
		$args = array(
			'post_id' => $source,
			'limit' => 1,
			'blank_output' => 'fallback',
			'exclude_post_ids' => (string) $excluded,
			'exclude_categories' => (string) get_term( $category )->term_taxonomy_id,
			'same_author' => true,
			'cache' => true,
			'cache_posts' => true,
			'crp_styles' => 'text_only',
		);
		$matches = array();
		$resolve = static function ( $posts, $query, $core ) use ( &$matches ) {
			return $core->in_cache ? $posts : $matches;
		};
		add_filter( 'crp_query_posts_pre_query', $resolve, 10, 3 );
		try {
			$query = new CRP_Query( $args );
			$this->assertTrue( $query->get( 'crp_is_fallback' ) );
			$this->assertSame( array( $recent ), wp_list_pluck( $query->posts, 'ID' ) );
			$html = get_crp( $args );
			$this->assertStringContainsString( 'crp_fallback', $html );
			$this->assertStringContainsString( 'Recent candidate', $html );
			$this->assertEmpty( ( new CRP_Query( array( '_crp_archive_context' => true, 'cache_posts' => false ) + $args ) )->posts );
			$matches = array( get_post( $older ) );
			$this->assertStringContainsString( 'crp_fallback', get_crp( $args ) );
			foreach ( array_keys( get_post_meta( $source ) ) as $meta_key ) {
				if ( 0 === strpos( $meta_key, '_crp_cache_expires_p_' ) && '_empty' === substr( $meta_key, -6 ) ) {
					update_post_meta( $source, $meta_key, time() - 1 );
				}
			}
			$html = get_crp( $args );
			$this->assertStringNotContainsString( 'crp_fallback', $html );
			$this->assertStringContainsString( 'Genuine match', $html );
		} finally {
			remove_filter( 'crp_query_posts_pre_query', $resolve );
		}
	}
}
