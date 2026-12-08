<?php
/**
 * Plugin Name:       Easy G Maps
 * Plugin URI:        https://headwall-hosting.com/plugins/easy-g-maps/
 * Description:       Easily add Google Maps to your content with a shortcode or a block. One settings page, one API key.
 * Version:           2.1.0
 * Requires at least: 6.9
 * Requires PHP:      8.2
 * Author:            Paul Faulkner
 * Author URI:        https://headwall-hosting.com/a-web-guys-blog/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       easy-g-maps
 * Domain Path:       /languages
 *
 * @package Easy_G_Maps
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

define( 'EGM_VERSION', '2.1.0' );
define( 'EGM_FILE', __FILE__ );
define( 'EGM_PATH', plugin_dir_path( __FILE__ ) );
define( 'EGM_URL', plugin_dir_url( __FILE__ ) );
define( 'EGM_BASENAME', plugin_basename( __FILE__ ) );

require_once EGM_PATH . 'constants.php';
require_once EGM_PATH . 'functions-private.php';

require_once EGM_PATH . 'includes/class-settings.php';
require_once EGM_PATH . 'includes/class-admin-hooks.php';
require_once EGM_PATH . 'includes/class-renderer.php';
require_once EGM_PATH . 'includes/class-frontend.php';
require_once EGM_PATH . 'includes/class-shortcode.php';
require_once EGM_PATH . 'includes/class-block.php';
require_once EGM_PATH . 'includes/class-map-markup.php';
require_once EGM_PATH . 'includes/class-abilities.php';
require_once EGM_PATH . 'includes/class-plugin.php';

// GitHub auto-updates (admin, cron and WP-CLI only — no need to load on front-end requests).
if ( is_admin() || ( defined( 'DOING_CRON' ) && DOING_CRON ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	require_once EGM_PATH . 'includes/class-github-updater.php';
	new Easy_G_Maps\Github_Updater( EGM_FILE, Easy_G_Maps\UPDATER_GITHUB_REPO, EGM_VERSION, 'easy_g_maps_updater_enabled' );
}

/**
 * Write the default settings on activation.
 *
 * Must-use installs never fire this; Plugin::check_first_run() covers them.
 */
function egm_activate(): void {
	foreach ( Easy_G_Maps\get_default_settings() as $key => $value ) {
		if ( false === get_option( $key ) ) {
			add_option( $key, $value );
		}
	}

	add_option( Easy_G_Maps\OPTION_VERSION, EGM_VERSION );
}
register_activation_hook( __FILE__, 'egm_activate' );

/**
 * Start the plugin.
 */
function egm_run(): void {
	Easy_G_Maps\Plugin::instance()->run();
}
egm_run();
