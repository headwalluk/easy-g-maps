<?php
/**
 * Map container.
 *
 * Outputs the element that assets/public/maps.js turns into a live Google map,
 * sizing it from config['size']. A theme overrides this file by copying it to
 * easy-g-maps/map.php.
 *
 * @package Easy_G_Maps
 *
 * @var array<string,mixed> $args Provided by Renderer::load_template(): 'config' (the
 *                                map config) and 'atts' (the normalised attributes).
 */

namespace Easy_G_Maps;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

$egm_config = isset( $args['config'] ) && is_array( $args['config'] ) ? $args['config'] : array();

printf(
	'<div class="egm-map" data-egm-map="%s"></div>',
	esc_attr( (string) wp_json_encode( $egm_config ) )
);
