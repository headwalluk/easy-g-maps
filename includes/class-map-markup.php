<?php
/**
 * Maps in post content: finding, building and editing their markup.
 *
 * @package Easy_G_Maps
 */

namespace Easy_G_Maps;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Reads and writes Easy G Maps blocks and shortcodes in a post's content.
 *
 * Edits splice the map's own markup in and out of the content string, so the
 * rest of the post is left byte for byte as it was. Attributes are handled in
 * the shortcode's snake_case names, whichever format a map is in.
 */
class Map_Markup {

	/**
	 * Map attributes in shortcode order, with the type each is read as.
	 *
	 * @var array<string,string>
	 */
	private const ATTRIBUTE_TYPES = array(
		'map_name'     => 'string',
		'address'      => 'string',
		'lat'          => 'number',
		'lng'          => 'number',
		'place_id'     => 'string',
		'zoom'         => 'integer',
		'height'       => 'string',
		'width'        => 'string',
		'map_type'     => 'string',
		'marker'       => 'boolean',
		'marker_title' => 'string',
		'marker_text'  => 'string',
		'marker_color' => 'string',
	);

	/**
	 * Shortcode attribute names mapped to the block's attribute names.
	 *
	 * @var array<string,string>
	 */
	private const BLOCK_ATTRIBUTE_NAMES = array(
		'map_name'     => 'mapName',
		'address'      => 'address',
		'lat'          => 'lat',
		'lng'          => 'lng',
		'place_id'     => 'placeId',
		'zoom'         => 'zoom',
		'height'       => 'height',
		'map_type'     => 'mapType',
		'marker'       => 'marker',
		'marker_title' => 'markerTitle',
		'marker_text'  => 'markerText',
	);

	/**
	 * Get every map attribute name, in shortcode order.
	 *
	 * @return string[]
	 */
	public function get_attribute_names(): array {
		return array_keys( self::ATTRIBUTE_TYPES );
	}

	/**
	 * Find every map in the content, in document order.
	 *
	 * Each map has: format, attributes (only those set in the markup), markup,
	 * start and end (byte offsets of the markup), outer_start and outer_end (the
	 * same span widened to a core/shortcode block that holds only this map) and
	 * is_wrapped.
	 *
	 * @param string $content Post content.
	 * @return array<int,array<string,mixed>>
	 */
	public function find_maps( string $content ): array {
		$maps = $this->find_blocks( $content );

		foreach ( $this->find_shortcodes( $content ) as $shortcode_map ) {
			$is_inside_block = false;

			foreach ( $maps as $block_map ) {
				if ( $shortcode_map['start'] >= $block_map['start'] && $shortcode_map['start'] < $block_map['end'] ) {
					$is_inside_block = true;
					break;
				}
			}

			if ( ! $is_inside_block ) {
				$maps[] = $shortcode_map;
			}
		}

		usort( $maps, fn( array $first, array $second ): int => $first['start'] <=> $second['start'] );

		return $maps;
	}

