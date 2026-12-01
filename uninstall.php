<?php
/**
 * Uninstaller.
 *
 * Runs when the plugin is deleted from the Plugins screen, not on deactivation.
 * Always clears the updater's cache; deletes the settings only when "Delete all
 * plugin data when uninstalled" is ticked.
 *
 * @package Easy_G_Maps
 */

namespace Easy_G_Maps;

// Bail out if not invoked by WordPress's uninstall handler.
defined( 'WP_UNINSTALL_PLUGIN' ) || die();

require_once __DIR__ . '/constants.php';
require_once __DIR__ . '/includes/class-github-updater.php';

Github_Updater::delete_cache( basename( __DIR__ ) );

$egm_delete_data = (bool) filter_var(
	get_option( OPTION_DELETE_DATA_ON_UNINSTALL, DEFAULT_DELETE_DATA_ON_UNINSTALL ),
	FILTER_VALIDATE_BOOLEAN
);

if ( $egm_delete_data ) {
	global $wpdb;

	// Options are found by prefix so keys from older versions go too, then deleted
	// through the WordPress API so object caches are cleared with them.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off prefix lookup at uninstall; there is no API for it.
	$egm_option_names = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
			$wpdb->esc_like( OPTION_PREFIX ) . '%'
		)
	);

	foreach ( $egm_option_names as $egm_option_name ) {
		delete_option( $egm_option_name );
	}
}
