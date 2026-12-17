<?php
/**
 * Manual related post changes must invalidate cached output.
 */
class Test_CRP_Manual_Related_Cache extends WP_UnitTestCase {
	public function test_updating_manual_related_meta_clears_cached_output() {
		$post_id = self::factory()->post->create();

		update_post_meta( $post_id, '_crp_manual_related', '1' );
		update_post_meta( $post_id, '_crp_cache_h_test', '<ul></ul>' );
		update_post_meta( $post_id, '_crp_cache_expires_h_test', time() + HOUR_IN_SECONDS );
		update_post_meta( $post_id, '_crp_cache_p_test', array( 2 ) );
		update_post_meta( $post_id, '_crp_cache_expires_p_test', time() + HOUR_IN_SECONDS );

		update_post_meta( $post_id, '_crp_manual_related', '2' );

		$this->assertFalse( metadata_exists( 'post', $post_id, '_crp_cache_h_test' ) );
		$this->assertFalse( metadata_exists( 'post', $post_id, '_crp_cache_expires_h_test' ) );
		$this->assertFalse( metadata_exists( 'post', $post_id, '_crp_cache_p_test' ) );
		$this->assertFalse( metadata_exists( 'post', $post_id, '_crp_cache_expires_p_test' ) );
	}
}
