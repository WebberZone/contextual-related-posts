<?php
/**
 * Settings API.
 *
 * Functions to register, read, write and update settings.
 * Portions of this code have been inspired by Easy Digital Downloads, WordPress Settings Sandbox, WordPress Settings API class, etc.
 *
 * @package WebberZone\Contextual_Related_Posts
 */

namespace WebberZone\Contextual_Related_Posts\Admin\Settings;

use WebberZone\Contextual_Related_Posts\Admin\Dialog;

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Settings API wrapper class
 *
 * @version 3.0.0
 * @since 3.5.0
 */
class Settings_API {

	/**
	 * Current version number
	 *
	 * @var   string
	 */
	public const VERSION = '3.0.0';

	/**
	 * Settings Key.
	 *
	 * @var string Settings Key.
	 */
	public $settings_key;

	/**
	 * Prefix which is used for creating the unique filters and actions.
	 *
	 * @var string Prefix.
	 */
	public $prefix;

	/**
	 * Translation strings.
	 *
	 * @see set_translation_strings()
	 *
	 * @var array Translation strings.
	 */
	public $translation_strings;

	/**
	 * Menus.
	 *
	 * @var array Menus.
	 */
	public $menus = array();

	/**
	 * Menu pages.
	 *
	 * @var array Menu pages.
	 */
	public $menu_pages = array();

	/**
	 * Default navigation tab.
	 *
	 * @var string Default navigation tab.
	 */
	protected $default_tab;

	/**
	 * Version used for cache-busting enqueued assets. Pass the plugin's own
	 * version via props so every plugin release refreshes browser caches.
	 *
	 * @var string
	 */
	protected $version = self::VERSION;

	/**
	 * Settings page.
	 *
	 * @var string Settings page.
	 */
	public $settings_page = '';

	/**
	 * Admin Footer Text. Displayed at the bottom of the plugin settings page.
	 *
	 * @var string Admin Footer Text.
	 */
	protected $admin_footer_text;

	/**
	 * Array containing the settings' sections.
	 *
	 * @var array Settings sections array.
	 */
	protected $settings_sections = array();

	/**
	 * Array containing the settings' fields.
	 *
	 * @var array Settings fields array.
	 */
	protected $registered_settings = array();

	/**
	 * Array containing the settings' fields that need to be upgraded to the current Settings API.
	 *
	 * @var array Settings fields array.
	 */
	protected $upgraded_settings = array();

	/**
	 * Help sidebar content.
	 *
	 * @var string Admin Footer Text.
	 */
	protected $help_sidebar;

	/**
	 * Array of help tabs.
	 *
	 * @var array Settings sections array.
	 */
	protected $help_tabs = array();

	/**
	 * Settings form.
	 *
	 * @var object Settings form.
	 */
	public $settings_form;

