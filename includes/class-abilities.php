<?php
/**
 * Abilities API.
 *
 * Abilities that let an authorised agent find, add, change and remove maps in
 * post content, over REST or MCP.
 *
 * @package Easy_G_Maps
 * @since 2.1.0
 */

namespace Easy_G_Maps;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Registers and runs Easy G Maps' abilities. See docs/developers/abilities.md.
 *
 * @since 2.1.0
 */
class Abilities {

	/**
	 * Register the Easy G Maps ability category.
	 *
	 * @since 2.1.0
	 */
	public function register_category(): void {
		wp_register_ability_category(
			ABILITY_CATEGORY,
			array(
				'label'       => PLUGIN_NAME,
				'description' => __( 'Find, add, change and remove Google Maps in posts and pages.', 'easy-g-maps' ),
			)
		);
	}

	/**
	 * Register every Easy G Maps ability.
	 *
	 * @since 2.1.0
	 */
	public function register_abilities(): void {
		$post_id_schema = array(
			'type'        => 'integer',
			'minimum'     => 1,
			'description' => __( 'The ID of the post, page or other content holding the maps.', 'easy-g-maps' ),
		);
		$index_schema   = array(
			'type'        => 'integer',
			'minimum'     => 0,
			'description' => __( 'The map\'s index in the content, from easy-g-maps/list-maps: 0 is the first map.', 'easy-g-maps' ),
		);
		$dry_run_schema = array(
			'type'        => 'boolean',
			'default'     => false,
			'description' => __( 'Return the result without saving the post.', 'easy-g-maps' ),
		);

		$this->register(
			ABILITY_GET_CONFIGURATION,
			__( 'Get the Google Maps configuration', 'easy-g-maps' ),
			__( 'Returns whether a Google Maps API key is saved (maps show nothing without one), the default and allowed map attribute values, the attributes the block lacks, and the post types maps can be placed in. Call this first.', 'easy-g-maps' ),
			null,
			$this->get_configuration_schema(),
			'get_configuration',
			$this->get_read_only_meta()
		);

		$this->register(
			ABILITY_FIND_MAPS,
			__( 'Find content with Google Maps', 'easy-g-maps' ),
			__( 'Lists the posts, pages and other content whose content holds an Easy G Maps block or [egm_map] shortcode, with how many maps each holds. Only content the current user can edit is listed. Maps placed in Elementor widgets, theme templates or widget areas are not found.', 'easy-g-maps' ),
			array(
				'type'                 => 'object',
				'properties'           => array(
					'post_type' => array(
						'type'        => 'string',
						'enum'        => $this->get_map_post_types(),
						'description' => __( 'Only content of this post type.', 'easy-g-maps' ),
					),
					'limit'     => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => ABILITIES_FIND_LIMIT_MAX,
						'default' => ABILITIES_FIND_LIMIT_DEFAULT,
					),
					'offset'    => array(
						'type'    => 'integer',
						'minimum' => 0,
						'default' => 0,
					),
				),
				'additionalProperties' => false,
				'default'              => array(),
			),
			$this->get_find_result_schema(),
			'find_maps',
			$this->get_read_only_meta()
		);

		$this->register(
			ABILITY_LIST_MAPS,
			__( 'List the Google Maps in a post', 'easy-g-maps' ),
			__( 'Lists every Easy G Maps block and [egm_map] shortcode in one post\'s content, in order, with its index, format, attributes and markup. Use the index with easy-g-maps/update-map and easy-g-maps/remove-map.', 'easy-g-maps' ),
			array(
				'type'                 => 'object',
				'properties'           => array( 'post_id' => $post_id_schema ),
				'required'             => array( 'post_id' ),
				'additionalProperties' => false,
			),
			array(
				'type'       => 'object',
				'properties' => array(
					'post_id'     => array( 'type' => 'integer' ),
					'title'       => array( 'type' => 'string' ),
					'post_type'   => array( 'type' => 'string' ),
					'status'      => array( 'type' => 'string' ),
					'uses_blocks' => array(
						'type'        => 'boolean',
						'description' => __( 'Whether the content is written in blocks; when false it is classic-editor content.', 'easy-g-maps' ),
					),
					'maps'        => array(
						'type'  => 'array',
						'items' => $this->get_map_record_schema(),
					),
				),
			),
			'list_maps',
			$this->get_read_only_meta()
		);

		$this->register(
			ABILITY_BUILD_MAP_MARKUP,
			__( 'Build Google Map markup', 'easy-g-maps' ),
			__( 'Returns the [egm_map] shortcode or block markup for a set of map attributes, without saving anything. Use it to place a map somewhere the other abilities can\'t reach, such as an Elementor shortcode widget or a text widget.', 'easy-g-maps' ),
			array(
				'type'                 => 'object',
				'properties'           => array(
					'attributes' => $this->get_attributes_input_schema(),
					'format'     => array(
						'type'    => 'string',
						'enum'    => array( MAP_FORMAT_SHORTCODE, MAP_FORMAT_BLOCK ),
						'default' => MAP_FORMAT_SHORTCODE,
					),
				),
				'required'             => array( 'attributes' ),
				'additionalProperties' => false,
			),
			array(
				'type'       => 'object',
				'properties' => array(
					'format' => array( 'type' => 'string' ),
					'markup' => array( 'type' => 'string' ),
				),
			),
			'build_map_markup',
			$this->get_read_only_meta()
		);

