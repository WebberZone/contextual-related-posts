<?php
/**
 * Registers the shared accessible dialog assets for WordPress.
 *
 * @package WebberZone\Contextual_Related_Posts\Admin
 */

namespace WebberZone\Contextual_Related_Posts\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the shared modal dialog assets.
 *
 * @since 4.6.0
 */
class Dialog {

	public const SCRIPT_HANDLE = 'wz-dialog-v1';
	public const VERSION       = '1.0.5';

	/**
	 * Enqueue the shared dialog script and stylesheet.
	 */
	public static function enqueue_assets(): void {
		$suffix = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

		if ( ! wp_script_is( self::SCRIPT_HANDLE, 'registered' ) ) {
			wp_register_script(
				self::SCRIPT_HANDLE,
				plugins_url( 'js/dialog' . $suffix . '.js', __FILE__ ),
				array(),
				self::VERSION,
				true
			);
			wp_localize_script(
				self::SCRIPT_HANDLE,
				'wzDialogV1Strings',
				array(
					'cancel'      => __( 'Cancel' ),
					'close'       => __( 'Close' ),
					'continue'    => __( 'Continue' ),
					'unavailable' => __( 'Something went wrong.' ),
				)
			);
		}

		if ( ! wp_style_is( self::SCRIPT_HANDLE, 'registered' ) ) {
			wp_register_style(
				self::SCRIPT_HANDLE,
				plugins_url( 'css/dialog' . $suffix . '.css', __FILE__ ),
				array(),
				self::VERSION
			);
		}

		wp_enqueue_script( self::SCRIPT_HANDLE );
		wp_enqueue_style( self::SCRIPT_HANDLE );
	}
}
