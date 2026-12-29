<?php
/**
 * Settings Wizard for Contextual Related Posts.
 *
 * Provides a guided setup experience for new users.
 *
 * @since 4.1.0
 *
 * @package WebberZone\Contextual_Related_Posts
 */

namespace WebberZone\Contextual_Related_Posts\Admin;

use WebberZone\Contextual_Related_Posts\Feature_Manager;
use WebberZone\Contextual_Related_Posts\Util\Hook_Registry;
use WebberZone\Contextual_Related_Posts\Admin\Settings\Settings_Wizard_API;
use WebberZone\Contextual_Related_Posts\Admin\Settings\Settings_Sanitize;
use WebberZone\Contextual_Related_Posts\Admin\Settings;
use function WebberZone\Contextual_Related_Posts\wz_crp;

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Settings Wizard class for Contextual Related Posts.
 *
 * @since 4.1.0
 */
class Settings_Wizard extends Settings_Wizard_API {

	/**
	 * Main constructor class.
	 *
	 * @since 4.1.0
	 */
	public function __construct() {
		$settings_key = 'crp_settings';
		$prefix       = 'crp';

		$args = array(
			'steps'               => $this->get_wizard_steps(),
			'translation_strings' => $this->get_translation_strings(),
			'page_slug'           => 'crp_wizard',
			'menu_args'           => array(
				'parent'     => 'crp_options_page',
				'capability' => 'manage_options',
			),
		);

		parent::__construct( $settings_key, $prefix, $args );

		$this->additional_hooks();
	}

	/**
	 * Additional hooks specific to Contextual Related Posts.
	 *
	 * @since 4.1.0
	 */
	protected function additional_hooks() {
		Hook_Registry::add_action( 'crp_activate', array( $this, 'trigger_wizard_on_activation' ) );
		Hook_Registry::add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_custom_scripts' ) );

		// Register Tom Select AJAX handlers for wizard taxonomy fields.
		Hook_Registry::add_action( 'wp_ajax_' . $this->prefix . '_taxonomy_search_tom_select', array( Settings::class, 'taxonomy_search_tom_select' ) );
	}

	/**
	 * Get wizard steps configuration.
	 *
	 * @since 4.1.0
	 *
	 * @return array Wizard steps.
	 */
	public function get_wizard_steps() {
		$all_settings_grouped = Settings::get_registered_settings();
		$all_settings         = array();
		foreach ( $all_settings_grouped as $section_settings ) {
			$all_settings = array_merge( $all_settings, $section_settings );
		}

		$placement = $this->build_step_settings( array( 'add_to', 'exclude_on_post_types', 'exclude_on_cat_slugs' ), $all_settings );
		if ( isset( $placement['add_to'] ) ) {
			$placement['add_to']['desc'] = __( 'Leave all locations unchecked to place related posts yourself using the Related Posts block, the <code>[crp]</code> shortcode, or the widget.', 'contextual-related-posts' );
		}

		$steps = array(
			'basic_settings'  => array(
				'title'       => __( 'Choose Where Related Posts Appear', 'contextual-related-posts' ),
				'description' => __( 'Choose the locations where the plugin automatically displays related posts, and select any post types or terms on which the list should not appear. These exclusions control where the list is shown, not which content can appear inside it.', 'contextual-related-posts' ),
				'settings'    => $placement,
			),
			'content_tuning'  => array(
				'title'       => __( 'Choose Eligible Related Content', 'contextual-related-posts' ),
				'description' => __( 'Choose which types of content may appear as related items, even if a list is not displayed on those types. Select at least one type; if you select none, your previous selection is kept. You can also exclude terms or restrict results to the same post type.', 'contextual-related-posts' ),
				'settings'    => $this->build_step_settings( array( 'post_types', 'same_post_type', 'exclude_cat_slugs' ), $all_settings ),
			),
			'display_options' => array(
				'title'       => __( 'Choose the Related Posts Style', 'contextual-related-posts' ),
				'description' => __( 'Choose a style and how many related items to display. The available excerpt, author, date and thumbnail options depend on the selected style.', 'contextual-related-posts' ),
				'settings'    => $this->build_step_settings( array( 'crp_styles', 'title', 'limit', 'show_excerpt', 'show_author', 'show_date', 'post_thumb_op' ), $all_settings ),
			),
		);

		// Keep the optional index steps stable across ECSI feature changes.
		if ( class_exists( '\WebberZone\Contextual_Related_Posts\Pro\Custom_Tables\Custom_Tables_Admin' ) && isset( $all_settings['use_custom_tables'] ) && empty( $all_settings['use_custom_tables']['pro'] ) ) {
			$steps['pro_settings']        = array(
				'title'       => __( 'Optional Related Content Index', 'contextual-related-posts' ),
				'description' => __( 'Contextual Related Posts Pro can use Efficient Content Storage and Indexing (ECSI), particularly for larger sites. Keep custom tables off to use the standard matching engine, or enable them and choose whether to index content on the next step.', 'contextual-related-posts' ),
				'settings'    => $this->build_step_settings( array( 'use_custom_tables' ), $all_settings ),
			);
			$steps['custom_tables_index'] = array(
				'title'       => __( 'Index Your Content', 'contextual-related-posts' ),
				'description' => __( 'If you chose to use ECSI, start indexing here or continue and use the Tools page later. Completing the wizard does not start a new index build.', 'contextual-related-posts' ),
				'settings'    => array(),
				'custom_step' => true,
			);
		}

		/**
		 * Filter wizard steps.
		 *
		 * @param array $steps Wizard steps.
		 */
		return apply_filters( 'crp_wizard_steps', $steps );
	}