		$this->register(
			ABILITY_ADD_MAP,
			__( 'Add a Google Map to a post', 'easy-g-maps' ),
			__( 'Adds a map to the start or end of a post\'s content and saves the post, which keeps a revision of the previous content. The format defaults to a block in block-editor content and a shortcode in classic-editor content.', 'easy-g-maps' ),
			array(
				'type'                 => 'object',
				'properties'           => array(
					'post_id'    => $post_id_schema,
					'attributes' => $this->get_attributes_input_schema(),
					'format'     => array(
						'type'    => 'string',
						'enum'    => array( MAP_FORMAT_AUTO, MAP_FORMAT_BLOCK, MAP_FORMAT_SHORTCODE ),
						'default' => MAP_FORMAT_AUTO,
					),
					'position'   => array(
						'type'    => 'string',
						'enum'    => array( 'start', 'end' ),
						'default' => 'end',
					),
					'dry_run'    => $dry_run_schema,
				),
				'required'             => array( 'post_id', 'attributes' ),
				'additionalProperties' => false,
			),
			$this->get_write_result_schema(),
			'add_map',
			$this->get_write_meta( false, false )
		);

		$this->register(
			ABILITY_UPDATE_MAP,
			__( 'Change a Google Map in a post', 'easy-g-maps' ),
			__( 'Changes the attributes of one map in a post and saves the post, which keeps a revision of the previous content. Attributes given are merged into the map\'s own; an attribute set to null is removed, so it takes its default. Give format to convert a shortcode to a block or back.', 'easy-g-maps' ),
			array(
				'type'                 => 'object',
				'properties'           => array(
					'post_id'            => $post_id_schema,
					'index'              => $index_schema,
					'attributes'         => $this->get_attributes_input_schema(),
					'replace_attributes' => array(
						'type'        => 'boolean',
						'default'     => false,
						'description' => __( 'Replace all the map\'s attributes with those given, instead of merging.', 'easy-g-maps' ),
					),
					'format'             => array(
						'type'        => 'string',
						'enum'        => array( MAP_FORMAT_BLOCK, MAP_FORMAT_SHORTCODE ),
						'description' => __( 'Convert the map to this format. A shortcode can become a block only when it stands alone: in its own Shortcode block, or on its own line in classic-editor content.', 'easy-g-maps' ),
					),
					'dry_run'            => $dry_run_schema,
				),
				'required'             => array( 'post_id', 'index' ),
				'additionalProperties' => false,
			),
			$this->get_write_result_schema(),
			'update_map',
			$this->get_write_meta( false, true )
		);

