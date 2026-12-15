<?php
/**
 * Contributor-authored content must not reach the front end as active markup.
 *
 * @group security
 */
class Test_CRP_Contributor_XSS extends WP_UnitTestCase {

	/** The related query needs the FULLTEXT indexes that activation normally creates. */
	public static function set_up_before_class() {
		parent::set_up_before_class();
		\WebberZone\Contextual_Related_Posts\Admin\DB::create_fulltext_indexes();
	}

	/**
	 * Save content as a Contributor through the real kses path, then render it as a visitor.
	 *
	 * @param string $content Post content.
	 * @return string Rendered HTML.
	 */
	private function render_as_contributor( string $content ): string {
		$related = self::factory()->post->create_many( 3, array( 'post_status' => 'publish', 'post_title' => 'Contributor post alpha', 'post_content' => 'Contributor post alpha beta' ) );
		$user    = self::factory()->user->create( array( 'role' => 'contributor' ) );
		wp_set_current_user( $user );
		kses_init();
		add_filter(
			'get_crp_posts',
			static function () use ( $related ) {
				return array_map( 'get_post', $related );
			}
		);

		$id = wp_insert_post(
			wp_slash(
				array(
					'post_title'   => 'Contributor post',
					'post_status'  => 'draft',
					'post_author'  => $user,
					'post_content' => $content,
				)
			)
		);
		$this->assertGreaterThan( 0, $id );

		wp_set_current_user( 0 );
		kses_remove_filters();
		kses_init();
		$GLOBALS['post'] = get_post( $id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		setup_postdata( $GLOBALS['post'] );

		return do_shortcode( do_blocks( get_post( $id )->post_content ) );
	}

	/**
	 * @dataProvider payloads
	 */
	public function test_contributor_markup_is_not_executable( string $content ) {
		$html = $this->render_as_contributor( $content );

		$this->assertStringContainsString( '<li', $html, 'The list must render for the test to mean anything.' );

		$this->assertDoesNotMatchRegularExpression( '/<script|\son\w+\s*=|javascript:|<style|<iframe/i', $html );
	}

	public static function payloads() {
		$js = '<img src=x onerror=alert(1)>';
		return array(
			'shortcode before_list'      => array( '[crp before_list="<ul><script>alert(1)</script>"]' ),
			'shortcode item wrapper'     => array( '[crp before_list_item="<li onclick=alert(1)>" after_list_item="</li><script>alert(2)</script>"]' ),
			'shortcode entity wrapper'   => array( '[crp before_list="&lt;script&gt;alert(1)&lt;/script&gt;"]' ),
			'shortcode title format'     => array( '[crp post_thumb_op="text_only" title="' . $js . '"]' ),
			'block other_attributes'     => array( '<!-- wp:contextual-related-posts/related-posts {"other_attributes":"before_list=<script>alert(1)</script>&before_list_item=<li onclick=alert(1)>"} /-->' ),
			'block escaped other_attrs'  => array( '<!-- wp:contextual-related-posts/related-posts {"other_attributes":"before_list=<script>alert(1)</script>&after_list_item=<img src=x onerror=alert(1)>"} /-->' ),
			'block className'            => array( '<!-- wp:contextual-related-posts/related-posts {"className":"x\" onmouseover=\"alert(1)"} /-->' ),
		);
	}
}
