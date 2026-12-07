<?php
/**
 * Admin class.
 *
 * @package WebberZone\Contextual_Related_Posts\Admin
 */

namespace WebberZone\Contextual_Related_Posts\Admin;

use WebberZone\Contextual_Related_Posts\Util\Cache;
use WebberZone\Contextual_Related_Posts\Util\Hook_Registry;
use WebberZone\Contextual_Related_Posts\Admin\Admin_Notices;
use WebberZone\Contextual_Related_Posts\Admin\Admin_Notices_API;
use WebberZone\Contextual_Related_Posts\Admin\Settings_Wizard;

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Bootstraps the Contextual Related Posts admin area and its sub-classes.
 *
 * @since 3.5.0
 */
class Admin {

	/**
	 * Settings API.
	 *
	 * @since 3.5.0
	 *
	 * @var Settings Settings API.
	 */
	public Settings $settings;

	/**
	 * Activator class.
	 *
	 * @since 3.5.0
	 *
	 * @var Activator Activator class.
	 */
	public Activator $activator;

	/**
	 * Metabox functions.
	 *
	 * @since 3.5.0
	 *
	 * @var Metabox Metabox functions.
	 */
	public Metabox $metabox;

	/**
	 * Tools page.
	 *
	 * @since 3.5.0
	 *
	 * @var Tools_Page Tools page.
	 */
	public Tools_Page $tools_page;

	/**
	 * Cache.
	 *
	 * @since 3.5.0
	 *
	 * @var Cache Cache.
	 */
	public Cache $cache;

	/**
	 * Bulk Edit.
	 *
	 * @since 3.5.0
	 *
	 * @var Bulk_Edit Bulk Edit.
	 */
	public Bulk_Edit $bulk_edit;

	/**
	 * Admin notices.
	 *
	 * @since 4.0.0
	 *
	 * @var Admin_Notices Admin notices.
	 */
	public Admin_Notices $admin_notices;

	/**
	 * Admin notices API.
	 *
	 * @since 4.0.0
	 *
	 * @var Admin_Notices_API Admin notices API.
	 */
	public Admin_Notices_API $admin_notices_api;

	/**
	 * Settings wizard.
	 *
	 * @since 4.1.0
	 *
	 * @var Settings_Wizard Settings wizard.
	 */
	public Settings_Wizard $settings_wizard;

	/**
	 * Admin banner helper instance.
	 *
	 * @since 4.2.0
	 *
	 * @var Admin_Banner
	 */
	public Admin_Banner $admin_banner;

	/**
	 * Command palette helper instance.
	 *
	 * @since 4.6.0
	 *
	 * @var Command_Palette
	 */
	public Command_Palette $command_palette;

	/**
	 * Settings Page in Admin area.
	 *
	 * @since 3.5.0
	 *
	 * @var string Settings Page.
	 */
	public string $settings_page;

	/**
	 * Prefix which is used for creating the unique filters and actions.
	 *
	 * @since 3.5.0
	 *
	 * @var string Prefix.
	 */
	public static string $prefix;

	/**
	 * Settings Key.
	 *
	 * @since 3.5.0
	 *
	 * @var string Settings Key.
	 */
	public string $settings_key;

	/**
	 * The slug name to refer to this menu by (should be unique for this menu).
	 *
	 * @since 3.5.0
	 *
	 * @var string Menu slug.
	 */
	public string $menu_slug;

	/**
	 * Main constructor class.
	 *
	 * @since 3.5.0
	 */
	public function __construct() {
		$this->hooks();

		// Initialise admin classes.
		$this->settings          = new Settings();
		$this->activator         = new Activator();
		$this->metabox           = new Metabox();
		$this->tools_page        = new Tools_Page();
		$this->cache             = new Cache();
		$this->bulk_edit         = new Bulk_Edit();
		$this->admin_notices_api = new Admin_Notices_API();
		$this->admin_notices     = new Admin_Notices();
		$this->settings_wizard   = new Settings_Wizard();
		$this->admin_banner      = new Admin_Banner( $this->get_admin_banner_config() );
		$this->command_palette   = new Command_Palette( $this->get_command_palette_config() );
	}

