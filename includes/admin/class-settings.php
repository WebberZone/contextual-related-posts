<?php
/**
 * Register Settings.
 *
 * @link  https://webberzone.com
 * @since 3.5.0
 *
 * @package WebberZone\Contextual_Related_Posts\Admin
 */

namespace WebberZone\Contextual_Related_Posts\Admin;

use WebberZone\Contextual_Related_Posts\Util\Cache;
use WebberZone\Contextual_Related_Posts\Util\Helpers;
use WebberZone\Contextual_Related_Posts\Util\Hook_Registry;

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class to register the settings.
 *
 * @since 3.5.0
 */
class Settings {


	/**
	 * Settings API instance.
	 *
	 * @since 3.5.0
	 *
	 * @var Settings\Settings_API
	 */
	public Settings\Settings_API $settings_api;

	/**
	 * Prefix which is used for creating the unique filters and actions.
	 *
	 * @since 3.5.0
	 *
	 * @var string Prefix.
	 */
	public static string $prefix = 'crp';

	/**
	 * Settings Key.
	 *
	 * @since 3.5.0
	 *
	 * @var string Settings Key.
	 */
	public string $settings_key = 'crp_settings';

	/**
	 * The slug name to refer to this menu by (should be unique for this menu).
	 *
	 * @since 3.5.0
	 *
	 * @var string Menu slug.
	 */
	public string $menu_slug = 'crp_options_page';

	/**
	 * Main constructor class.
	 *
	 * @since 3.5.0
	 */
	public function __construct() {
		Hook_Registry::add_action( 'admin_menu', array( $this, 'initialise_settings' ) );
		Hook_Registry::add_filter( 'plugin_row_meta', array( $this, 'plugin_row_meta' ), 11, 2 );
		Hook_Registry::add_filter( 'plugin_action_links_' . plugin_basename( WZ_CRP_PLUGIN_FILE ), array( $this, 'plugin_actions_links' ) );
		Hook_Registry::add_filter( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ), 99 );
		Hook_Registry::add_filter( self::$prefix . '_settings_sanitize', array( $this, 'change_settings_on_save' ), 99 );
		Hook_Registry::add_action( 'delete_option', array( $this, 'clear_cache_on_settings_reset' ) );
		Hook_Registry::add_filter( self::$prefix . '_after_setting_output', array( $this, 'display_admin_thumbnail' ), 10, 2 );
		Hook_Registry::add_filter( self::$prefix . '_setting_field_description', array( $this, 'reset_default_thumb_setting' ), 10, 2 );

		Hook_Registry::add_action( 'wp_ajax_' . self::$prefix . '_tag_search', array( $this, 'tags_search' ) );
		Hook_Registry::add_action( 'wp_ajax_' . self::$prefix . '_taxonomy_search_tom_select', array( __CLASS__, 'taxonomy_search_tom_select' ) );