	/**
	 * Build settings array for a wizard step from keys.
	 *
	 * @since 4.1.0
	 *
	 * @param array $keys Setting keys for this step.
	 * @param array $all_settings All settings array.
	 * @return array
	 */
	protected function build_step_settings( $keys, $all_settings ) {
		$step_settings = array();

		foreach ( $keys as $key ) {
			if ( isset( $all_settings[ $key ] ) ) {
				$step_settings[ $key ] = $all_settings[ $key ];
			}
		}

		return $step_settings;
	}

	/**
	 * Normalize wizard fields using the same rules as the settings screen.
	 *
	 * @since 4.8.0
	 * @param array $settings Sanitized settings for the current step.
	 */
	protected function save_step_settings( $settings ) {
		// An empty value would include every public post type, so keep the previous selection.
		if ( isset( $settings['post_types'] ) && '' === $settings['post_types'] ) {
			unset( $settings['post_types'] );
		}

		Settings_Sanitize::sanitize_tax_slugs( $settings, 'exclude_cat_slugs', 'exclude_categories' );
		Settings_Sanitize::sanitize_tax_slugs( $settings, 'exclude_on_cat_slugs', 'exclude_on_categories' );

		if ( isset( $settings['crp_styles'] ) ) {
			// A style can disable its thumbnail control, leaving no submitted value.
			$settings += array( 'post_thumb_op' => crp_get_option( 'post_thumb_op' ) );
		}
		if ( isset( $settings['crp_styles'] ) || isset( $settings['limit'] ) ) {
			$settings += array( 'limit' => crp_get_option( 'limit' ) );
			$settings  = Settings::normalize_display_settings( $settings );
		}

		parent::save_step_settings( $settings );
	}