	/**
	 * Run the hooks.
	 *
	 * @since 3.5.0
	 */
	public function hooks() {
		Hook_Registry::add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ) );
		Hook_Registry::add_action( 'admin_init', array( Db::class, 'maybe_heal_fulltext_indexes' ) );
		Hook_Registry::add_filter( 'crp_command_palette_commands', array( $this, 'add_post_cache_command' ) );
		$this->register_post_cache_ajax_handler();
	}

	/**
	 * Enqueue scripts in admin area.
	 *
	 * @since 3.0.0
	 */
	public function admin_enqueue_scripts() {
		$file_prefix = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';

		wp_register_script(
			'crp-admin-js',
			WZ_CRP_PLUGIN_URL . "includes/admin/js/admin-scripts{$file_prefix}.js",
			array( 'jquery', 'jquery-ui-tabs', 'jquery-ui-datepicker', 'wp-a11y' ),
			WZ_CRP_VERSION,
			true
		);
		wp_localize_script(
			'crp-admin-js',
			'crpAdmin',
			array(
				'ajaxurl'         => admin_url( 'admin-ajax.php' ),
				'nonce'           => wp_create_nonce( 'crp_admin_nonce' ),
				'copied'          => __( 'Copied!', 'contextual-related-posts' ),
				'copyToClipboard' => __( 'Copy to clipboard', 'contextual-related-posts' ),
				'copyError'       => __( 'Error copying to clipboard', 'contextual-related-posts' ),
			)
		);
		wp_register_style(
			'crp-admin-ui-css',
			WZ_CRP_PLUGIN_URL . "includes/admin/css/admin-styles{$file_prefix}.css",
			array(),
			WZ_CRP_VERSION
		);
	}

	/**
	 * Display admin sidebar.
	 *
	 * @since 3.5.0
	 */
	public static function display_admin_sidebar() {
		require_once WZ_CRP_PLUGIN_DIR . 'includes/admin/sidebar.php';
	}

	/**
	 * Display the pro upgrade banner.
	 *
	 * @since 4.1.0
	 *
	 * @param bool   $donate        Whether to show the donate banner.
	 * @param string $custom_text   Custom text to show in the banner.
	 */
	public static function pro_upgrade_banner( $donate = true, $custom_text = '' ) {
		if ( function_exists( '\WebberZone\Contextual_Related_Posts\crp_freemius' ) && ! \WebberZone\Contextual_Related_Posts\crp_freemius()->is_paying() ) {
			?>
				<div id="pro-upgrade-banner">
					<div class="inside">
						<?php if ( ! empty( $custom_text ) ) : ?>
							<p><?php echo wp_kses_post( $custom_text ); ?></p>
						<?php endif; ?>

						<p><a href="https://webberzone.com/plugins/contextual-related-posts/pro/" target="_blank"><img src="<?php echo esc_url( WZ_CRP_PLUGIN_URL . 'includes/admin/images/crp-pro-banner.png' ); ?>" alt="<?php esc_html_e( 'Contextual Related Posts Pro - Buy now!', 'contextual-related-posts' ); ?>" width="300" height="300" style="max-width: 100%;" /></a></p>

						<?php if ( $donate ) : ?>							
							<p style="text-align:center;"><?php esc_html_e( 'OR', 'contextual-related-posts' ); ?></p>
							<p><a href="https://webberzone.com/go/donate-crp" target="_blank"><img src="<?php echo esc_url( WZ_CRP_PLUGIN_URL . 'includes/admin/images/support.webp' ); ?>" alt="<?php esc_html_e( 'Support the development - Send us a donation today.', 'contextual-related-posts' ); ?>" width="300" height="169" style="max-width: 100%;" /></a></p>
						<?php endif; ?>
					</div>
				</div>
			<?php
		}
	}

	/**
	 * Retrieve the configuration array for the admin banner.
	 *
	 * @since 4.2.0
	 *
	 * @return array<string, mixed>
	 */
	private function get_admin_banner_config(): array {
		return array(
			'capability' => 'manage_options',
			'prefix'     => 'crp',
			'style'      => array(
				'version' => WZ_CRP_VERSION,
			),
			'screen_ids' => array(
				'settings_page_crp_options_page',
				'tools_page_crp_tools_page',
			),
			'page_slugs' => array(
				'crp_options_page',
				'crp_tools_page',
			),
			'strings'    => array(
				'region_label' => esc_html__( 'Contextual Related Posts quick links', 'contextual-related-posts' ),
				'nav_label'    => esc_html__( 'Contextual Related Posts admin shortcuts', 'contextual-related-posts' ),
				'eyebrow'      => esc_html__( 'WebberZone Contextual Related Posts', 'contextual-related-posts' ),
				'title'        => esc_html__( 'Display related posts automatically on your site.', 'contextual-related-posts' ),
				'text'         => esc_html__( 'Jump to your most-used Contextual Related Posts tools, manage content faster, and explore more WebberZone plugins.', 'contextual-related-posts' ),
			),
			'sections'   => array(
				'settings' => array(
					'label'      => esc_html__( 'Settings', 'contextual-related-posts' ),
					'url'        => admin_url( 'options-general.php?page=crp_options_page' ),
					'screen_ids' => array( 'settings_page_crp_options_page' ),
					'page_slugs' => array( 'crp_options_page' ),
				),
				'tools'    => array(
					'label'      => esc_html__( 'Tools', 'contextual-related-posts' ),
					'url'        => admin_url( 'tools.php?page=crp_tools_page' ),
					'screen_ids' => array( 'tools_page_crp_tools_page' ),
					'page_slugs' => array( 'crp_tools_page' ),
				),
				'plugins'  => array(
					'label'  => esc_html__( 'WebberZone Plugins', 'contextual-related-posts' ),
					'url'    => 'https://webberzone.com/plugins/',
					'type'   => 'secondary',
					'target' => '_blank',
					'rel'    => 'noopener noreferrer',
				),
			),
		);
	}

	/**
	 * Command palette configuration for wp-admin shortcuts.
	 *
	 * @since 4.6.0
	 *
	 * @return array<string, mixed>
	 */
	private function get_command_palette_config(): array {
		return array(
			'prefix'        => 'crp',
			'product_label' => __( 'Contextual Related Posts', 'contextual-related-posts' ),
			'commands'      => array(
				array(
					'slug'     => 'output-settings',
					'label'    => __( 'Output settings', 'contextual-related-posts' ),
					'keywords' => array( 'crp', 'related', 'display', 'output', 'styles' ),
					'url'      => admin_url( 'options-general.php?page=crp_options_page&tab=output' ),
				),
				array(
					'type'            => 'action',
					'slug'            => 'clear-cache',
					'label'           => __( 'Clear site-wide related posts cache', 'contextual-related-posts' ),
					'keywords'        => array( 'crp', 'cache', 'clear' ),
					'ajax_action'     => 'crp_clear_cache',
					'nonce_action'    => 'crp-admin',
					'nonce_field'     => 'security',
					'confirm_title'   => __( 'Clear site-wide cache?', 'contextual-related-posts' ),
					'confirm_message' => __( 'This deletes cached related-post results across the entire site. They will be rebuilt as posts are viewed.', 'contextual-related-posts' ),
					'confirm_label'   => __( 'Clear cache', 'contextual-related-posts' ),
					'cancel_label'    => __( 'Cancel', 'contextual-related-posts' ),
					'destructive'     => true,
					'success_message' => __( 'Site-wide related posts cache cleared.', 'contextual-related-posts' ),
					'error_message'   => __( 'Could not clear the site-wide related posts cache.', 'contextual-related-posts' ),
				),
			),
		);
	}

	/**
	 * Add a post-specific cache command on eligible post editor screens.
	 *
	 * @since 4.6.0
	 *
	 * @param array<int, array<string, mixed>> $commands Command definitions.
	 * @return array<int, array<string, mixed>>
	 */
	public function add_post_cache_command( array $commands ): array {
		$screen = get_current_screen();

		if ( ! $screen || 'post' !== $screen->base || ! isset( $_GET['post'] ) || ! is_string( $_GET['post'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The query value only scopes a read-only editor command; its handler verifies an action-specific nonce.
			return $commands;
		}

		$raw_post_id = sanitize_text_field( wp_unslash( $_GET['post'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This read-only value only selects the post shown in the editor.
		if ( ! preg_match( '/^[1-9][0-9]*$/D', $raw_post_id ) ) {
			return $commands;
		}

		$post_id = absint( $raw_post_id );
		if ( (string) $post_id !== $raw_post_id ) {
			return $commands;
		}

		$post = self::get_eligible_cache_post( get_post( $post_id ) );
		if ( ! $post || ! current_user_can( 'edit_post', $post_id ) ) {
			return $commands;
		}

		$post_type = get_post_type_object( $post->post_type );
		if ( ! $post_type instanceof \WP_Post_Type ) {
			return $commands;
		}

		$action     = 'crp_clear_post_cache_' . $post_id;
		$commands[] = array(
			'type'            => 'action',
			'slug'            => 'clear-post-cache',
			'label'           => __( 'Clear related posts cache for this post', 'contextual-related-posts' ),
			'keywords'        => array( 'crp', 'related', 'cache', 'clear', 'post' ),
			'capability'      => $post_type->cap->edit_posts,
			'ajax_action'     => $action,
			'nonce_action'    => $action,
			'nonce_field'     => 'security',
			'confirm_title'   => __( 'Clear this post’s cache?', 'contextual-related-posts' ),
			'confirm_message' => __( 'This deletes the cached related-post results for this post. They will be rebuilt when needed.', 'contextual-related-posts' ),
			'confirm_label'   => __( 'Clear cache', 'contextual-related-posts' ),
			'cancel_label'    => __( 'Cancel', 'contextual-related-posts' ),
			'destructive'     => true,
			'success_message' => __( 'Related posts cache cleared for this post.', 'contextual-related-posts' ),
			'error_message'   => __( 'Could not clear the related posts cache for this post.', 'contextual-related-posts' ),
		);

		return $commands;
	}

	/**
	 * Register the authenticated cache action for the post ID encoded in the AJAX action.
	 *
	 * @since 4.6.0
	 */
	private function register_post_cache_ajax_handler(): void {
		if ( ! isset( $_POST['action'] ) || ! is_string( $_POST['action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The action name selects the AJAX hook; the callback checks its nonce before acting.
			return;
		}

		$action = sanitize_key( wp_unslash( $_POST['action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The selected callback verifies the post-scoped nonce before acting.
		if ( ! preg_match( '/^crp_clear_post_cache_([1-9][0-9]*)$/D', $action, $matches ) ) {
			return;
		}

		$post_id = absint( $matches[1] );
		if ( $post_id < 1 || (string) $post_id !== $matches[1] ) {
			return;
		}

		Hook_Registry::add_action(
			'wp_ajax_' . $action,
			static function () use ( $action, $post_id ): void {
				if ( ! check_ajax_referer( $action, 'security', false ) ) {
					wp_send_json_error( array( 'message' => __( 'Security check failed.', 'contextual-related-posts' ) ), 403 );
				}

				if ( ! current_user_can( 'edit_post', $post_id ) ) {
					wp_send_json_error( array( 'message' => __( 'You are not allowed to clear this cache.', 'contextual-related-posts' ) ), 403 );
				}

				$post = self::get_eligible_cache_post( get_post( $post_id ) );
				if ( ! $post ) {
					wp_send_json_error( array( 'message' => __( 'This post is no longer available.', 'contextual-related-posts' ) ), 404 );
				}

				Cache::delete_by_post_id( $post_id );
				wp_send_json_success();
			}
		);
	}

	/**
	 * Check whether a post can have its related posts cache cleared from the editor.
	 *
	 * @since 4.6.0
	 *
	 * @param mixed $post Post object to check.
	 * @return \WP_Post|null
	 */
	private static function get_eligible_cache_post( $post ): ?\WP_Post {
		if ( ! $post instanceof \WP_Post || in_array( $post->post_status, array( 'auto-draft', 'trash' ), true ) ) {
			return null;
		}

		$post_type = get_post_type_object( $post->post_type );
		return $post_type instanceof \WP_Post_Type && $post_type->show_ui ? $post : null;
	}
}
