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

	public function test_block_other_attributes_keep_every_parameter_after_a_restricted_save() {
		$html = $this->render_as_contributor( '<!-- wp:contextual-related-posts/related-posts {"other_attributes":"limit=1&heading=0"} /-->' );

		$this->assertStringContainsString( '<li', $html );
		$this->assertStringNotContainsString( '<h2', $html );
	}

	/**
	 * @dataProvider payloads
	 */
	public function test_contributor_markup_is_not_executable( string $content, bool $legacy_meta = false ) {
		if ( $legacy_meta ) {
			$contributor = self::factory()->user->create( array( 'role' => 'contributor' ) );
			$editor      = self::factory()->user->create( array( 'role' => 'editor' ) );
			$related     = self::factory()->post->create( array( 'post_status' => 'publish' ) );
			$source      = self::factory()->post->create(
				array(
					'post_status' => 'pending',
					'post_author' => $contributor,
				)
			);

			// A previously stored legacy value must be safe even after an upgrade.
			update_post_meta( $source, 'crp_post_meta', array( 'manual_related' => $related . ', ' . $content ) );
			wp_set_current_user( $contributor );
			try {
				$this->assertFalse( current_user_can( 'add_post_meta', $source, 'crp_post_meta' ) );
				$this->assertFalse( current_user_can( 'edit_post_meta', $source, 'CRP_POST_META' ) );
				$this->assertSame( (string) $related, crp_get_meta( $source, 'manual_related' ) );

				wp_set_current_user( $editor );
				$column = ( new ReflectionClass( \WebberZone\Contextual_Related_Posts\Admin\Bulk_Edit::class ) )->newInstanceWithoutConstructor();
				ob_start();
				try {
					$column->populate_custom_columns( 'crp_columns', $source );
				} finally {
					$html = ob_get_clean();
				}
				$this->assertStringContainsString( '<div class="crp_manual_related hidden">' . $related . '</div>', $html );
				$this->assertStringNotContainsString( '<textarea', $html );
				$this->assertSame( 'pending', get_post_status( $source ) );
			} finally {
				wp_set_current_user( 0 );
			}
			return;
		}

		$html = $this->render_as_contributor( $content );

		$this->assertStringContainsString( '<li', $html, 'The list must render for the test to mean anything.' );

		$this->assertDoesNotMatchRegularExpression( '/<script|\son\w+\s*=|javascript:|<style|<iframe/i', $html );
	}

	public static function payloads() {
		$enc = rawurlencode( '<script>alert(1)</script><li onclick=alert(2)>' );
		return array(
			'block other_attributes'     => array( '<!-- wp:contextual-related-posts/related-posts {"other_attributes":"before_list=' . $enc . '"} /-->' ),
			'legacy manual related IDs'  => array( '<textarea name="crp_test_marker">test</textarea>', true ),
		);
	}
}
