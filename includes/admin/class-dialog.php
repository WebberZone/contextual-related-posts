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
	 *
	 * @param array $strings Optional overrides for dialog UI strings (cancel, close, continue, unavailable).
	 */
	public static function enqueue_assets( array $strings = array() ): void {
		$suffix = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

		$localized_strings = wp_parse_args(
			$strings,
			array(
				'cancel'      => __( 'Cancel' ),
				'close'       => __( 'Close' ),
				'continue'    => __( 'Continue' ),
				'unavailable' => __( 'Something went wrong.' ),
			)
		);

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
				$localized_strings
			);
		} elseif ( ! empty( $strings ) ) {
			wp_add_inline_script(
				self::SCRIPT_HANDLE,
				'window.wzDialogV1Strings = ' . wp_json_encode( $localized_strings ) . ';',
				'before'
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

		static $enabler_added = false;
		if ( ! $enabler_added ) {
			$enabler_added = true;
			// Confirmed actions render disabled; each is enabled only after its native-confirm fallback for a missing dialog.js is attached.
			wp_add_inline_script(
				self::SCRIPT_HANDLE,
				"document.querySelectorAll('[data-wz-enable-with-js]').forEach(function(el){if(el.wzConfirmFallback){return;}el.wzConfirmFallback=true;el.addEventListener('click',function(event){if(window.wzDialogV1){return;}if(!window.confirm(el.getAttribute('data-wz-confirm')||'')){event.preventDefault();event.stopImmediatePropagation();}},true);el.disabled=false;});"
			);
		}

		wp_enqueue_script( self::SCRIPT_HANDLE );
		wp_enqueue_style( self::SCRIPT_HANDLE );
	}
}
