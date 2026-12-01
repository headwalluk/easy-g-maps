<?php
/**
 * Admin-area asset loading.
 *
 * @package Easy_G_Maps
 */

namespace Easy_G_Maps;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Enqueues the settings page and block editor assets.
 */
class Admin_Hooks {

	/**
	 * Enqueue the settings page assets, on the settings page only.
	 *
	 * @param mixed $hook_suffix The current admin page's hook suffix.
	 */
	public function enqueue_scripts( mixed $hook_suffix ): void {
		if ( 'settings_page_' . SETTINGS_PAGE_SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			HANDLE_ADMIN,
			EGM_URL . 'assets/admin/admin.css',
			array(),
			EGM_VERSION
		);

		wp_enqueue_script(
			HANDLE_ADMIN,
			EGM_URL . 'assets/admin/admin.js',
			array(),
			EGM_VERSION,
			true
		);

		wp_localize_script(
			HANDLE_ADMIN,
			'egmAdmin',
			array(
				'sampleAddress' => KEY_TEST_SAMPLE_ADDRESS,
				'i18n'          => array(
					'noKey'        => __( 'Enter an API key first, then click Test key.', 'easy-g-maps' ),
					'testing'      => __( 'Loading Google Maps and checking APIs...', 'easy-g-maps' ),
					'mapsOk'       => __( 'Maps JavaScript API: working', 'easy-g-maps' ),
					'mapsErr'      => __( 'Maps JavaScript API: could not draw a test map', 'easy-g-maps' ),
					'geoOk'        => __( 'Geocoding API: working', 'easy-g-maps' ),
					'geoDenied'    => __( 'Geocoding API: request denied - check the Geocoding API is enabled and this domain is allowed by the key\'s referrer restrictions.', 'easy-g-maps' ),
					'geoErr'       => __( 'Geocoding API: error', 'easy-g-maps' ),
					'placesOk'     => __( 'Places API: working', 'easy-g-maps' ),
					'placesDenied' => __( 'Places API: request denied - check the Places API is enabled and this domain is allowed by the key\'s referrer restrictions.', 'easy-g-maps' ),
					'placesErr'    => __( 'Places API: error', 'easy-g-maps' ),
					'authFail'     => __( 'Authentication failed - the key is invalid, or this domain is not allowed by the key\'s HTTP referrer restrictions.', 'easy-g-maps' ),
					'authHint'     => __( 'Check the key and its referrer restrictions in Google Cloud Console, then reload this page and test again.', 'easy-g-maps' ),
					'loadError'    => __( 'Could not load the Google Maps script. Check your network connection and the key.', 'easy-g-maps' ),
					'staleKey'     => __( 'Note: Google Maps was already loaded on this page with an earlier key. Reload the page to test a changed key.', 'easy-g-maps' ),
					'timeout'      => __( 'Timed out waiting for Google Maps. Check the key, its referrer restrictions, and your network.', 'easy-g-maps' ),
				),
			)
		);
	}

	/**
	 * Enqueue the block script, plus the map assets so the editor preview draws a live map.
	 */
	public function enqueue_block_editor_assets(): void {
		wp_enqueue_script(
			HANDLE_BLOCK,
			EGM_URL . 'assets/admin/block.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
			EGM_VERSION,
			true
		);

		wp_localize_script(
			HANDLE_BLOCK,
			'egmBlock',
			array(
				'hasKey' => Plugin::instance()->get_settings()->has_api_key(),
			)
		);

		Plugin::instance()->get_frontend()->enqueue_map_assets();
	}
}