	/**
	 * Build a map's block markup.
	 *
	 * @param array<string,mixed> $attributes Validated attributes, shortcode names.
	 * @return string
	 */
	public function build_block( array $attributes ): string {
		$block_attributes = array();

		foreach ( self::BLOCK_ATTRIBUTE_NAMES as $name => $block_name ) {
			if ( ! array_key_exists( $name, $attributes ) ) {
				continue;
			}

			$value = $attributes[ $name ];

			// The block stores coordinates as strings.
			if ( 'number' === self::ATTRIBUTE_TYPES[ $name ] ) {
				$value = $this->format_number( (float) $value );
			}

			$block_attributes[ $block_name ] = $value;
		}

		return serialize_block(
			array(
				'blockName'    => BLOCK_NAME,
				'attrs'        => $block_attributes,
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);
	}

	/**
	 * Build a map's shortcode.
	 *
	 * @param array<string,mixed> $attributes Validated attributes, shortcode names.
	 * @return string
	 */
	public function build_shortcode( array $attributes ): string {
		$pairs = array();

		foreach ( self::ATTRIBUTE_TYPES as $name => $type ) {
			if ( ! array_key_exists( $name, $attributes ) ) {
				continue;
			}

			$value = $attributes[ $name ];

			if ( 'boolean' === $type ) {
				$value = $value ? 'yes' : 'no';
			} elseif ( 'number' === $type ) {
				$value = $this->format_number( (float) $value );
			} else {
				$value = (string) $value;
			}

			$pairs[] = sprintf( '%s="%s"', $name, $value );
		}

		return '[' . implode( ' ', array_merge( array( SHORTCODE_TAG ), $pairs ) ) . ']';
	}

	/**
	 * Wrap a shortcode in a core/shortcode block, for content written in the block editor.
	 *
	 * @param string $shortcode Shortcode markup.
	 * @return string
	 */
	public function wrap_shortcode( string $shortcode ): string {
		return "<!-- wp:shortcode -->\n" . $shortcode . "\n<!-- /wp:shortcode -->";
	}

	/**
	 * Check attributes against what a format can store, listing every problem.
	 *
	 * The input schema has already checked types, ranges and patterns; this checks
	 * what the schema can't: a location, coordinates in pairs, characters a
	 * shortcode can't hold, and attributes the block lacks.
	 *
	 * @param array<string,mixed> $attributes Attributes, shortcode names.
	 * @param string              $format     MAP_FORMAT_BLOCK or MAP_FORMAT_SHORTCODE.
	 * @return string[] Problems, empty when the attributes are usable.
	 */
	public function get_problems( array $attributes, string $format ): array {
		$problems     = array();
		$has_lat      = array_key_exists( 'lat', $attributes );
		$has_lng      = array_key_exists( 'lng', $attributes );
		$has_location = ( $has_lat && $has_lng ) || '' !== ( $attributes['address'] ?? '' ) || '' !== ( $attributes['place_id'] ?? '' );

		if ( ! $has_location ) {
			$problems[] = __( 'A map needs a location: an address, a place_id, or both lat and lng.', 'easy-g-maps' );
		}

		if ( $has_lat !== $has_lng ) {
			$problems[] = __( 'lat and lng must be given together.', 'easy-g-maps' );
		}

		foreach ( $attributes as $name => $value ) {
			if ( ! is_string( $value ) ) {
				continue;
			}

			if ( 1 === preg_match( '/[\x00-\x1F\x7F<>]/', $value ) ) {
				/* translators: %s is a map attribute name, such as marker_text */
				$problems[] = sprintf( __( '%s must not contain line breaks, control characters, < or >.', 'easy-g-maps' ), $name );
			} elseif ( MAP_FORMAT_SHORTCODE === $format && 1 === preg_match( '/["\[\]]/', $value ) ) {
				/* translators: %s is a map attribute name, such as marker_text */
				$problems[] = sprintf( __( '%s must not contain double quotes or square brackets in a shortcode.', 'easy-g-maps' ), $name );
			} else {
				// Usable as it is.
			}
		}

		if ( MAP_FORMAT_BLOCK === $format ) {
			foreach ( BLOCK_UNSUPPORTED_ATTRIBUTES as $name ) {
				if ( array_key_exists( $name, $attributes ) ) {
					/* translators: %s is a map attribute name, such as width */
					$problems[] = sprintf( __( 'The block has no %s attribute; use the shortcode format, or leave it out.', 'easy-g-maps' ), $name );
				}
			}
		}

		return $problems;
	}

	/**
	 * Replace a span of the content.
	 *
	 * @param string $content     Post content.
	 * @param int    $start       Byte offset where the span starts.
	 * @param int    $end         Byte offset where the span ends.
	 * @param string $replacement New markup.
	 * @return string
	 */
	public function replace_span( string $content, int $start, int $end, string $replacement ): string {
		return substr( $content, 0, $start ) . $replacement . substr( $content, $end );
	}

	/**
	 * Remove a span of the content; a span on lines of its own takes its blank lines with it.
	 *
	 * @param string $content Post content.
	 * @param int    $start   Byte offset where the span starts.
	 * @param int    $end     Byte offset where the span ends.
	 * @return string
	 */
	public function remove_span( string $content, int $start, int $end ): string {
		$before = substr( $content, 0, $start );
		$after  = substr( $content, $end );

		if ( $this->is_on_own_lines( $content, $start, $end ) ) {
			$before = rtrim( $before, "\r\n" );
			$after  = ltrim( $after, "\r\n" );
			$joiner = ( '' !== $before && '' !== $after ) ? "\n\n" : '';
			$result = $before . $joiner . $after;
		} else {
			$result = $before . $after;
		}

		return $result;
	}

	/**
	 * Check whether a span starts and ends a line, with nothing else on those lines.
	 *
	 * @param string $content Post content.
	 * @param int    $start   Byte offset where the span starts.
	 * @param int    $end     Byte offset where the span ends.
	 * @return bool
	 */
	public function is_on_own_lines( string $content, int $start, int $end ): bool {
		$before = substr( $content, 0, $start );
		$after  = substr( $content, $end );

		return ( '' === $before || str_ends_with( $before, "\n" ) ) && ( '' === $after || str_starts_with( $after, "\n" ) || str_starts_with( $after, "\r\n" ) );
	}

	/**
	 * Add markup at the start or end of the content, separated by a blank line.
	 *
	 * @param string $content  Post content.
	 * @param string $markup   Markup to add.
	 * @param bool   $is_start True to add at the start, false for the end.
	 * @return string
	 */
	public function insert( string $content, string $markup, bool $is_start ): string {
		if ( '' === trim( $content ) ) {
			$result = $markup;
		} elseif ( $is_start ) {
			$result = $markup . "\n\n" . ltrim( $content, "\r\n" );
		} else {
			$result = rtrim( $content, "\r\n" ) . "\n\n" . $markup;
		}

		return $result;
	}

	/**
	 * Find the Easy G Maps blocks in the content.
	 *
	 * @param string $content Post content.
	 * @return array<int,array<string,mixed>>
	 */
	private function find_blocks( string $content ): array {
		$maps = array();

		// Core's block-comment tokenizer (WP_Block_Parser::next_token()), for this block only.
		$opener_pattern = '#<!--\s+wp:' . preg_quote( BLOCK_NAME, '#' ) . '\s+(?:(?P<attrs>{(?:(?:[^}]+|}+(?=})|(?!}\s+/?-->).)*+)?})\s+)?(?P<void>/)?-->#s';
		$closer_pattern = '#<!--\s+/wp:' . preg_quote( BLOCK_NAME, '#' ) . '\s+-->#';

		preg_match_all( $opener_pattern, $content, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );

		foreach ( $matches as $match ) {
			$start = $match[0][1];
			$end   = $start + strlen( $match[0][0] );

			$is_void = isset( $match['void'] ) && '/' === $match['void'][0];

			if ( ! $is_void && 1 === preg_match( $closer_pattern, $content, $closer, PREG_OFFSET_CAPTURE, $end ) ) {
				$end = $closer[0][1] + strlen( $closer[0][0] );
			}

			$json             = isset( $match['attrs'] ) ? (string) $match['attrs'][0] : '';
			$block_attributes = '' !== $json ? json_decode( $json, true ) : array();

			$maps[] = array(
				'format'      => MAP_FORMAT_BLOCK,
				'attributes'  => $this->read_block_attributes( is_array( $block_attributes ) ? $block_attributes : array() ),
				'markup'      => substr( $content, $start, $end - $start ),
				'start'       => $start,
				'end'         => $end,
				'outer_start' => $start,
				'outer_end'   => $end,
				'is_wrapped'  => false,
			);
		}

		return $maps;
	}

	/**
	 * Find the [egm_map] shortcodes in the content, skipping escaped [[egm_map]].
	 *
	 * @param string $content Post content.
	 * @return array<int,array<string,mixed>>
	 */
	private function find_shortcodes( string $content ): array {
		$maps    = array();
		$pattern = '/' . get_shortcode_regex( array( SHORTCODE_TAG ) ) . '/';

		preg_match_all( $pattern, $content, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );

		foreach ( $matches as $match ) {
			if ( '[' === $match[1][0] && ']' === $match[6][0] ) {
				continue;
			}

			$start       = $match[0][1];
			$end         = $start + strlen( $match[0][0] );
			$outer_start = $start;
			$outer_end   = $end;
			$is_wrapped  = false;
			$raw         = shortcode_parse_atts( $match[3][0] );

			$has_opener = 1 === preg_match( '/<!--\s+wp:shortcode\s+-->\s*\z/', substr( $content, 0, $start ), $opener, PREG_OFFSET_CAPTURE );
			$has_closer = 1 === preg_match( '#\A\s*<!--\s+/wp:shortcode\s+-->#', substr( $content, $end ), $closer );

			if ( $has_opener && $has_closer ) {
				$outer_start = $opener[0][1];
				$outer_end   = $end + strlen( $closer[0] );
				$is_wrapped  = true;
			}

			$maps[] = array(
				'format'      => MAP_FORMAT_SHORTCODE,
				'attributes'  => $this->read_shortcode_attributes( is_array( $raw ) ? $raw : array() ),
				'markup'      => $match[0][0],
				'start'       => $start,
				'end'         => $end,
				'outer_start' => $outer_start,
				'outer_end'   => $outer_end,
				'is_wrapped'  => $is_wrapped,
			);
		}

		return $maps;
	}

	/**
	 * Read a block's attributes into shortcode names and types.
	 *
	 * @param array<string,mixed> $block_attributes Attributes from the block comment.
	 * @return array<string,mixed>
	 */
	private function read_block_attributes( array $block_attributes ): array {
		$raw = array();

		foreach ( self::BLOCK_ATTRIBUTE_NAMES as $name => $block_name ) {
			if ( array_key_exists( $block_name, $block_attributes ) ) {
				$raw[ $name ] = $block_attributes[ $block_name ];
			}
		}

		return $this->type_attributes( $raw );
	}

	/**
	 * Read a shortcode's attributes into their types; unknown and positional attributes are dropped.
	 *
	 * @param array<int|string,mixed> $raw Attributes from shortcode_parse_atts().
	 * @return array<string,mixed>
	 */
	private function read_shortcode_attributes( array $raw ): array {
		$named = array();

		foreach ( $raw as $name => $value ) {
			if ( is_string( $name ) && array_key_exists( $name, self::ATTRIBUTE_TYPES ) ) {
				$named[ $name ] = $value;
			}
		}

		return $this->type_attributes( $named );
	}

	/**
	 * Cast stored attribute values to their types; blank and unreadable values are left out.
	 *
	 * @param array<string,mixed> $raw Attributes, shortcode names.
	 * @return array<string,mixed>
	 */
	private function type_attributes( array $raw ): array {
		$attributes = array();

		foreach ( self::ATTRIBUTE_TYPES as $name => $type ) {
			$value = $raw[ $name ] ?? null;

			if ( null === $value || ( is_string( $value ) && '' === trim( $value ) ) ) {
				continue;
			}

			if ( 'boolean' === $type ) {
				$attributes[ $name ] = (bool) filter_var( $value, FILTER_VALIDATE_BOOLEAN );
			} elseif ( 'number' === $type && is_numeric( $value ) ) {
				$attributes[ $name ] = (float) $value;
			} elseif ( 'integer' === $type && is_numeric( $value ) ) {
				$attributes[ $name ] = (int) $value;
			} elseif ( 'string' === $type && is_scalar( $value ) ) {
				$attributes[ $name ] = (string) $value;
			} else {
				// Not readable as its type; the renderer falls back to the default.
			}
		}

		return $attributes;
	}

	/**
	 * Format a coordinate without exponent notation or trailing zeros.
	 *
	 * @param float $number The number.
	 * @return string
	 */
	private function format_number( float $number ): string {
		$formatted = rtrim( rtrim( sprintf( '%.8F', $number ), '0' ), '.' );

		return '-0' === $formatted ? '0' : $formatted;
	}
}