		Hook_Registry::add_action( self::$prefix . '_settings_page_header', array( $this, 'settings_page_header' ) );
		Hook_Registry::add_filter( self::$prefix . '_after_setting_output', array( $this, 'after_setting_output' ), 10, 2 );
		Hook_Registry::add_action( self::$prefix . '_settings_form_buttons', array( $this, 'add_wizard_button' ) );
	}

	/**
	 * Initialise the settings API.
	 *
	 * @since 3.5.0
	 */
	public function initialise_settings() {
		$props = array(
			'default_tab'       => 'features',
			'help_sidebar'      => $this->get_help_sidebar(),
			'help_tabs'         => $this->get_help_tabs(),
			'admin_footer_text' => $this->get_admin_footer_text(),
			'menus'             => $this->get_menus(),
			'version'           => WZ_CRP_VERSION,
		);

		$args = array(
			'props'               => $props,
			'translation_strings' => $this->get_translation_strings(),
			'settings_sections'   => $this->get_settings_sections(),
			'registered_settings' => $this->get_registered_settings(),
			'upgraded_settings'   => array(),
		);

		$this->settings_api = new Settings\Settings_API( $this->settings_key, self::$prefix, $args );
	}

	/**
	 * Array containing the translation strings.
	 *
	 * @since 1.8.0
	 *
	 * @return array Translation strings.
	 */
	public function get_translation_strings() {
		$strings = array(
			'page_header'           => esc_html__( 'Contextual Related Posts Settings', 'contextual-related-posts' ),
			'reset_message'         => esc_html__( 'Settings have been reset to their default values. Reload this page to view the updated settings.', 'contextual-related-posts' ),
			'success_message'       => esc_html__( 'Settings updated.', 'contextual-related-posts' ),
			'save_changes'          => esc_html__( 'Save Changes', 'contextual-related-posts' ),
			'reset_settings'        => esc_html__( 'Reset all settings', 'contextual-related-posts' ),
			'reset_button_confirm'  => esc_html__( 'Do you really want to reset all these settings to their default values?', 'contextual-related-posts' ),
			'reset_button_title'    => esc_html__( 'Reset all settings?', 'contextual-related-posts' ),
			'reset_confirm_label'   => esc_html__( 'Reset settings', 'contextual-related-posts' ),
			'cancel_label'          => esc_html__( 'Cancel', 'contextual-related-posts' ),
			'modified_field'        => esc_html__( 'Modified from default setting', 'contextual-related-posts' ),
			'modified_legend'       => esc_html__( 'Setting modified from its default value', 'contextual-related-posts' ),
			'default_label'         => esc_html__( 'Default', 'contextual-related-posts' ),
			'default_none'          => esc_html__( 'None', 'contextual-related-posts' ),
			'repeater_move_up'      => esc_html__( 'Move item up', 'contextual-related-posts' ),
			'repeater_move_down'    => esc_html__( 'Move item down', 'contextual-related-posts' ),
			'repeater_remove_item'  => esc_html__( 'Remove item', 'contextual-related-posts' ),
			'button_label'          => esc_html__( 'Choose File', 'contextual-related-posts' ),
			'previous_saved'        => esc_html__( 'Previously saved', 'contextual-related-posts' ),
			'repeater_new_item'     => esc_html__( 'New Item', 'contextual-related-posts' ),
			'required_label'        => esc_html__( 'Required', 'contextual-related-posts' ),
			/* translators: %s: Search query. */
			'tom_select_no_results' => __( 'No results found for "%s"', 'contextual-related-posts' ),
			'search_placeholder'    => esc_attr__( 'Search settings', 'contextual-related-posts' ),
			'search_no_results'     => esc_html__( 'No settings found. Try a different search term.', 'contextual-related-posts' ),
			'search_clear'          => esc_attr__( 'Clear search', 'contextual-related-posts' ),
			/* translators: %d: Number of settings. */
			'search_results_single' => esc_html__( '%d setting found.', 'contextual-related-posts' ),
			/* translators: %d: Number of settings. */
			'search_results_plural' => esc_html__( '%d settings found.', 'contextual-related-posts' ),
			'search_matches_label'  => esc_html__( 'matching settings', 'contextual-related-posts' ),
		);

		/**
		 * Filter the array containing the settings' sections.
		 *
		 * @since 3.5.0
		 *
		 * @param array $strings Translation strings.
		 */
		return apply_filters( self::$prefix . '_translation_strings', $strings );
	}

	/**
	 * Get the admin menus.
	 *
	 * @return array Admin menus.
	 */
	public function get_menus() {
		$menus = array();

		// Settings menu.
		$menus[] = array(
			'settings_page' => true,
			'type'          => 'options',
			'page_title'    => esc_html__( 'Contextual Related Posts Settings', 'contextual-related-posts' ),
			'menu_title'    => esc_html__( 'Related Posts', 'contextual-related-posts' ),
			'menu_slug'     => $this->menu_slug,
		);

		return $menus;
	}

	/**
	 * Array containing the settings' sections.
	 *
	 * @since 3.5.0
	 *
	 * @return array Settings array
	 */
	public static function get_settings_sections() {
		$settings_sections = array(
			'features'    => __( 'Features', 'contextual-related-posts' ),
			'general'     => __( 'General', 'contextual-related-posts' ),
			'performance' => __( 'Performance', 'contextual-related-posts' ),
			'list'        => __( 'List tuning', 'contextual-related-posts' ),
			'output'      => __( 'Output', 'contextual-related-posts' ),
			'thumbnail'   => __( 'Thumbnail', 'contextual-related-posts' ),
			'styles'      => __( 'Styles', 'contextual-related-posts' ),
			'feed'        => __( 'Feed', 'contextual-related-posts' ),
		);

		if ( \crp_is_woocommerce_active() ) {
			$settings_sections['woocommerce'] = __( 'WooCommerce', 'contextual-related-posts' );
		}

		if ( \crp_is_fluentcart_active() ) {
			$settings_sections['fluentcart'] = __( 'FluentCart', 'contextual-related-posts' );
		}

		/**
		 * Filter the array containing the settings' sections.
		 *
		 * @since 3.5.0
		 *
		 * @param array $settings_sections Settings array
		 */
		return apply_filters( self::$prefix . '_settings_sections', $settings_sections );
	}

	/**
	 * Raw defaults for every registered setting, keyed by option ID.
	 *
	 * Must exactly match what `crp_settings_defaults()` computes from
	 * get_registered_settings(), but without building the full (translated) field
	 * definitions. Values are pre-normalized: checkboxes are `1`/`0`, not `true`/`false`,
	 * and `thumb_default` is represented as `''` since its real value (from
	 * `Display::get_default_thumbnail()`) can't be known statically.
	 *
	 * @since 4.3.0
	 *
	 * @return array<string, mixed> Default value for every option ID.
	 */
	public static function get_defaults() {
		return array(
			'features_header'                => '',
			'features_api_header'            => '',
			'features_display_header'        => '',
			'enable_blocks'                  => 1,
			'enable_legacy_widgets'          => 1,
			'enable_rest_api'                => 1,
			'enable_abilities_api'           => 1,
			'enable_advanced_block'          => 1,
			'enable_query_block'             => 1,
			'enable_featured_image_block'    => 1,
			'enable_related_posts_pro_block' => 1,
			'enable_page_builders'           => 1,
			'features_optimization_header'   => '',
			'enable_feed'                    => 1,
			'enable_bot_protection'          => 1,
			'enable_lazy_load'               => 1,
			'features_integration_header'    => '',
			'enable_custom_tables'           => 1,
			'enable_woocommerce'             => 1,
			'enable_fluentcart'              => 1,
			'list_general_header'            => '',
			'add_to'                         => 'single,page',
			'content_filter_priority'        => '999',
			'insert_after_paragraph'         => '-1',
			'disable_on_mobile'              => 0,
			'disable_on_amp'                 => 0,
			'bot_protection'                 => 0,
			'uninstall_settings_header'      => '',
			'uninstall_options'              => 1,
			'uninstall_indices'              => 1,
			'uninstall_tables'               => 1,
			'uninstall_indices_deactivate'   => 0,
			'misc_general_header'            => '',
			'show_metabox'                   => 1,
			'show_metabox_admins'            => 0,
			'metabox_post_types'             => '',
			'show_credit'                    => 0,
			'custom_tables_header'           => '',
			'use_custom_tables'              => 0,
			'index_meta_keys'                => '',
			'optimization_header'            => '',
			'lazy_load'                      => 0,
			'cache_posts'                    => 1,
			'cache'                          => 1,
			'clear_cache_on_trash'           => 0,
			'cache_time'                     => 604800,
			'max_execution_time'             => 3000,
			'backlog_threshold'              => 0,
			'use_global_settings'            => 0,
			'limit'                          => 6,
			'daily_range'                    => 0,
			'ordering'                       => 'relevance',
			'random_order'                   => 0,
			'frequency_keywords'             => 0,
			'keyword_count'                  => 20,
			'keyword_stopwords'              => '',
			'keyword_keepwords'              => '',
			'exclude_phrases'                => '',
			'archive_recommendations'        => 0,
			'relevance_header'               => '',
			'relevance_threshold'            => 0,
			'weight_title'                   => 10,
			'weight_content'                 => 0,
			'weight_excerpt'                 => 0,
			'weight_taxonomy_category'       => 0,
			'weight_taxonomy_post_tag'       => 0,
			'weight_taxonomy_default'        => 0,
			'weight_primary_term_boost'      => 0,
			'weight_recency'                 => 0,
			'recency_halflife'               => 180,
			'use_precomputed_tax_score'      => 0,
			'match_content_words'            => 0,
			'post_filter_header'             => '',
			'post_types'                     => 'post,page',
			'cornerstone_post_ids'           => '',
			'same_post_type'                 => 0,
			'same_author'                    => 0,
			'taxonomy_header'                => '',
			'primary_term'                   => 0,
			'same_taxes'                     => '',
			'match_all'                      => 0,
			'no_of_common_terms'             => 1,
			'related_meta_keys'              => '',
			'exclusion_header'               => '',
			'exclude_post_ids'               => '',
			'exclude_cat_slugs'              => '',
			'advanced_header'                => '',
			'disable_contextual'             => 0,
			'disable_contextual_cpt'         => 0,
			'include_words'                  => '',
			'exclude_words'                  => '',
			'title'                          => '<h2>Related Posts:</h2>',
			'blank_output'                   => 'blank',
			'blank_output_text'              => 'No related posts found',
			'show_excerpt'                   => 0,
			'excerpt_length'                 => '10',
			'show_date'                      => 0,
			'show_author'                    => 0,
			'show_primary_term'              => 0,
			'title_length'                   => '60',
			'link_new_window'                => 0,
			'link_nofollow'                  => 0,
			'track_pixels'                   => 0,
			'exclude_output_header'          => '',
			'exclude_on_post_ids'            => '',
			'exclude_on_post_types'          => '',
			'exclude_on_cat_slugs'           => '',
			'html_wrapper_header'            => '',
			'before_list'                    => '<ul>',
			'after_list'                     => '</ul>',
			'before_list_item'               => '<li>',
			'after_list_item'                => '</li>',
			'post_thumb_op'                  => 'inline',
			'thumb_size'                     => 'crp_thumbnail',
			'thumb_width'                    => '150',
			'thumb_height'                   => '150',
			'thumb_crop'                     => 1,
			'thumb_create_sizes'             => 1,
			'thumb_html'                     => 'html',
			'thumb_meta'                     => 'post-image',
			'acf_field'                      => '',
			'scan_images'                    => 1,
			'thumb_default_show'             => 1,
			'thumb_default'                  => '',
			'crp_styles'                     => 'rounded_thumbs',
			'custom_css'                     => '',
			'feed_options_desc'              => '',
			'limit_feed'                     => '5',
			'show_excerpt_feed'              => 0,
			'post_thumb_op_feed'             => 'text_only',
			'thumb_width_feed'               => '250',
			'thumb_height_feed'              => '250',
			'wc_header'                      => '',
			'wc_enable'                      => 1,
			'wc_indexing_header'             => '',
			'wc_index_sku'                   => 1,
			'wc_index_attributes'            => 1,
			'wc_index_purchase_note'         => 0,
			'wc_display_header'              => '',
			'wc_display_mode'                => 'replace',
			'wc_limit'                       => 4,
			'wc_related_heading'             => 'Related products',
			'wc_output_header'               => '',
			'wc_show_thumbnail'              => 1,
			'wc_show_sale_flash'             => 1,
			'wc_show_price'                  => 1,
			'wc_show_rating'                 => 1,
			'wc_show_add_to_cart'            => 1,
			'wc_filter_header'               => '',
			'wc_exclude_hidden'              => 1,
			'wc_exclude_out_of_stock'        => 0,
			'wc_same_category'               => 1,
			'wc_same_tag'                    => 0,
			'wc_cart_header'                 => '',
			'wc_cart_enable'                 => 0,
			'wc_cart_limit'                  => 4,
			'wc_cart_upper_bound_pct'        => 20,
			'wc_cart_heading'                => '',
			'wc_cart_hook'                   => 'woocommerce_after_cart_table',
			'fc_header'                      => '',
			'fc_enable'                      => 1,
			'fc_restrict_to_terms'           => 1,
			'fc_exclude_out_of_stock'        => 0,
			'fc_cart_enable'                 => 0,
			'fc_cart_limit'                  => 4,
			'fc_cart_target'                 => 0,
			'fc_cart_upper_bound_pct'        => 20,
			'fc_cart_heading'                => '',
		);
	}

	/**
	 * Retrieve the array of plugin settings
	 *
	 * @since 3.5.0
	 *
	 * @return array Settings array
	 */
	public static function get_registered_settings() {
		$settings = array();
		$sections = self::get_settings_sections();

		foreach ( $sections as $section => $value ) {
			$method_name = 'settings_' . $section;
			if ( method_exists( __CLASS__, $method_name ) ) {
				$settings[ $section ] = self::$method_name();
			}
		}

		/**
		 * Filters the settings array
		 *
		 * @since 3.5.0
		 *
		 * @param array $crp_setings Settings array
		 */
		return apply_filters( self::$prefix . '_registered_settings', $settings );
	}

	/**
	 * Append an availability note to a recency field description on unsupported databases.
	 *
	 * @since 4.5.0
	 *
	 * @param string $desc Field description.
	 * @return string Field description, with a note when the boost cannot run.
	 */
	private static function recency_field_desc( string $desc ): string {
		if ( ! Helpers::is_sqlite() ) {
			return $desc;
		}

		return $desc . ' <strong>' . esc_html__( 'Unavailable on SQLite: the date calculation this uses is not supported, so the setting is ignored.', 'contextual-related-posts' ) . '</strong>';
	}

	/**
	 * Retrieve the array of General settings
	 *
	 * @since 3.5.0
	 *
	 * @return array General settings array
	 */
	public static function settings_general() {
		$settings = array(
			'list_general_header'          => array(
				'id'   => 'list_general_header',
				'name' => '<h3>' . esc_html__( 'General settings', 'contextual-related-posts' ) . '</h3>',
				'desc' => esc_html__( 'General settings for the related posts', 'contextual-related-posts' ),
				'type' => 'header',
			),
			'add_to'                       => array(
				'id'      => 'add_to',
				'name'    => esc_html__( 'Automatically add related posts to', 'contextual-related-posts' ),
				/* translators: 1: Code. */
				'desc'    => sprintf( esc_html__( 'If you choose to disable this, please add %1$s to your template file where you want it displayed', 'contextual-related-posts' ), "<code>&lt;?php if ( function_exists( 'echo_crp' ) ) { echo_crp(); } ?&gt;</code>" ),
				'type'    => 'multicheck',
				'default' => 'single,page',
				'options' => array(
					'single'             => esc_html__( 'Posts', 'contextual-related-posts' ),
					'page'               => esc_html__( 'Pages', 'contextual-related-posts' ),
					'home'               => esc_html__( 'Home page', 'contextual-related-posts' ),
					'feed'               => esc_html__( 'Feeds', 'contextual-related-posts' ),
					'category_archives'  => esc_html__( 'Category archives', 'contextual-related-posts' ),
					'tag_archives'       => esc_html__( 'Tag archives', 'contextual-related-posts' ),
					'post_type_archives' => esc_html__( 'Post type archives', 'contextual-related-posts' ),
					'date_archives'      => esc_html__( 'Date archives', 'contextual-related-posts' ),
					'author_archives'    => esc_html__( 'Author archives', 'contextual-related-posts' ),
					'taxonomy_archives'  => esc_html__( 'Custom taxonomy archives', 'contextual-related-posts' ),
				),
			),
			'content_filter_priority'      => array(
				'id'      => 'content_filter_priority',
				'name'    => esc_html__( 'Display location priority', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Select the relative position of the related posts in the post content. A higher number pushes the related posts later in the content. Any number below 10 is not recommended.', 'contextual-related-posts' ),
				'type'    => 'number',
				'default' => '999',
			),
			'insert_after_paragraph'       => array(
				'id'      => 'insert_after_paragraph',
				'name'    => esc_html__( 'Insert after paragraph number', 'contextual-related-posts' ),
				'desc'    => esc_html__( "Enter 0 to display the related posts before the post content, -1 to display this at the end, or a number to insert after a specific paragraph. For negative numbers, the count starts from the end. If the paragraph number exceeds the post's count, they'll appear at the end.", 'contextual-related-posts' ) . '<br /><em>' . esc_html__( 'This ignores any other HTML tags and can get confused by p tags within other tags. Use with caution.', 'contextual-related-posts' ) . '</em>',
				'type'    => 'number',
				'default' => '-1',
				'min'     => '-500',
			),
			'disable_on_mobile'            => array(
				'id'      => 'disable_on_mobile',
				'name'    => esc_html__( 'Disable on mobile devices', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Disable display of related posts on mobile devices. Might not always work with caching plugins.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'disable_on_amp'               => array(
				'id'      => 'disable_on_amp',
				'name'    => esc_html__( 'Disable on AMP pages', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Disable display of related posts on AMP pages.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'bot_protection'               => array(
				'id'      => 'bot_protection',
				'name'    => esc_html__( 'Enable bot protection', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Prevents Contextual Related Posts from running on known bots and crawlers.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
				'pro'     => true,
			),
			'uninstall_settings_header'    => array(
				'id'   => 'uninstall_settings_header',
				'name' => '<h3>' . esc_html__( 'Uninstall settings', 'contextual-related-posts' ) . '</h3>',
				'desc' => esc_html__( 'Settings for uninstalling the plugin', 'contextual-related-posts' ),
				'type' => 'header',
			),
			'uninstall_options'            => array(
				'id'      => 'uninstall_options',
				'name'    => esc_html__( 'Delete options on uninstall', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'If this is checked, all settings related to Contextual Related Posts are removed from the database if you choose to uninstall/delete the plugin.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'uninstall_indices'            => array(
				'id'      => 'uninstall_indices',
				'name'    => esc_html__( 'Delete FULLTEXT indices on uninstall', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'If this is checked, FULLTEXT indices generated by Contextual Related Posts are removed from the database if you choose to uninstall/delete the plugin.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'uninstall_tables'             => array(
				'id'      => 'uninstall_tables',
				'name'    => esc_html__( 'Delete custom tables on uninstall', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'If this is checked, custom tables created by Contextual Related Posts Pro will be deleted when you uninstall/delete the plugin.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'uninstall_indices_deactivate' => array(
				'id'      => 'uninstall_indices_deactivate',
				'name'    => esc_html__( 'Delete FULLTEXT indices on deactivate', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'If this is checked, FULLTEXT indices generated by Contextual Related Posts are removed from the database if you choose to deactivate the plugin.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'misc_general_header'          => array(
				'id'   => 'misc_general_header',
				'name' => '<h3>' . esc_html__( 'Miscellaneous', 'contextual-related-posts' ) . '</h3>',
				'desc' => esc_html__( 'Miscellaneous settings', 'contextual-related-posts' ),
				'type' => 'header',
			),
			'show_metabox'                 => array(
				'id'      => 'show_metabox',
				'name'    => esc_html__( 'Show metabox', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'This will add the Contextual Related Posts metabox on Edit Posts or Add New Posts screens. Also applies to Pages and Custom Post Types.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'show_metabox_admins'          => array(
				'id'      => 'show_metabox_admins',
				'name'    => esc_html__( 'Limit meta box to Admins only', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'If selected, the meta box will be hidden from anyone who is not an Admin. By default, Contributors and above will be able to see the meta box. Applies only if the above option is selected.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'metabox_post_types'           => array(
				'id'      => 'metabox_post_types',
				'name'    => esc_html__( 'Show metabox on these post types', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Select the post types on which the Contextual Related Posts metabox should be displayed. If none are selected, the metabox will be shown on all public post types.', 'contextual-related-posts' ),
				'type'    => 'posttypes',
				'default' => '',
				'pro'     => true,
			),
			'show_credit'                  => array(
				'id'      => 'show_credit',
				'name'    => esc_html__( 'Link to Contextual Related Posts plugin page', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'A no-follow link to the plugin homepage will be added as the last item of the related posts.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
			),
		);

		/**
		 * Filters the General settings array
		 *
		 * @since 2.6.0
		 *
		 * @param array $settings General settings array
		 */
		return apply_filters( self::$prefix . '_settings_general', $settings );
	}

	/**
	 * Retrieve the array of Output settings
	 *
	 * @since 3.5.0
	 *
	 * @return array Output settings array
	 */
	public static function settings_output() {
		$settings = array(
			'title'                 => array(
				'id'      => 'title',
				'name'    => esc_html__( 'Heading of posts', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Displayed before the list of posts as a master heading', 'contextual-related-posts' ),
				'type'    => 'text',
				'default' => '<h2>' . esc_html__( 'Related Posts', 'contextual-related-posts' ) . ':</h2>',
				'size'    => 'large',
			),
			'blank_output'          => array(
				'id'      => 'blank_output',
				'name'    => esc_html__( 'Show when no posts are found', 'contextual-related-posts' ),
				/* translators: 1: Code. */
				'desc'    => '',
				'type'    => 'radio',
				'default' => 'blank',
				'options' => array(
					'blank'       => esc_html__( 'Blank output', 'contextual-related-posts' ),
					'custom_text' => esc_html__( 'Display custom text', 'contextual-related-posts' ),
					'fallback'    => esc_html__( 'Show recent posts of the same post type', 'contextual-related-posts' ),
				),
			),
			'blank_output_text'     => array(
				'id'      => 'blank_output_text',
				'name'    => esc_html__( 'Custom text', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Enter the custom text that will be displayed if the second option is selected above.', 'contextual-related-posts' ),
				'type'    => 'textarea',
				'default' => esc_html__( 'No related posts found', 'contextual-related-posts' ),
			),
			'show_excerpt'          => array(
				'id'      => 'show_excerpt',
				'name'    => esc_html__( 'Show post excerpt', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'If the post does not have an excerpt, the plugin will automatically create one containing the number of words specified in the next option.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'excerpt_length'        => array(
				'id'      => 'excerpt_length',
				'name'    => esc_html__( 'Length of excerpt (in words)', 'contextual-related-posts' ),
				'desc'    => '',
				'type'    => 'number',
				'default' => '10',
				'min'     => '0',
				'size'    => 'small',
			),
			'show_date'             => array(
				'id'      => 'show_date',
				'name'    => esc_html__( 'Show date', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Displays the date of the post. Uses the same date format set in General Options.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'show_author'           => array(
				'id'      => 'show_author',
				'name'    => esc_html__( 'Show author', 'contextual-related-posts' ),
				'desc'    => '',
				'type'    => 'checkbox',
				'default' => false,
			),
			'show_primary_term'     => array(
				'id'      => 'show_primary_term',
				'name'    => esc_html__( 'Show primary category/term', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'This will display the primary category/term. This is usually set via your SEO plugin and will default to the first category/term returned by WordPress', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'title_length'          => array(
				'id'      => 'title_length',
				'name'    => esc_html__( 'Limit post title length (in characters)', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Any title longer than the number of characters set above will be cut and appended with an ellipsis (&hellip;)', 'contextual-related-posts' ),
				'type'    => 'number',
				'default' => '60',
				'min'     => '0',
				'size'    => 'small',
			),
			'link_new_window'       => array(
				'id'      => 'link_new_window',
				'name'    => esc_html__( 'Open links in a new window', 'contextual-related-posts' ),
				'desc'    => '',
				'type'    => 'checkbox',
				'default' => false,
			),
			'link_nofollow'         => array(
				'id'      => 'link_nofollow',
				'name'    => esc_html__( 'Add nofollow to links', 'contextual-related-posts' ),
				'desc'    => '',
				'type'    => 'checkbox',
				'default' => false,
			),
			'track_pixels'          => array(
				'id'      => 'track_pixels',
				'name'    => esc_html__( 'Add tracking parameters to URLs', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Adds tracking parameters to the URLs so you can track when they are clicked in Google Analytics.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
				'pro'     => true,
			),
			'exclude_output_header' => array(
				'id'   => 'exclude_output_header',
				'name' => '<h3>' . esc_html__( 'Exclusion settings', 'contextual-related-posts' ) . '</h3>',
				'desc' => '',
				'type' => 'header',
			),
			'exclude_on_post_ids'   => array(
				'id'      => 'exclude_on_post_ids',
				'name'    => esc_html__( 'Exclude display on these posts', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Comma-separated list of post, page or custom post type IDs. e.g. 188,320,500', 'contextual-related-posts' ),
				'type'    => 'numbercsv',
				'default' => '',
			),
			'exclude_on_post_types' => array(
				'id'      => 'exclude_on_post_types',
				'name'    => esc_html__( 'Exclude display on these post types', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'The related posts will not display on any of the above selected post types.', 'contextual-related-posts' ),
				'type'    => 'posttypes',
				'default' => '',
			),
			'exclude_on_cat_slugs'  => array(
				'id'               => 'exclude_on_cat_slugs',
				'name'             => esc_html__( 'Exclude on Categories', 'contextual-related-posts' ),
				'desc'             => esc_html__( 'The field above has an autocomplete. Start typing in the starting letters, and it will prompt you with options. This field requires a specific format as displayed by the autocomplete.', 'contextual-related-posts' ),
				'type'             => 'csv',
				'default'          => '',
				'size'             => 'large',
				'field_class'      => 'ts_autocomplete',
				'field_attributes' => self::get_taxonomy_search_field_attributes( 'category' ),
			),
			'html_wrapper_header'   => array(
				'id'   => 'html_wrapper_header',
				'name' => '<h3>' . esc_html__( 'HTML to display', 'contextual-related-posts' ) . '</h3>',
				'desc' => '',
				'type' => 'header',
			),
			'before_list'           => array(
				'id'      => 'before_list',
				'name'    => esc_html__( 'Before the list of posts', 'contextual-related-posts' ),
				'desc'    => '',
				'type'    => 'text',
				'default' => '<ul>',
			),
			'after_list'            => array(
				'id'      => 'after_list',
				'name'    => esc_html__( 'After the list of posts', 'contextual-related-posts' ),
				'desc'    => '',
				'type'    => 'text',
				'default' => '</ul>',
			),
			'before_list_item'      => array(
				'id'      => 'before_list_item',
				'name'    => esc_html__( 'Before each list item', 'contextual-related-posts' ),
				'desc'    => '',
				'type'    => 'text',
				'default' => '<li>',
			),
			'after_list_item'       => array(
				'id'      => 'after_list_item',
				'name'    => esc_html__( 'After each list item', 'contextual-related-posts' ),
				'desc'    => '',
				'type'    => 'text',
				'default' => '</li>',
			),
		);

		/**
		 * Filters the Output settings array
		 *
		 * @since 2.5.0
		 *
		 * @param array $settings Output settings array
		 */
		return apply_filters( self::$prefix . '_settings_output', $settings );
	}

	/**
	 * Retrieve the array of List Tuning settings
	 *
	 * @since 3.5.0
	 *
	 * @return array List Tuning settings array
	 */
	public static function settings_list() {
		$settings = array(
			'list_general_header'       => array(
				'id'   => 'list_general_header',
				'name' => '<h3>' . esc_html__( 'General List Settings', 'contextual-related-posts' ) . '</h3>',
				'desc' => esc_html__( 'General settings for the related posts list', 'contextual-related-posts' ),
				'type' => 'header',
			),
			'use_global_settings'       => array(
				'id'      => 'use_global_settings',
				'name'    => esc_html__( 'Use global settings in block', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'If activated, the settings from this page are automatically inserted in the Related Posts block. This also applies to existing blocks which do not have any attributes set if the post is edited.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
				'pro'     => true,
			),
			'limit'                     => array(
				'id'      => 'limit',
				'name'    => esc_html__( 'Number of posts to display', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Maximum number of posts that will be displayed in the list. This option is used if you do not specify the number of posts in the widget or shortcodes', 'contextual-related-posts' ),
				'type'    => 'number',
				'default' => 6,
				'min'     => 1,
			),
			'daily_range'               => array(
				'id'      => 'daily_range',
				'name'    => esc_html__( 'Related posts should be newer than', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'This sets the cut-off period for which posts will be displayed. e.g. setting it to 365 will show related posts from the last year only. Set to 0 to disable limiting posts by date.', 'contextual-related-posts' ),
				'type'    => 'number',
				'default' => 0,
				'min'     => 0,
			),
			'ordering'                  => array(
				'id'      => 'ordering',
				'name'    => esc_html__( 'Order posts', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Select how you want the related posts to be ordered. Selecting "Randomly" will not work with Caching HTML and could also increase the time it takes to execute the query.', 'contextual-related-posts' ),
				'type'    => 'radio',
				'default' => 'relevance',
				'options' => self::get_orderings(),
			),
			'random_order'              => array(
				'id'      => 'random_order',
				'name'    => esc_html__( 'Randomize posts', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Shuffles the selected related posts, similar to choosing "Randomly" in the above option. If you select to order by date in the previous option, then the related posts will first be sorted by date, and the selected ones are shuffled. Does not work if "Cache HTML" output is enabled.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'relevance_header'          => array(
				'id'   => 'relevance_header',
				'name' => '<h3>' . esc_html__( 'Relevance Matching', 'contextual-related-posts' ) . '</h3>',
				'desc' => esc_html__( 'Settings for content matching and relevance scoring', 'contextual-related-posts' ),
				'type' => 'header',
			),
			'match_content'             => array(
				'id'      => 'match_content',
				'name'    => esc_html__( 'Related posts based on title and content', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'If unchecked, only the post titles are used. Each site is different, so toggle this option to see which setting gives you better quality related posts. Sometimes, fewer words will provide more relevant results.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'relevance_threshold'       => array(
				'id'       => 'relevance_threshold',
				'name'     => __( 'Minimum relevance (% of best match)', 'contextual-related-posts' ),
				'desc'     => __( 'Keep a candidate only if its score is at least this percentage of the strongest match for the current post. This is calculated separately for each post; multiple candidates can pass. 0 disables the filter.', 'contextual-related-posts' ),
				'type'     => 'number',
				'default'  => 0,
				'min'      => 0,
				'max'      => 100,
				'step'     => 1,
				'size'     => 'small',
				'disabled' => Helpers::is_sqlite(),
			),
			'weight_title'              => array(
				'id'      => 'weight_title',
				'name'    => __( 'Weight for post title', 'contextual-related-posts' ),
				'desc'    => __( 'The weight to give to the post title when calculating the relevance of the post.', 'contextual-related-posts' ),
				'type'    => 'number',
				'default' => 10,
				'min'     => 0,
				'size'    => 'small',
				'pro'     => true,
			),
			'weight_content'            => array(
				'id'      => 'weight_content',
				'name'    => __( 'Weight for post content', 'contextual-related-posts' ),
				'desc'    => __( 'The weight to give to the post content when calculating the relevance of the post. This may make the query take longer to process.', 'contextual-related-posts' ),
				'type'    => 'number',
				'default' => 0,
				'min'     => 0,
				'size'    => 'small',
				'pro'     => true,
			),
			'weight_excerpt'            => array(
				'id'      => 'weight_excerpt',
				'name'    => __( 'Weight for post excerpt', 'contextual-related-posts' ),
				'desc'    => __( 'The weight to give to the post excerpt when calculating the relevance of the post.', 'contextual-related-posts' ),
				'type'    => 'number',
				'default' => 0,
				'min'     => 0,
				'size'    => 'small',
				'pro'     => true,
			),
			'weight_taxonomy_category'  => array(
				'id'      => 'weight_taxonomy_category',
				'name'    => __( 'Weight for categories', 'contextual-related-posts' ),
				'desc'    => __( 'Weight to give category matches when calculating relevance.', 'contextual-related-posts' ),
				'type'    => 'number',
				'default' => 0,
				'min'     => 0,
				'size'    => 'small',
				'pro'     => true,
			),
			'weight_taxonomy_post_tag'  => array(
				'id'      => 'weight_taxonomy_post_tag',
				'name'    => __( 'Weight for tags', 'contextual-related-posts' ),
				'desc'    => __( 'Weight to give tag matches when calculating relevance.', 'contextual-related-posts' ),
				'type'    => 'number',
				'default' => 0,
				'min'     => 0,
				'size'    => 'small',
				'pro'     => true,
			),
			'weight_taxonomy_default'   => array(
				'id'      => 'weight_taxonomy_default',
				'name'    => __( 'Default taxonomy weight', 'contextual-related-posts' ),
				'desc'    => __( 'Weight to give other taxonomy matches when calculating relevance.', 'contextual-related-posts' ),
				'type'    => 'number',
				'default' => 0,
				'min'     => 0,
				'size'    => 'small',
				'pro'     => true,
			),
			'weight_primary_term_boost' => array(
				'id'      => 'weight_primary_term_boost',
				'name'    => __( 'Primary term boost', 'contextual-related-posts' ),
				'desc'    => __( 'Additional weight multiplier for primary terms. This is usually set using your SEO plugin and will default to the first category/term returned by WordPress. CRP supports Yoast, Rank Math SEO, The SEO Framework and SEOExpress plugins that allow you to set a primary category.', 'contextual-related-posts' ),
				'type'    => 'number',
				'default' => 0,
				'min'     => 0,
				'size'    => 'small',
				'pro'     => true,
			),
			'weight_recency'            => array(
				'id'       => 'weight_recency',
				'name'     => __( 'Recency boost (%)', 'contextual-related-posts' ),
				'desc'     => self::recency_field_desc( __( 'Blend post age into the ranking. 0 ranks purely by relevance. Raise it to favor fresher content: at a high enough boost a newer post with lower relevance will outrank an older, more relevant one. A strongly relevant old post can still outrank a weakly relevant new one, so raise the boost to favor freshness and raise the half-life below to keep older posts competitive for longer.', 'contextual-related-posts' ) ),
				'type'     => 'number',
				'default'  => 0,
				'min'      => 0,
				'max'      => 200,
				'size'     => 'small',
				'pro'      => true,
				'disabled' => Helpers::is_sqlite(),
			),
			'recency_halflife'          => array(
				'id'       => 'recency_halflife',
				'name'     => __( 'Recency half-life (days)', 'contextual-related-posts' ),
				'desc'     => self::recency_field_desc( __( 'Post age at which half of the recency boost has decayed. Larger values keep older posts competitive for longer. Minimum 1 day. Values below 7 days recalculate hourly instead of daily.', 'contextual-related-posts' ) ),
				'type'     => 'number',
				'default'  => 180,
				'min'      => 1,
				'max'      => 36500,
				'size'     => 'small',
				'pro'      => true,
				'disabled' => Helpers::is_sqlite(),
			),
			'use_precomputed_tax_score' => array(
				'id'      => 'use_precomputed_tax_score',
				'name'    => __( 'Use precomputed taxonomy score', 'contextual-related-posts' ),
				'desc'    => __( 'Enable the use of the precomputed taxonomy score for relevance calculation. This can improve performance, but will ignore the above weights for taxonomies when running live queries. This only works if you have ECSI enabled in the Performance tab.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
				'pro'     => true,
			),
			'match_content_words'       => array(
				'id'      => 'match_content_words',
				'name'    => esc_html__( 'Limit the content to be compared', 'contextual-related-posts' ),
				/* translators: 1: Number. */
				'desc'    => sprintf( esc_html__( 'This sets the maximum words of the post content that will be matched. Set to 0 for no limit. Max value: %1$s.', 'contextual-related-posts' ), CRP_MAX_WORDS ),
				'type'    => 'number',
				'default' => 0,
				'min'     => 0,
				'max'     => CRP_MAX_WORDS,
			),
			'post_filter_header'        => array(
				'id'   => 'post_filter_header',
				'name' => '<h3>' . esc_html__( 'Post Selection Criteria', 'contextual-related-posts' ) . '</h3>',
				'desc' => esc_html__( 'Settings for controlling which posts to include', 'contextual-related-posts' ),
				'type' => 'header',
			),
			'post_types'                => array(
				'id'      => 'post_types',
				'name'    => esc_html__( 'Post types to include', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'At least one option should be selected above. Select which post types you want to include in the list of posts. This field can be overridden using a comma-separated list of post types when using the manual display.', 'contextual-related-posts' ),
				'type'    => 'posttypes',
				'default' => 'post,page',
			),
			'cornerstone_post_ids'      => array(
				'id'      => 'cornerstone_post_ids',
				'name'    => esc_html__( 'Cornerstone IDs', 'contextual-related-posts' ),
				'desc'    => sprintf(
							/* translators: 1: Opening anchor tag, 2: Closing anchor tag */
					esc_html__( 'Comma-separated list of post/page or custom post type IDs to be used as cornerstone posts. Posts with these IDs will be randomly selected and then included in the list of related posts. Roughly 20%% of the related posts will be chosen from this list. Learn more about %1$sCornerstone Posts%2$s.', 'contextual-related-posts' ),
					'<a href="https://webberzone.com/support/knowledgebase/cornerstone-posts-in-contextual-related-posts/" target="_blank">',
					'</a>'
				),
				'type'    => 'numbercsv',
				'default' => '',
				'pro'     => true,
			),
			'same_post_type'            => array(
				'id'      => 'same_post_type',
				'name'    => esc_html__( 'Limit to the same post type', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'If checked, the related posts will only be selected from the same post type as the current post.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'same_author'               => array(
				'id'      => 'same_author',
				'name'    => esc_html__( 'Limit to the same author', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'If checked, the related posts will only be selected from the same author as the current post.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'taxonomy_header'           => array(
				'id'   => 'taxonomy_header',
				'name' => '<h3>' . esc_html__( 'Taxonomy & Term Filtering', 'contextual-related-posts' ) . '</h3>',
				'desc' => esc_html__( 'Settings for controlling taxonomy and term relationships', 'contextual-related-posts' ),
				'type' => 'header',
			),
			'primary_term'              => array(
				'id'      => 'primary_term',
				'name'    => esc_html__( 'Limit to the same primary term', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'If enabled, then it will only select posts from the primary category/term. This is usually set via your SEO plugin and will default to the first category/term returned by WordPress', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'same_taxes'                => array(
				'id'      => 'same_taxes',
				'name'    => esc_html__( 'Only from the same', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Limit the related posts only to the categories, tags, and/or taxonomies of the current post.', 'contextual-related-posts' ),
				'type'    => 'taxonomies',
				'default' => '',
			),
			'match_all'                 => array(
				'id'      => 'match_all',
				'name'    => esc_html__( 'Match all taxonomies', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'If enabled, then it will only select posts that match all the above selected taxonomies. This can result in no related posts being found.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'no_of_common_terms'        => array(
				'id'      => 'no_of_common_terms',
				'name'    => esc_html__( 'Number of common terms', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Enter the minimum number of common terms that have to be matched before a post is considered related.', 'contextual-related-posts' ),
				'type'    => 'number',
				'default' => 1,
				'min'     => 1,
			),
			'related_meta_keys'         => array(
				'id'               => 'related_meta_keys',
				'name'             => esc_html__( 'Related Meta Keys', 'contextual-related-posts' ),
				'desc'             => esc_html__( 'Enter a comma-separated list of meta keys. Posts that match the exact value of the meta key are displayed before the other related posts.', 'contextual-related-posts' ),
				'type'             => 'csv',
				'default'          => '',
				'size'             => 'large',
				'field_class'      => 'ts_autocomplete',
				'field_attributes' => self::get_meta_keys_search_field_attributes(
					array(
						'create'       => true,
						'createOnBlur' => true,
					)
				),
			),
			'exclusion_header'          => array(
				'id'   => 'exclusion_header',
				'name' => '<h3>' . esc_html__( 'Exclusion Rules', 'contextual-related-posts' ) . '</h3>',
				'desc' => esc_html__( 'Settings for excluding posts and terms', 'contextual-related-posts' ),
				'type' => 'header',
			),
			'exclude_post_ids'          => array(
				'id'      => 'exclude_post_ids',
				'name'    => esc_html__( 'Post/page IDs to exclude', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Comma-separated list of post or page IDs to exclude from the list. e.g. 188,320,500', 'contextual-related-posts' ),
				'type'    => 'numbercsv',
				'default' => '',
			),
			'exclude_cat_slugs'         => array(
				'id'               => 'exclude_cat_slugs',
				'name'             => esc_html__( 'Exclude Categories', 'contextual-related-posts' ),
				'desc'             => esc_html__( 'The field above has an autocomplete. Start typing in the starting letters, and it will prompt you with options. This field requires a specific format as displayed by the autocomplete.', 'contextual-related-posts' ),
				'type'             => 'csv',
				'default'          => '',
				'size'             => 'large',
				'field_class'      => 'ts_autocomplete',
				'field_attributes' => self::get_taxonomy_search_field_attributes( 'category' ),
			),
			'advanced_header'           => array(
				'id'   => 'advanced_header',
				'name' => '<h3>' . esc_html__( 'Advanced Options', 'contextual-related-posts' ) . '</h3>',
				'desc' => esc_html__( 'Advanced settings for contextual matching', 'contextual-related-posts' ),
				'type' => 'header',
			),
			'disable_contextual'        => array(
				'id'      => 'disable_contextual',
				'name'    => esc_html__( 'Disable contextual matching', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'This will disable the content matching described above. You can choose to fall back to just the first X posts from the selected categories mentioned below.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'disable_contextual_cpt'    => array(
				'id'          => 'disable_contextual_cpt',
				'name'        => esc_html__( 'Disable contextual matching ONLY for custom post types', 'contextual-related-posts' ),
				'desc'        => esc_html__( "Checking this option will disable contextual matching only for custom post types. For WordPress' built-in post types, the plugin will continue as per your settings above. If you enable this option, ensure that you select either Manual related posts or Randomize posts above to achieve meaningful results.", 'contextual-related-posts' ),
				'type'        => 'checkbox',
				'default'     => false,
				'field_class' => 'crp_admin_cascading',
			),
			'include_words'             => array(
				'id'      => 'include_words',
				'name'    => esc_html__( 'Also match posts that contain these words', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'If entered, posts containing any of these words are matched in addition to the contextual matches, and are ranked higher. Separate words with commas and no spaces. e.g. samsung,apple,nokia', 'contextual-related-posts' ),
				'type'    => 'csv',
				'default' => '',
			),
			'exclude_words'             => array(
				'id'      => 'exclude_words',
				'name'    => esc_html__( 'Exclude posts that contain these words', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'If entered, the related posts will exclude posts that contain any of the specified terms. Separate terms with commas. Terms may contain spaces. e.g. apple,black friday,coding', 'contextual-related-posts' ),
				'type'    => 'csv',
				'default' => '',
			),
		);

		$settings['frequency_keywords']      = array(
			'id'      => 'frequency_keywords',
			'name'    => esc_html__( 'Frequency-ranked keywords', 'contextual-related-posts' ),
			'desc'    => esc_html__( 'Use the most frequent terms instead of the opening words. Disabled by default.', 'contextual-related-posts' ),
			'type'    => 'checkbox',
			'default' => 0,
			'pro'     => false,
		);
		$settings['keyword_count']           = array(
			'id'      => 'keyword_count',
			'name'    => esc_html__( 'Keyword count', 'contextual-related-posts' ),
			'desc'    => esc_html__( 'Number of frequent terms per field, between 1 and 100.', 'contextual-related-posts' ),
			'min'     => 1,
			'max'     => 100,
			'type'    => 'number',
			'default' => 20,
			'pro'     => true,
		);
		$settings['keyword_stopwords']       = array(
			'id'      => 'keyword_stopwords',
			'name'    => esc_html__( 'Additional stopwords', 'contextual-related-posts' ),
			'desc'    => esc_html__( 'One word per line. These words are removed from automatic matching.', 'contextual-related-posts' ),
			'type'    => 'textarea',
			'default' => '',
			'pro'     => true,
		);
		$settings['keyword_keepwords']       = array(
			'id'      => 'keyword_keepwords',
			'name'    => esc_html__( 'Keep default stopwords', 'contextual-related-posts' ),
			'desc'    => esc_html__( 'One word per line. Restore words removed by the default stopword list.', 'contextual-related-posts' ),
			'type'    => 'textarea',
			'default' => '',
			'pro'     => true,
		);
		$settings['exclude_phrases']         = array(
			'id'      => 'exclude_phrases',
			'name'    => esc_html__( 'Exclude phrases from matching', 'contextual-related-posts' ),
			'desc'    => esc_html__( 'One phrase per line. Removes complete phrases from the source text before keyword extraction. Explicit Keyword overrides take priority.', 'contextual-related-posts' ),
			'type'    => 'textarea',
			'default' => '',
			'pro'     => true,
		);
		$settings['archive_recommendations'] = array(
			'id'      => 'archive_recommendations',
			'name'    => esc_html__( 'Taxonomy archive recommendations', 'contextual-related-posts' ),
			'desc'    => esc_html__( 'Show a related-posts list after the main archive loop, ranked using the current public taxonomy term name. Select archive locations under General settings.', 'contextual-related-posts' ),
			'type'    => 'checkbox',
			'default' => 0,
			'pro'     => true,
		);

		/**
		 * Filters the List Tuning settings array.
		 *
		 * @since 2.6.0
		 *
		 * @param array $settings List Tuning settings array.
		 */
		return apply_filters( self::$prefix . '_settings_list', $settings );
	}

	/**
	 * Retrieve the array of Thumbnail settings
	 *
	 * @since 3.5.0
	 *
	 * @return array Thumbnail settings array
	 */
	public static function settings_thumbnail() {
		$settings = array(
			'post_thumb_op'      => array(
				'id'      => 'post_thumb_op',
				'name'    => esc_html__( 'Location of the post thumbnail', 'contextual-related-posts' ),
				'desc'    => '',
				'type'    => 'radio',
				'default' => 'inline',
				'options' => array(
					'inline'      => esc_html__( 'Display thumbnails inline with posts, before the title', 'contextual-related-posts' ),
					'after'       => esc_html__( 'Display thumbnails inline with posts, after the title', 'contextual-related-posts' ),
					'thumbs_only' => esc_html__( 'Display only thumbnails, no text', 'contextual-related-posts' ),
					'text_only'   => esc_html__( 'Do not display thumbnails, only text', 'contextual-related-posts' ),
				),
			),
			'thumb_size'         => array(
				'id'      => 'thumb_size',
				'name'    => esc_html__( 'Thumbnail size', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Select from existing image sizes or create a custom size. If using a custom size, enter the width, height, and crop settings below. For best results, use a cropped image. Changing the width or height will not automatically resize existing images; you will need to regenerate them using a plugin or WP CLI: wp media regenerate.', 'contextual-related-posts' ),
				'type'    => 'thumbsizes',
				'default' => 'crp_thumbnail',
				'options' => \WebberZone\Contextual_Related_Posts\Frontend\Media_Handler::get_all_image_sizes(),
			),
			'thumb_width'        => array(
				'id'      => 'thumb_width',
				'name'    => esc_html__( 'Thumbnail width', 'contextual-related-posts' ),
				'desc'    => '',
				'type'    => 'number',
				'default' => '150',
				'min'     => '0',
				'size'    => 'small',
			),
			'thumb_height'       => array(
				'id'      => 'thumb_height',
				'name'    => esc_html__( 'Thumbnail height', 'contextual-related-posts' ),
				'desc'    => '',
				'type'    => 'number',
				'default' => '150',
				'min'     => '0',
				'size'    => 'small',
			),
			'thumb_crop'         => array(
				'id'      => 'thumb_crop',
				'name'    => esc_html__( 'Hard crop thumbnails', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Check this box to hard crop the thumbnails. i.e. force the width and height above vs. maintaining proportions.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'thumb_create_sizes' => array(
				'id'      => 'thumb_create_sizes',
				'name'    => esc_html__( 'Generate thumbnail sizes', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'If enabled and a custom size is selected above, the plugin will register the image size with WordPress to create new thumbnails. Does not update old images.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'thumb_html'         => array(
				'id'      => 'thumb_html',
				'name'    => esc_html__( 'Thumbnail size attributes', 'contextual-related-posts' ),
				'desc'    => '',
				'type'    => 'radio',
				'default' => 'html',
				'options' => array(
					/* translators: %s: Code. */
					'css'  => sprintf( esc_html__( 'Use CSS to set the width and height: e.g. %s', 'contextual-related-posts' ), '<code>style="max-width:250px;max-height:250px"</code>' ),
					/* translators: %s: Code. */
					'html' => sprintf( esc_html__( 'Use HTML attributes to set the width and height: e.g. %s', 'contextual-related-posts' ), '<code>width="250" height="250"</code>' ),
					'none' => esc_html__( 'No width or height set. You will need to use external styles to force any width or height of your choice.', 'contextual-related-posts' ),
				),
			),
			'thumb_meta'         => array(
				'id'      => 'thumb_meta',
				'name'    => esc_html__( 'Thumbnail meta field name', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'The value of this field should contain the URL of the image and can be set in the metabox in the Edit Post screen', 'contextual-related-posts' ),
				'type'    => 'text',
				'default' => 'post-image',
			),
			'acf_field'          => array(
				'id'      => 'acf_field',
				'name'    => esc_html__( 'ACF field name', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Name of an Advanced Custom Fields (ACF) Image or Text field to use as the thumbnail source. Supports Image Array, Image ID, Image URL, and Text field return formats. Checked after the meta field above.', 'contextual-related-posts' ),
				'type'    => 'text',
				'default' => '',
				'pro'     => true,
			),
			'scan_images'        => array(
				'id'      => 'scan_images',
				'name'    => esc_html__( 'Get the first image', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'The plugin will fetch the first image in the post content if this is enabled. This can slow down the loading of your page if the first image in the followed posts is large in file-size.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'thumb_default_show' => array(
				'id'      => 'thumb_default_show',
				'name'    => esc_html__( 'Use default thumbnail?', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'If checked, when no thumbnail is found, show a default one from the URL below. If not checked and no thumbnail is found, no image will be shown.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'thumb_default'      => array(
				'id'      => 'thumb_default',
				'name'    => esc_html__( 'Default thumbnail', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Enter the full URL of the image that you wish to display if no thumbnail is found. This image will be displayed below.', 'contextual-related-posts' ),
				'type'    => 'file',
				'default' => WZ_CRP_PLUGIN_URL . 'default.png',
				'size'    => 'large',
			),
		);

		/**
		 * Filters the Thumbnail settings array
		 *
		 * @since 2.6.0
		 *
		 * @param array $settings Thumbnail settings array
		 */
		return apply_filters( self::$prefix . '_settings_thumbnail', $settings );
	}

	/**
	 * Retrieve the array of Styles settings
	 *
	 * @since 3.5.0
	 *
	 * @return array Styles settings array
	 */
	public static function settings_styles() {
		$settings = array(
			'crp_styles' => array(
				'id'      => 'crp_styles',
				'name'    => esc_html__( 'Related Posts style', 'contextual-related-posts' ),
				'desc'    => '',
				'type'    => 'select',
				'default' => 'rounded_thumbs',
				'options' => wp_list_pluck( self::get_styles(), 'name', 'id' ),
			),
			'custom_css' => array(
				'id'          => 'custom_css',
				'name'        => esc_html__( 'Custom CSS', 'contextual-related-posts' ),
				/* translators: 1: Opening a tag, 2: Closing a tag, 3: Opening code tage, 4. Closing code tag. */
				'desc'        => sprintf( esc_html__( 'Do not include %3$sstyle%4$s tags. Check out the %1$sFAQ%2$s for available CSS classes to style.', 'contextual-related-posts' ), '<a href="' . esc_url( 'http://wordpress.org/plugins/contextual-related-posts/faq/' ) . '" target="_blank">', '</a>', '<code>', '</code>' ),
				'type'        => 'css',
				'default'     => '',
				'field_class' => 'codemirror_css',
			),
		);

		/**
		 * Filters the Styles settings array
		 *
		 * @since 2.6.0
		 *
		 * @param array $settings Styles settings array
		 */
		return apply_filters( self::$prefix . '_settings_styles', $settings );
	}

	/**
	 * Retrieve the array of Feed settings
	 *
	 * @since 3.5.0
	 *
	 * @return array Feed settings array
	 */
	public static function settings_feed() {
		$settings = array(
			'feed_options_desc'  => array(
				'id'   => 'feed_options_desc',
				'name' => '<strong>' . esc_html__( 'About this tab', 'contextual-related-posts' ) . '</strong>',
				'desc' => esc_html__( 'Below options override the related posts settings for your blog feed. These only apply if you have selected to add related posts to Feeds in the General Options tab. It is recommended to not display thumbnails as there is no easy way to style the related posts in the feed.', 'contextual-related-posts' ),
				'type' => 'descriptive_text',
			),
			'limit_feed'         => array(
				'id'      => 'limit_feed',
				'name'    => esc_html__( 'Number of posts to display', 'contextual-related-posts' ),
				'desc'    => '',
				'type'    => 'number',
				'default' => '5',
				'min'     => '0',
				'size'    => 'small',
			),
			'show_excerpt_feed'  => array(
				'id'      => 'show_excerpt_feed',
				'name'    => esc_html__( 'Show post excerpt', 'contextual-related-posts' ),
				'desc'    => '',
				'type'    => 'checkbox',
				'default' => false,
			),
			'post_thumb_op_feed' => array(
				'id'      => 'post_thumb_op_feed',
				'name'    => esc_html__( 'Location of the post thumbnail', 'contextual-related-posts' ),
				'desc'    => '',
				'type'    => 'radio',
				'default' => 'text_only',
				'options' => array(
					'inline'      => esc_html__( 'Display thumbnails inline with posts, before title', 'contextual-related-posts' ),
					'after'       => esc_html__( 'Display thumbnails inline with posts, after title', 'contextual-related-posts' ),
					'thumbs_only' => esc_html__( 'Display only thumbnails, no text', 'contextual-related-posts' ),
					'text_only'   => esc_html__( 'Do not display thumbnails, only text', 'contextual-related-posts' ),
				),
			),
			'thumb_width_feed'   => array(
				'id'      => 'thumb_width_feed',
				'name'    => esc_html__( 'Thumbnail width', 'contextual-related-posts' ),
				'desc'    => '',
				'type'    => 'number',
				'default' => '250',
				'min'     => '0',
				'size'    => 'small',
			),
			'thumb_height_feed'  => array(
				'id'      => 'thumb_height_feed',
				'name'    => esc_html__( 'Thumbnail height', 'contextual-related-posts' ),
				'desc'    => '',
				'type'    => 'number',
				'default' => '250',
				'min'     => '0',
				'size'    => 'small',
			),
		);

		/**
		 * Filters the Feed settings array
		 *
		 * @since 2.6.0
		 *
		 * @param array $settings Feed settings array
		 */
		return apply_filters( self::$prefix . '_settings_feed', $settings );
	}

	/**
	 * Retrieve the array of Features settings.
	 *
	 * All features are enabled by default. Disabling a feature stops its
	 * classes from being loaded on any request.
	 *
	 * @since 4.4.1
	 *
	 * @return array Features settings array.
	 */
	public static function settings_features() {
		$settings = array(
			'features_header'                => array(
				'id'   => 'features_header',
				'name' => '<h3>' . esc_html__( 'Features', 'contextual-related-posts' ) . '</h3>',
				'desc' => esc_html__( 'Turn off any features you do not use and Contextual Related Posts will not load their code. All features are enabled by default. Disabled blocks are unavailable in the editor and render empty on the front end.', 'contextual-related-posts' ),
				'type' => 'header',
			),
			'features_api_header'            => array(
				'id'   => 'features_api_header',
				'name' => '<h3>' . esc_html__( 'API integrations', 'contextual-related-posts' ) . '</h3>',
				'desc' => esc_html__( 'Control the Contextual Related Posts REST API endpoints and WordPress Abilities API integration.', 'contextual-related-posts' ),
				'type' => 'header',
			),
			'enable_rest_api'                => array(
				'id'      => 'enable_rest_api',
				'name'    => esc_html__( 'REST API endpoints', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Registers the contextual-related-posts/v1 endpoints used by integrations and lazy loading. Keep enabled if your blocks, integrations, or lazy loading depend on these endpoints.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => 1,
			),
			'enable_abilities_api'           => array(
				'id'      => 'enable_abilities_api',
				'name'    => esc_html__( 'WordPress Abilities API', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Registers Contextual Related Posts abilities with WordPress when the Abilities API is available.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => 1,
			),
			'features_display_header'        => array(
				'id'   => 'features_display_header',
				'name' => '<h3>' . esc_html__( 'Content and display', 'contextual-related-posts' ) . '</h3>',
				'desc' => esc_html__( 'Control the blocks, widget, and page builder integrations registered by Contextual Related Posts.', 'contextual-related-posts' ),
				'type' => 'header',
			),
			'enable_blocks'                  => array(
				'id'      => 'enable_blocks',
				'name'    => esc_html__( 'Related Posts block', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Registers the Related Posts block for the block editor.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => 1,
			),
			'enable_legacy_widgets'          => array(
				'id'      => 'enable_legacy_widgets',
				'name'    => esc_html__( 'Legacy widget', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Registers the classic Related Posts widget. Disable this if you use blocks or shortcodes instead.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => 1,
			),
			'enable_advanced_block'          => array(
				'id'      => 'enable_advanced_block',
				'name'    => esc_html__( 'Related Posts Advanced block', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Registers the standalone Advanced block, editor preview and related posts patterns.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'enable_query_block'             => array(
				'id'      => 'enable_query_block',
				'name'    => esc_html__( 'Query Loop block', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Registers the Contextual Related Posts Query Loop variation and its block patterns.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'enable_featured_image_block'    => array(
				'id'      => 'enable_featured_image_block',
				'name'    => esc_html__( 'Featured Image block', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Extends the core Featured Image block with Contextual Related Posts image fallbacks.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'enable_related_posts_pro_block' => array(
				'id'      => 'enable_related_posts_pro_block',
				'name'    => esc_html__( 'Related Posts Pro block', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Registers the Related Posts Pro block for the block editor.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'enable_page_builders'           => array(
				'id'      => 'enable_page_builders',
				'name'    => esc_html__( 'Page builder integrations', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Registers the Related Posts elements for Elementor, Bricks Builder, and WPBakery Page Builder.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'features_optimization_header'   => array(
				'id'   => 'features_optimization_header',
				'name' => '<h3>' . esc_html__( 'Optimization and feeds', 'contextual-related-posts' ) . '</h3>',
				'desc' => esc_html__( 'Control feed output and optional performance modules.', 'contextual-related-posts' ),
				'type' => 'header',
			),
			'enable_feed'                    => array(
				'id'      => 'enable_feed',
				'name'    => esc_html__( 'Related posts in feeds', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Adds related posts to feeds when feeds are selected in the General settings tab.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => 1,
			),
			'enable_bot_protection'          => array(
				'id'      => 'enable_bot_protection',
				'name'    => esc_html__( 'Bot protection module', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Loads the bot detection module. Enable Bot Protection on the General settings tab to use it.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'enable_lazy_load'               => array(
				'id'      => 'enable_lazy_load',
				'name'    => esc_html__( 'Lazy load module', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Loads the lazy loading module. Enable Lazy Load Related Posts on the Performance tab to use it.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'features_integration_header'    => array(
				'id'   => 'features_integration_header',
				'name' => '<h3>' . esc_html__( 'Integrations and storage', 'contextual-related-posts' ) . '</h3>',
				'desc' => esc_html__( 'Control optional storage, WooCommerce and FluentCart integrations.', 'contextual-related-posts' ),
				'type' => 'header',
			),
			'enable_custom_tables'           => array(
				'id'      => 'enable_custom_tables',
				'name'    => esc_html__( 'Custom tables module', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Loads Efficient Content Storage and Indexing (ECSI) and its related tools. Enable Use Custom Tables on the Performance tab to use it.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'enable_woocommerce'             => array(
				'id'      => 'enable_woocommerce',
				'name'    => esc_html__( 'WooCommerce integration', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Loads related products and cart-related products integration when WooCommerce is active.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
			'enable_fluentcart'              => array(
				'id'      => 'enable_fluentcart',
				'name'    => esc_html__( 'FluentCart integration', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Loads related products and cart recommendations when FluentCart is active.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => 1,
				'pro'     => true,
			),
		);

		/**
		 * Filters the Features settings array.
		 *
		 * @since 4.4.1
		 *
		 * @param array $settings Features settings array.
		 */
		return apply_filters( self::$prefix . '_settings_features', $settings );
	}

	/**
	 * Retrieve the array of WooCommerce settings
	 *
	 * @since 4.2.0
	 *
	 * @return array WooCommerce settings array
	 */
	public static function settings_woocommerce() {
		$settings = array(
			'wc_header'               => array(
				'id'   => 'wc_header',
				'name' => '<h3>' . esc_html__( 'WooCommerce Integration', 'contextual-related-posts' ) . '</h3>',
				'desc' => sprintf(
				/* translators: 1: Opening a tag, 2: Closing a tag */
					esc_html__( 'Settings for WooCommerce product indexing and related products. This feature requires ECSI to be enabled under the %1$sPerformance%2$s tab and the custom tables to be created via the Tools page.', 'contextual-related-posts' ),
					'<strong>',
					'</strong>'
				),
				'type' => 'header',
			),
			'wc_enable'               => array(
				'id'      => 'wc_enable',
				'name'    => esc_html__( 'Enable WooCommerce integration', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Enable enhanced indexing for WooCommerce products. This indexes product descriptions, attributes, SKUs, and taxonomies for better related product matching.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'wc_indexing_header'      => array(
				'id'   => 'wc_indexing_header',
				'name' => '<h3>' . esc_html__( 'Product Indexing', 'contextual-related-posts' ) . '</h3>',
				'desc' => esc_html__( 'Control what product data is indexed', 'contextual-related-posts' ),
				'type' => 'header',
			),
			'wc_index_sku'            => array(
				'id'      => 'wc_index_sku',
				'name'    => esc_html__( 'Index product SKU', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Include product SKU in searchable content for improved recall.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'wc_index_attributes'     => array(
				'id'      => 'wc_index_attributes',
				'name'    => esc_html__( 'Index product attributes', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Include product attributes (color, size, etc.) in searchable content.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'wc_index_purchase_note'  => array(
				'id'      => 'wc_index_purchase_note',
				'name'    => esc_html__( 'Index purchase note', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Include the WooCommerce purchase note in searchable content.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
				'pro'     => true,
			),
			'wc_display_header'       => array(
				'id'   => 'wc_display_header',
				'name' => '<h3>' . esc_html__( 'Display Settings', 'contextual-related-posts' ) . '</h3>',
				'desc' => esc_html__( 'Control how related products are displayed', 'contextual-related-posts' ),
				'type' => 'header',
			),
			'wc_display_mode'         => array(
				'id'      => 'wc_display_mode',
				'name'    => esc_html__( 'Related products display mode', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Choose whether CRP should replace WooCommerce\'s native related products section or display in addition to it.', 'contextual-related-posts' ),
				'type'    => 'radio',
				'default' => 'replace',
				'options' => array(
					'replace' => esc_html__( 'Replace (disable WooCommerce related products and use CRP instead)', 'contextual-related-posts' ),
					'coexist' => esc_html__( 'Coexist (keep WooCommerce related products and also display CRP)', 'contextual-related-posts' ),
				),
			),
			'wc_limit'                => array(
				'id'      => 'wc_limit',
				'name'    => esc_html__( 'Number of related products to display', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Maximum number of products to display in the related products section.', 'contextual-related-posts' ),
				'type'    => 'number',
				'default' => 4,
				'min'     => 0,
				'size'    => 'small',
				'pro'     => true,
			),
			'wc_related_heading'      => array(
				'id'      => 'wc_related_heading',
				'name'    => esc_html__( 'Related products heading', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Heading text displayed above the related products list. Leave empty to hide the heading.', 'contextual-related-posts' ),
				'type'    => 'text',
				'default' => esc_html__( 'Related products', 'contextual-related-posts' ),
				'size'    => 'regular',
				'pro'     => true,
			),
			'wc_output_header'        => array(
				'id'   => 'wc_output_header',
				'name' => '<h3>' . esc_html__( 'Output Customization', 'contextual-related-posts' ) . '</h3>',
				'desc' => esc_html__( 'Control what is displayed in the related products list.', 'contextual-related-posts' ),
				'type' => 'header',
			),
			'wc_show_thumbnail'       => array(
				'id'      => 'wc_show_thumbnail',
				'name'    => esc_html__( 'Show product thumbnail', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Display product thumbnail in the related products list.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => true,
				'pro'     => true,
			),
			'wc_show_sale_flash'      => array(
				'id'      => 'wc_show_sale_flash',
				'name'    => esc_html__( 'Show sale badge', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Display the WooCommerce sale badge (e.g. “Sale!”) in the related products list.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => true,
				'pro'     => true,
			),
			'wc_show_price'           => array(
				'id'      => 'wc_show_price',
				'name'    => esc_html__( 'Show product price', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Display product price in related posts list for WooCommerce products.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => true,
				'pro'     => true,
			),
			'wc_show_rating'          => array(
				'id'      => 'wc_show_rating',
				'name'    => esc_html__( 'Show product rating', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Display product rating in related posts list for WooCommerce products.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => true,
				'pro'     => true,
			),
			'wc_show_add_to_cart'     => array(
				'id'      => 'wc_show_add_to_cart',
				'name'    => esc_html__( 'Show add to cart button', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Display the add to cart button in the related products list.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => true,
				'pro'     => true,
			),
			'wc_filter_header'        => array(
				'id'   => 'wc_filter_header',
				'name' => '<h3>' . esc_html__( 'Product Filtering', 'contextual-related-posts' ) . '</h3>',
				'desc' => esc_html__( 'Control which products appear in related products', 'contextual-related-posts' ),
				'type' => 'header',
			),
			'wc_exclude_hidden'       => array(
				'id'      => 'wc_exclude_hidden',
				'name'    => esc_html__( 'Exclude hidden products', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Do not show products excluded from catalog or search (product visibility).', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => true,
				'pro'     => true,
			),
			'wc_exclude_out_of_stock' => array(
				'id'      => 'wc_exclude_out_of_stock',
				'name'    => esc_html__( 'Exclude out of stock products', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Do not show out of stock products in related products.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
				'pro'     => true,
			),
			'wc_same_category'        => array(
				'id'      => 'wc_same_category',
				'name'    => esc_html__( 'Limit to same product category', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Only show products that share at least one product category with the current product.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => true,
				'pro'     => true,
			),
			'wc_same_tag'             => array(
				'id'      => 'wc_same_tag',
				'name'    => esc_html__( 'Limit to same product tag', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Only show products that share at least one product tag with the current product.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
				'pro'     => true,
			),
			'wc_cart_header'          => array(
				'id'   => 'wc_cart_header',
				'name' => '<h3>' . esc_html__( 'Cart Related Products', 'contextual-related-posts' ) . '</h3>',
				'desc' => esc_html__( 'Show related products on the cart page when the cart total is below the free shipping threshold, nudging customers to add one more item for free shipping.', 'contextual-related-posts' ),
				'type' => 'header',
			),
			'wc_cart_enable'          => array(
				'id'      => 'wc_cart_enable',
				'name'    => esc_html__( 'Enable cart related products', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Display related products on the cart page when the cart subtotal is below the free shipping minimum.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
				'pro'     => true,
			),
			'wc_cart_limit'           => array(
				'id'      => 'wc_cart_limit',
				'name'    => esc_html__( 'Number of cart related products', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Maximum number of products to show in the cart related products section.', 'contextual-related-posts' ),
				'type'    => 'number',
				'default' => 4,
				'min'     => 1,
				'size'    => 'small',
				'pro'     => true,
			),
			'wc_cart_upper_bound_pct' => array(
				'id'      => 'wc_cart_upper_bound_pct',
				'name'    => esc_html__( 'Price upper bound (%)', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Products are limited to prices between the gap-to-free-shipping and gap × (1 + this %). Example: gap = $20, 20% → shows products priced $20–$24.', 'contextual-related-posts' ),
				'type'    => 'number',
				'default' => 20,
				'min'     => 0,
				'max'     => 200,
				'size'    => 'small',
				'pro'     => true,
			),
			'wc_cart_heading'         => array(
				'id'      => 'wc_cart_heading',
				'name'    => esc_html__( 'Cart section heading', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Heading above the cart related products. Leave empty to use the automatic "Add $X more for free shipping" message.', 'contextual-related-posts' ),
				'type'    => 'text',
				'default' => '',
				'size'    => 'regular',
				'pro'     => true,
			),
			'wc_cart_hook'            => array(
				'id'      => 'wc_cart_hook',
				'name'    => esc_html__( 'Cart display position', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'WooCommerce action hook where the section is injected on the classic cart page.', 'contextual-related-posts' ),
				'type'    => 'select',
				'default' => 'woocommerce_after_cart_table',
				'options' => array(
					'woocommerce_after_cart_table'        => esc_html__( 'After cart table', 'contextual-related-posts' ),
					'woocommerce_before_cart_collaterals' => esc_html__( 'Before cart collaterals', 'contextual-related-posts' ),
					'woocommerce_cart_collaterals'        => esc_html__( 'Cart collaterals (sidebar)', 'contextual-related-posts' ),
					'woocommerce_after_cart'              => esc_html__( 'After cart section', 'contextual-related-posts' ),
				),
				'pro'     => true,
			),
		);

		/**
		 * Filters the WooCommerce settings array
		 *
		 * @since 4.2.0
		 *
		 * @param array $settings WooCommerce settings array
		 */
		return apply_filters( self::$prefix . '_settings_woocommerce', $settings );
	}

	/**
	 * Retrieve the array of FluentCart settings
	 *
	 * @since 4.6.0
	 *
	 * @return array FluentCart settings array
	 */
	public static function settings_fluentcart() {
		$settings = array(
			'fc_header'               => array(
				'id'   => 'fc_header',
				'name' => '<h3>' . esc_html__( 'FluentCart Integration', 'contextual-related-posts' ) . '</h3>',
				'desc' => esc_html__( 'CRP ranks the products in FluentCart\'s related products section: on the product page, the Related Products block, the shortcode and the product modal. FluentCart still controls whether the section shows, how many products it lists and how they look.', 'contextual-related-posts' ),
				'type' => 'header',
			),
			'fc_enable'               => array(
				'id'      => 'fc_enable',
				'name'    => esc_html__( 'Use CRP for related products', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Replace FluentCart\'s category and brand match with CRP\'s relevance-ranked results.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => true,
				'pro'     => true,
			),
			'fc_restrict_to_terms'    => array(
				'id'      => 'fc_restrict_to_terms',
				'name'    => esc_html__( 'Same category or brand only', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Only show products that share a category or brand with the current product. The Related Products block\'s own category and brand toggles still apply.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => true,
				'pro'     => true,
			),
			'fc_exclude_out_of_stock' => array(
				'id'      => 'fc_exclude_out_of_stock',
				'name'    => esc_html__( 'Exclude out of stock products', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Hide products that FluentCart marks as out of stock.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
				'pro'     => true,
			),
			'fc_cart_header'          => array(
				'id'   => 'fc_cart_header',
				'name' => '<h3>' . esc_html__( 'Cart Related Products', 'contextual-related-posts' ) . '</h3>',
				'desc' => esc_html__( 'Recommend available products based on the most expensive cart item. Products already in the cart are excluded. Works with the FluentCart cart and checkout blocks and shortcodes, with or without ECSI.', 'contextual-related-posts' ),
				'type' => 'header',
			),
			'fc_cart_enable'          => array(
				'id'      => 'fc_cart_enable',
				'name'    => esc_html__( 'Enable cart related products', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Show recommendations after the FluentCart cart and checkout, and refresh them when the cart changes.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
				'pro'     => true,
			),
			'fc_cart_limit'           => array(
				'id'      => 'fc_cart_limit',
				'name'    => esc_html__( 'Number of cart related products', 'contextual-related-posts' ),
				'type'    => 'number',
				'default' => 4,
				'min'     => 1,
				'max'     => 12,
				'size'    => 'small',
				'pro'     => true,
			),
			'fc_cart_target'          => array(
				'id'                => 'fc_cart_target',
				'name'              => esc_html__( 'Cart target amount', 'contextual-related-posts' ),
				'desc'              => esc_html__( 'Optional target in your store currency, such as your free shipping minimum. When set, recommend physical products priced near the remaining amount or half that amount, and hide the section once the discounted item subtotal reaches the target. Zero shows ordinary recommendations. This does not change shipping charges or create a free shipping rule.', 'contextual-related-posts' ),
				'type'              => 'number',
				'default'           => 0,
				'min'               => 0,
				'max'               => 1000000000,
				'step'              => '0.01',
				'sanitize_callback' => array( __CLASS__, 'sanitize_fluentcart_cart_target' ),
				'size'              => 'small',
				'pro'               => true,
			),
			'fc_cart_upper_bound_pct' => array(
				'id'      => 'fc_cart_upper_bound_pct',
				'name'    => esc_html__( 'Price upper bound (%)', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Allow products up to this percentage above each price band. For a remaining amount of $20 and 20%, the bands are $20–$24 and $10–$12.', 'contextual-related-posts' ),
				'type'    => 'number',
				'default' => 20,
				'min'     => 0,
				'max'     => 200,
				'size'    => 'small',
				'pro'     => true,
			),
			'fc_cart_heading'         => array(
				'id'      => 'fc_cart_heading',
				'name'    => esc_html__( 'Cart section heading', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Leave empty for Recommended products or the automatic remaining-target message.', 'contextual-related-posts' ),
				'type'    => 'text',
				'default' => '',
				'size'    => 'regular',
				'pro'     => true,
			),
		);

		/**
		 * Filters the FluentCart settings array
		 *
		 * @since 4.6.0
		 *
		 * @param array $settings FluentCart settings array
		 */
		return apply_filters( self::$prefix . '_settings_fluentcart', $settings );
	}

	/**
	 * Sanitize the FluentCart cart target in store currency units.
	 *
	 * @since 4.6.0
	 * @param mixed $value Submitted amount.
	 * @return float Valid target.
	 */
	public static function sanitize_fluentcart_cart_target( $value ): float {
		return is_numeric( $value ) ? round( min( 1000000000, max( 0, (float) $value ) ), 2 ) : 0.0;
	}

	/**
	 * Retrieve the array of Performance settings
	 *
	 * @since 4.0.0
	 *
	 * @return array Performance settings array
	 */
	public static function settings_performance() {
		$custom_tables_desc = sprintf(
		/* translators: 1: Opening a tag, 2: Closing a tag */
			esc_html__( 'Efficient Content Storage and Indexing (ECSI) creates a dedicated database table optimized for related content queries. This enhances performance, particularly on sites with a large number of posts or high traffic. To create the ECSI tables, visit the %1$sTools tab%2$s.', 'contextual-related-posts' ),
			'<a href="' . esc_url( admin_url( 'tools.php?page=crp_tools_page' ) ) . '" target="_blank">',
			'</a>'
		);

		if ( is_admin() ) {
			$mysql_message = \WebberZone\Contextual_Related_Posts\Util\Helpers::get_database_compatibility_message();

			if ( $mysql_message ) {
				$custom_tables_desc .= '<br /><br /><span style="color: #9B0800;">' . $mysql_message . '</span>';
			}
		}

		$settings = array(
			'custom_tables_header' => array(
				'id'   => 'custom_tables_header',
				'name' => '<h3>' . esc_html__( 'ECSI', 'contextual-related-posts' ) . '</h3>',
				'desc' => $custom_tables_desc,
				'type' => 'header',
			),
			'use_custom_tables'    => array(
				'id'      => 'use_custom_tables',
				'name'    => esc_html__( 'Use Custom Tables', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Use dedicated custom tables for related posts queries. This can significantly improve performance on large sites with many posts.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
				'pro'     => true,
			),
			'index_meta_keys'      => array(
				'id'               => 'index_meta_keys',
				'name'             => esc_html__( 'Meta keys to index', 'contextual-related-posts' ),
				'desc'             => esc_html__( 'Comma-separated list of post meta keys to include in searchable content column of the custom table.', 'contextual-related-posts' ),
				'type'             => 'csv',
				'default'          => '',
				'size'             => 'large',
				'field_class'      => 'ts_autocomplete',
				'field_attributes' => self::get_meta_keys_search_field_attributes(
					array(
						'create'       => true,
						'createOnBlur' => true,
					)
				),
				'pro'              => true,
			),
			'optimization_header'  => array(
				'id'   => 'optimization_header',
				'name' => '<h3>' . esc_html__( 'Optimization', 'contextual-related-posts' ) . '</h3>',
				'desc' => esc_html__( 'Settings for optimizing performance', 'contextual-related-posts' ),
				'type' => 'header',
			),
			'lazy_load'            => array(
				'id'      => 'lazy_load',
				'name'    => esc_html__( 'Lazy load related posts', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Load the related posts using JavaScript only when they are about to enter the viewport. This speeds up the initial page load and plays better with page caching plugins. Note: search engines may not index the related posts links when this is enabled. Applies to all display methods: content, shortcode, widget and the Related Posts block. The Query Loop block variation is rendered by WordPress core and is not lazy loaded. Use lazy_load="0" in the shortcode to disable it per instance. Not applied on feeds and AMP pages.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
				'pro'     => true,
			),
			'cache_posts'          => array(
				'id'      => 'cache_posts',
				'name'    => esc_html__( 'Cache posts only', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Enabling this will only cache the related posts but not the entire HTML output. This gives you more flexibility at marginally lower performance. Use this if you only have the related posts called with the same set of parameters.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'cache'                => array(
				'id'      => 'cache',
				'name'    => esc_html__( 'Cache HTML output', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Enabling this will cache the entire HTML generated when the post is visited the first time. The cache is cleaned when you save this page. Highly recommended particularly on busy sites. Default is true.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			'clear_cache_on_trash' => array(
				'id'      => 'clear_cache_on_trash',
				'name'    => esc_html__( 'Clear cache when a post is trashed or restored', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'When enabled, the entire CRP cache will be cleared whenever a post is moved to Trash or restored from Trash.', 'contextual-related-posts' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			'cache_time'           => array(
				'id'      => 'cache_time',
				'name'    => esc_html__( 'Cache Time', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'How long should the related posts be cached for. Default is 30 days.', 'contextual-related-posts' ),
				'type'    => 'select',
				'default' => WEEK_IN_SECONDS,
				'options' => array(
					0                    => esc_html__( 'No expiry', 'contextual-related-posts' ),
					HOUR_IN_SECONDS      => esc_html__( '1 Hour', 'contextual-related-posts' ),
					6 * HOUR_IN_SECONDS  => esc_html__( '6 Hours', 'contextual-related-posts' ),
					12 * HOUR_IN_SECONDS => esc_html__( '12 Hours', 'contextual-related-posts' ),
					DAY_IN_SECONDS       => esc_html__( '1 Day', 'contextual-related-posts' ),
					3 * DAY_IN_SECONDS   => esc_html__( '3 Days', 'contextual-related-posts' ),
					WEEK_IN_SECONDS      => esc_html__( '1 Week', 'contextual-related-posts' ),
					2 * WEEK_IN_SECONDS  => esc_html__( '2 Weeks', 'contextual-related-posts' ),
					MONTH_IN_SECONDS     => esc_html__( '30 Days', 'contextual-related-posts' ),
					2 * MONTH_IN_SECONDS => esc_html__( '60 Days', 'contextual-related-posts' ),
					3 * MONTH_IN_SECONDS => esc_html__( '90 Days', 'contextual-related-posts' ),
					YEAR_IN_SECONDS      => esc_html__( '1 Year', 'contextual-related-posts' ),
				),
				'pro'     => true,
			),
			'max_execution_time'   => array(
				'id'      => 'max_execution_time',
				'name'    => esc_html__( 'Max Execution Time', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Maximum execution time for MySQL queries in milliseconds. Set to 0 to disable. Default is 3000 (3 seconds).', 'contextual-related-posts' ),
				'type'    => 'number',
				'default' => 3000,
				'min'     => 0,
				'step'    => 100,
				'pro'     => true,
			),
			'backlog_threshold'    => array(
				'id'      => 'backlog_threshold',
				'name'    => esc_html__( 'Server Load Threshold', 'contextual-related-posts' ),
				'desc'    => esc_html__( 'Skip CRP query execution when MySQL has too many active threads to prevent server overload. Set to 0 to disable this check. Useful for high-traffic sites where database performance is critical.', 'contextual-related-posts' ) . ' <a href="https://webberzone.com/support/knowledgebase/server-load-threshold-setting-in-contextual-related-posts-pro/" aria-label="Learn more about Server Load Threshold setting" target="_blank">Learn more</a>.',
				'type'    => 'number',
				'default' => 0,
				'min'     => 0,
				'size'    => 'small',
				'pro'     => true,
			),
		);

		/**
		 * Filters the Performance settings array
		 *
		 * @since 4.0.0
		 *
		 * @param array $settings Performance settings array
		 */
		return apply_filters( self::$prefix . '_settings_performance', $settings );
	}

	/**
	 * Get the various styles.
	 *
	 * @since  3.5.0
	 * @return array Associative array of styles.
	 */
	public static function get_styles() {

		$styles = array(
			array(
				'id'          => 'no_style',
				'name'        => esc_html__( 'No styles', 'contextual-related-posts' ),
				'description' => esc_html__( 'Select this option if you plan to add your own styles', 'contextual-related-posts' ) . '<br />',
			),
			array(
				'id'          => 'text_only',
				'name'        => esc_html__( 'Text only', 'contextual-related-posts' ),
				'description' => esc_html__( 'Disable thumbnails and no longer include the default style sheet', 'contextual-related-posts' ) . '<br />',
			),
			array(
				'id'          => 'rounded_thumbs',
				'name'        => esc_html__( 'Rounded thumbnails', 'contextual-related-posts' ),
				'description' => esc_html__( 'Enabling this option will turn on the thumbnails. It will also turn off the display of the author, excerpt and date if already enabled. Disabling this option will not revert any settings.', 'contextual-related-posts' ) . '<br />',
			),
			array(
				'id'          => 'masonry',
				'name'        => esc_html__( 'Masonry', 'contextual-related-posts' ),
				'description' => esc_html__( 'Enables a masonry style layout similar to one made famous by Pinterest.', 'contextual-related-posts' ) . '<br />',
			),
			array(
				'id'          => 'grid',
				'name'        => esc_html__( 'Grid', 'contextual-related-posts' ),
				'description' => esc_html__( 'Uses CSS Grid for display. Might not work on older browsers.', 'contextual-related-posts' ) . '<br />',
			),
			array(
				'id'          => 'thumbs_grid',
				'name'        => esc_html__( 'Rounded thumbnails with CSS grid', 'contextual-related-posts' ),
				'description' => esc_html__( 'Uses CSS grid. It will also turn off the display of the author, excerpt and date if already enabled. Disabling this option will not revert any settings.', 'contextual-related-posts' ) . '<br />',
			),
		);

		/**
		 * Filter the array containing the styles to add your own.
		 *
		 * @since 2.6.0
		 *
		 * @param array $styles Associative array of styles.
		 */
		return apply_filters( self::$prefix . '_get_styles', $styles );
	}

	/**
	 * Get the various order settings.
	 *
	 * @since  3.5.0
	 * @return array Order settings.
	 */
	public static function get_orderings() {

		$orderings = array(
			'relevance' => esc_html__( 'By relevance', 'contextual-related-posts' ),
			'random'    => esc_html__( 'Randomly', 'contextual-related-posts' ),
			'date'      => esc_html__( 'By date', 'contextual-related-posts' ),
		);

		/**
		 * Filter the array containing the order settings.
		 *
		 * @since 2.8.0
		 *
		 * @param array $orderings Order settings.
		 */
		return apply_filters( 'crp_get_orderings', $orderings );
	}

	/**
	 * Adding WordPress plugin action links.
	 *
	 * @since 3.5.0
	 *
	 * @param  array $links Array of links.
	 * @return array
	 */
	public function plugin_actions_links( $links ) {

		return array_merge(
			array(
				'settings' => '<a href="' . admin_url( 'options-general.php?page=' . $this->menu_slug ) . '">' . esc_html__( 'Settings', 'contextual-related-posts' ) . '</a>',
			),
			$links
		);
	}

	/**
	 * Add meta links on Plugins page.
	 *
	 * @since 3.5.0
	 *
	 * @param  array  $links Array of Links.
	 * @param  string $file  Current file.
	 * @return array
	 */
	public function plugin_row_meta( $links, $file ) {

		if ( false !== strpos( $file, 'contextual-related-posts.php' ) ) {
			$new_links = array(
				'support'    => '<a href = "https://wordpress.org/support/plugin/contextual-related-posts">' . esc_html__( 'Support', 'contextual-related-posts' ) . '</a>',
				'donate'     => '<a href = "https://webberzone.com/go/donate-wz">' . esc_html__( 'Donate', 'contextual-related-posts' ) . '</a>',
				'contribute' => '<a href = "https://github.com/WebberZone/contextual-related-posts">' . esc_html__( 'Contribute', 'contextual-related-posts' ) . '</a>',
			);

			$links = array_merge( $links, $new_links );
		}
		return $links;
	}

	/**
	 * Get the help sidebar content to display on the plugin settings page.
	 *
	 * @since 1.8.0
	 */
	public function get_help_sidebar() {
		$help_sidebar =
		/* translators: 1: Plugin support site link. */
		'<p>' . sprintf( __( 'For more information or how to get support visit the <a href="%s" target="_blank">support site</a>.', 'contextual-related-posts' ), esc_url( 'https://webberzone.com/support/' ) ) . '</p>' .
		'<p>' . sprintf(
		/* translators: 1: Github issues link, 2: Github plugin page link. */
			__( '<a href="%1$s" target="_blank">Post an issue</a> on <a href="%2$s" target="_blank">GitHub</a> (bug reports only).', 'contextual-related-posts' ),
			esc_url( 'https://github.com/WebberZone/contextual-related-posts/issues' ),
			esc_url( 'https://github.com/WebberZone/contextual-related-posts' )
		) . '</p>';

		/**
		 * Filter to modify the help sidebar content.
		 *
		 * @since 3.5.0
		 *
		 * @param string $help_sidebar Help sidebar content.
		 */
		return apply_filters( self::$prefix . '_settings_help', $help_sidebar );
	}

	/**
	 * Get the help tabs to display on the plugin settings page.
	 *
	 * @since 3.5.0
	 */
	public function get_help_tabs() {
		$help_tabs = array(
			array(
				'id'      => 'crp-settings',
				'title'   => __( 'Settings', 'contextual-related-posts' ),
				'content' =>
				'<p>' . __( 'This screen provides the various settings for configuring Contextual Related Posts.', 'contextual-related-posts' ) . '</p>' .
				'<p>' . sprintf(
				/* translators: 1: Link to Knowledge Base article. */
					__( 'You can find detailed information on each of the settings in these <a href="%1$s" target="_blank">knowledgebase articles</a>.', 'contextual-related-posts' ),
					esc_url( 'https://webberzone.com/support/product/contextual-related-posts/01-crp-getting-started/' )
				) . '</p>',
			),
			array(
				'id'      => 'crp-settings-tools',
				'title'   => __( 'Tools', 'contextual-related-posts' ),
				'content' =>
				'<p>' . __( 'This screen provides some tools that help maintain certain features of Contextual Related Posts.', 'contextual-related-posts' ) . '</p>' .
							'<p>' . __( 'Clear the cache, recreate the fulltext indices (including code to manually run this in phpMyAdmin), export/import settings and delete the older settings.', 'contextual-related-posts' ) . '</p>' .
							'<p>' . sprintf(
							/* translators: 1: Link to Knowledge Base article. */
								__( 'You can find more information on each of these tools in this <a href="%1$s" target="_blank">knowledgebase article</a>.', 'contextual-related-posts' ),
								esc_url( 'https://webberzone.com/support/knowledgebase/contextual-related-posts-settings-tools/' )
							) . '</p>',
			),
		);

		/**
		 * Filter to add more help tabs.
		 *
		 * @since 3.5.0
		 *
		 * @param array $help_tabs Associative array of help tabs.
		 */
		return apply_filters( self::$prefix . '_settings_help', $help_tabs );
	}

	/**
	 * Add footer text on the plugin page.
	 *
	 * @since 2.0.0
	 */
	public static function get_admin_footer_text() {
		return sprintf(
		/* translators: 1: Opening achor tag with Plugin page link, 2: Closing anchor tag, 3: Opening anchor tag with review link. */
			__( 'Thank you for using %1$sContextual Related Posts by WebberZone%2$s! Please %3$srate us%2$s on %3$sWordPress.org%2$s', 'contextual-related-posts' ),
			'<a href="https://webberzone.com/plugins/contextual-related-posts/" target="_blank">',
			'</a>',
			'<a href="https://wordpress.org/support/plugin/contextual-related-posts/reviews/#new-post" target="_blank">'
		);
	}

	/**
	 * Modify settings when they are being saved.
	 *
	 * @since 3.5.0
	 *
	 * @param  mixed $settings Settings array, or the reset value.
	 * @return mixed Sanitized settings array, or the reset value.
	 */
	public function change_settings_on_save( $settings ) {
		if ( ! is_array( $settings ) ) {
			return $settings;
		}

		// Sanitize exclude_cat_slugs to save a new entry of exclude_categories.
		Settings\Settings_Sanitize::sanitize_tax_slugs( $settings, 'exclude_cat_slugs', 'exclude_categories' );

		// Sanitize exclude_on_cat_slugs to save a new entry of exclude_on_categories.
		Settings\Settings_Sanitize::sanitize_tax_slugs( $settings, 'exclude_on_cat_slugs', 'exclude_on_categories' );

		$settings = self::normalize_display_settings( $settings );

		// Force thumb_width and thumb_height if either are zero.
		if ( empty( $settings['thumb_width'] ) || empty( $settings['thumb_height'] ) ) {
			list( $settings['thumb_width'], $settings['thumb_height'] ) = \WebberZone\Contextual_Related_Posts\Frontend\Media_Handler::get_thumb_size( $settings['thumb_size'] );
		}

		$flush_cache = isset( $_POST['crp_save_clear_cache'] ) || self::ranking_settings_changed( $settings ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( $flush_cache ) {
			$count = Cache::delete();
			add_settings_error(
				self::$prefix . '-notices',
				'crp-cache-cleared',
				sprintf(
				/* translators: %d is the number of cache entries cleared. */
					esc_html__( 'Cache cleared. %d entries removed.', 'contextual-related-posts' ),
					$count
				),
				'updated'
			);
		}

		return $settings;
	}

	/**
	 * Normalize the style-dependent display controls and the list size.
	 *
	 * @since 4.8.0
	 * @param array $settings Sanitized display settings.
	 * @return array Normalized settings.
	 */
	public static function normalize_display_settings( array $settings ): array {
		// Overwrite settings based on selected style; guard against missing keys on reset.
		$style = $settings['crp_styles'] ?? '';

		// Overwrite settings if rounded thumbnail style is selected.
		if ( in_array( $style, array( 'rounded_thumbs', 'thumbs_grid' ), true ) ) {
			$settings['show_excerpt'] = 0;
			$settings['show_author']  = 0;
			$settings['show_date']    = 0;

			$post_thumb_op = $settings['post_thumb_op'] ?? '';
			if ( 'inline' !== $post_thumb_op && 'thumbs_only' !== $post_thumb_op ) {
				$settings['post_thumb_op'] = 'inline';
			}

			add_settings_error( self::$prefix . '-notices', '', 'Note: Display of the author, excerpt and date has been disabled as the Thumbnail style is set to Rounded Thumbnails or Rounded Thumbnails with Grid. You can change the style in the Styles tab.', 'warning' );
		}
		// Overwrite settings if text_only thumbnail style is selected.
		if ( 'text_only' === $style ) {
			$settings['post_thumb_op'] = 'text_only';

			add_settings_error( self::$prefix . '-notices', '', 'Note: Thumbnail location set to Text Only as the Thumbnail style is set to Text Only. You can change the style in the Styles tab.', 'updated' );
		}

		// Force limit to 6 if left blank to prevent array_slice errors.
		if ( empty( $settings['limit'] ) ) {
			$settings['limit'] = '6';
		}

		return $settings;
	}

	/**
	 * Clear the cache when the settings are reset to their defaults.
	 *
	 * The reset path deletes the option and returns before the sanitize filter runs, so the
	 * ranking can change without change_settings_on_save() ever seeing it.
	 *
	 * @since 4.5.0
	 *
	 * @param string $option Name of the option being deleted.
	 * @return void
	 */
	public function clear_cache_on_settings_reset( $option ) {
		if ( $this->settings_key !== $option ) {
			return;
		}

		$count = Cache::delete();

		add_settings_error(
			self::$prefix . '-notices',
			'crp-cache-cleared',
			sprintf(
				/* translators: %d is the number of cache entries cleared. */
				esc_html__( 'Cache cleared. %d entries removed.', 'contextual-related-posts' ),
				$count
			),
			'updated'
		);
	}

	/**
	 * Whether any ranking-affecting setting changed in the values being saved.
	 *
	 * Cached related posts are keyed on the query arguments, not on the site settings, so a change
	 * to a weight or to the recency boost is invisible to the cache and would otherwise only
	 * surface as each entry expired.
	 *
	 * @since 4.5.0
	 *
	 * @param array $settings Sanitized settings being saved.
	 * @return bool True when a ranking-affecting value differs from the stored one.
	 */
	private static function ranking_settings_changed( array $settings ): bool {
		$keys = array(
			'relevance_threshold',
			'weight_title',
			'weight_content',
			'weight_excerpt',
			'weight_taxonomy_category',
			'weight_taxonomy_post_tag',
			'weight_taxonomy_default',
			'weight_primary_term_boost',
			'weight_recency',
			'recency_halflife',
			'related_meta_keys',
			'thumb_meta',
			'acf_field',
		);

		/**
		 * Filters the settings that flush the cache when they change on save.
		 *
		 * Register any setting that changes which posts a query returns, or in which order.
		 *
		 * @since 4.5.0
		 *
		 * @param string[] $keys     Setting keys that invalidate cached results.
		 * @param array    $settings Sanitized settings being saved.
		 */
		$keys = (array) apply_filters( 'crp_cache_busting_settings', $keys, $settings );

		foreach ( $keys as $key ) {
			if ( ! array_key_exists( $key, $settings ) ) {
				continue;
			}

			// Falls back to the registered default: a key not yet persisted is not a change.
			$old = \crp_get_option( $key );
			$new = $settings[ $key ];

			// Numbers arrive from the form as strings, so a stored int 0 against a posted '0' is
			// not a change; anything non-numeric is compared as text.
			if ( is_numeric( $old ) && is_numeric( $new ) ) {
				if ( (float) $old !== (float) $new ) {
					return true;
				}
				continue;
			}

			if ( is_scalar( $old ) && is_scalar( $new ) ) {
				if ( (string) $old !== (string) $new ) {
					return true;
				}
				continue;
			}

			if ( $old !== $new ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Display the default thumbnail below the setting.
	 *
	 * @since 3.5.0
	 *
	 * @param  string $html Current HTML.
	 * @param  array  $args Argument array of the setting.
	 * @return string
	 */
	public function display_admin_thumbnail( $html, $args ) {

		$thumb_default = \crp_get_option( 'thumb_default' );

		if ( 'thumb_default' === $args['id'] && '' !== $thumb_default ) {
			$html .= '<br />';
			$html .= sprintf( '<img src="%1$s" style="max-width:200px" title="%2$s" alt="%2$s" />', esc_attr( $thumb_default ), esc_html__( 'Default thumbnail', 'contextual-related-posts' ) );
		}

		return $html;
	}

	/**
	 * Display the default thumbnail below the setting.
	 *
	 * @since 3.5.0
	 *
	 * @param  string $html Current HTML.
	 * @param  array  $args Argument array of the setting.
	 * @return string
	 */
	public function reset_default_thumb_setting( $html, $args ) {

		$thumb_default = \crp_get_option( 'thumb_default' );

		if ( 'thumb_default' === $args['id'] && WZ_CRP_DEFAULT_THUMBNAIL_URL !== $thumb_default ) {
			$html = '<span class="dashicons dashicons-undo reset-default-thumb" style="cursor: pointer;" title="' . __( 'Reset', 'contextual-related-posts' ) . '"></span> <br />' . $html;
		}

		return $html;
	}

	/**
	 * Enqueue scripts and styles.
	 *
	 * @since 3.5.0
	 *
	 * @param string $hook The current admin page.
	 */
	public function admin_enqueue_scripts( $hook ) {
		$file_prefix = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';

		if ( ( ! isset( $this->settings_api->settings_page ) || $this->settings_api->settings_page !== $hook ) && false === strpos( $hook, 'crp_wizard' ) ) {
			return;
		}

		wp_enqueue_script( 'crp-admin-js' );
		wp_enqueue_style(
			'crp-admin-styles',
			WZ_CRP_PLUGIN_URL . "includes/admin/css/admin-styles{$file_prefix}.css",
			array(),
			WZ_CRP_VERSION
		);
		wp_localize_script(
			'crp-admin-js',
			'crp_admin',
			array(
				'thumb_default' => WZ_CRP_DEFAULT_THUMBNAIL_URL,
			)
		);
		wp_localize_script(
			'crp-admin-js',
			'crp_admin_data',
			array(
				'security' => wp_create_nonce( 'crp-admin' ),
				'strings'  => array(
					'clear_cache'                    => __( 'Clear cache', 'contextual-related-posts' ),
					'clearing_cache'                 => __( 'Clearing cache', 'contextual-related-posts' ),
					'clear_cache_confirm_title'      => __( 'Clear the site-wide cache?', 'contextual-related-posts' ),
					'clear_cache_confirm_message'    => __( 'This removes cached related-post results for the entire site and can take a while on large sites. Results will be rebuilt as posts are viewed.', 'contextual-related-posts' ),
					'clear_cache_confirm_label'      => __( 'Clear cache', 'contextual-related-posts' ),
					'cancel_label'                   => __( 'Cancel', 'contextual-related-posts' ),
					'close_label'                    => __( 'Close', 'contextual-related-posts' ),
					'clear_cache_result_title'       => __( 'Cache clear complete', 'contextual-related-posts' ),
					'clear_cache_error_title'        => __( 'Could not clear the cache', 'contextual-related-posts' ),
					'clear_cache_error'              => __( 'The cache could not be cleared. Please try again.', 'contextual-related-posts' ),
					'clear_cache_dialog_unavailable' => __( 'The dialog could not be loaded. Refresh the page and try again.', 'contextual-related-posts' ),
					'rounded_style_message'          => __( 'This setting cannot be changed with Rounded Thumbnails or Rounded Thumbnails with Grid. Choose a different style to change it.', 'contextual-related-posts' ),
					'text_only_message'              => __( 'This setting cannot be changed with the Text Only style. Choose a different style to change it.', 'contextual-related-posts' ),
				),
			)
		);

		// Localize CRP-specific Tom Select settings for taxonomy search.
		wp_localize_script(
			'wz-crp-tom-select-init',
			'CRPTomSelectSettings',
			array(
				'action'   => self::$prefix . '_taxonomy_search_tom_select',
				'nonce'    => wp_create_nonce( self::$prefix . '_taxonomy_search_tom_select' ),
				'endpoint' => 'category',
				'strings'  => array(
					/* translators: %s: search term */
					'no_results' => esc_html__( 'No results found for "%s"', 'contextual-related-posts' ),
				),
			)
		);
	}

	/**
	 * Function to add an action to search for tags using Ajax.
	 *
	 * @since 3.5.0
	 *
	 * @return void
	 */
	public static function tags_search() {

		if ( ! isset( $_REQUEST['tax'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			wp_die();
		}

		$taxonomy = sanitize_key( $_REQUEST['tax'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tax      = get_taxonomy( $taxonomy );
		if ( ! $tax || ! current_user_can( $tax->cap->assign_terms ) ) {
			wp_die();
		}
		$s = isset( $_REQUEST['q'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$comma = _x( ',', 'tag delimiter', 'contextual-related-posts' );
		if ( ',' !== $comma ) {
			$s = str_replace( $comma, ',', $s );
		}
		if ( false !== strpos( $s, ',' ) ) {
			$s = explode( ',', $s );
			$s = $s[ count( $s ) - 1 ];
		}
		$s = trim( $s, " \t\n\r\0\x0B" );

		/**
	* This filter has been defined in /wp-admin/includes/ajax-actions.php
*/
		$term_search_min_chars = (int) apply_filters( 'term_search_min_chars', 2, $tax, $s );

		/*
		* Require $term_search_min_chars chars for matching (default: 2)
		* ensure it's a non-negative, non-zero integer.
		*/
		if ( ( 0 === $term_search_min_chars ) || ( strlen( $s ) < $term_search_min_chars ) ) {
			wp_die();
		}

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'name__like' => $s,
				'hide_empty' => false,
				'number'     => 20,
			)
		);

		$results = array();
		if ( is_wp_error( $terms ) ) {
			wp_die();
		}
		foreach ( (array) $terms as $term ) {
			$results[] = "{$term->name} ({$term->taxonomy}:{$term->term_taxonomy_id})";
		}

		echo wp_json_encode( $results );
		wp_die();
	}

	/**
	 * AJAX handler for Tom Select taxonomy search.
	 *
	 * @since 3.5.0
	 *
	 * @return void
	 */
	public static function taxonomy_search_tom_select() {
		// Verify nonce.
		if ( ! isset( $_REQUEST['nonce'] ) ) {
			wp_send_json_error( array( 'message' => 'Missing nonce' ) );
		}

		$nonce_valid = wp_verify_nonce( sanitize_key( $_REQUEST['nonce'] ), self::$prefix . '_taxonomy_search_tom_select' );

		if ( ! $nonce_valid ) {
			wp_send_json_error(
				array(
					'message'         => 'Invalid nonce',
					'received_nonce'  => sanitize_key( $_REQUEST['nonce'] ),
					'expected_action' => self::$prefix . '_taxonomy_search_tom_select',
				)
			);
		}

		if ( ! isset( $_REQUEST['endpoint'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			wp_send_json_error( 'Missing endpoint' );
		}

		$endpoint = sanitize_key( $_REQUEST['endpoint'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$search_term = isset( $_REQUEST['q'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$comma = _x( ',', 'tag delimiter', 'contextual-related-posts' );
		if ( ',' !== $comma ) {
			$search_term = str_replace( $comma, ',', $search_term );
		}
		if ( false !== strpos( $search_term, ',' ) ) {
			$search_term = explode( ',', $search_term );
			$search_term = $search_term[ count( $search_term ) - 1 ];
		}
		$search_term = trim( $search_term, " \t\n\r\0\x0B" );

		if ( 'meta_keys' === $endpoint ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( 'Insufficient permissions' );
			}

			if ( strlen( $search_term ) < 2 ) {
				wp_send_json_success( array() );
			}

			global $wpdb;
         // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$keys = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT DISTINCT meta_key FROM {$wpdb->postmeta} WHERE meta_key LIKE %s ORDER BY meta_key ASC LIMIT 20",
					'%' . $wpdb->esc_like( $search_term ) . '%'
				)
			);

			$results = array();
			foreach ( (array) $keys as $meta_key ) {
				if ( is_string( $meta_key ) && '' !== $meta_key ) {
					$results[] = array(
						'value' => $meta_key,
						'text'  => $meta_key,
					);
				}
			}

			wp_send_json_success( $results );
		}

		if ( 'public_taxonomies' === $endpoint ) {
			$taxonomies = get_taxonomies( array( 'public' => true ), 'objects' );
			$taxonomy   = array();
			$tax        = null;

			foreach ( $taxonomies as $taxonomy_object ) {
				$taxonomy_name = $taxonomy_object->name;

				if ( empty( $taxonomy_object->cap->assign_terms ) ) {
					continue;
				}

				if ( ! current_user_can( $taxonomy_object->cap->assign_terms ) ) {
					continue;
				}

				$taxonomy[] = $taxonomy_name;
			}

			if ( empty( $taxonomy ) ) {
				wp_send_json_success( array() );
			}

			$tax = get_taxonomy( $taxonomy[0] );
		} else {
			$taxonomy = $endpoint;
			$tax      = get_taxonomy( $taxonomy );

			if ( ! $tax ) {
				wp_send_json_error( 'Invalid taxonomy' );
			}

			if ( ! current_user_can( $tax->cap->assign_terms ) ) {
				wp_send_json_error( 'Insufficient permissions' );
			}
		}

		/**
	* This filter has been defined in /wp-admin/includes/ajax-actions.php
*/
		$term_search_min_chars = (int) apply_filters( 'term_search_min_chars', 2, $tax, $search_term );

		/*
		* Require $term_search_min_chars chars for matching (default: 2)
		* ensure it's a non-negative, non-zero integer.
		*/
		if ( ( 0 === $term_search_min_chars ) || ( strlen( $search_term ) < $term_search_min_chars ) ) {
			wp_send_json_success( array() );
		}

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'name__like' => $search_term,
				'orderby'    => 'name',
				'order'      => 'ASC',
				'number'     => 20,
				'hide_empty' => false,
			)
		);

		$results = array();
		foreach ( (array) $terms as $term ) {
			$formatted_string = "{$term->name} ({$term->taxonomy}:{$term->term_taxonomy_id})";
			$results[]        = array(
				'value' => $formatted_string,
				'text'  => $term->name,
			);
		}

		wp_send_json_success( $results );
	}

	/**
	 * Add a link to the Tools page from the settings page.
	 *
	 * @since 3.5.0
	 */
	public static function settings_page_header() {
		global $crp_freemius;
		?>
		<p>
		<?php if ( ! $crp_freemius->is_paying() ) { ?>
			<a class="crp_button crp_button_gold" href="<?php echo esc_url( $crp_freemius->get_upgrade_url() ); ?>">
			<?php esc_html_e( 'Upgrade to Pro', 'contextual-related-posts' ); ?>
			</a>
		<?php } ?>
		</p>

		<?php
	}

	/**
	 * Updated the settings fields to display a pro version link.
	 *
	 * @param  string $output Settings field HTML.
	 * @param  array  $args   Settings field arguments.
	 * @return string Updated HTML.
	 */
	public static function after_setting_output( $output, $args ) {
		if ( isset( $args['pro'] ) && $args['pro'] ) {
			$output .= '<a class="crp_button crp_button_gold" target="_blank" href="https://webberzone.com/plugins/contextual-related-posts/pro/" title="' . esc_attr__( 'Upgrade to Pro', 'contextual-related-posts' ) . '">' . esc_html__( 'Upgrade to Pro', 'contextual-related-posts' ) . '</a>';
		}

		if ( isset( $args['id'] ) && 'wc_enable' === $args['id'] ) {
			global $crp_settings;

			$wc_enabled       = ! empty( $crp_settings['wc_enable'] );
			$custom_tables_on = ! empty( $crp_settings['use_custom_tables'] );

			if ( $wc_enabled && ! $custom_tables_on ) {
				$output .= '<p class="description" style="color:#9B0800;">' . esc_html__( 'Note: WooCommerce related products require Efficient Content Storage and Indexing (ECSI). Enable Custom Tables under the Performance tab and create tables via Tools.', 'contextual-related-posts' ) . '</p>';
			}
		}

		// Note: Warning message for show_excerpt, show_author, show_date removed as JavaScript now handles disabling dynamically.

		// Note: Warning messages for post_thumb_op removed as JavaScript now handles disabling and messaging dynamically.

		return $output;
	}

	/**
	 * Add a button to the settings page to start the settings wizard.
	 *
	 * @since 4.1.0
	 */
	public function add_wizard_button() {
		printf(
			'<br /><a aria-label="%s" class="button button-secondary" href="%s" title="%s" style="margin-top: 10px;">%s</a>',
			esc_attr__( 'Start Settings Wizard', 'contextual-related-posts' ),
			esc_url( admin_url( 'admin.php?page=crp_wizard&step=1' ) ),
			esc_attr__( 'Start Settings Wizard', 'contextual-related-posts' ),
			esc_html__( 'Start Settings Wizard', 'contextual-related-posts' )
		);
	}

	/**
	 * Get field attributes for Tom Select taxonomy search fields.
	 *
	 * @since 4.2.0
	 *
	 * @param  string $taxonomy  The taxonomy to search.
	 * @param  array  $ts_config Optional Tom Select configuration.
	 * @return array Field attributes array.
	 */
	public static function get_taxonomy_search_field_attributes( string $taxonomy, array $ts_config = array() ): array {
		$attributes = array(
			'data-wp-prefix'   => strtoupper( self::$prefix ),
			'data-wp-action'   => self::$prefix . '_taxonomy_search_tom_select',
			'data-wp-nonce'    => wp_create_nonce( self::$prefix . '_taxonomy_search_tom_select' ),
			'data-wp-endpoint' => $taxonomy,
		);

		if ( ! empty( $ts_config ) ) {
			$attributes['data-ts-config'] = wp_json_encode( $ts_config );
		}

		return $attributes;
	}

	/**
	 * Get field attributes for Tom Select meta key search fields.
	 *
	 * @since 4.2.0
	 *
	 * @param  array $ts_config Optional Tom Select configuration.
	 * @return array Field attributes array.
	 */
	public static function get_meta_keys_search_field_attributes( array $ts_config = array() ): array {
		$attributes = array(
			'data-wp-prefix'   => strtoupper( self::$prefix ),
			'data-wp-action'   => self::$prefix . '_taxonomy_search_tom_select',
			'data-wp-nonce'    => wp_create_nonce( self::$prefix . '_taxonomy_search_tom_select' ),
			'data-wp-endpoint' => 'meta_keys',
		);

		if ( ! empty( $ts_config ) ) {
			$attributes['data-ts-config'] = wp_json_encode( $ts_config );
		}

		return $attributes;
	}
}