		$this->register(
			ABILITY_REMOVE_MAP,
			__( 'Remove a Google Map from a post', 'easy-g-maps' ),
			__( 'Removes one map from a post and saves the post, which keeps a revision of the previous content. A shortcode in its own Shortcode block is removed with the block. The maps after it move up one index.', 'easy-g-maps' ),
			array(
				'type'                 => 'object',
				'properties'           => array(
					'post_id' => $post_id_schema,
					'index'   => $index_schema,
					'dry_run' => $dry_run_schema,
				),
				'required'             => array( 'post_id', 'index' ),
				'additionalProperties' => false,
			),
			$this->get_write_result_schema(),
			'remove_map',
			$this->get_write_meta( true, false )
		);
	}

	/**
	 * Allow a caller with the required capability who, when the input names a post, can edit it.
	 *
	 * @since 2.1.0
	 * @param mixed $input The ability input.
	 * @return bool|\WP_Error True if allowed, or why not.
	 */
	public function check_permission( mixed $input = null ): bool|\WP_Error {
		/**
		 * Filter the capability a user needs to run Easy G Maps' abilities.
		 *
		 * @since 2.1.0
		 *
		 * @param string $capability Default 'edit_posts'.
		 */
		$capability = apply_filters( 'easy_g_maps_abilities_capability', ABILITIES_DEFAULT_CAPABILITY );
		$capability = is_string( $capability ) && '' !== $capability ? $capability : ABILITIES_DEFAULT_CAPABILITY;

		$post_id = is_array( $input ) && isset( $input['post_id'] ) && is_numeric( $input['post_id'] ) ? (int) $input['post_id'] : 0;

		if ( ! current_user_can( $capability ) ) {
			$result = new \WP_Error(
				'easy_g_maps_ability_forbidden',
				/* translators: %s is the plugin name, Easy G Maps */
				sprintf( __( 'You are not allowed to use %s.', 'easy-g-maps' ), PLUGIN_NAME ),
				array( 'status' => rest_authorization_required_code() )
			);
		} elseif ( $post_id > 0 && get_post( $post_id ) instanceof \WP_Post && ! current_user_can( 'edit_post', $post_id ) ) {
			$result = new \WP_Error(
				'easy_g_maps_ability_forbidden',
				__( 'You are not allowed to edit this post.', 'easy-g-maps' ),
				array( 'status' => rest_authorization_required_code() )
			);
		} else {
			$result = true;
		}

		return $result;
	}

	/**
	 * Run easy-g-maps/get-configuration.
	 *
	 * @since 2.1.0
	 * @param mixed $input Ability input; unused.
	 * @return array<string,mixed>
	 */
	public function get_configuration( mixed $input = null ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Required by the execute_callback signature.
		return array(
			'plugin_version'               => EGM_VERSION,
			'has_api_key'                  => Plugin::instance()->get_settings()->has_api_key(),
			'settings_url'                 => admin_url( 'options-general.php?page=' . SETTINGS_PAGE_SLUG ),
			'shortcode_tag'                => SHORTCODE_TAG,
			'block_name'                   => BLOCK_NAME,
			'defaults'                     => array(
				'zoom'     => DEFAULT_ZOOM,
				'height'   => DEFAULT_HEIGHT,
				'width'    => DEFAULT_WIDTH,
				'map_type' => DEFAULT_MAP_TYPE,
				'marker'   => true,
			),
			'zoom_min'                     => ZOOM_MIN,
			'zoom_max'                     => ZOOM_MAX,
			'map_types'                    => MAP_TYPES,
			'block_unsupported_attributes' => BLOCK_UNSUPPORTED_ATTRIBUTES,
			'post_types'                   => $this->get_map_post_types(),
		);
	}

	/**
	 * Run easy-g-maps/find-maps.
	 *
	 * @since 2.1.0
	 * @param mixed $input Validated input: post type, limit and offset.
	 * @return array<string,mixed>|\WP_Error The matching content, or an error if too much would be scanned.
	 */
	public function find_maps( mixed $input = null ): array|\WP_Error {
		$input      = is_array( $input ) ? $input : array();
		$post_types = $this->get_map_post_types();
		$limit      = min( ABILITIES_FIND_LIMIT_MAX, max( 1, (int) ( $input['limit'] ?? ABILITIES_FIND_LIMIT_DEFAULT ) ) );
		$offset     = max( 0, (int) ( $input['offset'] ?? 0 ) );

		if ( isset( $input['post_type'] ) && in_array( $input['post_type'], $post_types, true ) ) {
			$post_types = array( $input['post_type'] );
		}

		$post_ids = array();

		// One search per format: a WP_Query search can't OR two phrases.
		foreach ( array( '<!-- wp:' . BLOCK_NAME, '[' . SHORTCODE_TAG ) as $needle ) {
			$found_ids = get_posts(
				array(
					'post_type'      => $post_types,
					'post_status'    => 'any',
					's'              => $needle,
					'sentence'       => true,
					'search_columns' => array( 'post_content' ),
					'fields'         => 'ids',
					'posts_per_page' => ABILITIES_FIND_SCAN_MAX + 1,
					'orderby'        => 'ID',
					'order'          => 'ASC',
				)
			);

			$post_ids = array_merge( $post_ids, array_map( 'intval', $found_ids ) );
		}

		$post_ids = array_values( array_unique( $post_ids ) );
		sort( $post_ids );

		if ( count( $post_ids ) > ABILITIES_FIND_SCAN_MAX ) {
			$result = new \WP_Error(
				'easy_g_maps_too_many_posts',
				sprintf(
					/* translators: %d is the most posts one search may cover */
					__( 'More than %d posts hold maps. Narrow the search with post_type.', 'easy-g-maps' ),
					ABILITIES_FIND_SCAN_MAX
				),
				array( 'status' => 400 )
			);
		} else {
			$map_markup = Plugin::instance()->get_map_markup();
			$records    = array();

			foreach ( $post_ids as $post_id ) {
				$post = get_post( $post_id );

				if ( ! $post instanceof \WP_Post || ! current_user_can( 'edit_post', $post_id ) ) {
					continue;
				}

				$map_count = count( $map_markup->find_maps( $post->post_content ) );

				// The search also matches escaped [[egm_map]] shortcodes, which aren't maps.
				if ( 0 === $map_count ) {
					continue;
				}

				$records[] = array(
					'post_id'   => $post_id,
					'title'     => get_the_title( $post ),
					'post_type' => $post->post_type,
					'status'    => $post->post_status,
					'link'      => (string) get_permalink( $post ),
					'map_count' => $map_count,
				);
			}

			$result = array(
				'total'  => count( $records ),
				'offset' => $offset,
				'posts'  => array_slice( $records, $offset, $limit ),
			);
		}

		return $result;
	}

	/**
	 * Run easy-g-maps/list-maps.
	 *
	 * @since 2.1.0
	 * @param mixed $input Validated input with a post_id.
	 * @return array<string,mixed>|\WP_Error The post's maps, or an error if there is no such post.
	 */
	public function list_maps( mixed $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$post  = $this->get_map_post( $input['post_id'] ?? null );

		if ( $post instanceof \WP_Post ) {
			$result = array(
				'post_id'     => $post->ID,
				'title'       => get_the_title( $post ),
				'post_type'   => $post->post_type,
				'status'      => $post->post_status,
				'uses_blocks' => has_blocks( $post->post_content ),
				'maps'        => $this->build_map_records( $post->post_content ),
			);
		} else {
			$result = $post;
		}

		return $result;
	}

	/**
	 * Run easy-g-maps/build-map-markup.
	 *
	 * @since 2.1.0
	 * @param mixed $input Validated input: attributes and format.
	 * @return array<string,string>|\WP_Error The markup, or the problems with the attributes.
	 */
	public function build_map_markup( mixed $input = null ): array|\WP_Error {
		$input      = is_array( $input ) ? $input : array();
		$format     = MAP_FORMAT_BLOCK === ( $input['format'] ?? '' ) ? MAP_FORMAT_BLOCK : MAP_FORMAT_SHORTCODE;
		$attributes = $this->merge_attributes( array(), $input['attributes'] ?? array() );
		$map_markup = Plugin::instance()->get_map_markup();
		$problems   = $map_markup->get_problems( $attributes, $format );

		if ( empty( $problems ) ) {
			$result = array(
				'format' => $format,
				'markup' => MAP_FORMAT_BLOCK === $format ? $map_markup->build_block( $attributes ) : $map_markup->build_shortcode( $attributes ),
			);
		} else {
			$result = $this->get_invalid_attributes_error( $problems );
		}

		return $result;
	}

	/**
	 * Run easy-g-maps/add-map.
	 *
	 * @since 2.1.0
	 * @param mixed $input Validated input: post_id, attributes, format, position and dry_run.
	 * @return array<string,mixed>|\WP_Error The result, or why the map could not be added.
	 */
	public function add_map( mixed $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$post  = $this->get_map_post( $input['post_id'] ?? null );

		if ( ! $post instanceof \WP_Post ) {
			return $post;
		}

		$map_markup = Plugin::instance()->get_map_markup();
		$content    = $post->post_content;
		$is_start   = 'start' === ( $input['position'] ?? 'end' );
		$format     = $this->resolve_format( $post, (string) ( $input['format'] ?? MAP_FORMAT_AUTO ) );
		$attributes = $this->merge_attributes( array(), $input['attributes'] ?? array() );
		$problems   = $map_markup->get_problems( $attributes, $format );

		if ( ! empty( $problems ) ) {
			$result = $this->get_invalid_attributes_error( $problems );
		} else {
			if ( MAP_FORMAT_BLOCK === $format ) {
				$markup = $map_markup->build_block( $attributes );
			} elseif ( has_blocks( $content ) ) {
				$markup = $map_markup->wrap_shortcode( $map_markup->build_shortcode( $attributes ) );
			} else {
				$markup = $map_markup->build_shortcode( $attributes );
			}

			$new_content = $map_markup->insert( $content, $markup, $is_start );
			$new_count   = count( $map_markup->find_maps( $new_content ) );

			$result = $this->save_and_report( $post, $new_content, $is_start ? 0 : $new_count - 1, $this->is_dry_run( $input ) );
		}

		return $result;
	}

	/**
	 * Run easy-g-maps/update-map.
	 *
	 * @since 2.1.0
	 * @param mixed $input Validated input: post_id, index, attributes, replace_attributes, format and dry_run.
	 * @return array<string,mixed>|\WP_Error The result, or why the map could not be changed.
	 */
	public function update_map( mixed $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$post  = $this->get_map_post( $input['post_id'] ?? null );

		if ( ! $post instanceof \WP_Post ) {
			return $post;
		}

		$map_markup = Plugin::instance()->get_map_markup();
		$content    = $post->post_content;
		$index      = (int) ( $input['index'] ?? -1 );
		$map        = $this->get_map_at( $content, $index );

		if ( ! is_array( $map ) ) {
			return $map;
		}

		$is_replace = (bool) filter_var( $input['replace_attributes'] ?? false, FILTER_VALIDATE_BOOLEAN );
		$attributes = $this->merge_attributes( $is_replace ? array() : $map['attributes'], $input['attributes'] ?? array() );
		$format     = in_array( $input['format'] ?? '', array( MAP_FORMAT_BLOCK, MAP_FORMAT_SHORTCODE ), true ) ? $input['format'] : $map['format'];
		$problems   = $map_markup->get_problems( $attributes, $format );

		if ( ! empty( $problems ) ) {
			$result = $this->get_invalid_attributes_error( $problems );
		} elseif ( $format === $map['format'] ) {
			$markup = MAP_FORMAT_BLOCK === $format ? $map_markup->build_block( $attributes ) : $map_markup->build_shortcode( $attributes );
			$result = $this->save_and_report( $post, $map_markup->replace_span( $content, $map['start'], $map['end'], $markup ), $index, $this->is_dry_run( $input ) );
		} elseif ( MAP_FORMAT_SHORTCODE === $format ) {
			// A block only appears in block content, so the shortcode goes in a Shortcode block.
			$markup = $map_markup->wrap_shortcode( $map_markup->build_shortcode( $attributes ) );
			$result = $this->save_and_report( $post, $map_markup->replace_span( $content, $map['outer_start'], $map['outer_end'], $markup ), $index, $this->is_dry_run( $input ) );
		} elseif ( $map['is_wrapped'] || ( ! has_blocks( $content ) && $map_markup->is_on_own_lines( $content, $map['start'], $map['end'] ) ) ) {
			$markup = $map_markup->build_block( $attributes );
			$result = $this->save_and_report( $post, $map_markup->replace_span( $content, $map['outer_start'], $map['outer_end'], $markup ), $index, $this->is_dry_run( $input ) );
		} else {
			$result = new \WP_Error(
				'easy_g_maps_cannot_convert',
				__( 'This shortcode sits inside other content, such as a paragraph, so it can\'t become a block. Remove it and add a block map instead.', 'easy-g-maps' ),
				array( 'status' => 400 )
			);
		}

		return $result;
	}

	/**
	 * Run easy-g-maps/remove-map.
	 *
	 * @since 2.1.0
	 * @param mixed $input Validated input: post_id, index and dry_run.
	 * @return array<string,mixed>|\WP_Error The result, or why the map could not be removed.
	 */
	public function remove_map( mixed $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$post  = $this->get_map_post( $input['post_id'] ?? null );

		if ( ! $post instanceof \WP_Post ) {
			return $post;
		}

		$map = $this->get_map_at( $post->post_content, (int) ( $input['index'] ?? -1 ) );

		if ( is_array( $map ) ) {
			$new_content = Plugin::instance()->get_map_markup()->remove_span( $post->post_content, $map['outer_start'], $map['outer_end'] );
			$result      = $this->save_and_report( $post, $new_content, null, $this->is_dry_run( $input ) );
		} else {
			$result = $map;
		}

		return $result;
	}

	/**
	 * Save new content, unless a dry run or unchanged, and report the outcome.
	 *
	 * @since 2.1.0
	 * @param \WP_Post $post        The post.
	 * @param string   $new_content The content to save.
	 * @param ?int     $index       Index of the map to report, or null for none.
	 * @param bool     $is_dry_run  Whether to skip saving.
	 * @return array<string,mixed>|\WP_Error The result, or the error from saving.
	 */
	private function save_and_report( \WP_Post $post, string $new_content, ?int $index, bool $is_dry_run ): array|\WP_Error {
		$is_changed  = $new_content !== $post->post_content;
		$revision_id = null;
		$error       = null;

		if ( $is_changed && ! $is_dry_run ) {
			$saved = wp_update_post(
				wp_slash(
					array(
						'ID'           => $post->ID,
						'post_content' => $new_content,
					)
				),
				true
			);

			if ( is_wp_error( $saved ) || 0 === $saved ) {
				$message = is_wp_error( $saved ) ? $saved->get_error_message() : 'wp_update_post() returned 0';
				log_error( sprintf( 'Abilities: saving post %d failed: %s', $post->ID, $message ) );
				$error = new \WP_Error( 'easy_g_maps_save_failed', __( 'The post could not be saved.', 'easy-g-maps' ), array( 'status' => 500 ) );
			} else {
				$saved_post  = get_post( $post->ID );
				$new_content = $saved_post instanceof \WP_Post ? $saved_post->post_content : $new_content;
				$revisions   = wp_get_post_revisions( $post->ID, array( 'posts_per_page' => 1 ) );
				$revision_id = empty( $revisions ) ? null : (int) array_key_first( $revisions );
			}
		}

		if ( $error instanceof \WP_Error ) {
			$result = $error;
		} else {
			$records = $this->build_map_records( $new_content );

			$result = array(
				'post_id'     => $post->ID,
				'is_dry_run'  => $is_dry_run,
				'is_changed'  => $is_changed,
				'index'       => null !== $index && isset( $records[ $index ] ) ? $index : null,
				'map'         => null !== $index && isset( $records[ $index ] ) ? $records[ $index ] : null,
				'map_count'   => count( $records ),
				'revision_id' => $revision_id,
			);
		}

		return $result;
	}

	/**
	 * Find a post maps can be placed in.
	 *
	 * @since 2.1.0
	 * @param mixed $post_id The post ID from the ability input.
	 * @return \WP_Post|\WP_Error The post, or why it can't be used.
	 */
	private function get_map_post( mixed $post_id ): \WP_Post|\WP_Error {
		$post = is_numeric( $post_id ) ? get_post( (int) $post_id ) : null;

		if ( ! $post instanceof \WP_Post ) {
			$result = new \WP_Error( 'easy_g_maps_post_not_found', __( 'No post has that ID.', 'easy-g-maps' ), array( 'status' => 404 ) );
		} elseif ( ! in_array( $post->post_type, $this->get_map_post_types(), true ) ) {
			$result = new \WP_Error(
				'easy_g_maps_unsupported_post_type',
				/* translators: %s is a post type slug, such as attachment */
				sprintf( __( 'Maps can\'t be placed in content of type %s.', 'easy-g-maps' ), $post->post_type ),
				array( 'status' => 400 )
			);
		} elseif ( 'trash' === $post->post_status ) {
			$result = new \WP_Error( 'easy_g_maps_post_trashed', __( 'That post is in the trash.', 'easy-g-maps' ), array( 'status' => 400 ) );
		} else {
			$result = $post;
		}

		return $result;
	}

	/**
	 * Find the map at an index in the content.
	 *
	 * @since 2.1.0
	 * @param string $content Post content.
	 * @param int    $index   Map index.
	 * @return array<string,mixed>|\WP_Error The map, or an error naming how many maps there are.
	 */
	private function get_map_at( string $content, int $index ): array|\WP_Error {
		$maps = Plugin::instance()->get_map_markup()->find_maps( $content );

		if ( isset( $maps[ $index ] ) ) {
			$result = $maps[ $index ];
		} else {
			$result = new \WP_Error(
				'easy_g_maps_map_not_found',
				sprintf(
					/* translators: %d is how many maps the post holds */
					_n( 'No map has that index. The post holds %d map.', 'No map has that index. The post holds %d maps.', count( $maps ), 'easy-g-maps' ),
					count( $maps )
				),
				array( 'status' => 404 )
			);
		}

		return $result;
	}

	/**
	 * Build the records the abilities return for each map in the content.
	 *
	 * @since 2.1.0
	 * @param string $content Post content.
	 * @return array<int,array<string,mixed>>
	 */
	private function build_map_records( string $content ): array {
		$records = array();

		foreach ( Plugin::instance()->get_map_markup()->find_maps( $content ) as $index => $map ) {
			$records[] = array(
				'index'      => $index,
				'format'     => $map['format'],
				'map_name'   => $map['attributes']['map_name'] ?? null,
				'attributes' => (object) $map['attributes'],
				'markup'     => $map['markup'],
			);
		}

		return $records;
	}

	/**
	 * Apply input attributes over existing ones; null or blank removes an attribute.
	 *
	 * @since 2.1.0
	 * @param array<string,mixed> $attributes Existing attributes.
	 * @param mixed               $changes    Attributes from the ability input.
	 * @return array<string,mixed> Attributes in shortcode order.
	 */
	private function merge_attributes( array $attributes, mixed $changes ): array {
		$changes = is_array( $changes ) ? $changes : array();
		$merged  = array();

		foreach ( Plugin::instance()->get_map_markup()->get_attribute_names() as $name ) {
			$value = array_key_exists( $name, $changes ) ? $changes[ $name ] : ( $attributes[ $name ] ?? null );
			$value = is_string( $value ) ? trim( $value ) : $value;

			if ( null === $value || '' === $value ) {
				continue;
			}

			// A GET request's query string carries every value as a string.
			if ( in_array( $name, array( 'lat', 'lng' ), true ) ) {
				$merged[ $name ] = (float) $value;
			} elseif ( 'zoom' === $name ) {
				$merged[ $name ] = (int) $value;
			} elseif ( 'marker' === $name ) {
				$merged[ $name ] = (bool) filter_var( $value, FILTER_VALIDATE_BOOLEAN );
			} else {
				$merged[ $name ] = (string) $value;
			}
		}

		return $merged;
	}

	/**
	 * Pick the format for a new map: as asked, or by what the content is written in.
	 *
	 * @since 2.1.0
	 * @param \WP_Post $post   The post.
	 * @param string   $format MAP_FORMAT_AUTO, MAP_FORMAT_BLOCK or MAP_FORMAT_SHORTCODE.
	 * @return string MAP_FORMAT_BLOCK or MAP_FORMAT_SHORTCODE.
	 */
	private function resolve_format( \WP_Post $post, string $format ): string {
		$post_type = get_post_type_object( $post->post_type );

		if ( MAP_FORMAT_BLOCK === $format || MAP_FORMAT_SHORTCODE === $format ) {
			$result = $format;
		} elseif ( has_blocks( $post->post_content ) ) {
			$result = MAP_FORMAT_BLOCK;
		} elseif ( '' === trim( $post->post_content ) && $post_type instanceof \WP_Post_Type && $post_type->show_in_rest ) {
			// Empty content in a post type the block editor can open.
			$result = MAP_FORMAT_BLOCK;
		} else {
			$result = MAP_FORMAT_SHORTCODE;
		}

		return $result;
	}

	/**
	 * Check the input's dry_run flag.
	 *
	 * @since 2.1.0
	 * @param array<string,mixed> $input Ability input.
	 * @return bool
	 */
	private function is_dry_run( array $input ): bool {
		return (bool) filter_var( $input['dry_run'] ?? false, FILTER_VALIDATE_BOOLEAN );
	}

	/**
	 * Build the error for attributes that can't be used, listing every problem.
	 *
	 * @since 2.1.0
	 * @param string[] $problems Problems from Map_Markup::get_problems().
	 * @return \WP_Error
	 */
	private function get_invalid_attributes_error( array $problems ): \WP_Error {
		return new \WP_Error(
			'easy_g_maps_invalid_attributes',
			implode( ' ', $problems ),
			array(
				'status'   => 400,
				'problems' => $problems,
			)
		);
	}

	/**
	 * List the post types maps can be placed in: those with a content editor and an admin screen.
	 *
	 * @since 2.1.0
	 * @return string[]
	 */
	private function get_map_post_types(): array {
		$post_types = array_intersect( get_post_types_by_support( 'editor' ), get_post_types( array( 'show_ui' => true ) ) );

		return array_values( array_diff( $post_types, MAP_EXCLUDED_POST_TYPES ) );
	}

	/**
	 * Register one ability with the shared category and permission.
	 *
	 * @since 2.1.0
	 * @param string               $name          Ability name.
	 * @param string               $label         Label.
	 * @param string               $description   Description for the agent.
	 * @param ?array<string,mixed> $input_schema  Input schema, or null for none.
	 * @param array<string,mixed>  $output_schema Output schema.
	 * @param string               $method        Method of this class that runs it.
	 * @param array<string,mixed>  $meta          Meta.
	 */
	private function register( string $name, string $label, string $description, ?array $input_schema, array $output_schema, string $method, array $meta ): void {
		$args = array(
			'label'               => $label,
			'description'         => $description,
			'category'            => ABILITY_CATEGORY,
			'output_schema'       => $output_schema,
			'execute_callback'    => array( $this, $method ),
			'permission_callback' => array( $this, 'check_permission' ),
			'meta'                => $meta,
		);

		if ( ! is_null( $input_schema ) ) {
			$args['input_schema'] = $input_schema;
		}

		wp_register_ability( $name, $args );
	}

	/**
	 * Build the meta for a read-only ability.
	 *
	 * @since 2.1.0
	 * @return array<string,mixed>
	 */
	private function get_read_only_meta(): array {
		return $this->get_meta(
			array(
				'readonly'    => true,
				'destructive' => false,
				'idempotent'  => true,
			)
		);
	}

	/**
	 * Build the meta for an ability that saves a post.
	 *
	 * @since 2.1.0
	 * @param bool $is_destructive Whether it removes content.
	 * @param bool $is_idempotent  Whether repeating it has no further effect.
	 * @return array<string,mixed>
	 */
	private function get_write_meta( bool $is_destructive, bool $is_idempotent ): array {
		return $this->get_meta(
			array(
				'readonly'    => false,
				'destructive' => $is_destructive,
				'idempotent'  => $is_idempotent,
			)
		);
	}

	/**
	 * Build ability meta: annotations, REST, and public for MCP.
	 *
	 * The `public` flag is read by WordPress 7.1+, `mcp` by the MCP adapter on any version.
	 *
	 * @since 2.1.0
	 * @param array<string,bool> $annotations Annotations.
	 * @return array<string,mixed>
	 */
	private function get_meta( array $annotations ): array {
		return array(
			'annotations'  => $annotations,
			'show_in_rest' => true,
			'public'       => true,
			'mcp'          => array(
				'public' => true,
				'type'   => 'tool',
			),
		);
	}

	/**
	 * Build the input schema for map attributes, in the shortcode's names.
	 *
	 * @since 2.1.0
	 * @return array<string,mixed>
	 */
	private function get_attributes_input_schema(): array {
		$text = fn( string $description ): array => array(
			'type'        => array( 'string', 'null' ),
			'maxLength'   => ABILITIES_TEXT_MAX_LENGTH,
			'description' => $description,
		);

		return array(
			'type'                 => 'object',
			'description'          => __( 'Map attributes, named as in the [egm_map] shortcode. A map needs an address, a place_id, or lat and lng. Leave an attribute out, or set it to null, for its default.', 'easy-g-maps' ),
			'properties'           => array(
				'map_name'     => array(
					'type'        => array( 'string', 'null' ),
					'pattern'     => IDENTIFIER_PATTERN,
					'maxLength'   => ABILITIES_TEXT_MAX_LENGTH,
					'description' => __( 'A name developers\' PHP code can use to add markers to this map. Letters, digits, hyphens and underscores.', 'easy-g-maps' ),
				),
				'address'      => $text( __( 'A street address or place name, geocoded in the visitor\'s browser.', 'easy-g-maps' ) ),
				'lat'          => array(
					'type'    => array( 'number', 'null' ),
					'minimum' => -90,
					'maximum' => 90,
				),
				'lng'          => array(
					'type'    => array( 'number', 'null' ),
					'minimum' => -180,
					'maximum' => 180,
				),
				'place_id'     => array(
					'type'        => array( 'string', 'null' ),
					'pattern'     => IDENTIFIER_PATTERN,
					'maxLength'   => ABILITIES_TEXT_MAX_LENGTH,
					'description' => __( 'A Google Place ID.', 'easy-g-maps' ),
				),
				'zoom'         => array(
					'type'    => array( 'integer', 'null' ),
					'minimum' => ZOOM_MIN,
					'maximum' => ZOOM_MAX,
				),
				'height'       => array(
					'type'        => array( 'string', 'null' ),
					'pattern'     => DIMENSION_PATTERN,
					'description' => __( 'A CSS length, such as 400px or 60vh. A bare number is pixels.', 'easy-g-maps' ),
				),
				'width'        => array(
					'type'        => array( 'string', 'null' ),
					'pattern'     => DIMENSION_PATTERN,
					'description' => __( 'A CSS length, such as 100% or 600px. Shortcode only.', 'easy-g-maps' ),
				),
				'map_type'     => array(
					'type' => array( 'string', 'null' ),
					'enum' => array_merge( MAP_TYPES, array( null ) ),
				),
				'marker'       => array(
					'type'        => array( 'boolean', 'null' ),
					'description' => __( 'Whether to show a marker at the location.', 'easy-g-maps' ),
				),
				'marker_title' => $text( __( 'Heading of the marker\'s popup, also shown on hover.', 'easy-g-maps' ) ),
				'marker_text'  => $text( __( 'Body text of the marker\'s popup. Plain text.', 'easy-g-maps' ) ),
				'marker_color' => array(
					'type'        => array( 'string', 'null' ),
					'pattern'     => MARKER_COLOR_PATTERN,
					'description' => __( 'A colour, such as #d33 or red. Shortcode only, and not yet drawn on the map.', 'easy-g-maps' ),
				),
			),
			'additionalProperties' => false,
		);
	}

	/**
	 * Build the output schema for one map.
	 *
	 * @since 2.1.0
	 * @return array<string,mixed>
	 */
	private function get_map_record_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'index'      => array( 'type' => 'integer' ),
				'format'     => array(
					'type' => 'string',
					'enum' => array( MAP_FORMAT_BLOCK, MAP_FORMAT_SHORTCODE ),
				),
				'map_name'   => array( 'type' => array( 'string', 'null' ) ),
				'attributes' => array(
					'type'        => 'object',
					'description' => __( 'The attributes set in the markup, named as in the shortcode. Those left out take their defaults.', 'easy-g-maps' ),
				),
				'markup'     => array( 'type' => 'string' ),
			),
		);
	}

	/**
	 * Build the output schema for the abilities that save a post.
	 *
	 * @since 2.1.0
	 * @return array<string,mixed>
	 */
	private function get_write_result_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'post_id'     => array( 'type' => 'integer' ),
				'is_dry_run'  => array( 'type' => 'boolean' ),
				'is_changed'  => array(
					'type'        => 'boolean',
					'description' => __( 'Whether the content changed. When false, nothing was saved.', 'easy-g-maps' ),
				),
				'index'       => array( 'type' => array( 'integer', 'null' ) ),
				'map'         => array_merge( $this->get_map_record_schema(), array( 'type' => array( 'object', 'null' ) ) ),
				'map_count'   => array(
					'type'        => 'integer',
					'description' => __( 'How many maps the post holds afterwards.', 'easy-g-maps' ),
				),
				'revision_id' => array(
					'type'        => array( 'integer', 'null' ),
					'description' => __( 'The newest revision after saving, or null if nothing was saved or revisions are off.', 'easy-g-maps' ),
				),
			),
		);
	}

	/**
	 * Build the output schema for easy-g-maps/find-maps.
	 *
	 * @since 2.1.0
	 * @return array<string,mixed>
	 */
	private function get_find_result_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'total'  => array(
					'type'        => 'integer',
					'description' => __( 'How many posts matched, before limit and offset.', 'easy-g-maps' ),
				),
				'offset' => array( 'type' => 'integer' ),
				'posts'  => array(
					'type'  => 'array',
					'items' => array(
						'type'       => 'object',
						'properties' => array(
							'post_id'   => array( 'type' => 'integer' ),
							'title'     => array( 'type' => 'string' ),
							'post_type' => array( 'type' => 'string' ),
							'status'    => array( 'type' => 'string' ),
							'link'      => array( 'type' => 'string' ),
							'map_count' => array( 'type' => 'integer' ),
						),
					),
				),
			),
		);
	}

	/**
	 * Build the output schema for easy-g-maps/get-configuration.
	 *
	 * @since 2.1.0
	 * @return array<string,mixed>
	 */
	private function get_configuration_schema(): array {
		$strings = array(
			'type'  => 'array',
			'items' => array( 'type' => 'string' ),
		);

		return array(
			'type'       => 'object',
			'properties' => array(
				'plugin_version'               => array( 'type' => 'string' ),
				'has_api_key'                  => array(
					'type'        => 'boolean',
					'description' => __( 'Whether a Google Maps API key is saved. Without one, maps render as empty boxes; an administrator adds it at settings_url.', 'easy-g-maps' ),
				),
				'settings_url'                 => array( 'type' => 'string' ),
				'shortcode_tag'                => array( 'type' => 'string' ),
				'block_name'                   => array( 'type' => 'string' ),
				'defaults'                     => array( 'type' => 'object' ),
				'zoom_min'                     => array( 'type' => 'integer' ),
				'zoom_max'                     => array( 'type' => 'integer' ),
				'map_types'                    => $strings,
				'block_unsupported_attributes' => $strings,
				'post_types'                   => $strings,
			),
		);
	}
}
