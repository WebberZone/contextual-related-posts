<?php
/**
 * Generates the Tools page.
 *
 * @since 3.5.0
 *
 * @package Contextual_Related_Posts
 */

namespace WebberZone\Contextual_Related_Posts\Admin;

use WebberZone\Contextual_Related_Posts\Util\Cache;
use WebberZone\Contextual_Related_Posts\Util\Helpers;
use WebberZone\Contextual_Related_Posts\Util\Hook_Registry;
use WebberZone\Contextual_Related_Posts\Util\Migration_Service;

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Tools page class.
 */
class Tools_Page {

	const BATCH_SIZE = 100;

	/**
	 * Index types keyed by posts table and index name.
	 *
	 * @since 4.7.0
	 *
	 * @var array
	 */
	private static $posts_indexes = array();

	/**
	 * Parent Menu ID.
	 *
	 * @since 3.5.0
	 *
	 * @var string Parent Menu ID.
	 */
	public $parent_id;

	/**
	 * Constructor.
	 */
	public function __construct() {
		Hook_Registry::add_action( 'admin_menu', array( $this, 'admin_menu' ) );
		Hook_Registry::add_action( 'admin_init', array( $this, 'process_settings_export' ) );
		// After Settings_API::admin_init() (priority 10) registers the sanitize callback that update_option() applies.
		Hook_Registry::add_action( 'admin_init', array( $this, 'process_settings_import' ), 11 );
		Hook_Registry::add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ) );
		Hook_Registry::add_action( 'wp_ajax_crp_migrate_meta', array( $this, 'migrate_meta_batch' ) );
		Hook_Registry::add_action( 'wp_ajax_crp_undo_migrate_meta', array( $this, 'undo_migrate_meta_batch' ) );
	}

	/**
	 * Admin Menu.
	 *
	 * @since 3.5.0
	 */
	public function admin_menu() {

		$this->parent_id = add_management_page(
			esc_html__( 'Contextual Related Posts Tools', 'contextual-related-posts' ),
			esc_html__( 'Related Posts Tools', 'contextual-related-posts' ),
			'manage_options',
			'crp_tools_page',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Render the tools settings page.
	 *
	 * @since 3.5.0
	 *
	 * @return void
	 */
	public static function render_page() {

		/* Recreate indices */
		if ( ( isset( $_POST['crp_recreate_indices'] ) ) && ( check_admin_referer( 'crp-tools-settings' ) ) ) {
			Db::delete_fulltext_indexes();
			Db::create_fulltext_indexes();
			add_settings_error( 'crp-notices', '', esc_html__( 'Indices have been recreated', 'contextual-related-posts' ), 'success' );
		}

		/* Message for successful file import */
		if ( isset( $_GET['settings_import'] ) && 'success' === $_GET['settings_import'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			add_settings_error( 'crp-notices', '', esc_html__( 'Settings have been imported successfully', 'contextual-related-posts' ), 'updated' );
		}

		global $wpdb;

		// Get counts for migration.
		$migration_count = self::get_migration_count();
		$undo_count      = self::get_undo_count();

		ob_start();
		?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Contextual Related Posts Tools', 'contextual-related-posts' ); ?></h1>
		<?php
		/**
		 * Fires just below the heading on the Contextual Related Posts tools page.
		 *
		 * @since 4.0.0
		 */
		do_action( 'crp_tools_page_header' );
		?>

		<?php settings_errors(); ?>

		<div id="poststuff">
		<div id="post-body" class="metabox-holder columns-2">
		<div id="post-body-content">

			<div class="postbox">
				<h2 id="crp-status"><span><?php esc_html_e( 'Status', 'contextual-related-posts' ); ?></span></h2>
				<div class="inside">
					<div class="crp-db-status">
						<?php echo self::get_status_report(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				</div>
			</div>

			<div class="postbox">
				<h2><span><?php esc_html_e( 'Clear cache', 'contextual-related-posts' ); ?></span></h2>
				<div class="inside">
					<p>
						<button type="button" name="cache_clear" class="button button-secondary" data-crp-clear-cache>
							<?php esc_html_e( 'Clear cache', 'contextual-related-posts' ); ?>
						</button>
					</p>
					<p class="description">
					<?php esc_html_e( 'Clear the Contextual Related Posts cache. This might take a while if you have a lot of posts.', 'contextual-related-posts' ); ?>
					</p>
				</div>
			</div>

			<div class="postbox">
				<h2 id="crp-recreate-fulltext-index"><span><?php esc_html_e( 'Recreate FULLTEXT index', 'contextual-related-posts' ); ?></span></h2>
				<div class="inside">
					<form method="post">
						<p>
							<?php
								printf(
									'<input name="crp_recreate_indices" type="submit" id="crp_recreate_indices" class="button button-secondary" value="%2$s" data-wz-confirm="%1$s" data-wz-confirm-title="%3$s" data-wz-confirm-label="%2$s" data-wz-cancel-label="%4$s" data-wz-confirm-destructive="true" onclick="return !!window.wzDialogV1 || window.confirm( this.getAttribute( \'data-wz-confirm\' ) );" disabled data-wz-enable-with-js />',
									esc_attr__( 'Are you sure you want to recreate the index?', 'contextual-related-posts' ),
									esc_attr__( 'Recreate Index', 'contextual-related-posts' ),
									esc_attr__( 'Recreate the FULLTEXT index?', 'contextual-related-posts' ),
									esc_attr__( 'Cancel', 'contextual-related-posts' )
								);
							?>
						</p>
						<p class="description">
							<?php esc_html_e( 'Recreate the FULLTEXT index that Contextual Related Posts uses to get the relevant related posts. This might take a lot of time to regenerate if you have a lot of posts.', 'contextual-related-posts' ); ?>
						</p>
						<p class="description"><?php esc_html_e( 'If the Recreate Index button fails, please run the following queries in phpMyAdmin or Adminer. Remember to backup your database first!', 'contextual-related-posts' ); ?></p>
						<div class="crp-code-wrapper">
							<?php $sql_queries = self::recreate_indices_sql(); ?>
							<pre id="crp-indices-sql"><code><?php echo implode( "\n", array_map( 'esc_html', $sql_queries ) ); ?></code></pre>
						</div>
						<?php wp_nonce_field( 'crp-tools-settings' ); ?>
					</form>
				</div>
			</div>

			<div class="postbox">
				<h2><span><?php esc_html_e( 'Export/Import settings', 'contextual-related-posts' ); ?></span></h2>
				<div class="inside">
					<form method="post">
						<p class="description">
						<?php esc_html_e( 'Export the plugin settings for this site as a .json file. This allows you to easily import the configuration into another site.', 'contextual-related-posts' ); ?>
						</p>
						<p><input type="hidden" name="crp_action" value="export_settings" /></p>
						<p>
						<?php submit_button( esc_html__( 'Export Settings', 'contextual-related-posts' ), 'primary', 'crp_export_settings', false ); ?>
						</p>
						<?php wp_nonce_field( 'crp_export_settings_nonce', 'crp_export_settings_nonce' ); ?>
					</form>

					<form method="post" enctype="multipart/form-data">
						<p class="description">
						<?php esc_html_e( 'Import the plugin settings from a .json file. This file can be obtained by exporting the settings on another site using the form above.', 'contextual-related-posts' ); ?>
						</p>
						<p>
							<input type="file" name="import_settings_file" />
						</p>
						<p>
						<?php submit_button( esc_html__( 'Import Settings', 'contextual-related-posts' ), 'primary', 'crp_import_settings', false ); ?>
						</p>
						<input type="hidden" name="crp_action" value="import_settings" />
						<?php wp_nonce_field( 'crp_import_settings_nonce', 'crp_import_settings_nonce' ); ?>
					</form>
				</div>
			</div>

			<?php if ( ! get_option( 'crp_meta_migration_done', false ) ) : ?>
			<div class="postbox">
				<h2 id="crp-migrate-post-meta"><span><?php esc_html_e( 'Migrate Post Meta', 'contextual-related-posts' ); ?></span></h2>
				<div class="inside">
					<p class="description">
					<?php esc_html_e( 'This tool migrates the old crp_post_meta array storage to individual meta keys for better performance and cleaner data structure.', 'contextual-related-posts' ); ?>
					<?php if ( $migration_count > 0 ) : ?>
						<br />
						<?php
						$count = number_format_i18n( $migration_count );
						/* translators: %s: number of posts */
						printf( esc_html__( '%s posts need migration.', 'contextual-related-posts' ), esc_html( $count ) );
						?>
					<?php endif; ?>
					</p>
					<p>
						<button type="button" id="crp_migrate_meta" class="button button-primary">
							<?php esc_html_e( 'Start Migration', 'contextual-related-posts' ); ?>
						</button>
					</p>
					<div id="crp-migration-progress" style="display: none;">
						<p><?php esc_html_e( 'Migration in progress...', 'contextual-related-posts' ); ?></p>
						<div class="progress-bar" style="width: 100%; background-color: #f1f1f1; border: 1px solid #ddd; height: 20px; margin: 10px 0;">
							<div id="crp-migration-bar" style="height: 100%; background-color: #007cba; width: 0%;"></div>
						</div>
						<p id="crp-migration-status"></p>
					</div>
					<?php wp_nonce_field( 'crp_migrate_meta_nonce', 'crp_migrate_meta_nonce' ); ?>
				</div>
			</div>
			<?php elseif ( get_option( 'crp_meta_migration_done', false ) ) : ?>
			<div class="postbox">
				<h2><span><?php esc_html_e( 'Migration Status', 'contextual-related-posts' ); ?></span></h2>
				<div class="inside">
					<p class="description">
					<?php esc_html_e( 'Migration completed. You can undo if needed.', 'contextual-related-posts' ); ?>
					<?php if ( $undo_count > 0 ) : ?>
						<br />
						<?php
						$count = number_format_i18n( $undo_count );
						/* translators: %s: number of posts */
						printf( esc_html__( '%s posts can be undone.', 'contextual-related-posts' ), esc_html( $count ) );
						?>
					<?php endif; ?>
					</p>
					<p>
						<button type="button" id="crp_undo_migration" class="button button-secondary">
							<?php esc_html_e( 'Undo Migration', 'contextual-related-posts' ); ?>
						</button>
					</p>
					<div id="crp-undo-progress" style="display: none;">
						<p><?php esc_html_e( 'Undo in progress...', 'contextual-related-posts' ); ?></p>
						<div class="progress-bar" style="width: 100%; background-color: #f1f1f1; border: 1px solid #ddd; height: 20px; margin: 10px 0;">
							<div id="crp-undo-bar" style="height: 100%; background-color: #dc3232; width: 0%;"></div>
						</div>
						<p id="crp-undo-status"></p>
					</div>
					<?php wp_nonce_field( 'crp_undo_migrate_meta_nonce', 'crp_undo_migrate_meta_nonce' ); ?>
				</div>
			</div>
			<?php endif; ?>

			<?php
			/**
			 * Action hook to add additional content to the Contextual Related Posts tools page.
			 *
			 * @since 4.0.0
			 */
			do_action( 'crp_admin_tools_page_content' );
			?>

		</div><!-- /#post-body-content -->

		<div id="postbox-container-1" class="postbox-container">

			<div id="side-sortables" class="meta-box-sortables ui-sortable">
			<?php include_once 'sidebar.php'; ?>
			</div><!-- /#side-sortables -->

		</div><!-- /#postbox-container-1 -->
		</div><!-- /#post-body -->
		<br class="clear" />
		</div><!-- /#poststuff -->

	</div><!-- /.wrap -->

		<?php
		echo ob_get_clean(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Get the rows shown in the Status box on the Tools page.
	 *
	 * Each row is an array with a 'label' (plain text) and a 'value' (HTML, already escaped).
	 *
	 * @since 4.5.0
	 *
	 * @param bool $network_wide Whether the report is rendered on the Network Admin Tools page.
	 * @return array Array of status rows keyed by row ID.
	 */
	public static function get_status_rows( $network_wide = false ) {
		$rows = array();

		$rows['plugin_version'] = array(
			'label' => __( 'Plugin version', 'contextual-related-posts' ),
			'value' => esc_html( WZ_CRP_VERSION ),
		);

		$rows['database_server'] = array(
			'label' => __( 'Database server', 'contextual-related-posts' ),
			'value' => esc_html( self::get_database_server_info() ),
		);

		$rows['persistent_object_cache'] = array(
			'label' => __( 'Persistent object cache', 'contextual-related-posts' ),
			'value' => self::status_label(
				wp_using_ext_object_cache(),
				__( 'Active', 'contextual-related-posts' ),
				__( 'Not active', 'contextual-related-posts' ),
				true
			),
		);

		// The remaining rows describe the current site's posts table and options.
		if ( ! $network_wide ) {
			$installed_db_version = get_option( 'crp_db_version', '0' );

			$rows['db_version'] = array(
				'label' => __( 'Database version', 'contextual-related-posts' ),
				'value' => sprintf(
					/* translators: 1: Installed database version, 2: Current database version. */
					esc_html__( 'Installed version %1$s / Current version %2$s', 'contextual-related-posts' ),
					self::status_label( WZ_CRP_DB_VERSION === $installed_db_version, $installed_db_version ),
					esc_html( WZ_CRP_DB_VERSION )
				),
			);

			$rows['fulltext_indexes'] = array(
				'label' => __( 'FULLTEXT indexes', 'contextual-related-posts' ),
				'value' => self::get_fulltext_indexes_status(),
			);

			$rows['posts_table'] = array(
				'label' => __( 'Posts table', 'contextual-related-posts' ),
				'value' => self::get_table_stats_html( self::get_table_stats( $GLOBALS['wpdb']->posts ) ),
			);

			$cache_status = Cache::get_status();
			$cache_value  = self::status_label(
				(bool) $cache_status['enabled'],
				__( 'Enabled', 'contextual-related-posts' ),
				__( 'Disabled', 'contextual-related-posts' ),
				true
			);
			if ( $cache_status['enabled'] ) {
				$cache_value .= '<br /><span class="description">' . sprintf(
					/* translators: 1: Number of cached entries, 2: Cache expiry time. */
					esc_html__( 'Cached entries: %1$s | Expiry: %2$s', 'contextual-related-posts' ),
					'<strong>' . esc_html( number_format_i18n( $cache_status['cache_count'] ) ) . '</strong>',
					'<strong>' . esc_html( $cache_status['expiration_human'] ) . '</strong>'
				) . '</span>';
			}

			$next_flush = wp_next_scheduled( 'crp_deferred_cache_flush' );
			if ( $next_flush ) {
				$cache_value .= '<br /><span class="description">' . sprintf(
					/* translators: %s: Human-readable time difference. */
					esc_html__( 'A full cache flush after a bulk update is scheduled in %s.', 'contextual-related-posts' ),
					esc_html( human_time_diff( time(), $next_flush ) )
				) . '</span>';
			}

			$rows['cache'] = array(
				'label' => __( 'Cache', 'contextual-related-posts' ),
				'value' => $cache_value,
			);

			if ( get_option( 'crp_meta_migration_done', false ) ) {
				$migration_value = self::status_label( true, __( 'Complete', 'contextual-related-posts' ) );
			} else {
				$migration_count = (int) self::get_migration_count();
				$migration_value = $migration_count > 0
					? self::status_label(
						false,
						sprintf(
							/* translators: %s: Number of posts. */
							_n( '%s post needs migration', '%s posts need migration', $migration_count, 'contextual-related-posts' ),
							number_format_i18n( $migration_count )
						)
					) . ' <a href="#crp-migrate-post-meta">' . esc_html__( 'Migrate post meta', 'contextual-related-posts' ) . '</a>'
					: self::status_label( true, __( 'Nothing to migrate', 'contextual-related-posts' ) );
			}

			$rows['meta_migration'] = array(
				'label' => __( 'Post meta migration', 'contextual-related-posts' ),
				'value' => $migration_value,
			);
		}

		/**
		 * Filter the rows shown in the Status box on the Tools page.
		 *
		 * @since 4.5.0
		 *
		 * @param array $rows         Array of status rows. Each row has a 'label' (plain text) and a 'value' (escaped HTML).
		 * @param bool  $network_wide Whether the report is rendered on the Network Admin Tools page.
		 */
		return apply_filters( 'crp_tools_status_rows', $rows, $network_wide );
	}

	/**
	 * Get the Status report shown on the Tools page.
	 *
	 * @since 4.5.0
	 *
	 * @param bool $network_wide Whether the report is rendered on the Network Admin Tools page.
	 * @return string HTML output for the status report.
	 */
	public static function get_status_report( $network_wide = false ) {
		$rows = self::get_status_rows( $network_wide );

		ob_start();
		?>
		<table class="form-table">
			<?php foreach ( $rows as $row ) : ?>
				<?php
				if ( empty( $row['label'] ) || ! isset( $row['value'] ) ) {
					continue;
				}
				?>
				<tr>
					<th scope="row"><?php echo esc_html( $row['label'] ); ?></th>
					<td><?php echo wp_kses_post( $row['value'] ); ?></td>
				</tr>
			<?php endforeach; ?>
		</table>
		<h3><?php esc_html_e( 'Copyable support report', 'contextual-related-posts' ); ?></h3>
		<textarea class="large-text code" rows="8" readonly aria-label="<?php esc_attr_e( 'Copyable support report', 'contextual-related-posts' ); ?>"><?php echo esc_textarea( self::get_status_report_text( $rows ) ); ?></textarea>
		<?php

		return ob_get_clean();
	}

	/**
	 * Convert status rows to a plain-text support report.
	 *
	 * @since 4.7.0
	 *
	 * @param array $rows Status rows.
	 * @return string Plain-text report.
	 */
	public static function get_status_report_text( $rows ) {
		$lines = array();

		foreach ( $rows as $row ) {
			if ( empty( $row['label'] ) || ! isset( $row['value'] ) ) {
				continue;
			}

			$value   = preg_replace( '~<a\b[^>]*href=["\']#crp-[^>]*>.*?</a>~is', '', $row['value'] );
			$value   = html_entity_decode( wp_strip_all_tags( str_replace( array( '<br />', '<br>', '<br/>' ), "\n", $value ) ), ENT_QUOTES, get_bloginfo( 'charset' ) );
			$lines[] = sanitize_text_field( $row['label'] ) . ': ' . trim( $value, " \n\r\t\v\x00" );
		}

		return implode( "\n", $lines );
	}

	/**
	 * Wrap a status value in a coloured label.
	 *
	 * @since 4.5.0
	 *
	 * @param bool   $ok         Whether the status is good.
	 * @param string $ok_text    Text to show when the status is good.
	 * @param string $bad_text   Optional. Text to show when the status is not good. Defaults to $ok_text.
	 * @param bool   $is_neutral Optional. Show the bad state in the default colour rather than red, e.g. for a disabled option.
	 * @return string Escaped HTML.
	 */
	public static function status_label( $ok, $ok_text, $bad_text = null, $is_neutral = false ) {
		if ( $ok ) {
			return '<span style="color: #006400;">' . esc_html( $ok_text ) . '</span>';
		}

		$text = null === $bad_text ? $ok_text : $bad_text;

		return $is_neutral
			? '<span>' . esc_html( $text ) . '</span>'
			: '<span style="color: #8B0000;">' . esc_html( $text ) . '</span>';
	}

	/**
	 * Get the database server type and version.
	 *
	 * @since 4.5.0
	 *
	 * @return string Database server description, e.g. "MySQL 8.0.36" or "MariaDB 10.11.6".
	 */
	public static function get_database_server_info() {
		global $wpdb;

		if ( Helpers::is_sqlite() ) {
			return 'SQLite';
		}

		$raw = (string) $wpdb->get_var( 'SELECT VERSION()' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		preg_match( '/([0-9]+\.[0-9]+\.[0-9]+)/', $raw, $matches );
		$version = $matches[1] ?? $wpdb->db_version();

		return ( false !== stripos( $raw, 'MariaDB' ) ? 'MariaDB ' : 'MySQL ' ) . $version;
	}

	/**
	 * Get the storage engine, estimated rows and size of a database table.
	 *
	 * @since 4.5.0
	 *
	 * @param string $table_name Full table name including prefix.
	 * @return array|false Array with 'engine', 'entries' and 'size' keys, or false if the table was not found.
	 */
	public static function get_table_stats( $table_name ) {
		global $wpdb;

		if ( Helpers::is_sqlite() ) {
			return false;
		}

		$status = $wpdb->get_row( $wpdb->prepare( 'SHOW TABLE STATUS LIKE %s', $wpdb->esc_like( $table_name ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( empty( $status ) ) {
			return false;
		}

		return array(
			'engine'  => isset( $status['Engine'] ) ? (string) $status['Engine'] : '',
			'entries' => isset( $status['Rows'] ) ? (int) $status['Rows'] : 0,
			'size'    => (int) ( $status['Data_length'] ?? 0 ) + (int) ( $status['Index_length'] ?? 0 ),
		);
	}

	/**
	 * Format table statistics for the Status box.
	 *
	 * @since 4.5.0
	 *
	 * @param array|false $stats Table statistics from get_table_stats().
	 * @return string Escaped HTML.
	 */
	public static function get_table_stats_html( $stats ) {
		if ( empty( $stats ) ) {
			return '<span class="description">' . esc_html__( 'Table statistics are not available.', 'contextual-related-posts' ) . '</span>';
		}

		return '<span class="description">' . sprintf(
			/* translators: 1: Storage engine, 2: Estimated number of rows, 3: Estimated table size. */
			esc_html__( 'Engine: %1$s | Estimated entries: %2$s | Estimated size: %3$s', 'contextual-related-posts' ),
			'<strong>' . esc_html( $stats['engine'] ) . '</strong>',
			'<strong>' . esc_html( number_format_i18n( $stats['entries'] ) ) . '</strong>',
			'<strong>' . esc_html( (string) size_format( $stats['size'] ) ) . '</strong>'
		) . '</span>';
	}

	/**
	 * Get the status of the FULLTEXT indexes on the posts table.
	 *
	 * @since 4.5.0
	 *
	 * @return string Escaped HTML.
	 */
	private static function get_fulltext_indexes_status() {
		if ( Helpers::is_sqlite() ) {
			return '<span class="description">' . esc_html__( 'FULLTEXT indexes are not used on SQLite.', 'contextual-related-posts' ) . '</span>';
		}

		$lines       = array();
		$all_present = true;
		$installed   = array_keys( self::get_posts_indexes(), 'FULLTEXT', true );
		$statuses    = Db::check_fulltext_indexes( $installed );
		$aliases     = Db::get_legacy_index_aliases();

		foreach ( $statuses as $index => $status ) {
			$is_installed = ! empty( $status['installed'] );
			$via_legacy   = ! in_array( $index, $installed, true ) && in_array( $aliases[ $index ] ?? '', $installed, true );
			$all_present  = $all_present && $is_installed;
			$lines[]      = sprintf(
				'<code>%1$s</code> %2$s: %3$s',
				esc_html( $index ),
				esc_html( $status['columns'] ?? '' ),
				self::status_label(
					$is_installed,
					$via_legacy ? __( 'Installed via legacy alias', 'contextual-related-posts' ) : __( 'Installed', 'contextual-related-posts' ),
					__( 'Not Installed', 'contextual-related-posts' )
				)
			);
		}

		$html = implode( '<br />', $lines );

		$index_version = (int) get_option( 'crp_index_version', 0 );
		$html         .= '<br /><span class="description">' . sprintf(
			/* translators: 1: Installed index schema version, 2: Current index schema version. */
			esc_html__( 'Index schema: installed %1$s / current %2$s', 'contextual-related-posts' ),
			esc_html( (string) $index_version ),
			esc_html( (string) Db::INDEX_VERSION )
		) . '</span>';

		$legacy_indexes = array_values( array_intersect( array_unique( array_values( $aliases ) ), $installed ) );
		$html          .= '<br /><span class="description">' . ( empty( $legacy_indexes )
			? esc_html__( 'Legacy index aliases: none found.', 'contextual-related-posts' )
			: sprintf(
				/* translators: %s: Comma-separated legacy index names. */
				esc_html__( 'Legacy index aliases still present: %s', 'contextual-related-posts' ),
				'<code>' . esc_html( implode( ', ', $legacy_indexes ) ) . '</code>'
			) ) . '</span>';

		if ( ! $all_present ) {
			$html .= '<br /><a href="#crp-recreate-fulltext-index">' . esc_html__( 'Recreate the FULLTEXT indexes', 'contextual-related-posts' ) . '</a>';
		}

		return $html;
	}

	/**
	 * Get the posts-table indexes for diagnostics and the SQL preview.
	 *
	 * @since 4.7.0
	 *
	 * @return array Index types keyed by name.
	 */
	private static function get_posts_indexes() {
		global $wpdb;
		$table_name = $wpdb->posts;

		if ( isset( self::$posts_indexes[ $table_name ] ) ) {
			return self::$posts_indexes[ $table_name ];
		}

		if ( Helpers::is_sqlite() ) {
			self::$posts_indexes[ $table_name ] = array();
			return self::$posts_indexes[ $table_name ];
		}

		$index_rows                         = $wpdb->get_results( "SHOW INDEX FROM {$wpdb->posts}", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		self::$posts_indexes[ $table_name ] = array_map( 'strtoupper', array_column( (array) $index_rows, 'Index_type', 'Key_name' ) );

		return self::$posts_indexes[ $table_name ];
	}

	/**
	 * Retrieves the SQL code to recreate the fulltext indexes.
	 *
	 * @since 3.5.0
	 */
	public static function recreate_indices_sql() {
		global $wpdb;

		$old_indexes = Db::get_old_fulltext_indexes();
		$new_indexes = Db::get_fulltext_indexes();

		// Aliases are included so a sibling plugin's legacy index is migrated, not left alongside.
		$all_indexes = array_unique(
			array_merge(
				array_keys( $old_indexes ),
				array_keys( $new_indexes ),
				array_values( Db::get_legacy_index_aliases() )
			)
		);

		$sql = array();

		$installed = self::get_posts_indexes();

		// Add DROP statements for all possible indexes.
		foreach ( $all_indexes as $index ) {
			if ( isset( $installed[ $index ] ) ) {
				$sql[] = "ALTER TABLE {$wpdb->posts} DROP INDEX {$index};";
			}
		}

		// Add ADD statements only for the new indexes.
		if ( ! empty( $new_indexes ) ) {
			foreach ( $new_indexes as $index => $value ) {
				$sql[] = "ALTER TABLE {$wpdb->posts} ADD FULLTEXT {$index} {$value};";
			}
		}

		/**
		 * Filter the SQL code to recreate the Fulltext indices.
		 *
		 * @since 3.5.0
		 *
		 * @param array $sql Array of SQL queries.
		 */
		$sql = apply_filters( 'crp_recreate_indices_sql', $sql );

		return $sql;
	}


	/**
	 * Process a settings export that generates a .json file of the shop settings
	 *
	 * @since 2.9.0
	 */
	public static function process_settings_export() {

		if ( empty( $_POST['crp_action'] ) || 'export_settings' !== $_POST['crp_action'] ) {
			return;
		}

		if ( ! isset( $_POST['crp_export_settings_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['crp_export_settings_nonce'] ), 'crp_export_settings_nonce' ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = get_option( 'crp_settings' );

		ignore_user_abort( true );

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=crp-settings-export-' . gmdate( 'm-d-Y' ) . '.json' );
		header( 'Expires: 0' );

		echo wp_json_encode( $settings );
		exit;
	}

	/**
	 * Process a settings import from a json file
	 *
	 * @since 2.9.0
	 */
	public static function process_settings_import() {

		if ( empty( $_POST['crp_action'] ) || 'import_settings' !== $_POST['crp_action'] ) {
			return;
		}

		if ( ! isset( $_POST['crp_import_settings_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['crp_import_settings_nonce'] ), 'crp_import_settings_nonce' ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$filename = 'import_settings_file';

		$tmp       = isset( $_FILES[ $filename ]['name'] ) ? explode( '.', sanitize_file_name( wp_unslash( $_FILES[ $filename ]['name'] ) ) ) : array();
		$extension = end( $tmp );

		if ( 'json' !== $extension ) {
			wp_die( esc_html__( 'Please upload a valid .json file', 'contextual-related-posts' ) );
		}

		$import_file = isset( $_FILES[ $filename ]['tmp_name'] ) ? ( wp_unslash( $_FILES[ $filename ]['tmp_name'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( empty( $import_file ) || ! is_uploaded_file( $import_file ) ) {
			wp_die( esc_html__( 'Please upload a file to import', 'contextual-related-posts' ) );
		}

		$settings = json_decode( (string) file_get_contents( $import_file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

		if ( empty( $settings ) || ! is_array( $settings ) ) {
			wp_die( esc_html__( 'Please upload a valid .json file', 'contextual-related-posts' ) );
		}

		// The sanitize callback is only registered on screens that fire admin_menu.
		if ( ! has_filter( 'sanitize_option_crp_settings' ) ) {
			wp_die( esc_html__( 'Settings can only be imported from the Tools page.', 'contextual-related-posts' ) );
		}

		// The sanitize callback unsets registered keys absent from input, so merge first to keep unlisted settings.
		$current  = get_option( 'crp_settings', array() );
		$settings = array_merge( is_array( $current ) ? $current : array(), $settings );

		// The sanitize callbacks unslash their input, as for a form submission.
		update_option( 'crp_settings', wp_slash( $settings ) );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'            => 'crp_tools_page',
					'settings_import' => 'success',
				),
				admin_url( 'tools.php' )
			)
		);
		exit;
	}

	/**
	 * Enqueue scripts and styles.
	 *
	 * @since 3.5.0
	 *
	 * @param string $hook The current screen hook.
	 */
	public function admin_enqueue_scripts( $hook ) {
		$screen = get_current_screen();

		if ( $this->parent_id === $screen->id || $this->parent_id === $hook ) {
			$file_prefix = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';

			Dialog::enqueue_assets();
			wp_enqueue_script( 'crp-admin-js' );
			wp_enqueue_style( 'crp-admin-ui-css' );
			wp_enqueue_style( 'wp-spinner' );
			wp_localize_script(
				'crp-admin-js',
				'crp_admin_data',
				array(
					'security' => wp_create_nonce( 'crp-admin' ),
					'strings'  => array(
						'clear_cache'                    => __( 'Clear cache', 'contextual-related-posts' ),
						'clearing_cache'                 => __( 'Clearing cache', 'contextual-related-posts' ),
						'clear_cache_confirm_title'      => __( 'Clear the site-wide cache?', 'contextual-related-posts' ),
						'clear_cache_confirm_message'    => __( 'This permanently removes cached related-post results across the site and can take a while on large sites. Results rebuild as posts are viewed.', 'contextual-related-posts' ),
						'clear_cache_confirm_label'      => __( 'Clear cache', 'contextual-related-posts' ),
						'cancel_label'                   => __( 'Cancel', 'contextual-related-posts' ),
						'close_label'                    => __( 'Close', 'contextual-related-posts' ),
						'clear_cache_result_title'       => __( 'Cache clear complete', 'contextual-related-posts' ),
						'clear_cache_error_title'        => __( 'Could not clear the cache', 'contextual-related-posts' ),
						'clear_cache_error'              => __( 'The cache could not be cleared. Please try again.', 'contextual-related-posts' ),
						'clear_cache_dialog_unavailable' => __( 'The dialog could not be loaded. Refresh the page and try again.', 'contextual-related-posts' ),
					),
				)
			);

			wp_enqueue_script(
				'crp-tools-page',
				WZ_CRP_PLUGIN_URL . "includes/admin/js/tools-page{$file_prefix}.js",
				array( 'jquery' ),
				WZ_CRP_VERSION . '.dialog.1',
				true
			);
			wp_localize_script(
				'crp-tools-page',
				'crpToolsPage',
				array(
					'batchSize' => self::BATCH_SIZE,
					'strings'   => array(
						'migrationComplete' => __( 'Migration Complete', 'contextual-related-posts' ),
						'migrationFailed'   => __( 'Migration failed. Please try again.', 'contextual-related-posts' ),
						'undoComplete'      => __( 'Undo Complete', 'contextual-related-posts' ),
						'undoFailed'        => __( 'Undo failed. Please try again.', 'contextual-related-posts' ),
						'confirmUndoTitle'  => __( 'Undo the post meta migration?', 'contextual-related-posts' ),
						'confirmUndo'       => __( 'This will move migrated post metadata back to the old array storage format.', 'contextual-related-posts' ),
						'confirmUndoLabel'  => __( 'Undo migration', 'contextual-related-posts' ),
						'cancelLabel'       => __( 'Cancel', 'contextual-related-posts' ),
					),
				)
			);
		}
	}

	/**
	 * Get the number of posts that need migration.
	 *
	 * @since 4.2.0
	 *
	 * @return int Number of posts with crp_post_meta.
	 */
	public static function get_migration_count() {
		global $wpdb;
		return $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = 'crp_post_meta'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Get the number of posts that can be undone.
	 *
	 * @since 4.2.0
	 *
	 * @return int Number of distinct post_ids with _crp_ keys excluding cache.
	 */
	public static function get_undo_count() {
		global $wpdb;
		$like       = $wpdb->esc_like( '_crp_' ) . '%';
		$cache_like = $wpdb->esc_like( '_crp_cache' ) . '%';
		return $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key LIKE %s AND meta_key NOT LIKE %s", $like, $cache_like ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Migrate meta data from crp_post_meta array to individual _crp_* keys.
	 *
	 * @since 4.2.0
	 */
	public static function migrate_meta_batch() {

		check_ajax_referer( 'crp_migrate_meta_nonce', 'security' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'contextual-related-posts' ) );
		}

		$last_id = isset( $_POST['last_id'] ) ? absint( $_POST['last_id'] ) : 0;
		$limit   = isset( $_POST['limit'] ) ? absint( $_POST['limit'] ) : self::BATCH_SIZE;

		$results = Migration_Service::migrate_batch( $last_id, $limit, false );

		wp_send_json_success(
			array(
				'migrated'  => $results['migrated'],
				'remaining' => $results['remaining'],
				'complete'  => $results['complete'],
				'message'   => $results['complete']
					? esc_html__( 'Migration completed successfully!', 'contextual-related-posts' )
					: sprintf(
						/* translators: %d: Number of posts migrated. */
						esc_html__( 'Migrated %d posts. Continuing...', 'contextual-related-posts' ),
						$results['migrated']
					),
			)
		);
	}

	/**
	 * Undo migrate meta data from individual _crp_* keys back to crp_post_meta array.
	 *
	 * @since 4.2.0
	 */
	public static function undo_migrate_meta_batch() {

		check_ajax_referer( 'crp_undo_migrate_meta_nonce', 'security' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'contextual-related-posts' ) );
		}

		$offset = isset( $_POST['offset'] ) ? absint( $_POST['offset'] ) : 0;
		$limit  = isset( $_POST['limit'] ) ? absint( $_POST['limit'] ) : self::BATCH_SIZE;

		global $wpdb;

		// Get total count first time.
		static $total_count = null;
		if ( null === $total_count ) {
			$total_count = self::get_undo_count();
		}

		// Get distinct post_ids with _crp_ keys excluding cache.
		$like       = $wpdb->esc_like( '_crp_' ) . '%';
		$cache_like = $wpdb->esc_like( '_crp_cache' ) . '%';
		$post_ids   = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key LIKE %s AND meta_key NOT LIKE %s LIMIT %d OFFSET %d",
				$like,
				$cache_like,
				$limit,
				$offset
			)
		);

		$undone_count = 0;

		foreach ( $post_ids as $post_id ) {
			$meta_data = array();
			$meta_keys = get_post_meta( $post_id );

			foreach ( $meta_keys as $key => $value ) {
				if ( strpos( $key, '_crp_' ) === 0 && strpos( $key, '_crp_cache' ) !== 0 ) {
					$meta_data[ substr( $key, 5 ) ] = $value[0]; // Remove _crp_ prefix.
					delete_post_meta( $post_id, $key );
				}
			}

			if ( ! empty( $meta_data ) ) {
				update_post_meta( $post_id, 'crp_post_meta', $meta_data );
				++$undone_count;
			}
		}

		$remaining = $total_count - $offset - $undone_count;

		if ( $remaining <= 0 ) {
			delete_option( 'crp_meta_migration_done' ); // Non-autoload.
			wp_send_json_success(
				array(
					'undone'    => $undone_count,
					'remaining' => 0,
					'complete'  => true,
					'message'   => esc_html__( 'Undo completed successfully!', 'contextual-related-posts' ),
				)
			);
		} else {
			wp_send_json_success(
				array(
					'undone'    => $undone_count,
					'remaining' => $remaining,
					'complete'  => false,
					'message'   => sprintf(
						/* translators: %d: Number of posts undone. */
						esc_html__( 'Undone %d posts. Continuing...', 'contextual-related-posts' ),
						$undone_count
					),
				)
			);
		}
	}

	/**
	 * Rollback meta data from individual _crp_* keys back to crp_post_meta array.
	 *
	 * @since 4.2.0
	 */
	public static function rollback_meta_batch() {

		check_ajax_referer( 'crp_rollback_meta_nonce', 'security' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'contextual-related-posts' ) );
		}

		$last_id = isset( $_POST['last_id'] ) ? absint( $_POST['last_id'] ) : 0;
		$limit   = isset( $_POST['limit'] ) ? absint( $_POST['limit'] ) : self::BATCH_SIZE;

		$results = Migration_Service::rollback_batch( $last_id, $limit, false );

		wp_send_json_success(
			array(
				'rolled_back' => $results['rolled_back'],
				'remaining'   => $results['remaining'],
				'complete'    => $results['complete'],
				'message'     => $results['complete']
					? esc_html__( 'Rollback completed successfully!', 'contextual-related-posts' )
					: sprintf(
						/* translators: %d: Number of posts rolled back. */
						esc_html__( 'Rolled back %d posts. Continuing...', 'contextual-related-posts' ),
						$results['rolled_back']
					),
			)
		);
	}
}