	/**
	 * Get translation strings for the wizard.
	 *
	 * @since 4.1.0
	 *
	 * @return array Translation strings.
	 */
	public function get_translation_strings() {
		return array(
			'page_title'            => __( 'Contextual Related Posts Setup Wizard', 'contextual-related-posts' ),
			'menu_title'            => __( 'Setup Wizard', 'contextual-related-posts' ),
			'next_step'             => __( 'Next Step', 'contextual-related-posts' ),
			'previous_step'         => __( 'Previous Step', 'contextual-related-posts' ),
			'finish_setup'          => __( 'Finish Setup', 'contextual-related-posts' ),
			'skip_wizard'           => __( 'Skip Wizard', 'contextual-related-posts' ),
			/* translators: %s: search term */
			'tom_select_no_results' => __( 'No results found for "%s"', 'contextual-related-posts' ),
			'steps_nav_aria_label'  => __( 'Setup Wizard Steps', 'contextual-related-posts' ),
			/* translators: %1$d: Current step number, %2$d: Total number of steps */
			'step_of'               => __( 'Step %1$d of %2$d', 'contextual-related-posts' ),
			'wizard_complete'       => __( 'Setup Complete!', 'contextual-related-posts' ),
			'setup_complete'        => __( 'Contextual Related Posts has been configured successfully.', 'contextual-related-posts' ),
			'go_to_settings'        => __( 'Go to Settings', 'contextual-related-posts' ),
		);
	}

	/**
	 * Trigger wizard on plugin activation.
	 *
	 * @since 4.1.0
	 */
	public function trigger_wizard_on_activation() {
		// Set a transient that will trigger the wizard on first admin page visit.
		// This works better than an option because it's temporary and won't persist
		// if the wizard is never accessed.
		set_transient( 'crp_show_wizard_activation_redirect', true, HOUR_IN_SECONDS );

		// Also set an option for more persistent storage in multisite environments.
		update_option( 'crp_show_wizard', true );
	}

	/**
	 * Get the URL to redirect to after wizard completion.
	 *
	 * @since 4.1.0
	 *
	 * @return string Redirect URL.
	 */
	protected function get_completion_redirect_url() {
		return admin_url( 'options-general.php?page=crp_options_page' );
	}

	/**
	 * Enqueue custom scripts for the wizard.
	 *
	 * @since 4.1.0
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_custom_scripts( $hook ) {
		if ( false === strpos( $hook, $this->page_slug ) ) {
			return;
		}

		// Check if we're on the custom tables indexing step.
		$step_config = $this->get_current_step_config();
		if ( ! empty( $step_config['custom_step'] ) && '' === $this->get_custom_tables_step_notice() ) {
			// Enqueue the reindex script from custom tables admin.
			wp_enqueue_script(
				'crp-reindex',
				WZ_CRP_PLUGIN_URL . 'includes/pro/custom-tables/admin/js/reindex.js',
				array( 'jquery' ),
				WZ_CRP_VERSION,
				true
			);

			// Localize script with necessary data.
			wp_localize_script(
				'crp-reindex',
				'crpReindexSettings',
				array(
					'ajaxurl'        => admin_url( 'admin-ajax.php' ),
					'nonce'          => wp_create_nonce( 'crp_reindex_nonce' ),
					'strings'        => array(
						'starting'         => __( 'Starting reindex process...', 'contextual-related-posts' ),
						'completed'        => __( 'Reindexing complete!', 'contextual-related-posts' ),
						'error'            => __( 'An error occurred during reindexing. Please try again.', 'contextual-related-posts' ),
						'buttonText'       => __( 'Reindex Custom Tables', 'contextual-related-posts' ),
						'clickToStop'      => __( 'Reindexing... Click to Stop', 'contextual-related-posts' ),
						'confirmStopTitle' => __( 'Pause reindexing?', 'contextual-related-posts' ),
						'confirmStop'      => __( 'The current reindexing process will stop and can be resumed later.', 'contextual-related-posts' ),
						'confirmStopLabel' => __( 'Pause reindexing', 'contextual-related-posts' ),
						'cancelLabel'      => __( 'Continue reindexing', 'contextual-related-posts' ),
					),
					'isNetworkAdmin' => is_multisite() && is_network_admin(),
				)
			);
			\WebberZone\Contextual_Related_Posts\Admin\Dialog::enqueue_assets();
		}
	}

	/**
	 * Override render_wizard_page to handle custom steps.
	 *
	 * @since 4.1.0
	 */
	public function render_wizard_page() {
		$this->current_step = $this->get_current_step();
		$step_config        = $this->get_current_step_config();

		if ( empty( $step_config ) ) {
			$this->render_completion_page();
			return;
		}

		// Check if this is a custom step.
		if ( ! empty( $step_config['custom_step'] ) ) {
			$this->render_custom_tables_step( $step_config );
			return;
		}

		// Use parent method for regular steps.
		parent::render_wizard_page();
	}