	/**
	 * Main constructor class.
	 *
	 * @param string $settings_key              Settings key.
	 * @param string $prefix                    Prefix. Used for actions and filters.
	 * @param mixed  $args                      {
	 *     Array or string of arguments. Default is blank array.
	 *     @type array  $translation_strings    Translation strings.
	 *     @type array  $settings_sections      Settings sections.
	 *     @type array  $props                  Properties.
	 *     @type array  $registered_settings    Registered settings.
	 *     @type array  $upgraded_settings      Upgraded settings.
	 * }
	 */
	public function __construct( $settings_key, $prefix, $args ) {

		if ( ! defined( 'WZ_SETTINGS_API_VERSION' ) ) {
			define( 'WZ_SETTINGS_API_VERSION', self::VERSION ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
		}

		$this->settings_key = $settings_key;
		$this->prefix       = $prefix;

		$defaults = array(
			'translation_strings' => array(),
			'props'               => array(),
			'settings_sections'   => array(),
			'registered_settings' => array(),
			'upgraded_settings'   => array(),
		);
		$args     = wp_parse_args( $args, $defaults );

		$this->hooks();
		$this->set_translation_strings( $args['translation_strings'] );
		$this->set_props( $args['props'] );
		$this->set_sections( $args['settings_sections'] );
		$this->set_registered_settings( $args['registered_settings'] );
		$this->set_upgraded_settings( $args['upgraded_settings'] );
	}

	/**
	 * Adds the functions to the appropriate WordPress hooks.
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'admin_menu' ), 11 );
		add_action( 'admin_init', array( $this, 'admin_init' ) );
		add_filter( 'admin_footer_text', array( $this, 'admin_footer_text' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ) );
		add_filter( 'admin_body_class', array( $this, 'admin_body_class' ) );
	}

	/**
	 * Filters the CSS classes for the body tag in the admin.
	 *
	 * @param string $classes Space-separated list of CSS classes.
	 * @return string Space-separated list of CSS classes.
	 */
	public function admin_body_class( $classes ) {
		$current_screen = get_current_screen();

		if ( in_array( $current_screen->id, $this->menu_pages, true ) ) {
			$classes .= " {$this->prefix}-dashboard-page";
		}
		return $classes;
	}

	/**
	 * Sets properties.
	 *
	 * @param array|string $args {
	 *     Array or string of arguments. Default is blank array.
	 *
	 *     @type array  $menus             Array of admin menus. See add_custom_menu_page() for more info.
	 *     @type string $default_tab       Default tab.
	 *     @type string $admin_footer_text Admin footer text.
	 *     @type string $help_sidebar      Help sidebar.
	 *     @type array  $help_tabs         Help tabs.
	 * }
	 */
	public function set_props( $args ) {

		$defaults = array(
			'menus'             => array(),
			'default_tab'       => 'general',
			'admin_footer_text' => '',
			'help_sidebar'      => '',
			'help_tabs'         => array(),
			'version'           => self::VERSION,
		);

		$args = wp_parse_args( $args, $defaults );

		foreach ( $args as $name => $value ) {
			$this->$name = $value;
		}
	}

	/**
	 * Sets translation strings.
	 *
	 * @param array $strings {
	 *     Array of translation strings.
	 *
	 *     @type string $page_title           Page title.
	 *     @type string $menu_title           Menu title.
	 *     @type string $page_header          Page header.
	 *     @type string $reset_message        Reset message.
	 *     @type string $success_message      Success message.
	 *     @type string $save_changes         Save changes button label.
	 *     @type string $reset_settings       Reset settings button label.
	 *     @type string $reset_button_confirm Reset button confirmation message.
	 *     @type string $reset_button_title   Reset dialog title.
	 *     @type string $reset_confirm_label  Reset dialog confirmation button label.
	 *     @type string $cancel_label         Dialog cancel button label.
	 * }
	 *
	 * @return void
	 */
	public function set_translation_strings( $strings ) {

		// Args prefixed with an underscore are reserved for internal use.
		$defaults = array(
			'page_header'           => '',
			'reset_message'         => 'Settings have been reset to their default values. Reload this page to view the updated settings.',
			'success_message'       => 'Settings updated.',
			'save_changes'          => 'Save Changes',
			'reset_settings'        => 'Reset all settings',
			'reset_button_confirm'  => 'Do you really want to reset all these settings to their default values?',
			'reset_button_title'    => 'Reset settings?',
			'reset_confirm_label'   => 'Reset all settings',
			'cancel_label'          => 'Cancel',
			'button_label'          => 'Choose File',
			'previous_saved'        => 'Previously saved',
			'repeater_new_item'     => 'New Item',
			'repeater_move_up'      => 'Move item up',
			'repeater_move_down'    => 'Move item down',
			'repeater_remove_item'  => 'Remove item',
			'required_label'        => 'Required',
			'tom_select_no_results' => 'No results found for "%s"',
			'search_placeholder'    => 'Search settings',
			'search_no_results'     => 'No settings found. Try a different search term.',
			'search_clear'          => 'Clear search',
			'search_results_single' => '%d setting found.',
			'search_results_plural' => '%d settings found.',
			'search_matches_label'  => 'matching settings',
		);

		$strings = wp_parse_args( $strings, $defaults );

		$this->translation_strings = $strings;
	}

	/**
	 * Set settings sections
	 *
	 * @param array $sections Setting sections array in the format of: id => Title.
	 * @return object Class object.
	 */
	public function set_sections( $sections ) {
		$this->settings_sections = (array) $sections;

		return $this;
	}

	/**
	 * Add a single section
	 *
	 * @param array $section New Section.
	 * @return object Object of the class instance.
	 */
	public function add_section( $section ) {
		$this->settings_sections[] = $section;

		return $this;
	}

	/**
	 * Set the settings fields for registered settings.
	 *
	 * @param array $registered_settings {
	 *     Array of settings in format id => attributes.
	 *          @type string $section           Section title.
	 *          @type string $id                Field ID.
	 *          @type string $name              Field name.
	 *          @type string $desc              Field description.
	 *          @type string $type              Field type.
	 *          @type string $options           Field default option(s).
	 *          @type string $max               Field max. Applicable for numbers.
	 *          @type string $min               Field min. Applicable for numbers.
	 *          @type string $step              Field step. Applicable for numbers.
	 *          @type string $size              Field size. Applicable for text and textarea.
	 *          @type string $field_class       CSS class.
	 *          @type array  $field_attributes  HTML Attributes in the form of attribute => value.
	 *          @type string $placeholder       Placeholder. Applicable for text and textarea.
	 *          @type string $sanitize_callback Sanitize callback.
	 *    }
	 * }
	 *                                   }
	 * @return object Object of the class instance.
	 */
	public function set_registered_settings( $registered_settings ) {
		$this->registered_settings = (array) $registered_settings;

		return $this;
	}

	/**
	 * Set the settings fields for settings to upgrade.
	 *
	 * @param array $upgraded_settings Settings array.
	 * @return object Object of the class instance.
	 */
	public function set_upgraded_settings( $upgraded_settings = array() ) {
		$this->upgraded_settings = (array) $upgraded_settings;

		return $this;
	}

	/**
	 * Add a menu page to the WordPress admin area.
	 *
	 * @param array $menu Array of settings for the menu page.
	 *
	 * @return string|false The resulting page’s hook_suffix, or false if the user does not have the capability required.
	 */
	public function add_custom_menu_page( $menu ) {
		$defaults = array(

			// Modes: submenu, management, options, theme, plugins, users, dashboard, posts, media, links, pages, comments.
			'type'        => 'submenu',

			// Submenu default settings.
			'parent_slug' => 'options-general.php',
			'page_title'  => '',
			'menu_title'  => '',
			'capability'  => $this->get_capability_for_menu(),
			'menu_slug'   => '',
			'function'    => array( $this, 'plugin_settings' ),

			// Menu default settings.
			'icon_url'    => 'dashicons-admin-generic',
			'position'    => null,

		);
		$menu = wp_parse_args( $menu, $defaults );

		$menu_page = false;

		switch ( $menu['type'] ) {
			case 'submenu':
				$menu_page = add_submenu_page(
					$menu['parent_slug'],
					$menu['page_title'],
					$menu['menu_title'],
					$menu['capability'],
					$menu['menu_slug'],
					$menu['function'],
					$menu['position']
				);
				break;
			case 'management':
			case 'options':
			case 'theme':
			case 'plugins':
			case 'users':
			case 'dashboard':
			case 'posts':
			case 'media':
			case 'links':
			case 'pages':
			case 'comments':
				$f = 'add_' . $menu['type'] . '_page';
				if ( function_exists( $f ) ) {
					$menu_page = $f(
						$menu['page_title'],
						$menu['menu_title'],
						$menu['capability'],
						$menu['menu_slug'],
						$menu['function'],
						$menu['position']
					);
				}
				break;
			default:
				$menu_page = add_menu_page(
					$menu['page_title'],
					$menu['menu_title'],
					$menu['capability'],
					$menu['menu_slug'],
					$menu['function'],
					$menu['icon_url'],
					$menu['position']
				);
				break;
		}

		return $menu_page;
	}


	/**
	 * Add admin menu.
	 */
	public function admin_menu() {
		foreach ( $this->menus as $menu ) {
			$menu_page = $this->add_custom_menu_page( $menu );

			$this->menu_pages[ $menu['menu_slug'] ] = $menu_page;
			if ( isset( $menu['settings_page'] ) && $menu['settings_page'] ) {
				$this->settings_page = $menu_page;
			}
		}

		// Load the settings contextual help.
		add_action( 'load-' . $this->settings_page, array( $this, 'settings_help' ) );
	}

	/**
	 * Get the appropriate capability for the menu based on the user's roles and settings.
	 *
	 * @param array    $roles Array of roles to check.
	 * @param string   $base_capability The default capability.
	 * @param \WP_User $current_user The current user object.
	 * @param array    $role_capabilities Array of role capabilities.
	 * @return string The capability to use for the menu.
	 */
	public static function get_capability_for_menu( $roles = array(), $base_capability = 'manage_options', $current_user = null, $role_capabilities = array() ) {
		if ( ! $current_user ) {
			$current_user = wp_get_current_user();
		}

		if ( empty( $roles ) || in_array( 'administrator', $current_user->roles, true ) ) {
			return $base_capability;
		}

		if ( empty( $role_capabilities ) ) {
			$role_capabilities = array(
				'editor'      => 'edit_others_posts',
				'author'      => 'publish_posts',
				'contributor' => 'edit_posts',
				'subscriber'  => 'read',
			);
		}

		foreach ( $current_user->roles as $role ) {
			if ( in_array( $role, $roles, true ) && isset( $role_capabilities[ $role ] ) ) {
				return $role_capabilities[ $role ];
			}
		}

		return $base_capability;
	}

	/**
	 * Enqueue scripts and styles.
	 *
	 * @param string $hook The current admin page.
	 */
	public function admin_enqueue_scripts( $hook ) {

		$minimize = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';

		// Settings API scripts.
		wp_register_script(
			'wz-' . $this->prefix . '-admin',
			plugins_url( 'js/settings-admin-scripts' . $minimize . '.js', __FILE__ ),
			array( 'jquery', 'wp-color-picker', 'jquery-ui-tabs' ),
			$this->version,
			true
		);
		wp_register_script(
			'wz-' . $this->prefix . '-codemirror',
			plugins_url( 'js/apply-cm' . $minimize . '.js', __FILE__ ),
			array( 'jquery', 'underscore', 'code-editor' ),
			$this->version,
			true
		);
		wp_register_script(
			'wz-' . $this->prefix . '-media-selector',
			plugins_url( 'js/media-selector' . $minimize . '.js', __FILE__ ),
			array( 'jquery', 'media-editor', 'media-views' ),
			$this->version,
			true
		);
		wp_register_style(
			'wz-' . $this->prefix . '-admin',
			plugins_url( 'css/admin-style' . $minimize . '.css', __FILE__ ),
			array( 'wp-color-picker' ),
			$this->version
		);

		// Tom Select scripts and styles.
		wp_register_style(
			'wz-' . $this->prefix . '-tom-select',
			plugins_url( 'css/tom-select.min.css', __FILE__ ),
			array(),
			$this->version
		);
		wp_register_script(
			'wz-' . $this->prefix . '-tom-select',
			plugins_url( 'js/tom-select.complete.min.js', __FILE__ ),
			array( 'jquery' ),
			$this->version,
			true
		);
		wp_register_script(
			'wz-' . $this->prefix . '-tom-select-init',
			plugin_dir_url( __FILE__ ) . 'js/tom-select-init' . $minimize . '.js',
			array( 'jquery', 'wz-' . $this->prefix . '-tom-select' ),
			$this->version,
			true
		);
		wp_localize_script(
			"wz-{$this->prefix}-admin",
			'WebberSettingsAdmin',
			array(
				'prefix'       => $this->prefix,
				'settings_key' => $this->settings_key,
				'strings'      => array(
					'search_no_results'     => esc_html( $this->translation_strings['search_no_results'] ?? 'No settings found. Try a different search term.' ),
					'search_results_single' => esc_html( $this->translation_strings['search_results_single'] ?? '%d setting found.' ),
					'search_results_plural' => esc_html( $this->translation_strings['search_results_plural'] ?? '%d settings found.' ),
					'search_matches_label'  => esc_html( $this->translation_strings['search_matches_label'] ?? 'matching settings' ),
				),
			)
		);

		if ( $hook === $this->settings_page ) {
			$args = array(
				'strings' => array(
					'no_results' => isset( $this->translation_strings['tom_select_no_results'] ) ? esc_html( $this->translation_strings['tom_select_no_results'] ) : 'No results found for "%s"',
				),
			);
			self::enqueue_scripts_styles( $this->prefix, $args );
		}
	}

	/**
	 * Enqueues all scripts, styles, settings, and templates necessary to use the Settings API.
	 *
	 * @param string $prefix Prefix which is used for creating the unique filters and actions.
	 * @param array  $args   Array of arguments.
	 */
	public static function enqueue_scripts_styles( $prefix, $args = array() ) {
		Dialog::enqueue_assets();

		wp_enqueue_media();

		wp_enqueue_code_editor(
			array(
				'type'       => 'text/html',
				'codemirror' => array(
					'indentUnit' => 2,
					'tabSize'    => 2,
				),
			)
		);

		wp_enqueue_script( "wz-{$prefix}-admin" );
		wp_enqueue_script( "wz-{$prefix}-codemirror" );
		wp_enqueue_script( "wz-{$prefix}-media-selector" );

		// Enqueue Tom Select.
		wp_enqueue_style( "wz-{$prefix}-tom-select" );
		wp_enqueue_script( "wz-{$prefix}-tom-select" );

		$defaults = array(
			'endpoint' => 'category',
			'strings'  => array(
				'no_results' => 'No results found for "%s"',
			),
		);

		$args = wp_parse_args( $args, $defaults );

		// Localize Tom Select settings.
		wp_localize_script(
			"wz-{$prefix}-tom-select-init",
			'WebberTomSelectSettings',
			$args
		);
		wp_enqueue_script( "wz-{$prefix}-tom-select-init" );

		wp_enqueue_style( 'wz-' . $prefix . '-admin' );
	}

	/**
	 * Initialize and registers the settings sections and fields to WordPress
	 *
	 * Usually this should be called at `admin_init` hook.
	 *
	 * This public function gets the initiated settings sections and fields. Then
	 * registers them to WordPress and ready for use.
	 */
	public function admin_init() {

		$settings_key = $this->settings_key;

		if ( false === get_option( $settings_key ) ) {
			add_option( $settings_key, $this->settings_defaults() );
		}

		$this->settings_form = new Settings_Form(
			array(
				'settings_key'        => $settings_key,
				'prefix'              => $this->prefix,
				'translation_strings' => $this->translation_strings,
			)
		);

		foreach ( $this->registered_settings as $section => $settings ) {

			add_settings_section(
				"{$settings_key}_{$section}", // ID used to identify this section and with which to register options.
				'', // No title, we will handle this via a separate function.
				'__return_false', // No callback function needed. We'll process this separately.
				"{$settings_key}_{$section}"  // Page on which these options will be added.
			);

			foreach ( $settings as $setting ) {

				$args = self::parse_field_args( $setting, $section );

				$id       = $args['id'];
				$name     = $args['name'];
				$type     = isset( $args['type'] ) ? $args['type'] : 'text';
				$callback = method_exists( $this->settings_form, "callback_{$type}" ) ? array( $this->settings_form, "callback_{$type}" ) : array( $this->settings_form, 'callback_missing' );
				$title    = $name;

				if ( ! in_array( $type, array( 'header', 'repeater' ), true ) ) {
					$title = sprintf(
						'<label for="%1$s">%2$s</label>',
						esc_attr( $this->settings_form->get_field_id( $args ) ),
						wp_kses_post( $name )
					);
				}

				// Tag header rows so the settings search can group fields under them.
				if ( 'header' === $type ) {
					$args['class'] = trim( ( $args['class'] ?? '' ) . ' wz-settings-header-row', " \t\n\r\0\x0B" );
				}

				add_settings_field(
					"{$settings_key}[{$id}]",     // ID of the settings field. We save it within the settings array.
					$title,                       // Label of the setting.
					$callback,                    // Function to handle the setting.
					"{$settings_key}_{$section}", // Page to display the setting. In our case it is the section as defined above.
					"{$settings_key}_{$section}", // Name of the section.
					$args
				);
			}
		}

			// Register the settings into the options table.
			register_setting(
				$settings_key,
				$settings_key,
				array(
					'type'              => 'object',
					'default'           => $this->settings_defaults(),
					'sanitize_callback' => array( $this, 'settings_sanitize' ),
					// The value is an open-ended map with no REST schema, and settings_sanitize() expects a form submission.
					'show_in_rest'      => false,
				)
			);
	}

	/**
	 * Flattens $this->registered_settings into $setting[id] => $setting[type] format.
	 *
	 * @return array Default settings
	 */
	public function get_registered_settings_types() {

		$options = array();

		// Populate some default values.
		foreach ( $this->registered_settings as $tab => $settings ) {
			foreach ( $settings as $option ) {
				$options[ $option['id'] ] = $option['type'];
			}
		}

		/**
		 * Filters the settings array.
		 *
		 * @param array   $options Default settings.
		 */
		return apply_filters( $this->prefix . '_get_settings_types', $options ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
	}


	/**
	 * Default settings.
	 *
	 * @return array Default settings
	 */
	public function settings_defaults() {

		$options = array();

		// Populate some default values.
		foreach ( $this->registered_settings as $tab => $settings ) {
			foreach ( $settings as $option ) {
				/**
				 * Skip settings that are not really settings.
				 *
				 * @param  array $non_setting_types Array of types which are not settings.
				 */
				$non_setting_types = apply_filters( $this->prefix . '_non_setting_types', array( 'header', 'descriptive_text' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound

				if ( in_array( $option['type'], $non_setting_types, true ) ) {
					continue;
				}

				// Base default per type.
				$options[ $option['id'] ] = ( 'checkbox' === $option['type'] ) ? 0 : '';

				// Prefer the explicit 'default' key when provided.
				if ( isset( $option['default'] ) ) {
					$options[ $option['id'] ] = $option['default'];
				} else {
					// Back-compat for legacy configs that used 'options' to store default values for text-like fields.
					if ( in_array( $option['type'], array( 'textarea', 'css', 'html', 'text', 'url', 'csv', 'color', 'numbercsv', 'postids', 'posttypes', 'number', 'wysiwyg', 'file', 'password' ), true ) && isset( $option['options'] ) ) {
						$options[ $option['id'] ] = $option['options'];
					}

					// Back-compat: when checkbox used 'options' truthy to indicate checked by default.
					if ( 'checkbox' === $option['type'] && ! empty( $option['options'] ) ) {
						$options[ $option['id'] ] = 1;
					}
				}
			}
		}

		$options = array_merge( $options, $this->upgraded_settings );

		/**
		 * Filters the default settings array.
		 *
		 * @param array $options Default settings.
		 */
		return apply_filters( $this->prefix . '_settings_defaults', $options ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
	}


	/**
	 * Get the default option for a specific key
	 *
	 * @param string $key Key of the option to fetch.
	 * @return mixed
	 */
	public function get_default_option( $key = '' ) {

		$default_settings = $this->settings_defaults();

		if ( array_key_exists( $key, $default_settings ) ) {
			return $default_settings[ $key ];
		} else {
			return false;
		}
	}


	/**
	 * Reset settings.
	 *
	 * @return void
	 */
	public function settings_reset() {
		delete_option( $this->settings_key );
	}

	/**
	 * Get sanitization callback for given Settings key.
	 *
	 * @param string $key Settings key.
	 *
	 * @return mixed Callback function or false if callback isn't found.
	 */
	public function get_sanitize_callback( $key = '' ) {
		if ( empty( $key ) ) {
			return false;
		}

		$settings_sanitize = new Settings_Sanitize(
			array(
				'settings_key' => $this->settings_key,
				'prefix'       => $this->prefix,
			)
		);

		// Iterate over registered fields and see if we can find proper callback.
		foreach ( $this->registered_settings as $section => $settings ) {
			foreach ( $settings as $setting ) {
				if ( $setting['id'] !== $key ) {
					continue;
				}

				if ( isset( $setting['sanitize_callback'] ) && is_callable( $setting['sanitize_callback'] ) ) {
					return $setting['sanitize_callback'];
				}

				$method = 'sanitize_' . $setting['type'] . '_field';

				// Field types with no callback of their own must still not store raw input.
				if ( ! is_callable( array( $settings_sanitize, $method ) ) ) {
					$method = 'sanitize_missing';
				}

				// Every callback receives the field configuration so choice fields can validate against their own options.
				$scalar_types = array( 'text', 'textarea', 'html', 'css', 'url', 'file', 'email', 'password', 'wysiwyg', 'number', 'csv', 'numbercsv', 'postids', 'color', 'datetime', 'select', 'radio', 'radiodesc' );
				$is_scalar    = in_array( $setting['type'], $scalar_types, true );

				return function ( $value ) use ( $settings_sanitize, $method, $setting, $is_scalar ) {
					// Arrays or objects in single-value fields (crafted POST or import) would fatal in the string sanitizers.
					if ( $is_scalar && ! is_scalar( $value ) && ! is_null( $value ) ) {
						$value = '';
					}
					return $settings_sanitize->$method( $value, $setting );
				};
			}
		}

		return false;
	}

	/**
	 * Get the settings keys that are rendered locked (disabled or pro-gated).
	 *
	 * @return array Map of settings key => true for each locked setting.
	 */
	public function get_locked_settings() {
		$locked = array();

		foreach ( $this->registered_settings as $settings ) {
			foreach ( $settings as $setting ) {
				if ( isset( $setting['id'] ) && ( ! empty( $setting['disabled'] ) || ! empty( $setting['pro'] ) ) ) {
					$locked[ $setting['id'] ] = true;
				}
			}
		}

		return $locked;
	}

	/**
	 * Sanitize the form data being submitted.
	 *
	 * @param  mixed $input Unsanitized input. An array for form submissions, but REST and WP-CLI may pass anything.
	 * @return array Sanitized array
	 */
	public function settings_sanitize( $input ) {
		// Set when a classic form is submitted; used only to pick the active tab below.
		$referrer = array();

		if ( ! empty( $_POST['_wp_http_referer'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			parse_str( sanitize_text_field( wp_unslash( $_POST['_wp_http_referer'] ) ), $referrer ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}

		// Check if we need to set to defaults.
		$reset = isset( $_POST['settings_reset'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( $reset ) {
			$this->settings_reset();
			$settings = get_option( $this->settings_key );

			add_settings_error( $this->prefix . '-notices', '', $this->translation_strings['reset_message'], 'error' );

			return $settings;
		}

		// Get the various settings we've registered.
		$settings       = get_option( $this->settings_key );
		$settings       = is_array( $settings ) ? $settings : array();
		$settings_types = $this->get_registered_settings_types();
		$locked         = $this->get_locked_settings();

		// Get the tab. This is also our settings' section.
		$tab = isset( $referrer['tab'] ) && is_string( $referrer['tab'] ) ? sanitize_key( $referrer['tab'] ) : $this->default_tab;
		if ( ! isset( $this->settings_sections[ $tab ] ) ) {
			$tab = $this->default_tab;
		}

		$input = is_array( $input ) ? $input : array();

		/**
		 * Filter the settings for the tab. e.g. prefix_settings_general_sanitize.
		 *
		 * @param  array $input Input unclean array
		 */
		$input = apply_filters( $this->prefix . '_settings_' . $tab . '_sanitize', $input ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound

		// Start from what is stored. Submitted values are merged back in below, once sanitized.
		$output = $settings;

		// Loop through each setting being saved and pass it through a sanitization filter.
		foreach ( $settings_types as $key => $type ) {
			/**
			 * Skip settings that are not really settings.
			 *
			 * @param  array $non_setting_types Array of types which are not settings.
			 */
			$non_setting_types = apply_filters( $this->prefix . '_non_setting_types', array( 'header', 'descriptive_text' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound

			if ( in_array( $type, $non_setting_types, true ) ) {
				continue;
			}

			if ( array_key_exists( $key, $input ) ) {
				$sanitize_callback = $this->get_sanitize_callback( $key );

				// If callback is set, call it.
				if ( $sanitize_callback ) {
					// The sanitizers unslash form input, but WordPress has already unslashed the option value.
					$output[ $key ] = call_user_func( $sanitize_callback, wp_slash( $input[ $key ] ) );
					continue;
				}
			}

			// Delete any key that is not present when we submit the input array.
			if ( ! isset( $input[ $key ] ) ) {
				// Disabled fields are never submitted, so a missing key must not delete them.
				if ( ! isset( $locked[ $key ] ) ) {
					unset( $output[ $key ] );
				}
			}
		}

		// Keys added by the tab filter are not registered settings, but must not be stored raw either.
		$settings_sanitize = new Settings_Sanitize(
			array(
				'settings_key' => $this->settings_key,
				'prefix'       => $this->prefix,
			)
		);

		foreach ( array_diff_key( $input, $settings_types ) as $key => $value ) {
			$output[ sanitize_text_field( (string) $key ) ] = $settings_sanitize->sanitize_missing( wp_slash( $value ) );
		}

		add_settings_error( $this->prefix . '-notices', '', $this->translation_strings['success_message'], 'updated' );

		/**
		 * Filter the settings array before it is returned.
		 *
		 * @param array $output Settings array.
		 * @param array $input  Input settings array.
		 */
		return apply_filters( $this->prefix . '_settings_sanitize', $output, $input ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
	}

	/**
	 * Render the settings page.
	 */
	public function plugin_settings() {
		?>
			<div class="wrap">
				<?php do_action( $this->prefix . '_settings_page_header_before' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound ?>
				<h1><?php echo esc_html( $this->translation_strings['page_header'] ); ?></h1>
				<?php do_action( $this->prefix . '_settings_page_header' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound ?>

				<?php
				// WordPress automatically calls settings_errors() on Settings pages.
				// Only call it manually on custom menu pages to prevent duplicates.
				$current_screen = get_current_screen();
				if ( $current_screen && 0 !== strpos( $current_screen->base, 'settings_page_' ) ) {
					settings_errors( $this->prefix . '-notices' );
				}
				?>

				<div id="poststuff">
				<div id="post-body" class="metabox-holder columns-2 wz-settings-post-body">
				<div id="post-body-content" class="wz-vertical-tabs">

				<?php $this->show_navigation(); ?>
				<?php $this->show_form(); ?>

				</div><!-- /#post-body-content -->

				<div id="postbox-container-1" class="postbox-container">

					<div id="side-sortables" class="meta-box-sortables ui-sortable">
					<?php
					$sidebar_file = dirname( __DIR__ ) . '/sidebar.php';
					if ( file_exists( $sidebar_file ) ) {
						include_once $sidebar_file;
					}
					?>
					</div><!-- /#side-sortables -->

				</div><!-- /#postbox-container-1 -->
				</div><!-- /#post-body -->
				<br class="clear" />
				</div><!-- /#poststuff -->

			</div><!-- /.wrap -->

			<?php
	}

	/**
	 * Show navigations as tab
	 *
	 * Shows all the settings section labels as tab
	 */
	public function show_navigation() {
		$requested_tab = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$active_tab    = isset( $this->settings_sections[ $requested_tab ] ) ? $requested_tab : $this->default_tab;

		$count = count( $this->settings_sections );

		// Don't show the navigation if only one section exists.
		if ( 1 === $count ) {
			return;
		}

		$html = '<ul class="nav-tab-wrapper">';

		// Settings search box. Rendered via wp_kses() with an extended allowed list below as
		// wp_kses_post() strips input and button tags.
		$search_box = sprintf(
			'<li class="wz-settings-search-wrap">' .
			'<label class="screen-reader-text" for="%1$s">%2$s</label>' .
			'<span class="wz-settings-search-box">' .
			'<input type="search" id="%1$s" class="wz-settings-search" placeholder="%2$s" autocomplete="off" />' .
			'<button type="button" class="wz-settings-search-clear" aria-label="%3$s" hidden><span aria-hidden="true">&times;</span></button>' .
			'</span>' .
			'<span class="wz-settings-search-status screen-reader-text" role="status" aria-live="polite"></span>' .
			'</li>',
			esc_attr( "{$this->prefix}-settings-search" ),
			esc_attr( $this->translation_strings['search_placeholder'] ?? 'Search settings' ),
			esc_attr( $this->translation_strings['search_clear'] ?? 'Clear search' )
		);

		foreach ( $this->settings_sections as $tab_id => $tab_name ) {

			$active = $active_tab === $tab_id ? 'ui-tabs-active' : '';

			$html .= sprintf(
				'<li class="%s"><a href="#%s" title="%s" class="nav-tab">%s</a></li>',
				esc_attr( $active ),
				esc_attr( $tab_id ),
				esc_attr( $tab_name ),
				esc_html( $tab_name )
			);

		}

		$html .= sprintf(
			'<li class="wz-settings-nav-save"><button type="submit" class="button button-primary" name="submit" form="%1$s">%2$s</button></li>',
			esc_attr( "{$this->prefix}-settings-form" ),
			esc_html( $this->translation_strings['save_changes'] )
		);

		$html .= '</ul>';

		$allowed_html           = wp_kses_allowed_html( 'post' );
		$allowed_html['input']  = array(
			'type'         => true,
			'id'           => true,
			'class'        => true,
			'placeholder'  => true,
			'autocomplete' => true,
		);
		$allowed_html['button'] = array(
			'type'       => true,
			'class'      => true,
			'name'       => true,
			'form'       => true,
			'aria-label' => true,
			'hidden'     => true,
		);
		$allowed_html['span']   = array_merge(
			(array) ( $allowed_html['span'] ?? array() ),
			array(
				'class'       => true,
				'role'        => true,
				'aria-live'   => true,
				'aria-hidden' => true,
			)
		);

		$html = str_replace( '<ul class="nav-tab-wrapper">', '<ul class="nav-tab-wrapper">' . $search_box, $html );

		echo wp_kses( $html, $allowed_html );
	}

	/**
	 * Show the section settings forms
	 *
	 * This public function displays every sections in a different form
	 */
	public function show_form() {
		/**
		 * Filter the URL the settings form posts to.
		 *
		 * @param string $form_action  URL the settings form posts to.
		 * @param string $settings_key Settings key.
		 */
		$form_action = apply_filters( $this->prefix . '_settings_form_action', 'options.php', $this->settings_key ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
		?>

			<form method="post" action="<?php echo esc_url( $form_action ); ?>" id="<?php echo esc_attr( "{$this->prefix}-settings-form" ); ?>">

			<?php settings_fields( $this->settings_key ); ?>

			<?php foreach ( $this->settings_sections as $tab_id => $tab_name ) : ?>

				<div id="<?php echo esc_attr( $tab_id ); ?>">
					<h2 class="wz-section-title" tabindex="-1"><?php echo esc_html( $tab_name ); ?></h2>
					<table class="form-table">
					<?php
						do_settings_fields( $this->prefix . '_settings_' . $tab_id, $this->prefix . '_settings_' . $tab_id );
					?>
					</table>
					<p>
					<?php
						// Default submit button.
						submit_button(
							$this->translation_strings['save_changes'],
							'primary',
							'submit',
							false
						);

					echo '&nbsp;&nbsp;';

					// Reset button.
					submit_button(
						$this->translation_strings['reset_settings'],
						'secondary',
						'settings_reset',
						false,
						array(
							'data-wz-confirm'             => $this->translation_strings['reset_button_confirm'],
							'data-wz-confirm-title'       => $this->translation_strings['reset_button_title'],
							'data-wz-confirm-label'       => $this->translation_strings['reset_confirm_label'],
							'data-wz-cancel-label'        => $this->translation_strings['cancel_label'],
							'data-wz-confirm-destructive' => 'true',
							'disabled'                    => 'disabled',
							'data-wz-enable-with-js'      => '1',
						)
					);

					echo '&nbsp;&nbsp;';

					/**
					 * Action to add more buttons in each tab.
					 *
					 * @param string $tab_id            Tab ID.
					 * @param string $tab_name          Tab name.
					 * @param array  $settings_sections Settings sections.
					 */
					do_action( $this->prefix . '_settings_form_buttons', $tab_id, $tab_name, $this->settings_sections ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
					?>
					</p>
					<p class="wz-modified-legend"><span class="wz-modified-dot"></span><?php echo esc_html( $this->translation_strings['modified_legend'] ?? 'Setting modified from its default value' ); ?></p>
				</div><!-- /#tab_id-->

				<?php endforeach; ?>

			</form>

			<?php
	}

	/**
	 * Add rating links to the admin dashboard
	 *
	 * @param string $footer_text The existing footer text.
	 * @return string Updated Footer text
	 */
	public function admin_footer_text( $footer_text ) {

		if ( ! empty( $this->admin_footer_text ) && get_current_screen()->id === $this->settings_page ) {

			$text = $this->admin_footer_text;

			return str_replace( '</span>', '', $footer_text ) . ' | ' . $text . '</span>';
		} else {
			return $footer_text;
		}
	}

	/**
	 * Function to add the contextual help in the settings page.
	 */
	public function settings_help() {
		$screen = get_current_screen();

		if ( $screen->id !== $this->settings_page ) {
			return;
		}

		$screen->set_help_sidebar( $this->help_sidebar );

		foreach ( $this->help_tabs as $tab ) {
			$screen->add_help_tab( $tab );
		}
	}

	/**
	 * Parse field arguments with defaults.
	 *
	 * @param array  $field   Field arguments.
	 * @param string $section Section name.
	 *
	 * @return array Parsed field arguments.
	 */
	public static function parse_field_args( $field, $section = '' ) {
		$defaults = array(
			'id'               => null,
			'name'             => '',
			'desc'             => '',
			'type'             => 'text',
			'size'             => null,
			'options'          => '',
			'default'          => '',
			'min'              => 0,
			'max'              => 999999,
			'step'             => 1,
			'field_class'      => '',
			'field_attributes' => array(),
			'placeholder'      => '',
			'readonly'         => false,
			'required'         => false,
			'disabled'         => false,
			'pro'              => false,
			'section'          => $section,
		);

		$field = wp_parse_args( $field, $defaults );

		// Add required indicator to field name if the field is required.
		if ( ! empty( $field['required'] ) && true === $field['required'] ) {
			$field['name'] = sprintf( '%s <span class="required" title="%s">*</span>', $field['name'], 'Required' );
		}

		return $field;
	}

	/**
	 * Get the encryption key for API key encryption/decryption.
	 *
	 * @param string $prefix Optional prefix for fallback key.
	 * @return string The encryption key.
	 */
	public static function get_encryption_key( $prefix = '' ) {
		$fallback = $prefix ? str_replace( '-', '_', $prefix ) . '_encryption_fallback' : 'settings_api_encryption_fallback';
		return defined( 'AUTH_SALT' ) ? AUTH_SALT : ( defined( 'SECURE_AUTH_SALT' ) ? SECURE_AUTH_SALT : hash( 'sha256', __NAMESPACE__ . $fallback ) );
	}

	/**
	 * Encrypts an API key using either OpenSSL or Sodium, if available.
	 *
	 * @param string $key The API key to encrypt.
	 * @param string $prefix Optional prefix for fallback key.
	 * @return string The encrypted API key, or the plain text key if no secure method is available.
	 */
	public static function encrypt_api_key( $key, $prefix = '' ) {
		if ( empty( $key ) ) {
			return '';
		}

		// Use OpenSSL if available.
		if ( extension_loaded( 'openssl' ) ) {
			$iv_length = openssl_cipher_iv_length( 'aes-256-cbc' );
			$iv        = openssl_random_pseudo_bytes( $iv_length );
			$encrypted = openssl_encrypt( $key, 'aes-256-cbc', self::get_encryption_key( $prefix ), 0, $iv );

			// Store IV + ciphertext in hex format.
			return 'enc:' . bin2hex( $iv . $encrypted );
		}

		// Use Sodium (libsodium) if OpenSSL is unavailable.
		if ( extension_loaded( 'sodium' ) ) {
			$sodium_key = substr( hash( 'sha256', self::get_encryption_key( $prefix ), true ), 0, SODIUM_CRYPTO_SECRETBOX_KEYBYTES );
			$nonce      = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
			$encrypted  = sodium_crypto_secretbox( $key, $nonce, $sodium_key );

			return 'enc:' . sodium_bin2hex( $nonce . $encrypted );
		}

		return $key;
	}

	/**
	 * Decrypts an API key using either OpenSSL or Sodium, if available.
	 *
	 * @param string $encrypted_key The encrypted API key to decrypt.
	 * @param string $prefix Optional prefix for fallback key.
	 * @return string The decrypted API key, or the encrypted key if no secure method is available.
	 */
	public static function decrypt_api_key( $encrypted_key, $prefix = '' ) {
		if ( empty( $encrypted_key ) ) {
			return '';
		}

		// If the key doesn't start with 'enc:', it's not encrypted.
		if ( strpos( $encrypted_key, 'enc:' ) !== 0 ) {
			return $encrypted_key;
		}

		// Remove the 'enc:' prefix.
		$encrypted_key = substr( $encrypted_key, 4 );

		// Try OpenSSL decryption.
		if ( extension_loaded( 'openssl' ) ) {
			$data = hex2bin( $encrypted_key );
			if ( false === $data ) {
				return '';
			}

			$iv_length  = openssl_cipher_iv_length( 'aes-256-cbc' );
			$iv         = mb_substr( $data, 0, $iv_length, '8bit' );
			$ciphertext = mb_substr( $data, $iv_length, null, '8bit' );

			$decrypted = openssl_decrypt( $ciphertext, 'aes-256-cbc', self::get_encryption_key( $prefix ), 0, $iv );
			return false === $decrypted ? '' : $decrypted;
		}

		// Try Sodium (libsodium) decryption.
		if ( extension_loaded( 'sodium' ) ) {
			$sodium_key = substr( hash( 'sha256', self::get_encryption_key( $prefix ), true ), 0, SODIUM_CRYPTO_SECRETBOX_KEYBYTES );
			$decoded    = sodium_hex2bin( $encrypted_key );

			if ( ! $decoded ) {
				return '';
			}

			$nonce      = mb_substr( $decoded, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES, '8bit' );
			$ciphertext = mb_substr( $decoded, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES, null, '8bit' );
			$decrypted  = sodium_crypto_secretbox_open( $ciphertext, $nonce, $sodium_key );

			return false === $decrypted ? '' : $decrypted;
		}

		return $encrypted_key;
	}
}
