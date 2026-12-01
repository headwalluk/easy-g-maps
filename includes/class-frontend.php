<?php
/**
 * Front-end map asset loading.
 *
 * @package Easy_G_Maps
 */

namespace Easy_G_Maps;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Registers and lazily enqueues the public map assets.
 */
class Frontend {

	/**
	 * Whether the map assets have already been enqueued this request.
	 *
	 * @var bool
	 */
	private bool $are_assets_enqueued = false;

	/**
	 * Register the public assets, enqueued on demand when a map renders.
	 */
	public function register_assets(): void {
		wp_register_style(
			HANDLE_PUBLIC,
			EGM_URL . 'assets/public/maps.css',
			array(),
			EGM_VERSION
		);

		wp_register_script(
			HANDLE_PUBLIC,
			EGM_URL . 'assets/public/maps.js',
			array(),
			EGM_VERSION,
			array( 'in_footer' => true )
		);

		wp_localize_script(
			HANDLE_PUBLIC,
			'egmMaps',
			array(
				'i18n' => array(
					'configError' => __( 'This map could not be displayed.', 'easy-g-maps' ),
				),
			)
		);
	}

	/**
	 * Enqueue the map assets and, when a key is saved, the Google Maps loader; once per request.
	 */
	public function enqueue_map_assets(): void {
		if ( ! $this->are_assets_enqueued ) {
			$this->are_assets_enqueued = true;

			// A block server-side render can run before wp_enqueue_scripts.
			if ( ! wp_script_is( HANDLE_PUBLIC, 'registered' ) ) {
				$this->register_assets();
			}

			wp_enqueue_style( HANDLE_PUBLIC );
			wp_enqueue_script( HANDLE_PUBLIC );

			$settings = Plugin::instance()->get_settings();

			if ( $settings->has_api_key() ) {
				$this->enqueue_google_loader( $settings->get_string( OPTION_API_KEY ) );
			}
		}
	}

	/**
	 * Enqueue the Google Maps JavaScript API loader, which calls egmInitMaps() once loaded.
	 *
	 * @param string $api_key Google Maps API key.
	 */
	private function enqueue_google_loader( string $api_key ): void {
		$google_src = add_query_arg(
			array(
				'key'       => rawurlencode( $api_key ),
				'libraries' => GOOGLE_MAPS_LIBRARIES,
				'callback'  => GOOGLE_MAPS_CALLBACK,
				'loading'   => 'async',
			),
			GOOGLE_MAPS_API_URL
		);

		wp_enqueue_script(
			HANDLE_GOOGLE,
			$google_src,
			array( HANDLE_PUBLIC ),
			null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Google versions its own loader.
			array(
				'in_footer' => true,
				'strategy'  => 'async',
			)
		);
	}
}