	/**
	 * Render the custom tables indexing step.
	 *
	 * @since 4.1.0
	 *
	 * @param array $step_config Step configuration.
	 */
	protected function render_custom_tables_step( $step_config ) {
		?>
		<div class="wrap wizard-wrap">
			<h1><?php echo esc_html( $this->translation_strings['wizard_title'] ); ?></h1>

			<?php $this->render_wizard_steps_navigation(); ?>

			<div class="wizard-progress">
				<div class="wizard-progress-bar">
					<div class="wizard-progress-fill" style="width: <?php echo esc_attr( (string) ( ( $this->current_step / $this->total_steps ) * 100 ) ); ?>%;"></div>
				</div>
				<p class="wizard-step-counter">
					<?php
					printf(
						esc_html( $this->translation_strings['step_of'] ),
						esc_html( (string) $this->current_step ),
						esc_html( (string) $this->total_steps )
					);
					?>
				</p>
			</div>

			<div class="wizard-content">
				<div class="wizard-step">
					<h2><?php echo esc_html( $step_config['title'] ?? '' ); ?></h2>
					
					<?php if ( ! empty( $step_config['description'] ) ) : ?>
						<p class="wizard-step-description"><?php echo wp_kses_post( $step_config['description'] ); ?></p>
					<?php endif; ?>

					<form method="post" action="">
						<?php wp_nonce_field( "{$this->prefix}_wizard_nonce", "{$this->prefix}_wizard_nonce" ); ?>
						
						<div class="wizard-fields">
							<?php $this->render_custom_tables_interface(); ?>
						</div>

						<div class="wizard-actions">
							<?php $this->render_wizard_buttons(); ?>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Reason the custom tables step cannot offer indexing, if any.
	 *
	 * @since 4.3.0
	 *
	 * @return string Message to show instead of the indexer, or an empty string when indexing is available.
	 */
	protected function get_custom_tables_step_notice() {
		if ( ! class_exists( '\WebberZone\Contextual_Related_Posts\Pro\Custom_Tables\Custom_Tables_Admin' ) ) {
			return __( 'Custom tables functionality is not available.', 'contextual-related-posts' );
		}

		if ( ! Feature_Manager::is_enabled( 'custom_tables' ) ) {
			return __( 'Custom index tables are turned off on the Features tab. Enable the feature in Settings before indexing from the Tools page.', 'contextual-related-posts' );
		}

		if ( ! crp_get_option( 'use_custom_tables', false ) ) {
			return __( 'Custom index tables are not in use. Continue with standard matching, or go back to enable them. You can also enable and index them later from Settings and Tools.', 'contextual-related-posts' );
		}

		if ( ! ( wz_crp()->pro->custom_tables ?? null ) ) {
			return __( 'Custom tables are not available.', 'contextual-related-posts' );
		}

		return '';
	}

	/**
	 * Render the custom tables indexing interface.
	 *
	 * @since 4.1.0
	 */
	protected function render_custom_tables_interface() {
		$notice = $this->get_custom_tables_step_notice();

		if ( '' !== $notice ) {
			?>
			<div class="notice notice-info inline">
				<p><?php echo esc_html( $notice ); ?></p>
			</div>
			<?php
			return;
		}

		$custom_tables = wz_crp()->pro->custom_tables;
		$table_manager = $custom_tables->admin->table_manager;
		$percentage    = $table_manager->get_indexing_percentage();
		$content_count = $table_manager->get_content_count();
		$post_count    = $table_manager->get_post_count();

		// Check if indexing is in progress.
		$reindex_state = $custom_tables->admin->get_reindex_state();
		$is_running    = false;
		$progress      = 0;

		if ( false !== $reindex_state && isset( $reindex_state['status'] ) && 'running' === $reindex_state['status'] ) {
			$progress   = $reindex_state['total'] > 0 ? round( ( $reindex_state['offset'] / $reindex_state['total'] ) * 100 ) : 0;
			$is_running = true;
		}
		?>
		<div class="crp-wizard-reindex">
			<div class="crp-index-status-wrapper">
				<h3><?php esc_html_e( 'Current Index Status', 'contextual-related-posts' ); ?></h3>
				<p>
					<?php
					printf(
						/* translators: 1: Number of posts in the content table */
						esc_html__( 'Content Table: %1$d entries', 'contextual-related-posts' ),
						intval( $content_count )
					);
					echo '<br />';
					printf(
						/* translators: 1: Number of published posts, 2: Percentage of posts indexed */
						esc_html__( 'Published Posts: %1$d, Index Status: %2$d%%', 'contextual-related-posts' ),
						intval( $post_count ),
						absint( $percentage )
					);
					?>
				</p>

				<div class="crp-index-status">
					<div class="crp-index-bar" style="width: <?php echo esc_attr( (string) $percentage ); ?>%; background-color: <?php echo $percentage >= 80 ? '#00a32a' : ( $percentage >= 40 ? '#dba617' : '#d63638' ); ?>;"></div>
					<span><?php echo absint( $percentage ); ?>%</span>
				</div>
			</div>

			<div class="crp-reindex-controls">
				<h3><?php esc_html_e( 'Index Management', 'contextual-related-posts' ); ?></h3>
				<p><?php esc_html_e( 'Click the button below to start indexing your content for improved performance.', 'contextual-related-posts' ); ?></p>

			<!-- Use exact DOM element IDs expected by reindex.js -->
			<div class="crp-reindex-button-wrapper">
				<button type="button" id="crp-start-reindex" class="button button-primary">
					<?php esc_html_e( 'Start Indexing', 'contextual-related-posts' ); ?>
				</button>
			</div>

			<!-- Progress container with exact IDs expected by reindex.js -->
			<div id="crp-reindex-progress-container" style="display: none; margin-top: 20px;">
				<div class="crp-progress-wrapper">
					<div id="crp-progress-bar" style="width: 0%; height: 20px; background: #0073aa; border-radius: 3px; transition: width 0.3s ease;"></div>
				</div>
				<p>
					<span id="crp-progress-text">0%</span>
					<span id="crp-reindex-status"></span>
				</p>
			</div>
			</div>

			<div class="crp-wizard-note">
				<p><strong><?php esc_html_e( 'Note:', 'contextual-related-posts' ); ?></strong> <?php esc_html_e( 'You can skip this step and index your content later from the Tools page if needed.', 'contextual-related-posts' ); ?></p>
			</div>
		</div>

		<style>
		.crp-wizard-reindex {
			max-width: 600px;
			margin: 0 auto;
		}
		.crp-index-status-wrapper,
		.crp-reindex-controls {
			margin-bottom: 30px;
			padding: 20px;
			border: 1px solid #ddd;
			background: #f9f9f9;
			border-radius: 4px;
		}
		.crp-index-status {
			position: relative;
			height: 20px;
			background: #e0e0e0;
			border-radius: 10px;
			margin: 10px 0;
			overflow: hidden;
		}
		.crp-index-bar {
			height: 100%;
			transition: width 0.3s ease;
			border-radius: 10px;
		}
		.crp-index-status span {
			position: absolute;
			top: 50%;
			left: 50%;
			transform: translate(-50%, -50%);
			font-size: 12px;
			font-weight: bold;
			color: #333;
		}
		.crp-progress-bar {
			height: 20px;
			background: #e0e0e0;
			border-radius: 10px;
			overflow: hidden;
			margin: 10px 0;
		}
		.crp-progress-fill {
			height: 100%;
			background: #0073aa;
			transition: width 0.3s ease;
			border-radius: 10px;
		}
		.crp-wizard-note {
			margin-top: 20px;
			padding: 15px;
			background: #fff3cd;
			border: 1px solid #ffeaa7;
			border-radius: 4px;
		}
		.crp-reindex-button-wrapper {
			margin: 15px 0;
		}
		</style>
		<?php
	}

	/**
	 * Override the render completion page to show CRP specific content.
	 *
	 * @since 4.1.0
	 */
	protected function render_completion_page() {
		$locations           = wp_parse_list( crp_get_option( 'add_to' ) );
		$automatic_placement = ! empty( $locations );
		?>
		<div class="wrap wizard-wrap wizard-complete">
			<div class="wizard-completion-header">
				<h1><?php echo esc_html( $this->translation_strings['wizard_complete'] ); ?></h1>
				<p class="wizard-completion-message">
					<?php echo esc_html( $this->translation_strings['setup_complete'] ); ?>
				</p>
			</div>

			<div class="wizard-completion-content">
				<div class="wizard-completion-features">
					<h3><?php esc_html_e( "What's Next?", 'contextual-related-posts' ); ?></h3>
					<ul>
						<?php if ( array_intersect( array( 'single', 'page' ), $locations ) ) : ?>
							<li><?php esc_html_e( 'Open an eligible post or page where you enabled automatic display to see related posts.', 'contextual-related-posts' ); ?></li>
						<?php elseif ( $automatic_placement ) : ?>
							<li><?php esc_html_e( 'View one of the locations you chose for automatic display to see related posts.', 'contextual-related-posts' ); ?></li>
						<?php else : ?>
							<li><?php esc_html_e( 'Automatic placement is off. Open a post or page, insert the Related Posts block or add a Shortcode block with [crp], then preview your changes.', 'contextual-related-posts' ); ?></li>
						<?php endif; ?>
						<li><?php esc_html_e( 'Customize the display using the settings page', 'contextual-related-posts' ); ?></li>
						<?php if ( ! empty( wz_crp()->pro ) && crp_is_woocommerce_active() ) : ?>
							<li><a href="<?php echo esc_url( admin_url( 'options-general.php?page=crp_options_page&tab=woocommerce' ) ); ?>"><?php esc_html_e( 'Set up WooCommerce related products', 'contextual-related-posts' ); ?></a></li>
						<?php endif; ?>
						<?php if ( ! empty( wz_crp()->pro ) && crp_is_fluentcart_active() ) : ?>
							<li><a href="<?php echo esc_url( admin_url( 'options-general.php?page=crp_options_page&tab=fluentcart' ) ); ?>"><?php esc_html_e( 'Set up FluentCart related products', 'contextual-related-posts' ); ?></a></li>
						<?php endif; ?>
					</ul>
				</div>

				<div class="wizard-completion-actions">
					<a href="<?php echo esc_url( $this->get_completion_redirect_url() ); ?>" class="button button-primary button-large">
						<?php esc_html_e( 'Go to Settings', 'contextual-related-posts' ); ?>
					</a>
					<a href="<?php echo esc_url( admin_url( 'tools.php?page=crp_tools_page' ) ); ?>" class="button button-secondary">
						<?php esc_html_e( 'View Tools', 'contextual-related-posts' ); ?>
					</a>
					<?php if ( $automatic_placement ) : ?>
						<a href="<?php echo esc_url( home_url() ); ?>" class="button button-secondary" target="_blank">
							<?php esc_html_e( 'Visit Site', 'contextual-related-posts' ); ?>
						</a>
					<?php else : ?>
						<a href="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>" class="button button-secondary">
							<?php esc_html_e( 'Open Posts', 'contextual-related-posts' ); ?>
						</a>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Get the version for cache busting.
	 *
	 * @since 4.1.0
	 *
	 * @return string Version number.
	 */
	protected function get_version() {
		return WZ_CRP_VERSION;
	}
}
