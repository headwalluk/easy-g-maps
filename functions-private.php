<?php
/**
 * Plugin-scope functions.
 *
 * @package Easy_G_Maps
 */

namespace Easy_G_Maps;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Get the default value of every setting, keyed by option name.
 *
 * @return array<string,mixed>
 */
function get_default_settings(): array {
	static $default_settings = null;

	if ( null === $default_settings ) {
		$default_settings = array(
			OPTION_API_KEY                  => DEFAULT_API_KEY,
			OPTION_DELETE_DATA_ON_UNINSTALL => DEFAULT_DELETE_DATA_ON_UNINSTALL,
		);
	}

	return $default_settings;
}

/**
 * Log a failure; always written, whatever WP_DEBUG says.
 *
 * @param string $message Message to log.
 */
function log_error( string $message ): void {
	error_log( __NAMESPACE__ . ' [error]: ' . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Failures log unconditionally.
}
