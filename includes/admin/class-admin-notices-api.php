<?php
/**
 * Admin notices API.
 *
 * @package WebberZone\Contextual_Related_Posts\Admin
 */

namespace WebberZone\Contextual_Related_Posts\Admin;

use WebberZone\Contextual_Related_Posts\Util\Hook_Registry;

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class to handle admin notices.
 */
class Admin_Notices_API {

	/**
	 * Plugin prefix used for AJAX actions, nonces, and storage keys.
	 *
	 * @var string
	 */
	protected string $prefix;

	/**
	 * Array of registered notices.
	 *
	 * @var array Registered notices.
	 */
	protected array $notices = array();

	/**
	 * Constructor class.
	 *
	 * @param string $prefix Plugin prefix for AJAX actions, nonces, and storage keys. Default 'crp'.
	 */
	public function __construct( string $prefix = 'crp' ) {
		$this->prefix = $prefix;

		Hook_Registry::add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		Hook_Registry::add_action( 'admin_notices', array( $this, 'display_notices' ) );
		Hook_Registry::add_action( 'network_admin_notices', array( $this, 'display_notices' ) );
		Hook_Registry::add_action( "wp_ajax_{$this->prefix}_dismiss_notice", array( $this, 'handle_notice_dismissal' ) );
	}

	/**
	 * Register and enqueue the dismiss script, pushing this instance's config
	 * into the shared window.adminNoticesConfigs array.
	 */
	public function enqueue_scripts() {
		$minimize = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';
		$handle   = "{$this->prefix}-admin-notices";

		wp_register_script(
			$handle,
			plugins_url( "js/admin-notices{$minimize}.js", __FILE__ ),
			array( 'jquery' ),
			WZ_CRP_VERSION,
			true
		);

		$config = wp_json_encode(
			array(
				'prefix' => $this->prefix,
				'action' => "{$this->prefix}_dismiss_notice",
				'nonce'  => wp_create_nonce( "{$this->prefix}_dismiss_notice" ),
			)
		);

		wp_add_inline_script(
			$handle,
			'window.adminNoticesConfigs = window.adminNoticesConfigs || []; window.adminNoticesConfigs.push(' . $config . ');',
			'before'
		);

		wp_enqueue_script( $handle );
	}

	/**
	 * Register a new notice.
	 *
	 * @param array $notice {
	 *     Notice arguments.
	 *
	 *     @type string  $id           Unique notice ID.
	 *     @type string  $message      Notice message.
	 *     @type string  $type         Notice type. Either 'error', 'warning', 'success' or 'info'.
	 *     @type bool    $dismissible  Whether the notice is dismissible.
	 *     @type int     $dismiss_time  Dismiss time in seconds. Default 0 (permanent).
	 *     @type string  $dismiss_scope Dismissal scope: 'user', 'site', or 'legacy' (default).
	 *     @type int     $expires_at    Unix timestamp after which the notice is hidden. Default 0 (no expiry).
	 *     @type array   $screens      Array of screens to show notice on. Empty means all screens.
	 *     @type string  $capability   Capability required to see the notice.
	 *     @type array   $conditions   Array of callbacks to determine if notice should show.
	 *     @type bool    $network      Whether to also show the notice on network admin screens. Default false.
	 * }
	 */
	public function register_notice( array $notice ) {
		$default_notice = array(
			'id'            => '',
			'message'       => '',
			'type'          => 'info',
			'dismissible'   => true,
			'dismiss_time'  => 0,
			'dismiss_scope' => 'legacy',
			'expires_at'    => 0,
			'screens'       => array(),
			'capability'    => 'manage_options',
			'conditions'    => array(),
			'network'       => false,
		);

		$notice = wp_parse_args( $notice, $default_notice );

		if ( empty( $notice['id'] ) || empty( $notice['message'] ) ) {
			return;
		}

		$notice['dismiss_time'] = absint( $notice['dismiss_time'] );
		$notice['expires_at']   = absint( $notice['expires_at'] );
		if ( ! in_array( $notice['dismiss_scope'], array( 'legacy', 'user', 'site' ), true ) ) {
			return;
		}

		$this->notices[ $notice['id'] ] = $notice;
	}

