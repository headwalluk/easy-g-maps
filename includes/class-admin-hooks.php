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
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ),
			EGM_VERSION,
			true
		);

		wp_localize_script(
			HANDLE_BLOCK,
			'egmBlock',
			array(
				'hasKey'   => Plugin::instance()->get_settings()->has_api_key(),
				'defaults' => array(
					'zoom'    => DEFAULT_ZOOM,
					'zoomMin' => ZOOM_MIN,
					'zoomMax' => ZOOM_MAX,
					'height'  => DEFAULT_HEIGHT,
					'mapType' => DEFAULT_MAP_TYPE,
				),
				'mapTypes' => $this->get_map_type_options(),
				'i18n'     => array(
					'title'         => BLOCK_TITLE,
					'description'   => __( 'Embed a Google Map by address, coordinates, or Place ID.', 'easy-g-maps' ),
					'locationPanel' => _x( 'Location', 'block sidebar panel; where the map points', 'easy-g-maps' ),
					'mapPanel'      => _x( 'Map', 'block sidebar panel; map display options', 'easy-g-maps' ),
					'markerPanel'   => _x( 'Marker', 'block sidebar panel; the map pin', 'easy-g-maps' ),
					'address'       => _x( 'Address', 'block field label; postal address', 'easy-g-maps' ),
					'addressHelp'   => __( 'A street address or place name (geocoded in the browser).', 'easy-g-maps' ),
					'latitude'      => _x( 'Latitude', 'block field label; map coordinate', 'easy-g-maps' ),
					'longitude'     => _x( 'Longitude', 'block field label; map coordinate', 'easy-g-maps' ),
					'placeId'       => _x( 'Google Place ID', 'block field label', 'easy-g-maps' ),
					'zoom'          => _x( 'Zoom', 'block field label; map zoom level', 'easy-g-maps' ),
					'mapType'       => _x( 'Map type', 'block field label; road map, satellite and so on', 'easy-g-maps' ),
					'height'        => _x( 'Height', 'block field label; height of the map', 'easy-g-maps' ),
					'heightHelp'    => __( 'For example 400px or 60vh.', 'easy-g-maps' ),
					'mapName'       => _x( 'Map name', 'block field label; identifier for developers', 'easy-g-maps' ),
					'mapNameHelp'   => __( 'Used by PHP filters to add more markers in code.', 'easy-g-maps' ),
					'showMarker'    => _x( 'Show marker', 'block toggle label; show the map pin', 'easy-g-maps' ),
					'markerTitle'   => _x( 'Marker title', 'block field label; heading of the map pin popup', 'easy-g-maps' ),
					'markerText'    => _x( 'Marker text', 'block field label; body of the map pin popup', 'easy-g-maps' ),
					'noKey'         => sprintf(
						/* translators: %s is the plugin name, Easy G Maps */
						__( 'Add your Google Maps API key in Settings → %s to see a preview.', 'easy-g-maps' ),
						PLUGIN_NAME
					),
					'noLocation'    => __( 'Enter an address, coordinates, or a Place ID to display a map.', 'easy-g-maps' ),
				),
			)
		);

		Plugin::instance()->get_frontend()->enqueue_map_assets();
	}

	/**
	 * Get the map types as select options, value and translated label.
	 *
	 * @return array<int,array{value: string, label: string}>
	 */
	private function get_map_type_options(): array {
		$labels  = array(
			'roadmap'   => _x( 'Road map', 'Google map type', 'easy-g-maps' ),
			'satellite' => _x( 'Satellite', 'Google map type', 'easy-g-maps' ),
			'hybrid'    => _x( 'Hybrid', 'Google map type; satellite with road names', 'easy-g-maps' ),
			'terrain'   => _x( 'Terrain', 'Google map type; physical relief', 'easy-g-maps' ),
		);
		$options = array();

		foreach ( MAP_TYPES as $map_type ) {
			$options[] = array(
				'value' => $map_type,
				'label' => $labels[ $map_type ] ?? $map_type,
			);
		}

		return $options;
	}
}
