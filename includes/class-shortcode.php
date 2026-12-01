<?php
/**
 * The [egm_map] shortcode.
 *
 * @package Easy_G_Maps
 */

namespace Easy_G_Maps;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Registers and renders the [egm_map] shortcode.
 *
 * Supported attributes: map_name, address, lat, lng, place_id, zoom, height,
 * width, map_type, marker, marker_title, marker_text, marker_color.
 */
class Shortcode {

	/**
	 * Register the shortcode.
	 */
	public function register(): void {
		add_shortcode( SHORTCODE_TAG, array( $this, 'render' ) );
	}

	/**
	 * Render the shortcode.
	 *
	 * @param mixed $atts Shortcode attributes; '' when none are given.
	 * @return string
	 */
	public function render( mixed $atts ): string {
		$atts = is_array( $atts ) ? $atts : array();

		return Plugin::instance()->get_renderer()->render( $atts );
	}
}