	/**
	 * Display registered notices.
	 */
	public function display_notices() {
		$screen = get_current_screen();
		if ( null === $screen ) {
			return;
		}

		foreach ( $this->notices as $notice ) {
			if ( $notice['expires_at'] && time() >= $notice['expires_at'] ) {
				continue;
			}

			// Skip if user doesn't have capability.
			if ( ! current_user_can( $notice['capability'] ) ) {
				continue;
			}

			if ( is_network_admin() && ! $notice['network'] ) {
				continue;
			}

			// Skip if not on correct screen.
			if ( ! empty( $notice['screens'] ) && ! in_array( $screen->id, $notice['screens'], true ) ) {
				continue;
			}

			// Skip if notice is dismissed.
			if ( $this->is_notice_dismissed( $notice['id'] ) ) {
				continue;
			}

			// Check conditions.
			foreach ( $notice['conditions'] as $condition ) {
				if ( is_callable( $condition ) && ! call_user_func( $condition ) ) {
					continue 2;
				}
			}

			$class = 'notice notice-' . $notice['type'];
			if ( $notice['dismissible'] ) {
				$class .= ' is-dismissible';
			}

			printf(
				'<div class="%1$s" data-notice-id="%2$s" data-dismiss-time="%3$s" data-notice-prefix="%4$s" data-dismiss-scope="%5$s" data-dismiss-nonce="%6$s">%7$s</div>',
				esc_attr( $class ),
				esc_attr( $notice['id'] ),
				esc_attr( $notice['dismiss_time'] ),
				esc_attr( $this->prefix ),
				esc_attr( $notice['dismiss_scope'] ),
				esc_attr( wp_create_nonce( $this->dismiss_nonce_action( $notice['id'], $notice['dismiss_scope'], $notice['dismiss_time'] ) ) ),
				wp_kses_post( $notice['message'] )
			);
		}
	}

	/**
	 * Handle notice dismissal via AJAX.
	 */
	public function handle_notice_dismissal() {
		check_ajax_referer( "{$this->prefix}_dismiss_notice", 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die();
		}

		$notice_id    = isset( $_POST['notice_id'] ) && is_string( $_POST['notice_id'] ) ? sanitize_key( wp_unslash( $_POST['notice_id'] ) ) : '';
		$dismiss_time = isset( $_POST['dismiss_time'] ) && is_scalar( $_POST['dismiss_time'] ) ? absint( wp_unslash( $_POST['dismiss_time'] ) ) : 0;
		$scope        = isset( $_POST['dismiss_scope'] ) && is_string( $_POST['dismiss_scope'] ) ? sanitize_key( wp_unslash( $_POST['dismiss_scope'] ) ) : '';
		$notice_nonce = isset( $_POST['dismiss_nonce'] ) && is_string( $_POST['dismiss_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['dismiss_nonce'] ) ) : '';

		if ( ! $notice_id || ! in_array( $scope, array( 'legacy', 'user', 'site' ), true ) || ! wp_verify_nonce( $notice_nonce, $this->dismiss_nonce_action( $notice_id, $scope, $dismiss_time ) ) ) {
			wp_die();
		}

		$key = "{$this->prefix}_notice_dismissed_{$notice_id}";
		if ( 'legacy' === $scope ) {
			$scope = $dismiss_time ? 'site' : 'user';
		}

		if ( 'site' === $scope ) {
			if ( $dismiss_time ) {
				set_transient( $key, true, $dismiss_time );
			} else {
				update_option( $key, true, false );
			}
		} else {
			update_user_meta( get_current_user_id(), $key, $dismiss_time ? time() + $dismiss_time : true );
		}

		wp_die();
	}

	/**
	 * Check if a notice has been dismissed.
	 *
	 * @param string $notice_id Notice ID.
	 * @return bool Whether the notice has been dismissed.
	 */
	protected function is_notice_dismissed( $notice_id ) {
		$notice = $this->notices[ $notice_id ] ?? null;

		if ( ! $notice ) {
			return false;
		}

		$key = "{$this->prefix}_notice_dismissed_{$notice_id}";

		$scope = $notice['dismiss_scope'];
		if ( 'legacy' === $scope ) {
			$scope = $notice['dismiss_time'] ? 'site' : 'user';
		}

		if ( 'site' === $scope ) {
			return $notice['dismiss_time'] ? (bool) get_transient( $key ) : (bool) get_option( $key );
		}

		$value = get_user_meta( get_current_user_id(), $key, true );
		return $notice['dismiss_time'] ? (int) $value > time() : (bool) $value;
	}
	/**
	 * Build the nonce action for a notice's dismissal policy.
	 *
	 * @param string $notice_id Notice ID.
	 * @param string $scope Dismissal scope.
	 * @param int    $dismiss_time Dismissal duration.
	 * @return string Nonce action.
	 */
	protected function dismiss_nonce_action( $notice_id, $scope, $dismiss_time ) {
		return "{$this->prefix}_dismiss_notice_{$notice_id}_{$scope}_{$dismiss_time}";
	}
}
